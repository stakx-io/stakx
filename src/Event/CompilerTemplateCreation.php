<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Event;

use allejo\stakx\Document\BasePageView;
use allejo\stakx\Templating\TemplateInterface;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * A notification only event for when a template is created by the Compiler.
 *
 * @since 0.2.0
 */
class CompilerTemplateCreation extends Event
{
    public const string NAME = 'compile.template_creation';

    public function __construct(private readonly BasePageView $pageView, private readonly TemplateInterface $template, private readonly string $theme)
    {
    }

    public function getPageView(): BasePageView
    {
        return clone $this->pageView;
    }

    public function getTemplate(): TemplateInterface
    {
        return clone $this->template;
    }

    public function getTheme(): string
    {
        return $this->theme;
    }
}
