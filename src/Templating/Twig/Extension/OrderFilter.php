<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Templating\Twig\Extension;

use __;
use Twig\TwigFilter;

class OrderFilter extends AbstractTwigExtension implements TwigFilterInterface
{
    public function __invoke(mixed $array, string $key, string $order = 'ASC', bool $case_insensitive = false): mixed
    {
        if (!is_array($array))
        {
            return $array;
        }

        usort($array, function ($a, $b) use ($key, $order, $case_insensitive): int {
            $aValue = __::get($a, $key);
            $bValue = __::get($b, $key);

            if ($case_insensitive)
            {
                $aValue = strtolower((string)$aValue);
                $bValue = strtolower((string)$bValue);
            }

            if ($aValue == $bValue)
            {
                return 0;
            }

            if (strtolower($order) === 'desc')
            {
                return ($aValue < $bValue) ? 1 : -1;
            }

            return ($aValue > $bValue) ? 1 : -1;
        });

        return $array;
    }

    public static function get(): TwigFilter
    {
        return new TwigFilter('order', new self());
    }
}
