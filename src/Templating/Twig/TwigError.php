<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\Templating\Twig;

use allejo\stakx\Templating\TemplateErrorInterface;
use Exception;
use Twig\Error\Error;
use Twig\Source;

class TwigError extends Exception implements TemplateErrorInterface
{
    private $content;

    private $relativeFilePath;

    private $name;

    public function __construct(private readonly Error $error)
    {
        $this->message = $this->error->getRawMessage();
    }

    public function getTemplateLine(): int
    {
        return $this->error->getTemplateLine();
    }

    public function setTemplateLine($lineNumber): static
    {
        $this->error->setTemplateLine($lineNumber);

        return $this;
    }

    public function getContent()
    {
        return $this->content;
    }

    public function setContent($content): static
    {
        $this->content = $content;

        return $this;
    }

    public function getName()
    {
        return $this->name;
    }

    public function setName($name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getRelativeFilePath()
    {
        return $this->relativeFilePath;
    }

    public function setRelativeFilePath($filePath): static
    {
        $this->relativeFilePath = $filePath;

        return $this;
    }

    public function buildException(): void
    {
        $this->error->setSourceContext(new Source(
            $this->content,
            $this->name,
            $this->relativeFilePath
        ));
    }
}
