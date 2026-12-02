<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Event;

use allejo\stakx\Document\CollectableItem;
use allejo\stakx\Document\ContentItem;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * This event is fired after a ContentItem has been finalized and tied to its respective parent PageViews. This event
 * grants readonly access to the object.
 *
 * @since 0.2.1
 */
class CollectionItemFinalized extends Event
{
    public const string NAME = 'collection.item.finalized';

    public function __construct(private readonly CollectableItem $contentItem)
    {
    }

    /**
     * A clone of the finalized ContentItem; it can no longer be modified at
     * this point.
     */
    public function getContentItem(): CollectableItem
    {
        return clone $this->contentItem;
    }
}
