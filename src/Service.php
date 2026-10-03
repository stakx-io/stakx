<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx;

abstract class Service
{
    protected static ?string $workingDirectory = null;

    protected static int $runTimeStatus = 0;

    /** @var array<string, mixed> */
    protected static array $options = [];

    public static function setOption(string $key, mixed $value): void
    {
        self::$options[$key] = $value;
    }

    public static function getOption(string $key): mixed
    {
        return self::$options[$key] ?? null;
    }

    public static function hasRunTimeFlag(int $status): bool
    {
        return (self::$runTimeStatus & $status) !== 0;
    }

    public static function setRuntimeFlag(int $status): void
    {
        self::$runTimeStatus |= $status;
    }

    public static function removeRuntimeFlag(int $status): void
    {
        self::$runTimeStatus &= ~$status;
    }

    public static function resetRuntimeFlags(): void
    {
        self::$runTimeStatus = 0;
    }

    public static function getWorkingDirectory(): string
    {
        if (!self::$workingDirectory)
        {
            return (string)getcwd();
        }

        return self::$workingDirectory;
    }

    public static function setWorkingDirectory(?string $directory): void
    {
        self::$workingDirectory = $directory;
    }
}
