<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Templating\Twig\Extension;

use Twig\TwigFilter;

class Sha1Filter extends AbstractTwigExtension implements TwigFilterInterface
{
    public function __invoke(?string $str): string
    {
        return sha1($str ?? '');
    }

    public static function get(): TwigFilter
    {
        return new TwigFilter('sha1', new self());
    }
}
