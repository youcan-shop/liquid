<?php

/*
 * This file is part of the Liquid package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 *
 * @package Liquid
 */

namespace YouCan\Liquid;

use YouCan\Liquid\Tag\TagBlock;
use YouCan\Liquid\Tag\TagExtends;
use YouCan\Liquid\Tag\TagInclude;

/**
 * This class represents the entire template document.
 */
class Document extends AbstractBlock
{
    /**
     * @param Template $template
     * @param array $tokens
     * @param FileSystem|null $fileSystem
     */
    public function __construct(
        Template $template,
        array &$tokens,
        ?FileSystem $fileSystem = null,
    ) {
        $line = 1;
        $lines = [];
        foreach ($tokens as $i => $token) {
            $lines[$i] = $line;
            $line += substr_count((string) $token, "\n");
        }

        $previous = $template->swapLines($lines);

        try {
            parent::__construct($template, '', $tokens, $fileSystem);
        } finally {
            $template->swapLines($previous);
        }
    }

    /**
     * Check for cached includes; if there are - do not use cache
     *
     * @return bool if need to discard cache
     * @see \YouCan\Liquid\Tag\TagExtends::hasIncludes()
     * @see \YouCan\Liquid\Tag\TagInclude::hasIncludes()
     */
    public function hasIncludes()
    {
        $seenExtends = false;
        $seenBlock = false;

        foreach ($this->nodelist as $token) {
            if ($token instanceof TagExtends) {
                $seenExtends = true;
            } elseif ($token instanceof TagBlock) {
                $seenBlock = true;
            }
        }

        /*
         * We try to keep the base templates in cache (that not extend anything).
         *
         * At the same time if we re-render all other blocks we see, we avoid most
         * if not all related caching quirks. This may be suboptimal.
         */
        if ($seenBlock && !$seenExtends) {
            return true;
        }

        foreach ($this->nodelist as $token) {
            // check any of the tokens for includes
            if ($token instanceof TagInclude && $token->hasIncludes()) {
                return true;
            }

            if ($token instanceof TagExtends && $token->hasIncludes()) {
                return true;
            }
        }

        return false;
    }

    /**
     * There isn't a real delimiter
     *
     * @return string
     */
    protected function blockDelimiter()
    {
        return '';
    }

    /**
     * Document blocks don't need to be terminated since they are not actually opened
     */
    protected function assertMissingDelimitation() {}
}
