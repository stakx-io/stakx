<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Filesystem;

/**
 * Static proxy to a shared {@see Filesystem} instance.
 *
 * @method static string         absolutePath(string|FilesystemPath ...$pathFragments)                                                                          Build an absolute file or directory path separated by the OS specific directory separator.
 * @method static string         appendPath(string|FilesystemPath ...$pathFragments)                                                                            Build a file or directory path separated by the OS specific directory separator.
 * @method static void           copy(string $originFile, string $targetFile, bool $overwriteNewerFiles = false)                                                Copy a file or folder recursively.
 * @method static bool           exists(string|iterable<string> $files)                                                                                         Check whether a given file path exists or not.
 * @method static string         getExtension(string|FilesystemPath $filename)                                                                                  Get the extension of a given file.
 * @method static string         getFileName(string|FilesystemPath $filePath)                                                                                   Get the name of a given file.
 * @method static string         getFolderPath(string|FilesystemPath $filePath)                                                                                 Get the parent directory of a given file.
 * @method static false|string   getInternalResource(string $name)                                                                                              Get the contents of a stakx resource file.
 * @method static string         getRelativePath(string|FilesystemPath $path)                                                                                   Strip the current working directory from an absolute path.
 * @method static bool           isAbsolutePath(string $file)                                                                                                   Check whether a given path is absolute.
 * @method static bool           isVFS(string|FilesystemPath $path)                                                                                             Check whether a given path is on the virtual filesystem.
 * @method static void           mkdir(string|iterable<string> $dirs, int $mode = 0o777)                                                                        Create a directory recursively.
 * @method static FilesystemPath path(string|FilesystemPath $path)                                                                                              Build a cross-platform ready filesystem path.
 * @method static false|string   realpath(string|FilesystemPath $path)                                       A vfsStream friendly way of getting the realpath() of something.
 * @method static void           remove(string|iterable<string> $files)                                                                                         Remove files or directories.
 * @method static string         removeExtension(string|FilesystemPath $filename)                                                                               Get the full path to the file without the extension.
 */
abstract class FilesystemLoader
{
    private static ?Filesystem $fs = null;

    /**
     * @param array<int, mixed> $arguments
     */
    public static function __callStatic(string $name, array $arguments): mixed
    {
        self::$fs ??= new Filesystem();

        return self::$fs->{$name}(...$arguments);
    }
}
