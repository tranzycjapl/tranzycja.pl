/*
 * Order page /zamow/ (source/zamow.blade.php): cart → shipping → payment → done.
 *
 * Early stage – no API yet. Shipping methods, prices, payment fees and suggested
 * donations are sample data; they will come from the backend (tranzycja-wysylka,
 * docs/api.md): GET /catalog/, POST /quote/, POST /orders/.
 *
 * The current step lives in the URL hash (#cart, #shipping, #payment, #done), so the
 * browser's "back" goes one step back. Form data is kept in sessionStorage (never in
 * the URL – N-14). sessionStorage.lastStep holds the furthest step reached; opening a
 * later step (e.g. #payment typed in the address bar) redirects there, and an empty
 * cart always redirects to #cart. All amounts are in grosz (1/100 PLN).
 */

import { loadCart, saveCart, pluralizeCopies, CART_STORAGE_KEY } from './cart'

/* --- sample data (TODO: API) --- */

// TODO: API – methods and prices from /catalog/ + /quote/ (the price depends on the parcel size, F-23)
const SHIPPING_METHODS = [
    {
        code: 'inpost',
        name: 'Paczkomat InPost',
        toPoint: true,
        price: 1499,
        pointLabel: 'Kod Paczkomatu',
        hint: 'Np. WAW01M. Kod znajdziesz na mapie na stronie inpost.pl albo w aplikacji InPost.',
    },
    {
        code: 'orlen',
        name: 'Orlen Paczka',
        toPoint: true,
        price: 1099,
        pointLabel: 'Kod punktu Orlen Paczka',
        hint: 'Kod znajdziesz na mapie punktów na stronie orlenpaczka.pl.',
    },
    {
        code: 'dpd',
        name: 'DPD Pickup',
        toPoint: true,
        price: 1299,
        pointLabel: 'Kod punktu DPD Pickup',
        hint: 'Np. PL12345. Kod znajdziesz na mapie punktów na stronie dpd.com/pl.',
    },
    { code: 'courier', name: 'Kurier pod adres', toPoint: false, price: 1899 },
]

// TODO: API – methods and fees from /catalog/ (D34); rate in basis points, fixed part in grosz
const PAYMENT_METHODS = [
    { code: 'blik', name: 'BLIK', rate: 120, fixed: 18 },
    { code: 'fast-transfer', name: 'Szybki przelew', rate: 120, fixed: 0 },
]

// TODO: API – from the settings in the admin panel
const SUGGESTED_DONATIONS = [0, 1000, 2000, 5000]
const MAX_TRANSACTION = 5000000 // P-30
const SHIPPING_TIME = 'Wysyłamy zwykle w ciągu 7 dni roboczych.'

/* --- helpers --- */

const STEPS = ['cart', 'shipping', 'payment', 'done']
// steps shown in the step bar ("done" is not one of them)
const NAV_STEPS = ['cart', 'shipping', 'payment']
const STEP_LABELS = { cart: 'Koszyk', shipping: 'Dostawa', payment: 'Płatność' }
const DATA_KEY = 'order'
const DONE_KEY = 'order-done'
const LAST_STEP_KEY = 'lastStep'

function getLastStep() {
    const step = sessionStorage.getItem(LAST_STEP_KEY)
    return NAV_STEPS.includes(step) ? step : 'cart'
}

function setLastStep(step) {
    sessionStorage.setItem(LAST_STEP_KEY, step)
}

// remembers the step as reached, unless a further one already is
function reachStep(step) {
    if (STEPS.indexOf(step) > STEPS.indexOf(getLastStep())) setLastStep(step)
}

const plnFormat = new Intl.NumberFormat('pl-PL', { style: 'currency', currency: 'PLN' })
const formatPln = grosz => plnFormat.format(grosz / 100)
// without ",00" for whole złoty (suggested donations)
const plnWholeFormat = new Intl.NumberFormat('pl-PL', { style: 'currency', currency: 'PLN', minimumFractionDigits: 0 })
const formatPlnShort = grosz => (grosz % 100 === 0 ? plnWholeFormat : plnFormat).format(grosz / 100)

/**
 * Payment handling fee (F-35): the gateway commission on the shipping and on the fee
 * itself, because the gateway charges a commission on the whole transaction.
 * The donation does not affect the fee (D34).
 * f = ⌈(shipping × p + fixed) / (1 − p)⌉ – the same formula as payment_fee() in the backend.
 */
function paymentFee(shipping, method) {
    return Math.ceil((shipping * method.rate + method.fixed * 10000) / (10000 - method.rate))
}

function loadJson(key) {
    try {
        return JSON.parse(sessionStorage.getItem(key)) || {}
    } catch (e) {
        return {}
    }
}

function el(tag, attributes, ...children) {
    const e = document.createElement(tag)
    Object.entries(attributes || {}).forEach(([k, v]) => {
        if (v === false || v === null || v === undefined) return
        if (k === 'class') e.className = v
        else if (k === 'text') e.textContent = v
        else e.setAttribute(k, v === true ? '' : v)
    })
    children.forEach(c => e.append(c))
    return e
}

const root = document.getElementById('order')
if (root) initOrder()

function initOrder() {
    const $ = selector => root.querySelector(selector)
    const field = name => root.querySelector(`[data-field="${name}"]`)

    const shippingForm = $('#shipping-form')
    const paymentForm = $('#payment-form')

    // form data, keyed by the form field names (they mirror the API fields)
    let data = loadJson(DATA_KEY)

    function saveData() {
        sessionStorage.setItem(DATA_KEY, JSON.stringify(data))
    }

    const shippingMethod = () => SHIPPING_METHODS.find(m => m.code === data.shipping_method)
    const paymentMethod = () => PAYMENT_METHODS.find(m => m.code === data.payment_method)

    /* --- validation messages --- */

    function errorMessage(input) {
        const v = input.validity
        if (v.valueMissing) {
            if (input.type === 'radio') {
                return input.name === 'shipping_method' ? 'Wybierz sposób dostawy.' : 'Wybierz metodę płatności.'
            }
            if (input.type === 'checkbox') return 'To pole jest wymagane, aby złożyć zamówienie.'
            return 'To pole jest wymagane.'
        }
        if (v.typeMismatch && input.type === 'email') return 'Podaj poprawny adres e-mail, np. imie@example.com.'
        if (v.patternMismatch) return input.dataset.patternError || 'Nieprawidłowy format.'
        if (v.rangeUnderflow) return 'Kwota nie może być ujemna.'
        if (v.customError) return input.validationMessage
        if (!v.valid) return 'Nieprawidłowa wartość.'
        return ''
    }

    function errorId(input) {
        if (input.type === 'radio') return `field-${input.name.replace('_', '-')}-error`
        return `${input.id}-error`
    }

    function showError(input) {
        const message = errorMessage(input)
        const error = document.getElementById(errorId(input))
        const group = input.type === 'radio' ? input.form.querySelectorAll(`input[name="${input.name}"]`) : [input]
        group.forEach(i => {
            if (message) i.setAttribute('aria-invalid', 'true')
            else i.removeAttribute('aria-invalid')
        })
        if (error) error.textContent = message
        return !message
    }

    // checks every enabled field of the form, shows errors and focuses the first invalid one
    function validate(form) {
        let firstInvalid = null
        const checkedGroups = new Set()
        Array.from(form.elements).forEach(input => {
            if (!input.willValidate) return
            if (input.type === 'radio') {
                if (checkedGroups.has(input.name)) return
                checkedGroups.add(input.name)
            }
            if (!showError(input) && !firstInvalid) firstInvalid = input
        })
        if (firstInvalid) firstInvalid.focus()
        return !firstInvalid
    }

    // after the first error a field is re-validated as you type
    function validateOnInput(form) {
        form.addEventListener('input', e => {
            if (e.target.getAttribute('aria-invalid')) showError(e.target)
        })
        form.addEventListener('change', e => {
            if (e.target.getAttribute('aria-invalid')) showError(e.target)
        })
    }

    /* --- step 1: cart --- */

    function renderCart() {
        const cart = loadCart()
        const ids = Object.keys(cart)
        field('cart-full').hidden = ids.length === 0
        field('cart-empty').hidden = ids.length > 0
        const list = field('items')
        list.replaceChildren(...ids.map(id => {
            const { title, qty } = cart[id]
            const input = el('input', {
                type: 'number', min: 1, value: qty, inputmode: 'numeric',
                'aria-label': `Liczba egzemplarzy: ${title}`,
            })
            const setQuantity = value => {
                const c = loadCart()
                if (!c[id]) return
                c[id].qty = Math.max(1, value || 1)
                input.value = c[id].qty
                saveCart(c)
            }
            input.addEventListener('change', () => setQuantity(parseInt(input.value, 10)))
            const minus = el('button', { type: 'button', class: 'quantity-button', 'aria-label': `Mniej: ${title}`, text: '−' })
            const plus = el('button', { type: 'button', class: 'quantity-button', 'aria-label': `Więcej: ${title}`, text: '+' })
            minus.addEventListener('click', () => setQuantity((parseInt(input.value, 10) || 1) - 1))
            plus.addEventListener('click', () => setQuantity((parseInt(input.value, 10) || 1) + 1))
            const remove = el('button', { type: 'button', class: 'order-remove', text: 'Usuń' })
            remove.setAttribute('aria-label', `Usuń z koszyka: ${title}`)
            remove.addEventListener('click', () => {
                const c = loadCart()
                delete c[id]
                saveCart(c)
                announce(`Usunięto z koszyka: ${title}`)
                renderCart()
                // focus must not stay on the removed button
                const next = list.querySelector('.order-remove') || $('[data-step="cart"]')
                next.focus()
            })
            // TODO: API – per-title and total limits (F-12, F-13) from /catalog/
            return el('li', { class: 'order-item' },
                el('span', { class: 'order-item-title', text: title }),
                el('span', { class: 'quantity' }, minus, input, plus),
                remove)
        }))
    }

    function announce(text) {
        const announcer = document.getElementById('order-announcer')
        announcer.textContent = ''
        setTimeout(() => { announcer.textContent = text }, 50)
    }
    root.append(el('div', { id: 'order-announcer', class: 'cart-announcer', 'aria-live': 'polite' }))

    /* --- step 2: shipping --- */

    field('shipping-methods').append(...SHIPPING_METHODS.map(m => el('label', { class: 'order-card' },
        el('input', { type: 'radio', name: 'shipping_method', value: m.code, required: true }),
        el('span', { class: 'order-card-name', text: m.name }),
        el('span', { class: 'order-card-price', text: formatPln(m.price) }))))

    const pointFields = $('[data-fields="point"]')
    const addressFields = $('[data-fields="address"]')

    function toggleShippingFields() {
        const m = shippingMethod()
        const toPoint = !!(m && m.toPoint)
        const toAddress = !!(m && !m.toPoint)
        pointFields.hidden = pointFields.disabled = !toPoint
        addressFields.hidden = addressFields.disabled = !toAddress
        if (toPoint) {
            field('point-label').textContent = m.pointLabel
            field('point-hint').textContent = m.hint
        }
    }

    // restore saved data
    Array.from(shippingForm.elements).forEach(input => {
        if (!input.name) return
        if (input.type === 'radio') input.checked = data[input.name] === input.value
        else if (data[input.name] !== undefined) input.value = data[input.name]
    })
    toggleShippingFields()

    shippingForm.addEventListener('input', e => {
        const input = e.target
        if (!input.name) return
        if (input.type === 'radio') {
            if (input.checked) data[input.name] = input.value
        } else {
            data[input.name] = input.value
        }
        saveData()
        if (input.name === 'shipping_method') toggleShippingFields()
    })
    // postcode: 00950 → 00-950
    $('#field-postcode').addEventListener('blur', e => {
        const m = e.target.value.trim().match(/^(\d{2})(\d{3})$/)
        if (m) {
            e.target.value = `${m[1]}-${m[2]}`
            data.postcode = e.target.value
            saveData()
        }
    })
    $('#field-point').addEventListener('blur', e => {
        e.target.value = e.target.value.trim().toUpperCase()
        data.point = e.target.value
        saveData()
    })
    validateOnInput(shippingForm)
    shippingForm.addEventListener('submit', e => {
        e.preventDefault()
        if (validate(shippingForm)) {
            reachStep('payment')
            goTo('payment')
        }
    })

    function isShippingValid() {
        toggleShippingFields()
        return shippingForm.checkValidity()
    }

    function describeShipping() {
        const m = shippingMethod()
        if (!m) return ''
        const where = m.toPoint ? `punkt ${data.point}` : `${data.street}, ${data.postcode} ${data.city}`
        return `${m.name}, ${where} · odbiorca: ${data.name}`
    }

    /* --- step 3: payment --- */

    const customDonationField = field('donation-custom')
    const customDonationInput = $('#field-donation')

    field('donations').append(
        ...SUGGESTED_DONATIONS.map(amount => el('label', { class: 'order-donation' },
            el('input', { type: 'radio', name: 'donation', value: String(amount) }),
            el('span', { text: amount === 0 ? 'Bez datku' : formatPlnShort(amount) }))),
        el('label', { class: 'order-donation' },
            el('input', { type: 'radio', name: 'donation', value: 'custom' }),
            el('span', { text: 'Inna kwota' })))

    field('payment-methods').append(...PAYMENT_METHODS.map(m => el('label', { class: 'order-card' },
        el('input', { type: 'radio', name: 'payment_method', value: m.code, required: true }),
        el('span', { class: 'order-card-name', text: m.name }))))

    field('shipping-time').textContent = SHIPPING_TIME

    // restore the choice
    if (data.donation === undefined) data.donation = String(SUGGESTED_DONATIONS[0])
    paymentForm.querySelectorAll('input[name="donation"]').forEach(r => { r.checked = r.value === data.donation })
    if (data.donation_custom !== undefined) customDonationInput.value = data.donation_custom
    paymentForm.querySelectorAll('input[name="payment_method"]').forEach(r => { r.checked = r.value === data.payment_method })

    function donationAmount() {
        if (data.donation !== 'custom') return parseInt(data.donation, 10) || 0
        const zloty = parseFloat(String(customDonationInput.value).replace(',', '.'))
        return zloty > 0 ? Math.round(zloty * 100) : 0
    }

    function amounts() {
        const m = shippingMethod()
        const shipping = m ? m.price : 0
        const p = paymentMethod()
        const fee = p ? paymentFee(shipping, p) : null
        const donation = donationAmount()
        const total = shipping + (fee || 0) + donation
        return { shipping, fee, donation, total }
    }

    function renderPayment() {
        const cart = loadCart()
        field('summary-items').replaceChildren(...Object.values(cart).map(({ title, qty }) => el('tr', {},
            el('th', { scope: 'row', text: title }),
            el('td', { text: `${qty} egz.` }))))
        field('summary-shipping').textContent = describeShipping()
        recalculate()
    }

    function recalculate() {
        customDonationField.hidden = data.donation !== 'custom'
        customDonationInput.disabled = data.donation !== 'custom'
        const a = amounts()
        field('amount-shipping').textContent = formatPln(a.shipping)
        field('amount-fee').textContent = a.fee === null ? 'zależy od metody płatności' : formatPln(a.fee)
        field('amount-donation').textContent = formatPln(a.donation)
        field('amount-total').textContent = formatPln(a.total)
        field('pay-button').textContent = a.fee === null ? 'Zapłać' : `Zapłać ${formatPln(a.total)}`

        // F-24: the donation is limited by the maximum transaction amount
        const maxDonation = Math.max(0, MAX_TRANSACTION - a.shipping - (a.fee || 0))
        customDonationInput.setCustomValidity(a.donation > maxDonation
            ? `Przy tej wysyłce datek może wynosić najwyżej ${formatPln(maxDonation)}. Większą wpłatę możesz przekazać osobno na stronie wsparcia.`
            : '')
    }

    paymentForm.addEventListener('input', e => {
        const input = e.target
        if (['donation', 'donation_custom', 'payment_method'].includes(input.name)) data[input.name] = input.value
        saveData()
        recalculate()
        if (input.name === 'donation' && input.value === 'custom') customDonationInput.focus()
    })
    // after recalculate() – the donation limit (setCustomValidity) must already be up to date
    validateOnInput(paymentForm)
    paymentForm.addEventListener('submit', e => {
        e.preventDefault()
        recalculate()
        if (validate(paymentForm)) goToGateway()
    })

    function goToGateway() {
        // TODO: API – POST /orders/ (with expected_total = amounts().total), then redirect
        // to Przelewy24; the confirmation is shown after returning from the gateway (F-26, F-27).
        const cart = loadCart()
        const a = amounts()
        sessionStorage.setItem(DONE_KEY, JSON.stringify({
            number: 'TR-2026-00001', // TODO: API – the number from the response
            email: data.email,
            items: Object.values(cart),
            shipping: describeShipping(),
            total: a.total,
        }))
        saveCart({})
        sessionStorage.removeItem(LAST_STEP_KEY)
        sessionStorage.removeItem(DATA_KEY)
        data = {}
        // replace: "back" from the confirmation does not return to the filled-in form
        window.location.replace('#done')
    }

    /* --- step 4: done --- */

    function renderDone() {
        const done = loadJson(DONE_KEY)
        field('done-number').textContent = done.number
        field('done-email').textContent = done.email
        field('done-time').textContent = SHIPPING_TIME
        field('done-items').replaceChildren(...(done.items || []).map(({ title, qty }) => el('tr', {},
            el('th', { scope: 'row', text: title }),
            el('td', { text: `${qty} ${pluralizeCopies(qty)}` }))))
        field('done-total').textContent = formatPln(done.total || 0)
        field('done-shipping').textContent = `Dostawa: ${done.shipping}`
    }

    /* --- navigation between steps --- */

    const cartEmpty = () => Object.keys(loadCart()).length === 0

    // the step that may be shown instead of the requested one
    function allowedStep(step) {
        if (step === 'done') return sessionStorage.getItem(DONE_KEY) ? 'done' : 'cart'
        if (cartEmpty()) {
            setLastStep('cart')
            return 'cart'
        }
        const last = getLastStep()
        if (STEPS.indexOf(step) > STEPS.indexOf(last)) step = last
        // shipping data lives in sessionStorage, so it can be gone (e.g. in a new tab)
        if (step === 'payment' && !isShippingValid()) {
            setLastStep('shipping')
            return 'shipping'
        }
        return step
    }

    function goTo(step) {
        window.location.hash = step
    }

    function currentStep() {
        return window.location.hash.slice(1)
    }

    // "Next" – from the button and from the next step in the step bar
    function goNext() {
        const step = currentStep()
        if (step === 'cart') {
            // the cart may have been emptied in another tab
            if (cartEmpty()) {
                renderCart()
                return
            }
            reachStep('shipping')
            goTo('shipping')
        } else if (step === 'shipping') {
            shippingForm.requestSubmit() // validates, then goes to payment
        }
    }

    // previous steps and the next one are links, the rest is plain text
    function renderStepBar(index) {
        root.querySelectorAll('.order-steps li').forEach((li, i) => {
            const step = li.dataset.navStep
            li.classList.toggle('is-done', i < index)
            if (i === index) li.setAttribute('aria-current', 'step')
            else li.removeAttribute('aria-current')
            if (i < index || i === index + 1) {
                const link = el('a', { href: `#${step}`, text: STEP_LABELS[step] })
                if (i === index + 1) {
                    link.addEventListener('click', e => {
                        e.preventDefault()
                        goNext()
                    })
                }
                li.replaceChildren(link)
            } else {
                li.replaceChildren(STEP_LABELS[step])
            }
        })
    }

    let firstRender = true

    function showStep() {
        let step = currentStep()
        if (!STEPS.includes(step)) step = 'cart'
        // after placing an order, any other step starts over
        if (step !== 'done') sessionStorage.removeItem(DONE_KEY)
        const allowed = allowedStep(step)
        if (allowed !== step || window.location.hash !== `#${step}`) {
            window.history.replaceState(window.history.state, '', `#${allowed}`)
            step = allowed
        }

        if (step === 'cart') renderCart()
        if (step === 'payment') renderPayment()
        if (step === 'done') renderDone()

        root.querySelectorAll('[data-step]').forEach(s => { s.hidden = s.dataset.step !== step })
        const index = NAV_STEPS.indexOf(step)
        $('.order-steps').hidden = index === -1
        field('step-mobile').hidden = index === -1
        if (index !== -1) {
            renderStepBar(index)
            field('step-mobile').textContent = `Krok ${index + 1} z ${NAV_STEPS.length} · ${STEP_LABELS[step]}`
        }

        // on page load focus stays at the top; on a step change it moves to the step
        // (its heading if it has one – only "done" does)
        if (!firstRender) {
            const target = document.getElementById(`step-${step}-heading`) || $(`[data-step="${step}"]`)
            root.scrollIntoView({ block: 'start' })
            target.focus({ preventScroll: true })
        }
        firstRender = false
    }

    root.querySelector('[data-next="shipping"]').addEventListener('click', e => {
        e.preventDefault()
        goNext()
    })

    window.addEventListener('hashchange', showStep)
    // cart changed in another tab
    window.addEventListener('storage', e => {
        if (e.key !== CART_STORAGE_KEY) return
        const step = currentStep()
        if (step === 'cart') renderCart()
        // emptied cart: showStep() sends back to the cart
        else if (step !== 'done' && cartEmpty()) showStep()
        else if (step === 'payment') renderPayment()
    })
    showStep()
}
