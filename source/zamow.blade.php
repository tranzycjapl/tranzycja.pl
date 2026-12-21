@extends('__source.layouts.master', ['force_title' => 'Zamówienie'])

{{--
    Ordering printed copies: cart → shipping → payment → done.
    One page, the step lives in the hash (#cart, #shipping, #payment, #done), logic in assets/js/order.js.
    No API yet: shipping methods, prices and fees are sample data (constants in order.js).
--}}

@section('body')
<main id="order" class="order container mx-auto px-6 py-4">
    <h1 class="text-indigo-600 dark:text-purple-300">Zamówienie</h1>

    <ol class="order-steps" aria-label="Etapy zamówienia">
        {{-- contents (link or text) are rendered by order.js --}}
        <li data-nav-step="cart">Koszyk</li>
        <li data-nav-step="shipping">Dostawa</li>
        <li data-nav-step="payment">Płatność</li>
    </ol>
    <p class="order-steps-mobile" data-field="step-mobile"></p>

    <noscript>
        <p class="order-notice">Do złożenia zamówienia potrzebna jest włączona obsługa JavaScriptu.</p>
    </noscript>

    {{-- 1. Cart --}}
    <section data-step="cart" aria-label="Koszyk" tabindex="-1" hidden>

        <div data-field="cart-full">
            <p>Publikacje są bezpłatne – płacisz tylko za wysyłkę i obsługę płatności.</p>
            <ul class="order-items" data-field="items"></ul>
            <div class="order-buttons order-buttons-nav">
                <a href="/strony/nasze-publikacje/" class="przycisk przycisk-drugorzedny">Dodaj inne publikacje</a>
                <a href="#shipping" class="przycisk" data-next="shipping">Dalej</a>
            </div>
        </div>

        <div data-field="cart-empty" hidden>
            <p>Twój koszyk jest pusty. Wybierz publikacje, które chcesz zamówić, na stronie z naszymi publikacjami.</p>
            <div class="order-buttons">
                <a href="/strony/nasze-publikacje/" class="przycisk">Wróć do naszych publikacji</a>
            </div>
        </div>
    </section>

    {{-- 2. Shipping --}}
    <section data-step="shipping" aria-label="Dostawa" tabindex="-1" hidden>

        <form id="shipping-form" novalidate>
            <fieldset class="order-group">
                <legend>Odbiorca</legend>
                <div class="order-field">
                    <label for="field-name">Imię i nazwisko lub nazwa</label>
                    <input type="text" id="field-name" name="name" required autocomplete="name" maxlength="100" aria-describedby="field-name-error">
                    <p class="order-error" id="field-name-error"></p>
                </div>
                <div class="order-field">
                    <label for="field-email">Adres e-mail</label>
                    <input type="email" id="field-email" name="email" required autocomplete="email" aria-describedby="field-email-hint field-email-error">
                    <p class="order-hint" id="field-email-hint">Wyślemy na niego potwierdzenie zamówienia i numer przesyłki.</p>
                    <p class="order-error" id="field-email-error"></p>
                </div>
                <div class="order-field">
                    <label for="field-phone">Telefon</label>
                    <input type="tel" id="field-phone" name="phone" required autocomplete="tel" inputmode="tel" pattern="\+?[0-9 \(\)\-]{9,20}" data-pattern-error="Podaj numer telefonu, np. 600 100 200." aria-describedby="field-phone-hint field-phone-error">
                    <p class="order-hint" id="field-phone-hint">Przewoźnik wyśle na niego informację o dostawie.</p>
                    <p class="order-error" id="field-phone-error"></p>
                </div>
            </fieldset>

            <fieldset class="order-group" aria-describedby="field-shipping-method-error">
                <legend>Sposób dostawy</legend>
                {{-- shipping method cards (with prices) are inserted by order.js --}}
                <div class="order-cards" data-field="shipping-methods"></div>
                <p class="order-error" id="field-shipping-method-error"></p>
            </fieldset>

            <fieldset class="order-group" data-fields="point" disabled hidden>
                <legend>Punkt odbioru</legend>
                <div class="order-field">
                    <label for="field-point" data-field="point-label">Kod punktu</label>
                    <input type="text" id="field-point" name="point" required autocomplete="off" autocapitalize="characters" maxlength="20" pattern="[A-Za-z0-9\-]{3,20}" data-pattern-error="Kod punktu składa się z liter i cyfr, np. WAW01M." aria-describedby="field-point-hint field-point-error">
                    <p class="order-hint" id="field-point-hint" data-field="point-hint"></p>
                    <p class="order-error" id="field-point-error"></p>
                </div>
            </fieldset>

            <fieldset class="order-group" data-fields="address" disabled hidden>
                <legend>Adres dostawy</legend>
                <div class="order-field">
                    <label for="field-street">Ulica i numer</label>
                    <input type="text" id="field-street" name="street" required autocomplete="street-address" maxlength="100" aria-describedby="field-street-error">
                    <p class="order-error" id="field-street-error"></p>
                </div>
                <div class="order-fields-row">
                    <div class="order-field order-field-postcode">
                        <label for="field-postcode">Kod pocztowy</label>
                        <input type="text" id="field-postcode" name="postcode" required autocomplete="postal-code" inputmode="numeric" maxlength="6" pattern="[0-9]{2}-[0-9]{3}" data-pattern-error="Podaj kod w formacie 00-000." aria-describedby="field-postcode-error">
                        <p class="order-error" id="field-postcode-error"></p>
                    </div>
                    <div class="order-field">
                        <label for="field-city">Miejscowość</label>
                        <input type="text" id="field-city" name="city" required autocomplete="address-level2" maxlength="60" aria-describedby="field-city-error">
                        <p class="order-error" id="field-city-error"></p>
                    </div>
                </div>
            </fieldset>

            <div class="order-buttons order-buttons-nav">
                <a href="#cart" class="przycisk przycisk-drugorzedny">Wstecz</a>
                <button type="submit" class="przycisk">Dalej</button>
            </div>
        </form>
    </section>

    {{-- 3. Payment --}}
    <section data-step="payment" aria-label="Płatność" tabindex="-1" hidden>

        <form id="payment-form" novalidate>
            <div class="order-group">
                <h3>Twoje zamówienie</h3>
                <table class="order-table">
                    <tbody data-field="summary-items"></tbody>
                </table>
                <p class="order-shipping-summary">
                    <span data-field="summary-shipping"></span>
                    <a href="#shipping">Zmień dane dostawy</a>
                </p>
            </div>

            <fieldset class="order-group">
                <legend>Chcesz wesprzeć tranzycja.pl?</legend>
                <p class="order-hint">Nasze publikacje są bezpłatne dzięki osobom, które nas wspierają. Możesz dodać do płatności dowolny datek – albo nie dodawać nic.</p>
                <div class="order-donations" data-field="donations">
                    {{-- suggested amounts are inserted by order.js; TODO: API – amounts from the admin panel --}}
                </div>
                <div class="order-field order-field-donation" data-field="donation-custom" hidden>
                    <label for="field-donation">Kwota datku (zł)</label>
                    <input type="number" id="field-donation" name="donation_custom" min="0" step="0.01" inputmode="decimal" aria-describedby="field-donation-error">
                    <p class="order-error" id="field-donation-error"></p>
                </div>
            </fieldset>

            <fieldset class="order-group" aria-describedby="field-payment-method-error">
                <legend>Metoda płatności</legend>
                <div class="order-cards" data-field="payment-methods"></div>
                <p class="order-error" id="field-payment-method-error"></p>
            </fieldset>

            <div class="order-group">
                <table class="order-table">
                    <tbody>
                        <tr><th scope="row">Publikacje</th><td>0,00 zł</td></tr>
                        <tr><th scope="row">Wysyłka</th><td data-field="amount-shipping"></td></tr>
                        <tr><th scope="row">Opłata za obsługę płatności</th><td data-field="amount-fee"></td></tr>
                        <tr><th scope="row">Datek</th><td data-field="amount-donation"></td></tr>
                    </tbody>
                    <tfoot>
                        <tr><th scope="row">Razem do zapłaty</th><td data-field="amount-total"></td></tr>
                    </tfoot>
                </table>
                <p class="order-hint">Opłata za obsługę płatności to prowizja operatora płatności od wysyłki – prowizję od datku pokrywamy my. <span data-field="shipping-time"></span></p>
            </div>

            <div class="order-group">
                <div class="order-consent">
                    <input type="checkbox" id="field-terms" name="terms" required aria-describedby="field-terms-error">
                    {{-- TODO: link to the order terms once they exist (N-15) --}}
                    <label for="field-terms">Akceptuję <a href="#" target="_blank">regulamin zamówień</a>.</label>
                </div>
                <p class="order-error" id="field-terms-error"></p>
                <div class="order-consent">
                    <input type="checkbox" id="field-privacy" name="privacy" required aria-describedby="field-privacy-error">
                    <label for="field-privacy">Potwierdzam zapoznanie się z <a href="/media/rodo.pdf" target="_blank">informacją o przetwarzaniu danych osobowych</a>.</label>
                </div>
                <p class="order-error" id="field-privacy-error"></p>
            </div>

            <div class="order-buttons order-buttons-nav">
                <a href="#shipping" class="przycisk przycisk-drugorzedny">Wstecz</a>
                <button type="submit" class="przycisk" data-field="pay-button">Zapłać</button>
            </div>
        </form>
    </section>

    {{-- 4. Done --}}
    {{-- TODO: API – after returning from the gateway also the "Checking payment"
         and "Payment failed – retry" states (F-27) --}}
    <section data-step="done" aria-labelledby="step-done-heading" hidden>
        <h2 id="step-done-heading" tabindex="-1">Dziękujemy! Zamówienie przyjęte</h2>
        <p>Numer zamówienia: <strong data-field="done-number"></strong></p>
        <p>Potwierdzenie z rachunkiem wyślemy w ciągu kilku minut na adres <strong data-field="done-email"></strong>. Jeśli go nie widzisz, sprawdź folder ze spamem. <span data-field="done-time"></span></p>
        <table class="order-table">
            <tbody data-field="done-items"></tbody>
            <tfoot>
                <tr><th scope="row">Zapłacono</th><td data-field="done-total"></td></tr>
            </tfoot>
        </table>
        <p data-field="done-shipping"></p>
        <div class="order-buttons">
            <a href="/strony/nasze-publikacje/" class="przycisk">Wróć do naszych publikacji</a>
            <a href="/" class="przycisk przycisk-drugorzedny">Strona główna</a>
        </div>
    </section>
</main>
@endsection
