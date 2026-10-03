<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx;

/**
 * The Symfony Console output styles used by the Logger for each log level.
 */
enum LogStyle: string
{
    case Info = 'info';
    case Error = 'error';
}
