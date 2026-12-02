<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Templating\Twig\Extension;

use allejo\stakx\Utilities\HtmlUtils;
use Twig\TwigFilter;

class AnchorsFilter extends AbstractTwigExtension implements TwigFilterInterface
{
    /**
     * @param string                $html          The HTML we'll be processing
     * @param bool                  $beforeHeading Set to true if the anchor should be placed before the heading's content
     * @param array<string, string> $anchorAttrs   Any custom HTML attributes that will be added to the `<a>` tag; you may NOT use
     *                                             `href`, `class`, or `title`
     * @param string                $anchorBody    The content that will be placed inside the anchor; the `{heading}` placeholder is
     *                                             available
     * @param string                $anchorClass   The class(es) that will be used for each anchor. Separate multiple classes with a
     *                                             space
     * @param string                $anchorTitle   The title attribute that will be used for anchors; the `{heading}` placeholder is
     *                                             available
     * @param int                   $hMin          The minimum header level to build an anchor for; any header lower than this value
     *                                             will be ignored
     * @param int                   $hMax          The maximum header level to build an anchor for; any header greater than this value
     *                                             will be ignored
     */
    public static function filter(?string $html, bool $beforeHeading = false, array $anchorAttrs = [], string $anchorBody = '', string $anchorClass = '', string $anchorTitle = '', int $hMin = 1, int $hMax = 6): string
    {
        $html ??= '';

        if ($anchorClass)
        {
            $anchorAttrs['class'] = $anchorClass;
        }

        $dom = HtmlUtils::parseFragment($html);

        foreach ($dom->querySelectorAll('h1, h2, h3, h4, h5, h6') as $heading)
        {
            $headingID = $heading->getAttribute('id');

            if ($headingID === null)
            {
                continue;
            }

            $currLvl = (int)substr($heading->localName, 1);

            if (!($hMin <= $currLvl && $currLvl <= $hMax))
            {
                continue;
            }

            $anchor = $dom->createElement('a');
            $anchor->setAttribute('href', '#' . $headingID);

            // A body starting with a tag is treated as HTML, anything else as text (with entities decoded)
            if (str_starts_with($anchorBody, '<'))
            {
                $anchor->innerHTML = strtr($anchorBody, [
                    '{heading}' => htmlspecialchars($heading->textContent),
                ]);
            }
            else
            {
                $anchor->textContent = strtr(html_entity_decode($anchorBody), [
                    '{heading}' => $heading->textContent,
                ]);
            }

            if ($anchorTitle)
            {
                $anchorAttrs['title'] = strtr($anchorTitle, [
                    '{heading}' => $heading->textContent,
                ]);
            }

            foreach ($anchorAttrs as $attrName => $attrValue)
            {
                $anchor->setAttribute($attrName, $attrValue);
            }

            if ($beforeHeading)
            {
                $heading->prepend($anchor, ' ');
            }
            else
            {
                $heading->append(' ', $anchor);
            }
        }

        return $dom->body->innerHTML;
    }

    public static function get(): TwigFilter
    {
        return new TwigFilter('anchors', self::class . '::filter');
    }
}
