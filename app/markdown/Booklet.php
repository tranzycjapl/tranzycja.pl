<?php

namespace App\Markdown;

use Illuminate\Support\Str;

/**
 * :::broszura id=… url=… [stan=N] – kafel z okładką, który po kliknięciu otwiera okno z opisem.
 *
 * Pierwszy obrazek w bloku staje się okładką na kaflu, cała reszta treści
 * (tytuł, opis) trafia do okna <dialog>. Pod tytułem automatycznie
 * renderowane są przyciski „Pobierz” i „Zamów wersję fizyczną”.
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

        $title = $src = $alt = '';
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

        if ($variants) {
            $buttons = '<div class="broszura-warianty">';
            foreach ($variants as $v) {
                $name = $v['nazwa'] ?? '';
                $buttons .= '<div class="broszura-wariant">'
                    . ($name ? '<span class="broszura-wariant-nazwa">' . $e(Str::ucfirst($name)) . '</span>' : '')
                    . $this->buttons($v, $name ? "$title – $name" : $title, $e)
                    . '</div>';
            }
            $buttons .= '</div>';
        } else {
            $buttons = $this->buttons($main, $title, $e);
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
     */
    protected function buttons(array $p, string $title, callable $e): string
    {
        $pubId = $p['id'] ?? null;
        $url   = $p['url'] ?? null;
        $stan  = isset($p['stan']) ? (int) $p['stan'] : null;

        $html = $url ? '<a href="' . $e($url) . '" class="przycisk">Pobierz</a>' : '';

        if ($pubId) {
            $html .= '<button type="button" class="przycisk broszura-zamow" data-akcja="zamow"' . ($stan === 0 ? ' hidden' : '') . '>Zamów wersję fizyczną</button>'
                   . '<button type="button" class="przycisk przycisk-drugorzedny" data-akcja="powiadom"' . ($stan === 0 ? '' : ' hidden') . '>Powiadom, gdy będzie dostępne</button>';
            $data = ' data-id="' . $e($pubId) . '" data-tytul="' . $e($title) . '"' . ($stan !== null ? " data-stan=\"$stan\"" : '');
        } else {
            $data = '';
            $html .= '<!-- UWAGA: brak parametru id – brak przycisku zamówienia -->';
        }

        return "<p class=\"broszura-przyciski\"$data>$html</p>";
    }
}
