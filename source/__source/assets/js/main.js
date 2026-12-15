import smoothscroll from 'smoothscroll-polyfill';
import 'smoothscroll-anchor-polyfill';
import './koszyk';

smoothscroll.polyfill();

if (localStorage.theme === 'dark') {
    document.querySelectorAll('.theme_dark').forEach(el => el.checked = true)
} else if (localStorage.theme === 'light') {
    document.querySelectorAll('.theme_light').forEach(el => el.checked = true)
} else {
    document.querySelectorAll('.theme_auto').forEach(el => el.checked = true)
}

var toc = document.getElementById('toc')
if (toc && window.matchMedia('(min-width: 1024px)').matches) {
    toc.open = true
}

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
if (!('command' in HTMLButtonElement.prototype)) {
    document.addEventListener('click', e => {
        const btn = e.target.closest('button[commandfor]')
        const dialog = btn && document.getElementById(btn.getAttribute('commandfor'))
        if (!dialog) return
        if (btn.getAttribute('command') === 'show-modal') dialog.showModal()
        else dialog.close()
    })
}

const hashTarget = location.hash && document.getElementById(decodeURIComponent(location.hash.slice(1)))
const hashDialog = hashTarget && hashTarget.closest('.broszura-okno')
if (hashDialog) hashDialog.showModal()
