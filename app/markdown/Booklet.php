<?php

namespace App\Markdown;

use Illuminate\Support\Str;

/**
 * :::broszura id=… url=… [stan=N] – a tile with a cover, a summary with a "Więcej »" link
 * and the "Pobierz" / "Zamów" buttons.
 *
 * The first image in the block becomes the cover on the tile and the heading becomes its title.
 * The <dialog> ("Więcej o publikacji", opened by the cover or "Więcej") holds only
 * the description: its heading is a fixed text, the buttons are on the tile only.
 * With several variants the tile gets a menu that switches the buttons.
 *
 * The markdown syntax stays in Polish, as it is written by content editors.
 * Parameters (in the tag or in a variant line):
 * - id    – a stable identifier, used by the cart and to link with the API;
 *           without it there is no order button,
 * - url   – the file to download; without it there is no "Pobierz" button,
 * - stan  – stock; 0 = the order button is hidden and replaced by
 *           "Powiadom, gdy będzie dostępne"; missing = available,
 * - nazwa – only in a variant, e.g. nazwa="wersja polska".
 *
 * A publication with several variants – instead of id/url in the tag, inside the block
 * (one variant per line; the lines are removed from the dialog content):
 *
 *     wariant: id=… url=… nazwa="wersja polska"
 *     wariant: id=… url=… nazwa="wersja angielska" stan=0
 *
 * A short description for the tile (1–2 sentences) – in a separate paragraph, removed
 * from the dialog content (the full description stays in the dialog):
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
        $close = 'container_' . $this->name . '_close';

        for ($i = $idx + 1; $i < count($tokens) && $tokens[$i]->type !== $close; $i++) {
            $t = $tokens[$i];
            if (!$title && $t->type === 'heading_open') {
                $title = $tokens[$i + 1]->content;
                // in the dialog a fixed text replaces the title; the children stay, because
                // heading_open (CustomMdParser) uses them for the heading id and the TOC entry
                $tokens[$i + 1]->type = 'html_block';
                $tokens[$i + 1]->content = 'Więcej o publikacji';
                $i++;
                continue;
            }
            if ($t->type !== 'inline') {
                continue;
            }
            // the "skrót: …" paragraph – short description for the tile, removed from the dialog
            if (!$short && preg_match('/^skrót:\s*(.+)$/su', trim($t->content), $m)) {
                $short = trim($m[1]);
                $t->children = [];
                $tokens[$i - 1]->hidden = $tokens[$i + 1]->hidden = true;
                continue;
            }
            // "wariant: …" lines – collected and removed from the content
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
                        // the cover goes onto the tile, so it is removed from the dialog content
                        $t->children = [];
                        $tokens[$i - 1]->hidden = $tokens[$i + 1]->hidden = true;
                        break;
                    }
                }
            }
        }

        $id = 'booklet-' . Str::slug($title);
        $e  = fn($s) => htmlspecialchars($s, ENT_QUOTES);

        // tile buttons: (Pobierz, Zamów) for each variant, "Więcej »" at the end of the summary;
        // only the variant selected in the menu is visible; without variants an empty
        // placeholder of the same height is left, so that all tiles have the same size
        $select = '<div class="booklet-variant-placeholder" aria-hidden="true"></div>';
        $tile = '';
        $more = '<button type="button" class="booklet-more" commandfor="' . $id . '" command="show-modal" aria-haspopup="dialog">Więcej&nbsp;»</button>';
        // on mobile, instead of the link in the summary: a button next to the variant picker
        $moreButton = '<button type="button" class="przycisk przycisk-drugorzedny booklet-more-button" commandfor="' . $id . '" command="show-modal" aria-haspopup="dialog">Więcej</button>';

        if ($variants) {
            // a menu opened by click (booklets.js), options as radio + label
            $labels = array_map(fn($n, $v) => Str::ucfirst($v['nazwa'] ?? 'wariant ' . ($n + 1)), array_keys($variants), $variants);
            $options = '';
            foreach ($variants as $n => $v) {
                $name = $v['nazwa'] ?? '';
                $vTitle = $name ? "$title – $name" : $title;
                $options .= '<input class="booklet-variant-radio" type="radio" name="' . $id . '-variant" id="' . $id . '-variant-' . $n . '" value="' . $n . '"' . ($n === 0 ? ' checked' : '') . '>'
                    . '<label for="' . $id . '-variant-' . $n . '" class="radio-label booklet-variant-option" role="menuitemradio">' . $e($labels[$n]) . '</label>';
                $tile .= $this->buttons($v, $vTitle, $e, true, $n);
            }
            $select = '<div class="booklet-variant">'
                . '<button type="button" class="booklet-variant-button" aria-haspopup="true" aria-expanded="false" aria-label="Wariant publikacji: ' . $e($title) . '">'
                . '<span data-field="variant">' . $e($labels[0]) . '</span>'
                . '<svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>'
                . '</button>'
                . '<div class="booklet-variant-menu" role="menu">' . $options . '</div>'
                . '</div>';
        } else {
            $tile .= $this->buttons($main, $title, $e, true);
        }

        return <<<HTML
        <div class="booklet">
        <button type="button" class="booklet-cover" commandfor="$id" command="show-modal" aria-haspopup="dialog">
        <img src="{$e($src)}" alt="{$e($alt)}" loading="lazy">
        </button>
        <p class="booklet-title">{$e($title)}</p>
        <p class="booklet-summary">{$e($short)} $more</p>
        <div class="booklet-footer">
        $select
        $moreButton
        <div class="booklet-actions">$tile</div>
        </div>
        <dialog id="$id" class="booklet-dialog" closedby="any" aria-label="Więcej o publikacji: {$e($title)}">
        <button type="button" class="booklet-close" commandfor="$id" command="close" aria-label="Zamknij">×</button>
        <div class="booklet-content">

        HTML;
    }

    /**
     * Parameters as key=value or key="value with spaces"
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
     * Buttons of a single item (publication or variant): Pobierz, Zamów, Powiadom
     *
     * $short   – short labels (for the tile),
     * $variant – variant number on the tile; all but the first are hidden,
     *            switched by .booklet-variant (booklets.js).
     */
    protected function buttons(array $p, string $title, callable $e, bool $short = false, ?int $variant = null): string
    {
        $pubId = $p['id'] ?? null;
        $url   = $p['url'] ?? null;
        $stock = isset($p['stan']) ? (int) $p['stan'] : null;

        $html = $url ? '<a href="' . $e($url) . '" class="przycisk" target="_blank" rel="noopener">Pobierz</a>' : '';

        if ($pubId) {
            $html .= '<button type="button" class="przycisk booklet-order" data-action="order"' . ($stock === 0 ? ' hidden' : '') . '>' . ($short ? 'Zamów' : 'Zamów wersję fizyczną') . '</button>'
                   . '<button type="button" class="przycisk przycisk-drugorzedny" data-action="notify"' . ($stock === 0 ? '' : ' hidden') . '>' . ($short ? 'Powiadom' : 'Powiadom, gdy będzie dostępne') . '</button>';
            $data = ' data-id="' . $e($pubId) . '" data-title="' . $e($title) . '"' . ($stock !== null ? " data-stock=\"$stock\"" : '');
        } else {
            $data = '';
            $html .= '<!-- NOTE: no id parameter – no order button -->';
        }

        if ($variant !== null) {
            $data .= " data-variant=\"$variant\"" . ($variant > 0 ? ' hidden' : '');
        }

        return "<p class=\"booklet-buttons\"$data>$html</p>";
    }
}
