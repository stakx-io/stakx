<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Document;

use ArrayAccess;
use BadMethodCallException;
use IteratorAggregate;
use JsonSerializable;
use LogicException;
use Override;
use Stringable;
use Traversable;

/**
 * A wrapper object to only allow certain functions on the white list to be called and will redirect "jailed" function
 * calls to their appropriate jailed calls. This is used in order to limit which functions a user can call from
 * templates to prevent unexpected behavior.
 *
 * @implements ArrayAccess<array-key, mixed>
 * @implements IteratorAggregate<array-key, mixed>
 *
 * @method string                        getPermalink()
 * @method string[]                      getRedirects()
 * @method string                        getTargetFile(?string $permalink = null)
 * @method array<mixed>|string           getContent()
 * @method string                        getFilename()
 * @method string                        getBasename()
 * @method string                        getExtension()
 * @method bool                          isDraft()
 * @method array<string, JailedDocument> getChildren()                                   Available when jailing a StaticPageView
 * @method string                        getCollection()                                 Available when jailing a ContentItem
 * @method string                        getDataset()                                    Available when jailing a DataItem
 * @method null|string                   _getPermalinkWhere(array<string, mixed> $where) Available when jailing a RepeaterPageView
 */
class JailedDocument implements ArrayAccess, IteratorAggregate, JsonSerializable, Stringable
{
    /** @var array<string, mixed> */
    private array $debugInfo = [];

    /**
     * JailObject constructor.
     *
     * @param TemplateReadyDocument $object             the object that will be jailed
     * @param string[]              $whiteListFunctions a list of function names that can be called
     * @param array<string, string> $jailedFunctions    a list of functions that will be redirected to another function
     */
    public function __construct(private readonly TemplateReadyDocument $object, private readonly array $whiteListFunctions, private array $jailedFunctions = [])
    {
    }

    /**
     * @param array<int, mixed> $arguments
     */
    public function __call(string $name, array $arguments): mixed
    {
        // White listed functions will always be getter functions, so somehow get the name of a possible getter function
        // name.
        $lcName = lcfirst($name);
        $getFxnCall = ($lcName[0] === '_' || str_starts_with($lcName, 'get')) ? $lcName : sprintf('get%s', ucfirst($name));

        // Check if our function call is a jailed call, meaning the function should be mapped to special "jailed"
        // jailed version of the function call.
        if (array_key_exists($getFxnCall, $this->jailedFunctions))
        {
            return $this->object->{$this->jailedFunctions[$getFxnCall]}(...$arguments);
        }

        // Otherwise, test to see if the function call is in our white list and call it
        if (in_array($getFxnCall, $this->whiteListFunctions, true))
        {
            return $this->object->{$getFxnCall}(...$arguments);
        }

        throw new BadMethodCallException();
    }

    /**
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        if (!empty($this->debugInfo))
        {
            return $this->debugInfo;
        }

        if ($this->object instanceof FrontMatterDocument)
        {
            $this->debugInfo = $this->object->getFrontMatter(true);
        }

        foreach ($this->whiteListFunctions as $function)
        {
            $value = preg_replace('/^(get|is)/', '', $function);
            $value = lcfirst($value);

            try
            {
                $this->debugInfo[$value] = $this->{$function}();
            }
            catch (BadMethodCallException)
            {
                // Just throw away this information because there's no point in listing an accessible value in this
                // object that doesn't actually exist.
            }
        }

        return $this->debugInfo;
    }

    #[Override]
    public function __toString(): string
    {
        @trigger_error("You're casting a JailedDocument into a string, did you really mean to do this?", E_USER_WARNING);

        return serialize($this->__debugInfo());
    }

    /**
     * Check if the jailed object is an instance of a given class.
     */
    public function _coreInstanceOf(string $class): bool
    {
        return $this->object instanceof $class;
    }

    // /
    // ArrayAccess Implementation
    // /

    public function offsetExists(mixed $offset): bool
    {
        return $this->object->offsetExists($offset);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->object->offsetGet($offset);
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        throw new LogicException('A jailed document is read-only.');
    }

    public function offsetUnset(mixed $offset): void
    {
        throw new LogicException('A jailed document is read-only.');
    }

    // /
    // IteratorAggregate implementation
    // /

    public function getIterator(): Traversable
    {
        return $this->object->getIterator();
    }

    // /
    // JsonSerializable implementation
    // /

    public function jsonSerialize(): mixed
    {
        return $this->object->jsonSerialize();
    }
}
