<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Templating\Twig\Extension;

use allejo\stakx\Filesystem\FilesystemLoader as fs;
use allejo\stakx\Service;
use Symfony\Component\Filesystem\Exception\FileNotFoundException;

abstract class AbstractFilesystemTwigExtension extends AbstractTwigExtension
{
    /**
     * Resolve a path relative to the template currently being compiled, ensuring it is inside the website.
     *
     * @throws FileNotFoundException
     */
    protected function resolvePath(string $location): string
    {
        $path = fs::appendPath(fs::getFolderPath(Service::getOption('currentTemplate')), $location);

        if (is_file($path))
        {
            $path = (string)realpath($path);
        }

        if (!str_starts_with($path, Service::getWorkingDirectory()))
        {
            throw new FileNotFoundException(sprintf(
                "The '%s' file could not be found or is outside the website working directory",
                $location
            ));
        }

        return $path;
    }
}
