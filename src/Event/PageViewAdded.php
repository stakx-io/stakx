<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Event;

use allejo\stakx\Document\BasePageView;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * This event is fired whenever a PageView is registered. This event grants access to the actual PageView object to
 * allow for any modifications necessary.
 *
 * @since 0.2.0
 */
class PageViewAdded extends Event
{
    public const string NAME = 'pageview.item.added';

    public function __construct(private readonly BasePageView $pageView)
    {
    }

    public function getPageView(): BasePageView
    {
        return $this->pageView;
    }
}
