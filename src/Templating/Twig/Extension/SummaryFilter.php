<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Templating\Twig\Extension;

use allejo\stakx\Utilities\HtmlUtils;
use Twig\TwigFilter;

class SummaryFilter extends AbstractTwigExtension implements TwigFilterInterface
{
    public function __invoke(?string $value, int $paragraphCount = 1): string
    {
        $value ??= '';

        $dom = HtmlUtils::parseFragment($value);
        $paragraphs = array_slice(iterator_to_array($dom->querySelectorAll('body > p')), 0, max($paragraphCount, 0));

        return implode('', array_map($dom->saveHtml(...), $paragraphs));
    }

    public static function get(): TwigFilter
    {
        return new TwigFilter('summary', new self());
    }
}
