<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Utilities;

use ArrayAccess;

/**
 * @implements \ArrayAccess<array-key, mixed>
 */
class NullableArray implements ArrayAccess
{
    /**
     * @param array<array-key, mixed> $data
     */
    public function __construct(private array $data = [])
    {
    }

    public function offsetExists(mixed $offset): bool
    {
        return true;
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->data[$offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        if ($offset === null)
        {
            return;
        }

        $this->data[$offset] = $value;
    }

    public function offsetUnset(mixed $offset): void
    {
        if (isset($this->data[$offset]))
        {
            unset($this->data[$offset]);
        }
    }
}
