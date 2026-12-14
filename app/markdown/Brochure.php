<?php

namespace App\Markdown;

use Illuminate\Support\Str;

/**
 * :::broszura – kafel z okładką, który po kliknięciu otwiera okno z opisem.
 *
 * Pierwszy obrazek w bloku staje się okładką na kaflu, cała reszta treści
 * (nagłówek, opis, przycisk pobierania) trafia do okna <dialog>.
 */
class Brochure extends Alert
{
    function renderDefault(array &$tokens, int $idx, object $options, ?object $env, $slf): string
    {
        if ($tokens[$idx]->nesting === -1) {
            return "</div></dialog></div>\n";
        }

        $title = $src = $alt = '';
        $close = 'container_' . $this->name . '_close';

        for ($i = $idx + 1; $i < count($tokens) && $tokens[$i]->type !== $close; $i++) {
            $t = $tokens[$i];
            if (!$title && $t->type === 'heading_open') {
                $title = $tokens[$i + 1]->content;
            }
            if (!$src && $t->type === 'inline') {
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

        return <<<HTML
        <div class="broszura">
        <button type="button" class="broszura-okladka" commandfor="$id" command="show-modal" aria-haspopup="dialog">
        <img src="{$e($src)}" alt="{$e($alt)}" loading="lazy">
        </button>
        <dialog id="$id" class="broszura-okno" closedby="any">
        <button type="button" class="broszura-zamknij" commandfor="$id" command="close" aria-label="Zamknij">×</button>
        <div class="broszura-tresc">

        HTML;
    }
}
