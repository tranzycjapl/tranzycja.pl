<?php

namespace App\Markdown;

/**
 * A plain <div> with a class named after the container (e.g. ::::kafelki → .tiles),
 * without the .alert styles. The markdown syntax stays in Polish (content editors use it),
 * the CSS class is in English.
 */
class Wrapper extends Alert
{
    const CLASSES = [
        'kafelki' => 'tiles',
    ];

    function renderDefault(array &$tokens, int $idx, object $options, ?object $env, $slf): string
    {
        if ($tokens[$idx]->nesting === 1) {
            $tokens[$idx]->attrJoin('class', self::CLASSES[$this->name] ?? $this->name);
        }
        return $slf->renderToken($tokens, $idx, $options, $env, $slf);
    }
}
