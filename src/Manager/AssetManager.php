<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Manager;

use allejo\stakx\Filesystem\File;
use allejo\stakx\Filesystem\FileExplorerDefinition;
use allejo\stakx\Filesystem\FilesystemLoader as fs;
use allejo\stakx\Filesystem\Folder;
use allejo\stakx\Filesystem\WritableFolder;
use allejo\stakx\Service;
use Exception;
use Override;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

class AssetManager extends TrackingManager
{
    /**
     * The location of where to write files to.
     */
    protected WritableFolder $outputDirectory;

    /**
     * Files or patterns to exclude from copying.
     *
     * @var string[]
     */
    protected array $excludes = [];

    /**
     * Files or patterns to ensure are copied regardless of excluded patterns.
     *
     * @var string[]
     */
    protected array $includes = [];

    /** @var array<string, File> */
    protected array $explicitAssets = [];

    public function __construct(protected EventDispatcherInterface $eventDispatcher, protected LoggerInterface $logger)
    {
    }

    public function addExplicitAsset(string $permalink, File $file): void
    {
        $this->explicitAssets[$permalink] = $file;
    }

    public function getExplicitAsset(string $permalink): ?File
    {
        return $this->explicitAssets[$permalink] ?? null;
    }

    /**
     * @param string[] $includes
     * @param string[] $excludes
     */
    public function configureFinder(array $includes = [], array $excludes = []): void
    {
        $this->excludes = $excludes;
        $this->includes = $includes;
    }

    /**
     * Set the target directory of where files should be written to.
     */
    public function setFolder(WritableFolder $directory): void
    {
        $this->outputDirectory = $directory;
    }

    /**
     * Copy all of the assets.
     */
    public function copyFiles(): void
    {
        $this->logger->notice('Copying manual assets...');

        foreach ($this->explicitAssets as $targetPath => $manualAsset)
        {
            $this->handleTrackableItem($manualAsset, [
                'prefix' => '',
                'siteTargetPath' => $targetPath,
            ]);
        }

        $this->logger->notice('Copying asset files...');

        $folder = new Folder(Service::getWorkingDirectory());
        $def = new FileExplorerDefinition($folder);
        $def->includes = $this->includes;
        $def->excludes = array_merge(
            ['_themes'],
            $this->excludes
        );

        $this->scanTrackableItems($def, [
            'prefix' => '',
        ]);
    }

    /**
     * @param array<string, mixed> $options
     */
    #[Override]
    protected function handleTrackableItem(File $file, array $options = []): ?File
    {
        if (!$file->exists())
        {
            return null;
        }

        $filePath = $file->getRealPath();
        $pathToStrip = fs::appendPath(Service::getWorkingDirectory(), $options['prefix']);

        if (isset($options['siteTargetPath']))
        {
            $siteTargetPath = $options['siteTargetPath'];
        }
        else
        {
            $siteTargetPath = ltrim(str_replace($pathToStrip, '', $filePath), DIRECTORY_SEPARATOR);
        }

        try
        {
            $this->addFileToTracker($file);
            $this->saveTrackerOptions($file->getRelativeFilePath(), $options);

            $this->outputDirectory->copyFile($filePath, $siteTargetPath);
            $this->logger->info('Copying file: {file}...', [
                'file' => $file->getRelativeFilePath(),
            ]);
        }
        catch (Exception $e)
        {
            $this->logger->error($e->getMessage());
        }

        return $file;
    }
}
