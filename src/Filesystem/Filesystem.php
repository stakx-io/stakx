<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Filesystem;

use allejo\stakx\Service;
use Symfony\Component\Filesystem\Exception\FileNotFoundException;
use Symfony\Component\Filesystem\Exception\IOException;

/**
 * Class Filesystem.
 *
 * This class extends Symfony's Filesystem to provide convenience functions
 */
class Filesystem extends \Symfony\Component\Filesystem\Filesystem
{
    /**
     * Build an absolute file or directory path separated by the OS specific directory separator.
     *
     */
    public function absolutePath(string|FilesystemPath ...$pathFragments): string
    {
        $first = (string)$pathFragments[0];

        if ($this->isAbsolutePath($first))
        {
            return $first;
        }

        return implode(DIRECTORY_SEPARATOR, [Service::getWorkingDirectory(), ...$pathFragments]);
    }

    /**
     * Build a file or directory path separated by the OS specific directory separator.
     *
     */
    public function appendPath(string|FilesystemPath ...$pathFragments): string
    {
        return implode(DIRECTORY_SEPARATOR, $pathFragments);
    }

    /**
     * Copy a file or folder recursively.
     *
     * @param string $originFile          The original filename
     * @param string $targetFile          The target filename
     * @param bool   $overwriteNewerFiles If true, target files newer than origin files are overwritten
     *
     * @throws FileNotFoundException When originFile doesn't exist
     * @throws IOException           When copy fails
     */
    public function copy(string $originFile, string $targetFile, bool $overwriteNewerFiles = false): void
    {
        if ($this->isDir($originFile))
        {
            if (!$this->isDir($targetFile))
            {
                mkdir($targetFile, 0o755, true);
            }

            $dir = dir($originFile);

            while (false !== $entry = $dir->read())
            {
                // Skip pointers
                if ($entry == '.' || $entry == '..')
                {
                    continue;
                }

                $this->copy("{$originFile}/{$entry}", "{$targetFile}/{$entry}", true);
            }

            $dir->close();
        }
        else
        {
            parent::copy($originFile, $targetFile, $overwriteNewerFiles);
        }
    }

    /**
     * Create an instance of stakx's File object with relative path information.
     *
     * @param string $filePath
     */
    public function createFileObject(string|FilesystemPath $filePath): File
    {
        return new File($this->absolutePath($filePath));
    }

    /**
     * Strip the current working directory from an absolute path.
     *
     * @param string $path An absolute path
     */
    public function getRelativePath(string|FilesystemPath $path): string
    {
        return str_replace(Service::getWorkingDirectory() . DIRECTORY_SEPARATOR, '', (string)$path);
    }

    /**
     * Get the name of a given file without the extension.
     *
     * @param string $filePath A file path
     */
    public function getBaseName(string|FilesystemPath $filePath): string
    {
        return pathinfo((string)$filePath, PATHINFO_FILENAME);
    }

    /**
     * Get the name of a given file.
     *
     * @param string $filePath A file path
     */
    public function getFileName(string|FilesystemPath $filePath): string
    {
        return pathinfo((string)$filePath, PATHINFO_BASENAME);
    }

    /**
     * Get the parent directory of a given file.
     *
     * @param string $filePath A file path
     */
    public function getFolderPath(string|FilesystemPath $filePath): string
    {
        return pathinfo((string)$filePath, PATHINFO_DIRNAME);
    }

    /**
     * Get the extension of a given file.
     *
     * @param string $filename A file path
     *
     * @return string The extension of the file
     */
    public function getExtension(string|FilesystemPath $filename): string
    {
        return pathinfo((string)$filename, PATHINFO_EXTENSION);
    }

    /**
     * Get the MIME type of a file.
     *
     * @param string $filePath
     *
     * @return string
     */
    public function getMimeType(string|FilesystemPath $filePath): false|string
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, (string)$filePath);
        finfo_close($finfo);

        return $mimeType;
    }

    /**
     * Check whether or not if a given path is a directory.
     *
     * @param string $folderPath
     */
    public function isDir(string|FilesystemPath $folderPath): bool
    {
        return is_dir((string)$folderPath);
    }

    /**
     * Check whether or not a given path is a file.
     *
     * @param string $filePath
     */
    public function isFile(string|FilesystemPath $filePath): bool
    {
        return is_file((string)$filePath);
    }

    /**
     * Check whether a given file path is a symlink.
     *
     * @param string $filePath
     */
    public function isSymlink(string|FilesystemPath $filePath): bool
    {
        return is_link((string)$filePath);
    }

    /**
     * Get the full path to the file without the extension.
     *
     * @param string $filename A file path
     */
    public function removeExtension(string|FilesystemPath $filename): string
    {
        return $this->appendPath(
            $this->getFolderPath($filename),
            $this->getBaseName($filename)
        );
    }

    public function path(string|FilesystemPath $path): FilesystemPath
    {
        return new FilesystemPath($path);
    }

    public function getInternalResource(string $name): false|string
    {
        $path = new FilesystemPath(__DIR__ . '/../Resources/' . $name);

        return file_get_contents((string)$path);
    }

    /**
     * A vfsStream friendly way of getting the realpath() of something.
     *
     * @param string $path
     */
    public function realpath(string|FilesystemPath $path): false|string
    {
        return $this->isVFS($path) ? (string)$path : realpath((string)$path);
    }

    /**
     * Check whether a given path is on the virtual filesystem.
     *
     * @param string $path
     */
    public function isVFS(string|FilesystemPath $path): bool
    {
        return str_starts_with((string)$path, 'vfs://');
    }
}
