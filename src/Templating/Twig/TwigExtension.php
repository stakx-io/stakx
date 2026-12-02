<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Templating\Twig;

use allejo\stakx\MarkupEngine\MarkupEngineManager;
use allejo\stakx\RuntimeStatus;
use allejo\stakx\Service;
use allejo\stakx\Templating\Twig\Extension\AbstractTwigExtension;
use allejo\stakx\Templating\Twig\Extension\TwigFilterInterface;
use allejo\stakx\Templating\Twig\Extension\TwigFunctionInterface;
use allejo\stakx\Templating\Twig\MarkupBlock\TokenParser;
use BadMethodCallException;
use Override;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

class TwigExtension extends AbstractExtension
{
    /** @var TwigFilter[] */
    private array $filters = [];

    /** @var TwigFunction[] */
    private array $functions = [];

    public function __construct(private readonly MarkupEngineManager $markupManager)
    {
    }

    /**
     * @param array<int, mixed> $arguments
     */
    public function __call(string $name, array $arguments): string
    {
        $tag = lcfirst(str_replace('parseMarkup', '', $name));

        if (!$tag)
        {
            throw new BadMethodCallException("No method {$name} found in this class.");
        }

        return $this->parseMarkup($arguments[0], $tag);
    }

    public function parseMarkup(string $content, string $tag): string
    {
        return $this->markupManager->getEngineByTag($tag)->parse($content);
    }

    /**
     * @param iterable<AbstractTwigExtension&TwigFilterInterface> $filters
     */
    public function addFilters(iterable $filters): void
    {
        foreach ($filters as $filter)
        {
            if (Service::hasRunTimeFlag(RuntimeStatus::IN_SAFE_MODE) && $filter::disableInSafeMode())
            {
                continue;
            }

            $this->filters[] = $filter::get();
        }
    }

    /**
     * @param iterable<AbstractTwigExtension&TwigFunctionInterface> $functions
     */
    public function addFunctions(iterable $functions): void
    {
        foreach ($functions as $fxn)
        {
            if (Service::hasRunTimeFlag(RuntimeStatus::IN_SAFE_MODE) && $fxn::disableInSafeMode())
            {
                continue;
            }

            $this->functions[] = $fxn::get();
        }
    }

    #[Override]
    public function getFilters(): array
    {
        $filters = $this->filters;

        foreach ($this->markupManager->getTemplateTags() as $tag)
        {
            // Since we can't pass what tag/markup language we're using to the callable, let's make the callable to a
            // non-existent method that will be handled by __call()
            $filters[] = new TwigFilter(
                $tag,
                [$this, 'parseMarkup' . ucfirst($tag)],
                ['is_safe' => ['html']]
            );
        }

        return $filters;
    }

    #[Override]
    public function getFunctions(): array
    {
        return $this->functions;
    }

    #[Override]
    public function getTokenParsers(): array
    {
        $tokenParsers = [];

        foreach ($this->markupManager->getTemplateTags() as $tag)
        {
            $tokenParsers[] = new TokenParser($tag);
        }

        return $tokenParsers;
    }

    public function getName(): string
    {
        return 'stakx_twig_base_extension';
    }
}
