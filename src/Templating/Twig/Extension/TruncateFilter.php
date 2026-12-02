<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Templating\Twig\Extension;

use Twig\Environment;
use Twig\TwigFilter;

/**
 * This filter is adapted from the Twig Text extension.
 *
 * @copyright 2009 Fabien Potencier
 * @author Henrik Bjornskov <hb@peytz.dk>
 *
 * @see https://github.com/twigphp/Twig-extensions
 */
class TruncateFilter extends AbstractTwigExtension implements TwigFilterInterface
{
    public function __invoke(Environment $env, ?string $value, int $length = 30, bool $preserve = false, string $separator = '...'): string
    {
        $value ??= '';

        if (mb_strlen($value, $env->getCharset()) > $length)
        {
            if ($preserve)
            {
                // If breakpoint is on the last word, return the value without separator.
                if (($breakpoint = mb_strpos($value, ' ', $length, $env->getCharset())) === false)
                {
                    return $value;
                }

                $length = $breakpoint;
            }

            return rtrim(mb_substr($value, 0, $length, $env->getCharset())) . $separator;
        }

        return $value;
    }

    public static function get(): TwigFilter
    {
        return new TwigFilter('truncate', new self(), [
            'needs_environment' => true,
        ]);
    }
}
