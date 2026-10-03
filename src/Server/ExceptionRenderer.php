<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Server;

use allejo\stakx\Compilation\Compiler;
use allejo\stakx\Filesystem\FilesystemLoader as fs;
use allejo\stakx\Templating\TemplateErrorInterface;
use Throwable;

class ExceptionRenderer
{
    public static function render(Throwable $exception, Compiler $compiler): string
    {
        $message = [];

        $source = (string)fs::getInternalResource('error.html.twig');
        $template = $compiler->getTemplateBridge()->createTemplate($source);

        if ($exception instanceof TemplateErrorInterface)
        {
            $message = [
                sprintf('File: %s:%d', $exception->getRelativeFilePath(), $exception->getTemplateLine()),
            ];
        }

        $message[] = $exception->getMessage();

        return $template->render([
            'error_title' => 'Internal Server Error (500)',
            'error_exception' => $exception::class,
            'error_message' => implode("\n\n", $message),
            'error_trace' => $exception->getTraceAsString(),
        ]);
    }
}
