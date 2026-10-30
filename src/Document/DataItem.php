<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Document;

use allejo\stakx\DataTransformer\DataTransformerInterface;
use allejo\stakx\DataTransformer\DataTransformerManager;
use allejo\stakx\Filesystem\File;
use allejo\stakx\FrontMatter\FrontMatterParser;
use ArrayIterator;
use LogicException;
use Override;

class DataItem extends ReadableDocument implements CollectableItem, TemplateReadyDocument, PermalinkDocument
{
    use CollectableItemTrait;
    use PermalinkDocumentTrait;

    protected DataTransformerInterface $dataTransformer;

    /** @var array<string, mixed> */
    protected array $frontMatter = [];

    /** @var array<string, mixed> */
    protected array $data = [];

    /**
     * DataItem constructor.
     */
    public function __construct(File $file)
    {
        $this->noReadOnConstructor = true;

        parent::__construct($file);
    }

    /**
     * Set the transformer used to convert the file contents into an array,.
     */
    public function setDataTransformer(DataTransformerManager $manager): void
    {
        $this->dataTransformer = $manager->getTransformer($this->getExtension());
        $this->readContent();
    }

    /**
     * @param array<string, mixed> $variables
     * @param array<string, mixed> $complexVariables
     */
    public function evaluateFrontMatter(array $variables = [], array $complexVariables = []): void
    {
        $this->frontMatter = array_merge($this->data, $variables);
        $parser = new FrontMatterParser($this->frontMatter, [
            'basename' => $this->getBasename(),
            'filename' => $this->getFileName(),
            'filePath' => $this->getRelativeFilePath(),
        ]);
        $parser->addComplexVariables($complexVariables);
        $parser->parse();

        if ($parser->hasExpansion())
        {
            throw new LogicException('The permalink for this item has not been set.');
        }

        $permalink = $this->frontMatter['permalink'];

        if (is_array($permalink))
        {
            $this->permalink = $permalink[0];
            array_shift($permalink);
            $this->redirects = $permalink;
        }
        else
        {
            $this->permalink = $permalink;
            $this->redirects = [];
        }
    }

    public function buildPermalink(bool $force = false): void
    {
    }

    #[Override]
    public function readContents(mixed $mixed): mixed
    {
        $content = $this->file->getContents();
        $this->data = $this->dataTransformer->transformData($content);

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    #[Override]
    public function getContent(): array
    {
        return $this->data;
    }

    public function isDraft(): bool
    {
        return false;
    }

    public function createJail(): JailedDocument
    {
        $whiteListedFunctions = array_merge(FrontMatterDocument::$whiteListedFunctions, []);

        $jailedFunctions = [
            'getDataset' => 'getNamespace',
        ];

        return new JailedDocument($this, $whiteListedFunctions, $jailedFunctions);
    }

    // /
    // JsonSerializable implementation
    // /

    public function jsonSerialize(): mixed
    {
        return $this->data;
    }

    // /
    // IteratorAggregate implementation
    // /

    /**
     * @return ArrayIterator<string, mixed>
     */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->data);
    }

    // /
    // ArrayAccess implementation
    // /

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->data[$offset]) || isset($this->frontMatter[$offset]);
    }

    public function offsetGet(mixed $offset): mixed
    {
        $fxnCall = 'get' . ucfirst((string)$offset);

        if (in_array($fxnCall, FrontMatterDocument::$whiteListedFunctions, true) && method_exists($this, $fxnCall))
        {
            return $this->{$fxnCall}();
        }

        return $this->data[$offset] ?? $this->frontMatter[$offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        throw new LogicException('DataItems are read-only.');
    }

    public function offsetUnset(mixed $offset): void
    {
        throw new LogicException('DataItems are read-only.');
    }
}
