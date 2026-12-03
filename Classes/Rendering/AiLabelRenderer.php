<?php

declare(strict_types=1);

namespace NEWEGO\NeAiLabel\Rendering;

use NEWEGO\NeAiLabel\Context\FrontendContext;
use NEWEGO\NeAiLabel\Dto\AiLabel;
use TYPO3Fluid\Fluid\Core\Rendering\RenderingContextInterface;

/**
 * Entry point for ViewHelpers and decorators: looks up the label of a file or a record
 * and hands back the finished markup.
 *
 * The work itself belongs to the collaborators; this class only decides which of them is
 * asked, and in which order.
 */
class AiLabelRenderer
{
    /**
     * Media tags a badge can be attached to. Anything else is returned untouched.
     */
    private const SUPPORTED_TAGS = ['<img', '<video', '<audio', '<iframe'];

    public function __construct(
        private readonly FrontendContext $frontendContext,
        private readonly MediaFileResolver $fileResolver,
        private readonly AiLabelResolver $labelResolver,
        private readonly AiLabelRecordProvider $recordProvider,
        private readonly BadgeRenderer $badgeRenderer,
    ) {
    }

    /**
     * Wraps a rendered media tag with the badge of its file, if that file is labelled.
     *
     * @param array<string, mixed> $arguments ViewHelper arguments of the decorated ViewHelper
     */
    public function wrapMedia(string $html, array $arguments, ?RenderingContextInterface $renderingContext): string
    {
        if (!$this->isSupportedMediaTag($html)) {
            return $html;
        }

        $label = $this->resolveMediaLabel($arguments, $renderingContext);
        if ($label === null) {
            return $html;
        }

        $badge = $this->badgeRenderer->render($label);

        return $badge === '' ? $html : $this->badgeRenderer->wrap($html, $badge, $label);
    }

    /**
     * Badge of a file, for templates that build their media tag by hand.
     *
     * @param array<string, mixed> $arguments ViewHelper arguments
     */
    public function renderMediaBadge(array $arguments, ?RenderingContextInterface $renderingContext): string
    {
        $label = $this->resolveMediaLabel($arguments, $renderingContext);

        return $label === null ? '' : $this->badgeRenderer->render($label);
    }

    /**
     * Badge of a page or of any record of a table registered through AiLabelTca.
     *
     * @param int $uid 0 falls back to the current page, which only makes sense for pages
     */
    public function renderRecordBadge(
        string $table,
        int $uid,
        ?RenderingContextInterface $renderingContext,
    ): string {
        $request = $this->frontendContext->resolveFrontendRequest($renderingContext);
        if ($request === null) {
            return '';
        }

        $row = $table === 'pages' && $uid <= 0
            ? $this->recordProvider->getCurrentPageRow($request)
            : $this->recordProvider->getRow($table, $uid, $request);
        if ($row === null) {
            return '';
        }

        $label = $this->labelResolver->resolveRecord($table, $row, $request);

        return $label === null ? '' : $this->badgeRenderer->render($label);
    }

    /**
     * @param array<string, mixed> $arguments
     */
    private function resolveMediaLabel(
        array $arguments,
        ?RenderingContextInterface $renderingContext,
    ): ?AiLabel {
        $request = $this->frontendContext->resolveFrontendRequest($renderingContext);
        if ($request === null) {
            return null;
        }

        $file = $this->fileResolver->resolve($arguments);

        return $file === null ? null : $this->labelResolver->resolve($file, $request);
    }

    private function isSupportedMediaTag(string $html): bool
    {
        $html = ltrim($html);
        foreach (self::SUPPORTED_TAGS as $tag) {
            if (str_starts_with($html, $tag)) {
                return true;
            }
        }

        return false;
    }
}
