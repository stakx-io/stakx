<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\FrontMatter;

use Override;
use Stringable;

/**
 * Class ExpandedValue.
 *
 * An instance of this object is created to store the values and information related to the "value expansion" feature of
 * the FrontMatter parser
 */
class ExpandedValue implements Stringable
{
    /**
     * The definition of variable replacements that occurred for this specific string.
     *
     * The $key for the array would be the variable name without the % and the $value would be literal value that
     * replaced the variable in the string
     *
     * @var array<string, null|bool|float|int|string>
     */
    public private(set) array $iterators = [];

    /**
     * @param string $evaluated the original value with variables; it will be updated in-place as it's evaluated
     */
    public function __construct(public string $evaluated)
    {
    }

    #[Override]
    public function __toString(): string
    {
        return $this->evaluated;
    }

    /**
     * Record the value of a variable replacement.
     *
     * The variable name should NOT contain the % and the value should be as-is
     */
    public function setIterator(string $variableName, bool|float|int|string|null $variableValue): void
    {
        $this->iterators[$variableName] = $variableValue;
    }
}
