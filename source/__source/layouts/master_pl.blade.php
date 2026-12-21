<!DOCTYPE html>
<html lang="pl" style="background-color: #A0AEC0">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
        <meta http-equiv="x-ua-compatible" content="ie=edge">
        <meta name="description" content="{{ $page->description ?? $page->opisWitryny->pl }}">
        <meta name="format-detection" content="telephone=no">

        <meta property="og:site_name" content="{{ $page->nazwaWitryny }}">
        <meta property="og:title" content="{{ $page->title() ?  $page->title() . ' | ' : '' }}{{ $page->nazwaWitryny }}">
        <meta property="og:description" content="{{ $page->description ?? $page->opisWitryny->pl }}">
        <meta property="og:url" content="{{ $page->baseUrl }}{{ $page->getPath() == '/home' ? '' : $page->getPath() }}">
        <meta property="og:image" content="{{ $page->baseUrl }}{{ $page->socialmedia ?: '/assets/img/social-share.png' }}">
        <meta property="og:type" content="website">

        <meta name="twitter:image:alt" content="{{ $page->socialmedia ? $page->title() : $page->nazwaWitryny }}">
        <meta name="twitter:description" content="{{ $page->description ?? $page->opisWitryny->pl }}">
        <meta name="twitter:image" content="{{ $page->baseUrl }}{{ $page->socialmedia ?: '/assets/img/social-share.png' }}">
        <meta name="twitter:card" content="summary_large_image">

        <title>{{ $page->nazwaWitryny }}{{ ($force_title ?? false) ? (' | ' . $force_title) : ($page->title() ? ' | ' . $page->title() : ' – ' . $page->opisWitryny->pl) }}</title>

        <link rel="home" href="{{ $page->baseUrl ?: '/' }}">
        <link rel="icon" href="/favicon.ico?v=2">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @stack('meta')

        <link id="stylesheet_link" rel="stylesheet" href="{{ mix('css/main.css', 'assets/build') }}" data-mainsheeturl="{{ mix('css/main.css', 'assets/build') }}" data-manualmodesheeturl="{{ mix('css/manual_mode.css', 'assets/build') }}">
        
        {{-- css variables for algolia --}}
        <style>
            :root {
                --aa-detached-media-query: (max-width: 680px);
                --aa-detached-modal-media-query: (min-width: 681px);
            }
        </style>

        <script>
            if (localStorage.theme == 'dark' || localStorage.theme == 'light') {
                el = document.getElementById('stylesheet_link')
                el.href = el.dataset.manualmodesheeturl
            }
            if (localStorage.theme == 'dark') {
                document.documentElement.classList.add('dark')
            }
        </script>

        <!-- Matomo -->
        <script>
            var _paq = window._paq = window._paq || [];
            /* tracker methods like "setCustomDimension" should be called before "trackPageView" */
            _paq.push(['trackPageView']);
            _paq.push(['enableLinkTracking']);
            (function() {
                var u="https://matomo.tranzycja.pl/";
                _paq.push(['setTrackerUrl', u+'matomo.php']);
                _paq.push(['setSiteId', '1']);
                var d=document, g=d.createElement('script'), s=d.getElementsByTagName('script')[0];
                g.async=true; g.src=u+'matomo.js'; s.parentNode.insertBefore(g,s);
            })();
        </script>
        <!-- End Matomo Code -->
    </head>

    <body style="visibility:hidden" tabindex="0" class="flex flex-col justify-between min-h-screen bg-gray-200 dark:bg-gray-900 text-gray-800 dark:text-gray-400 leading-normal font-sans">
        <header class="bg-gray-100 dark:bg-gray-800 z-10" role="banner">
            @include('__source.partials.menu', [
                'items' => $page->mainNav->pl->items, 
                'isActive' => $page->mainNav->isActive, 
                'searchEnabled' => true,
                'homeUrl' => '/'
            ])    
        </header>

        <div class="w-full slide flex-auto {{ $container_class ?? '' }} pt-8">
            @yield('body')
        </div>

        {{-- cart: floating icon (shown by JS when the cart is not empty); not needed on the order page --}}
        @unless($page->getPath() === '/zamow')
        <a href="/zamow/" class="cart-icon" hidden aria-label="Koszyk">
            <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/></svg>
            <span class="cart-count" aria-hidden="true">0</span>
            <span class="cart-tip" aria-hidden="true"><span class="cart-tip-text">Kliknij, aby przejść do podsumowania</span></span>
        </a>
        @endunless
        <div class="cart-announcer" aria-live="polite" id="cart-announcer"></div>

        <dialog id="quantity-dialog" class="small-dialog" closedby="any" aria-labelledby="quantity-dialog-heading">
            <form method="dialog" class="small-dialog-content">
                <h2 id="quantity-dialog-heading">Ile egzemplarzy?</h2>
                <p class="small-dialog-title" data-field="title"></p>
                <div class="quantity">
                    <button type="button" class="quantity-button" data-delta="-1" aria-label="Mniej">−</button>
                    <input type="number" name="quantity" min="1" value="1" inputmode="numeric" aria-label="Liczba egzemplarzy">
                    <button type="button" class="quantity-button" data-delta="1" aria-label="Więcej">+</button>
                </div>
                <div class="small-dialog-buttons">
                    <button type="submit" class="przycisk" value="add">Dodaj do koszyka</button>
                    <button type="submit" class="przycisk przycisk-drugorzedny" value="cancel" formnovalidate>Anuluj</button>
                </div>
            </form>
        </dialog>

        <dialog id="notify-dialog" class="small-dialog" closedby="any" aria-labelledby="notify-dialog-heading">
            <form class="small-dialog-content">
                <h2 id="notify-dialog-heading">Powiadom, gdy będzie dostępne</h2>
                <div data-field="form">
                    <p class="small-dialog-title">Niestety, nakład tej publikacji został wyczerpany i nie jest ona obecnie dostępna w formie fizycznej. Możesz podać swój adres email, aby uzyskać od nas powiadomienie o jej wznowieniu.</p>
                    <label for="notify-email">Adres e-mail</label>
                    <input type="email" id="notify-email" name="email" required autocomplete="email">
                    <div class="small-dialog-buttons">
                        <button type="submit" class="przycisk">Powiadom mnie</button>
                        <button type="button" class="przycisk przycisk-drugorzedny" data-action="close">Anuluj</button>
                    </div>
                </div>
                <div data-field="thanks" hidden>
                    <p>Dziękujemy! Damy znać, gdy publikacja będzie dostępna.</p>
                    <div class="small-dialog-buttons">
                        <button type="button" class="przycisk" data-action="close">Zamknij</button>
                    </div>
                </div>
            </form>
        </dialog>

        <script src="{{ mix('js/main.js', 'assets/build') }}"></script>
        <script src="{{ mix('js/i18n/index.js', 'assets/build') }}"></script>
        <script src="{{ mix('js/search/index.js', 'assets/build') }}"></script>
        @stack('scripts')
        <footer class="bg-gray-100 dark:bg-gray-900 text-center text-sm mt-12 p-4" role="contentinfo">
            @include('_ogolne.stopka')
        </footer>
        <!--TAGS: {{ $page->tags }}-->
        <!--LANG: {{ $page->lang }}-->
    </body>
</html>
