<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Templating\Twig;

use allejo\stakx\Compilation\Compiler;
use allejo\stakx\Templating\TemplateBridgeInterface;
use Psr\Log\LoggerAwareTrait;
use Twig\Environment;
use Twig\Error\Error;
use Twig\Profiler\Profile;

class TwigStakxBridge implements TemplateBridgeInterface
{
    use LoggerAwareTrait;

    private ?Profile $profiler = null;

    public function __construct(private readonly Environment $twig)
    {
    }

    public function setGlobalVariable(string $key, mixed $value): void
    {
        $this->twig->addGlobal($key, $value);
    }

    public function clearTemplateCache(): void
    {
        // Twig 3 has no API to flush its in-memory template cache. In serve mode, TwigFileLoader includes a file's
        // modification time in its cache key, so modified templates are recompiled without needing this.
    }

    public function createTemplate(string $templateContent, ?string $name = null): TwigTemplate
    {
        try
        {
            $template = $this->twig->createTemplate($templateContent, $name);
        }
        catch (Error $e)
        {
            throw new TwigError($e);
        }

        return new TwigTemplate($template);
    }

    /**
     * @return string[]
     */
    public function getAssortmentDependencies(string $namespace, string $bodyContent): array
    {
        // To see what this regex should match and what shouldn't be see:
        //     tests/FrontMatter/FrontMatterDocumentTest.php

        $regex = "/{[{%].*?(?:{$namespace})(?:\\.|\\[['\"])?([^_][^\\W]+)?(?:\\.|['\"]\\])?[^_=]*?[%}]}/";
        $results = [];

        preg_match_all($regex, $bodyContent, $results);

        return array_unique($results[1]);
    }

    /**
     * @return string[]
     */
    public function getTemplateImportDependencies(string $bodyContent): array
    {
        $regex = "/{%\\s?(?:import|from|include)\\s?['\"](.+)['\"].+/";
        $results = [];

        preg_match_all($regex, $bodyContent, $results);

        if (empty($results[1]))
        {
            return [];
        }

        return array_unique($results[1]);
    }

    public function hasProfiler(): bool
    {
        return $this->profiler !== null;
    }

    public function setProfiler(?object $profiler): void
    {
        $this->profiler = $profiler;
    }

    public function getProfilerOutput(Compiler $compiler): string
    {
        $dumper = new TwigTextProfiler();
        $dumper->templateMappings = $compiler->templateMapping ?? [];

        return $dumper->dump($this->profiler);
    }
}
