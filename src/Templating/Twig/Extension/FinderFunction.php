<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Templating\Twig\Extension;

use allejo\stakx\Filesystem\FilesystemLoader as fs;
use Override;
use Symfony\Component\Finder\Finder;
use Twig\TwigFunction;

class FinderFunction extends AbstractFilesystemTwigExtension implements TwigFunctionInterface
{
    public function __invoke(string $folderLocation): Finder
    {
        $this->resolvePath($folderLocation);

        $finder = new Finder();
        $finder->in(fs::absolutePath($folderLocation));

        return $finder;
    }

    public static function get(): TwigFunction
    {
        return new TwigFunction('finder', new self());
    }

    #[Override]
    public static function disableInSafeMode(): bool
    {
        return true;
    }
}
