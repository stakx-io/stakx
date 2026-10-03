<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Document;

enum PageViewType: string
{
    case Static = 'static';
    case Dynamic = 'dynamic';
    case Repeater = 'repeater';
}
