<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Utilities;

use DOMDocument;
use DOMNode;
use DOMNodeList;
use DOMXPath;
use InvalidArgumentException;
use LibXMLError;

abstract class HtmlUtils
{
    /**
     * @return DOMNodeList<DOMNode>
     */
    public static function htmlXPath(DOMDocument $DOMDocument, string $html, string $xpathQuery): DOMNodeList
    {
        $html = self::normalizeHTML($html);

        libxml_use_internal_errors(true);

        $DOMDocument->loadHTML(
            mb_encode_numericentity($html, [0x80, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8'),
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );

        $xmlErrors = libxml_get_errors();

        /** @var LibXMLError $error */
        foreach ($xmlErrors as $error)
        {
            // Ignore errors about invalid tags
            //   http://www.xmlsoft.org/html/libxml-xmlerror.html#xmlParserErrors
            if ($error->code === 801)
            {
                continue;
            }

            @trigger_error($error->message, E_USER_WARNING);
        }

        libxml_clear_errors();

        $result = (new DOMXPath($DOMDocument))->query($xpathQuery);

        if ($result === false)
        {
            throw new InvalidArgumentException(sprintf('Invalid XPath query: %s', $xpathQuery));
        }

        return $result;
    }

    private static function normalizeHTML(string $html): string
    {
        if (!str_contains($html, '<body>') || !str_contains($html, '</body>'))
        {
            return sprintf('<body>%s</body>', $html);
        }

        return $html;
    }
}
