<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\MarkupEngine;

use allejo\stakx\Exception\UnsupportedMarkupException;

class MarkupEngineManager
{
    /** @var array<string, MarkupEngineInterface> */
    private array $enginesByTags = [];

    /** @var array<string, MarkupEngineInterface> */
    private array $enginesByExtension = [];

    /**
     * @param iterable<MarkupEngineInterface> $markupEngines
     */
    public function addMarkupEngines(iterable $markupEngines): void
    {
        foreach ($markupEngines as $markupEngine)
        {
            $this->addMarkupEngine($markupEngine);
        }
    }

    public function addMarkupEngine(MarkupEngineInterface $markupEngine): void
    {
        foreach ($markupEngine->getExtensions() as $extension)
        {
            $this->enginesByExtension[$extension] = $markupEngine;
        }

        $this->enginesByTags[(string)$markupEngine->getTemplateTag()] = $markupEngine;
    }

    public function getEngineByTag(string $tag): MarkupEngineInterface
    {
        if (isset($this->enginesByTags[$tag]))
        {
            return $this->enginesByTags[$tag];
        }

        throw new UnsupportedMarkupException($tag, 'There is no support to handle this markup format.');
    }

    public function getEngineByExtension(string $extension): MarkupEngineInterface
    {
        if (isset($this->enginesByExtension[$extension]))
        {
            return $this->enginesByExtension[$extension];
        }

        throw new UnsupportedMarkupException($extension, 'There is no support to handle this markup format.');
    }

    /**
     * @return string[]
     */
    public function getTemplateTags(): array
    {
        return array_filter(array_keys($this->enginesByTags));
    }

    /**
     * @return string[]
     */
    public function getSupportedExtensions(): array
    {
        return array_keys($this->enginesByExtension);
    }
}
