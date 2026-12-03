<?php

declare(strict_types=1);

namespace NEWEGO\NeAiLabel\ViewHelpers\Decorator;

use NEWEGO\NeAiLabel\Rendering\AiLabelRenderer;
use TYPO3Fluid\Fluid\Core\Compiler\TemplateCompiler;
use TYPO3Fluid\Fluid\Core\Parser\SyntaxTree\ViewHelperNode;
use TYPO3Fluid\Fluid\Core\Rendering\RenderingContextInterface;
use TYPO3Fluid\Fluid\Core\ViewHelper\ViewHelperInterface;

/**
 * Appends the AI label to whatever the decorated media ViewHelper rendered.
 *
 * Registered as a Symfony decorator for f:image and f:media. Decoration chains, so other
 * extensions decorating the same ViewHelper keep working. Everything except the rendered
 * output is passed through unchanged, which means a conflict can only ever cost the
 * label, never break the markup.
 *
 * convert() is delegated on purpose: the inner ViewHelper writes its own class name into
 * the compiled template, and the container resolves that name back to this decorator.
 */
final class MediaViewHelperDecorator implements ViewHelperInterface
{
    private ?RenderingContextInterface $renderingContext = null;

    /**
     * @var array<string, mixed>
     */
    private array $arguments = [];

    public function __construct(
        private readonly ViewHelperInterface $inner,
        private readonly AiLabelRenderer $renderer,
    ) {
    }

    public function initializeArgumentsAndRender()
    {
        $rendered = $this->inner->initializeArgumentsAndRender();
        if (!is_string($rendered)) {
            return $rendered;
        }

        return $this->renderer->wrapMedia($rendered, $this->arguments, $this->renderingContext);
    }

    // The setters of ViewHelperInterface declare no return type and return nothing, so
    // they are narrowed to void here instead of passing a null through.

    public function setArguments(array $arguments): void
    {
        $this->arguments = $arguments;

        $this->inner->setArguments($arguments);
    }

    public function setRenderingContext(RenderingContextInterface $renderingContext): void
    {
        $this->renderingContext = $renderingContext;

        $this->inner->setRenderingContext($renderingContext);
    }

    public function prepareArguments()
    {
        return $this->inner->prepareArguments();
    }

    public function getContentArgumentName(): ?string
    {
        return $this->inner->getContentArgumentName();
    }

    public function setChildNodes(array $nodes): void
    {
        $this->inner->setChildNodes($nodes);
    }

    public function setViewHelperNode(ViewHelperNode $node): void
    {
        $this->inner->setViewHelperNode($node);
    }

    public function handleAdditionalArguments(array $arguments): void
    {
        $this->inner->handleAdditionalArguments($arguments);
    }

    public function validateAdditionalArguments(array $arguments): void
    {
        $this->inner->validateAdditionalArguments($arguments);
    }

    public function setRenderChildrenClosure(\Closure $renderChildrenClosure): void
    {
        $this->inner->setRenderChildrenClosure($renderChildrenClosure);
    }

    public function convert(TemplateCompiler $templateCompiler): array
    {
        return $this->inner->convert($templateCompiler);
    }

    public function isChildrenEscapingEnabled()
    {
        return $this->inner->isChildrenEscapingEnabled();
    }

    public function isOutputEscapingEnabled()
    {
        return $this->inner->isOutputEscapingEnabled();
    }

    /**
     * Not part of ViewHelperInterface, but AbstractViewHelper offers it. Passed through
     * defensively in case Fluid starts calling it.
     */
    public function resetState(): void
    {
        if (method_exists($this->inner, 'resetState')) {
            $this->inner->resetState();
        }
    }
}
