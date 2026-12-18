<?php

namespace App\Markdown;

use Illuminate\Support\Str;

/**
 * :::broszura id=… url=… [stan=N] – kafel z okładką, skrótem z linkiem „Więcej »” i przyciskami „Pobierz”, „Zamów”.
 *
 * Pierwszy obrazek w bloku staje się okładką na kaflu, cała reszta treści
 * (tytuł, opis) trafia do okna <dialog>, otwieranego okładką lub „Więcej”.
 * Pod tytułem w oknie także renderowane są przyciski „Pobierz” i „Zamów wersję fizyczną”.
 * Przy kilku wariantach na kaflu pojawia się <select> przełączający przyciski.
 *
 * Parametry (w tagu albo w linii wariantu):
 * - id    – stały identyfikator, używany przez koszyk i do powiązania z API;
 *           bez niego nie pojawia się przycisk zamówienia,
 * - url   – adres pliku do pobrania; bez niego nie ma przycisku „Pobierz”,
 * - stan  – stan magazynowy; 0 = przycisk zamówienia ukryty i zamiast niego
 *           „Powiadom, gdy będzie dostępne”; brak = dostępne,
 * - nazwa – tylko w wariancie, np. nazwa="wersja polska".
 *
 * Publikacja w kilku wariantach – zamiast id/url w tagu, w treści bloku
 * (każdy wariant w osobnej linii, linie zostaną usunięte z treści okna):
 *
 *     wariant: id=… url=… nazwa="wersja polska"
 *     wariant: id=… url=… nazwa="wersja angielska" stan=0
 *
 * Krótki opis na kafel (1–2 zdania) – w osobnym akapicie, zostanie usunięty
 * z treści okna (pełny opis zostaje w oknie):
 *
 *     skrót: Przewodnik po transpłciowości dla osób nastoletnich.
 */
class Booklet extends Alert
{
    function renderDefault(array &$tokens, int $idx, object $options, ?object $env, $slf): string
    {
        if ($tokens[$idx]->nesting === -1) {
            return "</div></dialog></div>\n";
        }

        $main = $this->params($tokens[$idx]->info);
        $variants = [];

        $title = $src = $alt = $short = '';
        $headingClose = null;
        $close = 'container_' . $this->name . '_close';

        for ($i = $idx + 1; $i < count($tokens) && $tokens[$i]->type !== $close; $i++) {
            $t = $tokens[$i];
            if (!$title && $t->type === 'heading_open') {
                $title = $tokens[$i + 1]->content;
                $headingClose = $tokens[$i + 2];
            }
            if ($t->type !== 'inline') {
                continue;
            }
            // akapit „skrót: …” – krótki opis na kafel, usuwamy z treści okna
            if (!$short && preg_match('/^skrót:\s*(.+)$/su', trim($t->content), $m)) {
                $short = trim($m[1]);
                $t->children = [];
                $tokens[$i - 1]->hidden = $tokens[$i + 1]->hidden = true;
                continue;
            }
            // linie „wariant: …” – zbieramy i usuwamy z treści
            $lines = preg_split('/\R/u', trim($t->content));
            if (preg_match('/^wariant:/u', $lines[0])) {
                foreach ($lines as $line) {
                    if (preg_match('/^wariant:(.*)$/u', $line, $m)) {
                        $variants[] = $this->params($m[1]);
                    }
                }
                $t->children = [];
                $tokens[$i - 1]->hidden = $tokens[$i + 1]->hidden = true;
                continue;
            }
            if (!$src) {
                foreach ($t->children as $child) {
                    if ($child->type === 'image') {
                        $src = $child->attrGet('src');
                        $alt = $child->content;
                        // okładka trafia na kafel, więc usuwamy ją z treści okna
                        $t->children = [];
                        $tokens[$i - 1]->hidden = $tokens[$i + 1]->hidden = true;
                        break;
                    }
                }
            }
        }

        $id = 'okno-' . Str::slug($title);
        $e  = fn($s) => htmlspecialchars($s, ENT_QUOTES);

        // przyciski na kaflu: (Pobierz, Zamów) dla każdego wariantu, „Więcej »” na końcu skrótu;
        // widoczny jest tylko wariant wybrany w menu; bez wariantów zostaje
        // puste miejsce tej samej wysokości, żeby kafle miały jednakowy rozmiar
        $select = '<div class="broszura-wybor-miejsce" aria-hidden="true"></div>';
        $tile = '';
        $more = '<button type="button" class="broszura-wiecej" commandfor="' . $id . '" command="show-modal" aria-haspopup="dialog">Więcej&nbsp;»</button>';
        // na mobilnych zamiast linku w skrócie: przycisk obok wyboru wariantu
        $moreButton = '<button type="button" class="przycisk przycisk-drugorzedny broszura-wiecej-przycisk" commandfor="' . $id . '" command="show-modal" aria-haspopup="dialog">Więcej</button>';

        if ($variants) {
            $buttons = '<div class="broszura-warianty">';
            // menu otwierane kliknięciem (broszury.js), opcje jako radio + label
            $labels = array_map(fn($n, $v) => Str::ucfirst($v['nazwa'] ?? 'wariant ' . ($n + 1)), array_keys($variants), $variants);
            $options = '';
            foreach ($variants as $n => $v) {
                $name = $v['nazwa'] ?? '';
                $vTitle = $name ? "$title – $name" : $title;
                $buttons .= '<div class="broszura-wariant">'
                    . ($name ? '<span class="broszura-wariant-nazwa">' . $e(Str::ucfirst($name)) . '</span>' : '')
                    . $this->buttons($v, $vTitle, $e)
                    . '</div>';
                $options .= '<input class="broszura-wybor-radio" type="radio" name="' . $id . '-wariant" id="' . $id . '-wariant-' . $n . '" value="' . $n . '"' . ($n === 0 ? ' checked' : '') . '>'
                    . '<label for="' . $id . '-wariant-' . $n . '" class="radio-label broszura-wybor-opcja" role="menuitemradio">' . $e($labels[$n]) . '</label>';
                $tile .= $this->buttons($v, $vTitle, $e, true, $n);
            }
            $buttons .= '</div>';
            $select = '<div class="broszura-wybor">'
                . '<button type="button" class="broszura-wybor-przycisk" aria-haspopup="true" aria-expanded="false" aria-label="Wariant publikacji: ' . $e($title) . '">'
                . '<span data-pole="wariant">' . $e($labels[0]) . '</span>'
                . '<svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>'
                . '</button>'
                . '<div class="broszura-wybor-menu" role="menu">' . $options . '</div>'
                . '</div>';
        } else {
            $buttons = $this->buttons($main, $title, $e);
            $tile .= $this->buttons($main, $title, $e, true);
        }

        // przyciski lądują tuż pod tytułem
        if ($headingClose) {
            $headingClose->type = 'html_block';
            $headingClose->content = "</{$headingClose->tag}>\n$buttons\n";
            $buttons = '';
        }

        return <<<HTML
        <div class="broszura">
        <button type="button" class="broszura-okladka" commandfor="$id" command="show-modal" aria-haspopup="dialog">
        <img src="{$e($src)}" alt="{$e($alt)}" loading="lazy">
        </button>
        <p class="broszura-tytul">{$e($title)}</p>
        <p class="broszura-skrot">{$e($short)} $more</p>
        <div class="broszura-dol">
        $select
        $moreButton
        <div class="broszura-akcje">$tile</div>
        </div>
        <dialog id="$id" class="broszura-okno" closedby="any">
        <button type="button" class="broszura-zamknij" commandfor="$id" command="close" aria-label="Zamknij">×</button>
        <div class="broszura-tresc">
        $buttons

        HTML;
    }

    /**
     * Parametry w formacie klucz=wartość lub klucz="wartość ze spacjami"
     */
    protected function params(string $info): array
    {
        preg_match_all('/(\w+)=(?:"([^"]*)"|(\S+))/u', $info, $m, PREG_SET_ORDER);
        $params = [];
        foreach ($m as $match) {
            $params[$match[1]] = ($match[3] ?? '') !== '' ? $match[3] : $match[2];
        }
        return $params;
    }

    /**
     * Przyciski jednej pozycji (publikacji lub wariantu): Pobierz, Zamów, Powiadom
     *
     * $short   – krótkie etykiety (na kafel),
     * $variant – numer wariantu na kaflu; wszystkie poza pierwszym ukryte,
     *            przełączane przez .broszura-wybor (main.js).
     */
    protected function buttons(array $p, string $title, callable $e, bool $short = false, ?int $variant = null): string
    {
        $pubId = $p['id'] ?? null;
        $url   = $p['url'] ?? null;
        $stan  = isset($p['stan']) ? (int) $p['stan'] : null;

        $html = $url ? '<a href="' . $e($url) . '" class="przycisk" target="_blank" rel="noopener">Pobierz</a>' : '';

        if ($pubId) {
            $html .= '<button type="button" class="przycisk broszura-zamow" data-akcja="zamow"' . ($stan === 0 ? ' hidden' : '') . '>' . ($short ? 'Zamów' : 'Zamów wersję fizyczną') . '</button>'
                   . '<button type="button" class="przycisk przycisk-drugorzedny" data-akcja="powiadom"' . ($stan === 0 ? '' : ' hidden') . '>' . ($short ? 'Powiadom' : 'Powiadom, gdy będzie dostępne') . '</button>';
            $data = ' data-id="' . $e($pubId) . '" data-tytul="' . $e($title) . '"' . ($stan !== null ? " data-stan=\"$stan\"" : '');
        } else {
            $data = '';
            $html .= '<!-- UWAGA: brak parametru id – brak przycisku zamówienia -->';
        }

        if ($variant !== null) {
            $data .= " data-wariant=\"$variant\"" . ($variant > 0 ? ' hidden' : '');
        }

        return "<p class=\"broszura-przyciski\"$data>$html</p>";
    }
}
