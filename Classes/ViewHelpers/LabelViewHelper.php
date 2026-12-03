<?php

declare(strict_types=1);

namespace NEWEGO\NeAiLabel\ViewHelpers;

use NEWEGO\NeAiLabel\Rendering\AiLabelRenderer;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/**
 * Renders the AI label badge, without a wrapper element.
 *
 * For a file, needed only in templates that build their media tag by hand and are
 * therefore not covered by the ViewHelper decorators, e.g. a raw <video> element. The
 * surrounding element has to be positioned (position: relative):
 *
 *     <neai:label file="{data.video.0}"/>
 *
 * For a page or a record of a table registered through AiLabelTca, this is the only way
 * to output the badge, because there is no media tag to hook into:
 *
 *     <neai:label table="pages"/>
 *     <neai:label table="tx_news_domain_model_news" uid="{newsItem.uid}"/>
 */
final class LabelViewHelper extends AbstractViewHelper
{
    /**
     * The badge is markup and already escaped internally.
     *
     * @var bool
     */
    protected $escapeOutput = false;

    public function __construct(
        private readonly AiLabelRenderer $renderer,
    ) {
    }

    public function initializeArguments(): void
    {
        $this->registerArgument(
            'file',
            'mixed',
            'a FAL object (File, FileReference or Extbase FileReference) or a file identifier',
            false
        );
        $this->registerArgument(
            'src',
            'string',
            'a path to a file, a combined FAL identifier or an uid, alternative to "file"',
            false,
            ''
        );
        $this->registerArgument(
            'table',
            'string',
            'table of a labelled record, e.g. "pages", alternative to "file"',
            false,
            ''
        );
        $this->registerArgument(
            'uid',
            'int',
            'uid of the labelled record, omit for the current page',
            false,
            0
        );
    }

    public function render(): string
    {
        $table = (string)$this->arguments['table'];

        return $table === ''
            ? $this->renderer->renderMediaBadge($this->arguments, $this->renderingContext)
            : $this->renderer->renderRecordBadge($table, (int)$this->arguments['uid'], $this->renderingContext);
    }
}
