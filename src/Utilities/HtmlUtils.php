<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Utilities;

use Dom\HTMLDocument;

abstract class HtmlUtils
{
    /**
     * Parse an HTML fragment with the HTML5 parser; the fragment becomes the content of the document's <body>.
     */
    public static function parseFragment(string $html): HTMLDocument
    {
        return HTMLDocument::createFromString('<!DOCTYPE html><body>' . $html, LIBXML_NOERROR, 'UTF-8');
    }
}
