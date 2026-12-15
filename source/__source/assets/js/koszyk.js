/*
 * Koszyk na fizyczne egzemplarze broszur (etap wstępny – bez API).
 *
 * Zawartość trzymana w localStorage.koszyk jako { [id]: { tytul, ilosc } },
 * gdzie id to identyfikator z markdownu (:::broszura id=…), wspólny z API.
 */

const KLUCZ = 'koszyk'

function wczytaj() {
    try {
        return JSON.parse(localStorage.getItem(KLUCZ)) || {}
    } catch (e) {
        return {}
    }
}

function zapisz(koszyk) {
    localStorage.setItem(KLUCZ, JSON.stringify(koszyk))
    odswiezIkone()
}

function dodaj(id, tytul, ilosc) {
    const koszyk = wczytaj()
    const poprzednio = koszyk[id] ? koszyk[id].ilosc : 0
    koszyk[id] = { tytul, ilosc: poprzednio + ilosc }
    zapisz(koszyk)
}

function liczbaPozycji(koszyk) {
    return Object.keys(koszyk).length
}

function odmianaPozycji(n) {
    if (n === 1) return 'pozycja'
    const r10 = n % 10, r100 = n % 100
    return (r10 >= 2 && r10 <= 4 && (r100 < 12 || r100 > 14)) ? 'pozycje' : 'pozycji'
}

function odmiana(n) {
    if (n === 1) return 'egzemplarz'
    const r10 = n % 10, r100 = n % 100
    return (r10 >= 2 && r10 <= 4 && (r100 < 12 || r100 > 14)) ? 'egzemplarze' : 'egzemplarzy'
}

function odswiezIkone() {
    const ikona = document.querySelector('.koszyk-ikona')
    if (!ikona) return
    const n = liczbaPozycji(wczytaj())
    ikona.hidden = n === 0
    ikona.querySelector('.koszyk-licznik').textContent = n > 99 ? '99+' : n
    ikona.setAttribute('aria-label', `Koszyk: ${n} ${odmianaPozycji(n)}`)
}

function oglos(tekst) {
    const el = document.getElementById('koszyk-komunikat')
    if (!el) return
    el.textContent = ''
    setTimeout(() => { el.textContent = tekst }, 50)
}

function animujIkone() {
    const ikona = document.querySelector('.koszyk-ikona')
    if (!ikona) return
    ikona.classList.remove('koszyk-ikona--dodano')
    void ikona.offsetWidth // restart animacji
    ikona.classList.add('koszyk-ikona--dodano')
}

/*
 * Miejsce na podpięcie API: docelowo pobierze { [id]: stan } i dla każdego
 * .broszura-przyciski[data-id] zaktualizuje data-stan oraz atrybut hidden
 * przycisków [data-akcja=zamow] / [data-akcja=powiadom].
 * Na razie stan pochodzi z markdownu.
 */
function pobierzStany() {
    // TODO: API
}

/* --- okno „Ile egzemplarzy?” --- */

const oknoIlosc = document.getElementById('okno-ilosc')
let biezacaBroszura = null

function otworzOknoIlosci(broszura) {
    biezacaBroszura = broszura
    const input = oknoIlosc.querySelector('input[name="ilosc"]')
    const stan = broszura.dataset.stan
    input.value = 1
    if (stan && parseInt(stan, 10) > 0) input.max = stan
    else input.removeAttribute('max')
    oknoIlosc.querySelector('[data-pole="tytul"]').textContent = broszura.dataset.tytul
    oknoIlosc.returnValue = ''
    oknoIlosc.showModal()
    input.select()
}

if (oknoIlosc) {
    const input = oknoIlosc.querySelector('input[name="ilosc"]')

    oknoIlosc.querySelectorAll('[data-krok]').forEach(btn => btn.addEventListener('click', () => {
        const max = input.max ? parseInt(input.max, 10) : Infinity
        const wartosc = (parseInt(input.value, 10) || 1) + parseInt(btn.dataset.krok, 10)
        input.value = Math.min(max, Math.max(1, wartosc))
    }))

    oknoIlosc.addEventListener('close', () => {
        if (oknoIlosc.returnValue !== 'dodaj' || !biezacaBroszura) return
        const ilosc = parseInt(input.value, 10)
        if (!(ilosc > 0)) return
        const { id, tytul } = biezacaBroszura.dataset
        dodaj(id, tytul, ilosc)
        animujIkone()
        oglos(`Dodano do koszyka: ${tytul}, ${ilosc} ${odmiana(ilosc)}`)
        biezacaBroszura = null
    })
}

/* --- okno „Powiadom, gdy będzie dostępne” (zaślepka) --- */

const oknoPowiadom = document.getElementById('okno-powiadom')

function otworzOknoPowiadomienia(broszura) {
    const formularz = oknoPowiadom.querySelector('[data-pole="formularz"]')
    const podziekowanie = oknoPowiadom.querySelector('[data-pole="podziekowanie"]')
    oknoPowiadom.querySelector('[data-pole="tytul"]').textContent = broszura.dataset.tytul
    oknoPowiadom.dataset.id = broszura.dataset.id
    formularz.hidden = false
    podziekowanie.hidden = true
    oknoPowiadom.querySelector('form').reset()
    oknoPowiadom.showModal()
}

if (oknoPowiadom) {
    oknoPowiadom.querySelector('form').addEventListener('submit', e => {
        e.preventDefault()
        // TODO: API – wysłać { id: oknoPowiadom.dataset.id, email } do backendu
        oknoPowiadom.querySelector('[data-pole="formularz"]').hidden = true
        const podziekowanie = oknoPowiadom.querySelector('[data-pole="podziekowanie"]')
        podziekowanie.hidden = false
        podziekowanie.querySelector('button').focus()
    })
}

/* --- wspólne --- */

document.querySelectorAll('.okno-male').forEach(dialog => {
    dialog.addEventListener('click', e => { if (e.target === dialog) dialog.close() })
})

document.addEventListener('click', e => {
    const btn = e.target.closest('[data-akcja]')
    if (!btn) return
    const akcja = btn.dataset.akcja
    if (akcja === 'zamknij') {
        btn.closest('dialog').close()
        return
    }
    const broszura = btn.closest('[data-id]')
    if (!broszura || !broszura.dataset.id) return
    if (akcja === 'zamow' && oknoIlosc) otworzOknoIlosci(broszura)
    if (akcja === 'powiadom' && oknoPowiadom) otworzOknoPowiadomienia(broszura)
})

window.addEventListener('storage', e => { if (e.key === KLUCZ) odswiezIkone() })

odswiezIkone()
pobierzStany()
