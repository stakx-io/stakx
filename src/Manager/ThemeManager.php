<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Manager;

use allejo\stakx\Filesystem\FileExplorerDefinition;
use allejo\stakx\Filesystem\FilesystemLoader as fs;
use allejo\stakx\Filesystem\Folder;
use Override;
use Psr\Log\LoggerInterface;
use Symfony\Component\Filesystem\Exception\FileNotFoundException;
use Symfony\Component\Yaml\Yaml;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

class ThemeManager extends AssetManager
{
    public const string THEME_FOLDER = '_themes';

    public const string THEME_DEFINITION_FILE = 'stakx-theme.yml';

    private readonly string $themeFolderRelative;

    private readonly string $themeFolder;

    private readonly string $themeFile;

    /** @var array{exclude: string[], include: string[]} */
    private array $themeData;

    public function __construct(private readonly string $themeName, EventDispatcherInterface $eventDispatcher, LoggerInterface $logger)
    {
        parent::__construct($eventDispatcher, $logger);

        $this->themeFolderRelative = fs::appendPath(self::THEME_FOLDER, $themeName);
        $this->themeFolder = fs::absolutePath(self::THEME_FOLDER, $themeName);
        $this->themeFile = fs::appendPath($this->themeFolder, self::THEME_DEFINITION_FILE);
        $this->themeData = [
            'exclude' => [
                // Ignore underscore directories inside of our theme folder
                sprintf('/_themes\/%s\/_/', $this->themeName),
            ],
            'include' => [],
        ];

        if (!fs::exists($this->themeFolder))
        {
            throw new FileNotFoundException("The '{$themeName}' theme folder could not be found.'");
        }

        if (fs::exists($this->themeFile))
        {
            $themeData = Yaml::parse(file_get_contents($this->themeFile));

            $this->themeData = array_merge_recursive($this->themeData, $themeData);
        }

        foreach ($this->themeData['include'] as &$include)
        {
            $include = fs::appendPath($this->themeFolder, $include);
        }
    }

    #[Override]
    public function copyFiles(): void
    {
        $this->logger->notice('Copying theme files...');

        $folder = new Folder($this->themeFolder);

        $def = new FileExplorerDefinition($folder);
        $def->includes = array_merge(
            $this->includes,
            $this->themeData['include']
        );
        $def->excludes = array_merge(
            $this->excludes,
            $this->themeData['exclude']
        );

        $this->scanTrackableItems($def, [
            'prefix' => $this->themeFolderRelative,
        ]);
    }
}
