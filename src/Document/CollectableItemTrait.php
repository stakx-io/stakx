<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Document;

/**
 * This trait implements the methods required by the `CollectableItem` interface.
 */
trait CollectableItemTrait
{
    protected string $namespace = '';

    /** @var DynamicPageView[] */
    protected array $parentPageViews = [];

    public function getNamespace(): string
    {
        return $this->namespace;
    }

    public function setNamespace(string $namespace): void
    {
        $this->namespace = $namespace;
    }

    public function &getParentPageViews(): array
    {
        return $this->parentPageViews;
    }

    public function saveParentPageView(DynamicPageView $pageView): void
    {
        $this->parentPageViews[] = $pageView;
    }
}
