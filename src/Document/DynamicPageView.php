<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Document;

use allejo\stakx\Filesystem\File;

class DynamicPageView extends BasePageView
{
    /** @var array<string, ContentItem|DataItem> */
    private array $collectableItems = [];

    /**
     * DynamicPageView constructor.
     */
    public function __construct(File $file)
    {
        parent::__construct($file);

        $this->type = BasePageView::DYNAMIC_TYPE;
    }

    public function getIndexName(): string
    {
        return $this->getCollectableNamespace();
    }

    /**
     * Add a CollectableItem for this PageView to handle.
     */
    public function addCollectableItem(ContentItem|DataItem $collectable): void
    {
        $this->collectableItems[$collectable->getRelativeFilePath()] = $collectable;
        $collectable->saveParentPageView($this);
    }

    /**
     * Delete a CollectableItem from this PageView.
     */
    public function delCollectableItem(CollectableItem $collectableItem): void
    {
        unset($this->collectableItems[$collectableItem->getRelativeFilePath()]);
    }

    /**
     * Get the Collectable Item based on its relative file path.
     */
    public function getCollectableItem(string $relativeFilePath): ContentItem|DataItem|null
    {
        return $this->collectableItems[$relativeFilePath] ?? null;
    }

    /**
     * Check whether or not this DynamicPageView manages a Collectable Item based on its relative path.
     */
    public function hasCollectableItem(string $relativeFilePath): bool
    {
        return isset($this->collectableItems[$relativeFilePath]);
    }

    /**
     * Get all of the CollectableItems handled by this PageView.
     *
     * @return array<string, ContentItem|DataItem>
     */
    public function getCollectableItems(): array
    {
        return $this->collectableItems;
    }

    /**
     * Get the namespace this PageView is handling.
     */
    public function getCollectableNamespace(): string
    {
        $fm = $this->getRawFrontMatter();

        return $fm['collection'] ?? $fm['dataset'];
    }
}
