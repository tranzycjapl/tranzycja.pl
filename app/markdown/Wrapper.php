<?php

namespace App\Markdown;

/**
 * Zwykły <div> z klasą równą nazwie kontenera (np. ::::kafelki),
 * bez stylów .alert.
 */
class Wrapper extends Alert
{
    function renderDefault(array &$tokens, int $idx, object $options, ?object $env, $slf): string
    {
        if ($tokens[$idx]->nesting === 1) {
            $tokens[$idx]->attrJoin('class', $this->name);
        }
        return $slf->renderToken($tokens, $idx, $options, $env, $slf);
    }
}
