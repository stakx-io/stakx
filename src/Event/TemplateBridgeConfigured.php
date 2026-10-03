<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Event;

use allejo\stakx\Templating\TemplateBridgeInterface;
use Symfony\Contracts\EventDispatcher\Event;

class TemplateBridgeConfigured extends Event
{
    public const string NAME = 'templating.bridge.configured';

    public function __construct(private readonly TemplateBridgeInterface $templateBridge)
    {
    }

    public function getTemplateBridge(): TemplateBridgeInterface
    {
        return $this->templateBridge;
    }
}
