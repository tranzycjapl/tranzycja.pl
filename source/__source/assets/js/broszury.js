/*
 * Broszury: okno z opisem (<dialog class="broszura-okno">) i wybór wariantu na kaflu.
 * Markup generuje app/markdown/Booklet.php (:::broszura).
 */

/* --- okno z opisem --- */

// klik w tło zamyka okno; otwarte okno dodaje wpis do historii,
// żeby „wstecz” (np. gest na telefonie) zamykało okno zamiast opuszczać stronę
document.querySelectorAll('.broszura-okno').forEach(dialog => {
    dialog.addEventListener('click', e => { if (e.target === dialog) dialog.close() })
    new MutationObserver(() => {
        if (dialog.open && !(window.history.state && window.history.state.broszura)) {
            window.history.pushState({ broszura: true }, '')
        }
    }).observe(dialog, { attributes: true, attributeFilter: ['open'] })
    dialog.addEventListener('close', () => {
        if (window.history.state && window.history.state.broszura) window.history.back()
    })
})
window.addEventListener('popstate', () => {
    document.querySelectorAll('.broszura-okno[open]').forEach(dialog => dialog.close())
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

// pokazuje przyciski wybranego wariantu
// (menu jak wybór języka/motywu w nagłówku: radio + label)
document.querySelectorAll('.broszura-wybor').forEach(wybor => {
    const pokaz = () => {
        const zaznaczony = wybor.querySelector('input:checked')
        if (!zaznaczony) return
        wybor.querySelector('[data-pole="wariant"]').textContent = zaznaczony.labels[0].textContent
        wybor.closest('.broszura').querySelectorAll('.broszura-akcje [data-wariant]')
            .forEach(p => { p.hidden = p.dataset.wariant !== zaznaczony.value })
    }
    wybor.addEventListener('change', () => {
        pokaz()
        document.activeElement.blur() // zamyka menu otwarte przez :focus-within
    })
    pokaz() // przeglądarka mogła przywrócić wybór po odświeżeniu
})

/* --- link z #kotwicą do treści okna otwiera to okno --- */

const hashTarget = location.hash && document.getElementById(decodeURIComponent(location.hash.slice(1)))
const hashDialog = hashTarget && hashTarget.closest('.broszura-okno')
if (hashDialog) hashDialog.showModal()
