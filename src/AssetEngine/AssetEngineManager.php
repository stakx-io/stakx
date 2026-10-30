<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\AssetEngine;

use allejo\stakx\Exception\UnsupportedAssetEngineException;

class AssetEngineManager
{
    /** @var array<string, AssetEngineInterface> Folder paths are stored as keys and engines as corresponding values */
    public private(set) array $foldersToWatch = [];

    /** @var AssetEngineInterface[] All registered engines */
    public private(set) array $engines = [];

    /** @var array<string, AssetEngineInterface> Extensions are stored as keys and engines as corresponding values */
    private array $enginesByExtension = [];

    /**
     * @param iterable<AssetEngineInterface> $assetEngines
     */
    public function addAssetEngines(iterable $assetEngines): void
    {
        foreach ($assetEngines as $assetEngine)
        {
            $this->addAssetEngine($assetEngine);
        }
    }

    public function addAssetEngine(AssetEngineInterface $assetEngine): void
    {
        $extensions = $assetEngine->getExtensions();

        $e = $this->engines[] = $assetEngine;

        foreach ($extensions as $extension)
        {
            $this->enginesByExtension[$extension] = $e;
        }

        $this->foldersToWatch[$assetEngine->getFolder()] = $e;
    }

    public function getEngineByExtension(string $extension): AssetEngineInterface
    {
        if (isset($this->enginesByExtension[$extension]))
        {
            return $this->enginesByExtension[$extension];
        }

        throw new UnsupportedAssetEngineException($extension, "There is no support to handle the '{$extension}' asset type.");
    }
}
