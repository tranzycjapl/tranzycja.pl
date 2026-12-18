/*
 * Broszury: okno z opisem (<dialog class="broszura-okno">) i wybór wariantu na kaflu.
 * Markup generuje app/markdown/Booklet.php (:::broszura).
 */

/* --- okno z opisem --- */

// klik w tło zamyka okno
document.querySelectorAll('.broszura-okno').forEach(dialog => {
    dialog.addEventListener('click', e => { if (e.target === dialog) dialog.close() })
})

/* --- „wstecz” zamyka okna --- */

// Każde otwarte okno (.broszura-okno i małe okna z koszyk.js) dodaje wpis do historii,
// żeby „wstecz” (np. gest na telefonie) zamykało okno zamiast opuszczać stronę.
// Okna bywają zagnieżdżone („Powiadom” otwarte z okna z opisem), dlatego wpis
// pamięta głębokość, a „wstecz” zamyka tylko okna powyżej niej.
const otwarteOkna = []
const glebokoscHistorii = () => (window.history.state && window.history.state.okno) || 0

document.querySelectorAll('.broszura-okno, .okno-male').forEach(dialog => {
    new MutationObserver(() => {
        if (dialog.open && !otwarteOkna.includes(dialog)) {
            otwarteOkna.push(dialog)
            window.history.pushState({ okno: otwarteOkna.length }, '')
        }
    }).observe(dialog, { attributes: true, attributeFilter: ['open'] })
    // zamknięte inaczej niż „wstecz” (×, Esc, tło, przycisk) – zdejmij jego wpis z historii
    dialog.addEventListener('close', () => {
        const i = otwarteOkna.indexOf(dialog)
        if (i === -1) return
        otwarteOkna.splice(i)
        const nadmiar = glebokoscHistorii() - otwarteOkna.length
        if (nadmiar > 0) window.history.go(-nadmiar)
    })
})
window.addEventListener('popstate', () => {
    const glebokosc = glebokoscHistorii()
    while (otwarteOkna.length > glebokosc) otwarteOkna.pop().close()
})

// polyfill dla przeglądarek bez Invoker Commands (commandfor/command)
if (!('command' in HTMLButtonElement.prototype)) {
    document.addEventListener('click', e => {
        const btn = e.target.closest('button[commandfor]')
        const dialog = btn && document.getElementById(btn.getAttribute('commandfor'))
        if (!dialog) return
        if (btn.getAttribute('command') === 'show-modal') dialog.showModal()
        else dialog.close()
    })
}

/* --- wybór wariantu na kaflu --- */

// menu otwiera się tylko kliknięciem przycisku (nie na hover/focus);
// zamyka je wybór opcji, klik poza menu, Escape albo wyjście z niego Tabem.
// Pokazuje przyciski wybranego wariantu (opcje: radio + label).
document.querySelectorAll('.broszura-wybor').forEach(wybor => {
    const przycisk = wybor.querySelector('.broszura-wybor-przycisk')
    const ustaw = otwarte => {
        wybor.classList.toggle('otwarte', otwarte)
        przycisk.setAttribute('aria-expanded', otwarte)
    }
    przycisk.addEventListener('click', e => {
        const otwarte = !wybor.classList.contains('otwarte')
        ustaw(otwarte)
        // z klawiatury (detail === 0) fokus od razu na zaznaczoną opcję
        if (otwarte && e.detail === 0) wybor.querySelector('input:checked').focus()
    })
    document.addEventListener('click', e => { if (!wybor.contains(e.target)) ustaw(false) })
    wybor.addEventListener('keydown', e => {
        const zamknij = e.key === 'Escape' || (e.key === 'Enter' && e.target.matches('input'))
        if (zamknij && wybor.classList.contains('otwarte')) {
            e.preventDefault()
            e.stopPropagation() // nie zamykaj przy okazji otwartego okna
            ustaw(false)
            przycisk.focus()
        }
    })
    // wyjście z menu Tabem (nie focusout – kliknięcie w label przenosi fokus
    // na kontener strony i zamknęłoby menu, zanim radio zostanie zaznaczone)
    wybor.addEventListener('keydown', e => {
        if (e.key === 'Tab') {
            setTimeout(() => { if (!wybor.contains(document.activeElement)) ustaw(false) })
        }
    })
    const pokaz = () => {
        const zaznaczony = wybor.querySelector('input:checked')
        if (!zaznaczony) return
        wybor.querySelector('[data-pole="wariant"]').textContent = zaznaczony.labels[0].textContent
        wybor.closest('.broszura').querySelectorAll('.broszura-akcje [data-wariant]')
            .forEach(p => { p.hidden = p.dataset.wariant !== zaznaczony.value })
    }
    // kliknięcie opcji zamyka menu (po zaznaczeniu radia, stąd setTimeout);
    // strzałki na klawiaturze tylko przełączają
    wybor.querySelector('.broszura-wybor-menu').addEventListener('click', e => {
        if (e.target.closest('label')) {
            setTimeout(() => {
                ustaw(false)
                przycisk.focus()
            })
        }
    })
    wybor.addEventListener('change', pokaz)
    pokaz() // przeglądarka mogła przywrócić wybór po odświeżeniu
})

/* --- link z #kotwicą do treści okna otwiera to okno --- */

const hashTarget = location.hash && document.getElementById(decodeURIComponent(location.hash.slice(1)))
const hashDialog = hashTarget && hashTarget.closest('.broszura-okno')
if (hashDialog) hashDialog.showModal()
