<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx;

abstract class RuntimeStatus
{
    public const int BOOT_WITHOUT_CLEAN = 1;

    public const int COMPILER_PRESERVE_CASE = 2;

    public const int IN_SAFE_MODE = 4;

    public const int IN_PROFILE_MODE = 8;

    public const int IN_SERVE_MODE = 128;

    public const int USING_CACHE = 16;

    public const int USING_DRAFTS = 32;

    public const int USING_HIGHLIGHTER = 64;

    public const int USING_LINE_NUMBERS = 256;
}
