/*
 * Cart for printed copies of our publications (early stage – no API yet).
 *
 * Contents live in localStorage.cart as { [id]: { title, qty } },
 * where id is the identifier from markdown (:::broszura id=…), shared with the API.
 */

export const CART_STORAGE_KEY = 'cart'

export function loadCart() {
    try {
        return JSON.parse(localStorage.getItem(CART_STORAGE_KEY)) || {}
    } catch (e) {
        return {}
    }
}

export function saveCart(cart) {
    localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(cart))
    refreshIcon()
}

function addToCart(id, title, qty) {
    const cart = loadCart()
    const previous = cart[id] ? cart[id].qty : 0
    cart[id] = { title, qty: previous + qty }
    saveCart(cart)
}

function countItems(cart) {
    return Object.keys(cart).length
}

// Polish plural forms: 1 pozycja, 2–4 pozycje (except 12–14), otherwise pozycji
function pluralizeItems(n) {
    if (n === 1) return 'pozycja'
    const r10 = n % 10, r100 = n % 100
    return (r10 >= 2 && r10 <= 4 && (r100 < 12 || r100 > 14)) ? 'pozycje' : 'pozycji'
}

export function pluralizeCopies(n) {
    if (n === 1) return 'egzemplarz'
    const r10 = n % 10, r100 = n % 100
    return (r10 >= 2 && r10 <= 4 && (r100 < 12 || r100 > 14)) ? 'egzemplarze' : 'egzemplarzy'
}

export function refreshIcon() {
    const icon = document.querySelector('.cart-icon')
    if (!icon) return
    const n = countItems(loadCart())
    icon.hidden = n === 0
    icon.querySelector('.cart-count').textContent = n > 99 ? '99+' : n
    icon.setAttribute('aria-label', `Koszyk: ${n} ${pluralizeItems(n)}`)
}

function announce(text) {
    const el = document.getElementById('cart-announcer')
    if (!el) return
    el.textContent = ''
    setTimeout(() => { el.textContent = text }, 50)
}

function animateIcon() {
    const icon = document.querySelector('.cart-icon')
    if (!icon) return
    icon.classList.remove('cart-icon--added')
    void icon.offsetWidth // restart the animation
    icon.classList.add('cart-icon--added')
}

/*
 * Hook for the API: will fetch { [id]: stock } and, for every
 * .booklet-buttons[data-id], update data-stock and the hidden attribute
 * of the [data-action=order] / [data-action=notify] buttons.
 * For now the stock comes from markdown.
 */
function fetchStock() {
    // TODO: API
}

/* --- "How many copies?" dialog --- */

const quantityDialog = document.getElementById('quantity-dialog')
let currentBooklet = null

function openQuantityDialog(booklet) {
    currentBooklet = booklet
    const input = quantityDialog.querySelector('input[name="quantity"]')
    const { stock } = booklet.dataset
    input.value = 1
    if (stock && parseInt(stock, 10) > 0) input.max = stock
    else input.removeAttribute('max')
    quantityDialog.querySelector('[data-field="title"]').textContent = booklet.dataset.title
    quantityDialog.returnValue = ''
    quantityDialog.showModal()
    input.select()
}

if (quantityDialog) {
    const input = quantityDialog.querySelector('input[name="quantity"]')

    quantityDialog.querySelectorAll('[data-delta]').forEach(btn => btn.addEventListener('click', () => {
        const max = input.max ? parseInt(input.max, 10) : Infinity
        const value = (parseInt(input.value, 10) || 1) + parseInt(btn.dataset.delta, 10)
        input.value = Math.min(max, Math.max(1, value))
    }))

    quantityDialog.addEventListener('close', () => {
        if (quantityDialog.returnValue !== 'add' || !currentBooklet) return
        const qty = parseInt(input.value, 10)
        if (!(qty > 0)) return
        const { id, title } = currentBooklet.dataset
        addToCart(id, title, qty)
        animateIcon()
        announce(`Dodano do koszyka: ${title}, ${qty} ${pluralizeCopies(qty)}`)
        currentBooklet = null
    })
}

/* --- "Notify me when available" dialog (stub) --- */

const notifyDialog = document.getElementById('notify-dialog')

function openNotifyDialog(booklet) {
    const form = notifyDialog.querySelector('[data-field="form"]')
    const thanks = notifyDialog.querySelector('[data-field="thanks"]')
    notifyDialog.dataset.id = booklet.dataset.id
    form.hidden = false
    thanks.hidden = true
    notifyDialog.querySelector('form').reset()
    notifyDialog.showModal()
}

if (notifyDialog) {
    notifyDialog.querySelector('form').addEventListener('submit', e => {
        e.preventDefault()
        // TODO: API – send { id: notifyDialog.dataset.id, email } to the backend
        notifyDialog.querySelector('[data-field="form"]').hidden = true
        const thanks = notifyDialog.querySelector('[data-field="thanks"]')
        thanks.hidden = false
        thanks.querySelector('button').focus()
    })
}

/* --- shared --- */

document.querySelectorAll('.small-dialog').forEach(dialog => {
    dialog.addEventListener('click', e => { if (e.target === dialog) dialog.close() })
})

document.addEventListener('click', e => {
    const btn = e.target.closest('[data-action]')
    if (!btn) return
    const { action } = btn.dataset
    if (action === 'close') {
        btn.closest('dialog').close()
        return
    }
    const booklet = btn.closest('[data-id]')
    if (!booklet || !booklet.dataset.id) return
    if (action === 'order' && quantityDialog) openQuantityDialog(booklet)
    if (action === 'notify' && notifyDialog) openNotifyDialog(booklet)
})

window.addEventListener('storage', e => { if (e.key === CART_STORAGE_KEY) refreshIcon() })

refreshIcon()
fetchStock()
