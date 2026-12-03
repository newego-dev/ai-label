<?php

declare(strict_types=1);

namespace NEWEGO\NeAiLabel\Event;

use NEWEGO\NeAiLabel\Dto\AiLabel;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Resource\FileInterface;

/**
 * Fired after the label was resolved and before it is rendered.
 *
 * This is the extension point for projects that need different icons, texts or no label at
 * all for certain content: set a modified label or null instead of overriding classes.
 *
 * Either the file or the table/row pair is set, depending on where the label came from.
 */
final class ModifyAiLabelEvent
{
    /**
     * @param array<string, mixed>|null $row
     */
    public function __construct(
        private ?AiLabel $label,
        private readonly ?FileInterface $file,
        private readonly ServerRequestInterface $request,
        private readonly ?string $table = null,
        private readonly ?array $row = null,
    ) {
    }

    public function getLabel(): ?AiLabel
    {
        return $this->label;
    }

    /**
     * Pass null to suppress the label for this content.
     */
    public function setLabel(?AiLabel $label): void
    {
        $this->label = $label;
    }

    /**
     * The original file the label belongs to, never a file reference. Null for records.
     */
    public function getFile(): ?FileInterface
    {
        return $this->file;
    }

    /**
     * Table of the labelled record, null for files.
     */
    public function getTable(): ?string
    {
        return $this->table;
    }

    /**
     * Row of the labelled record, null for files.
     *
     * @return array<string, mixed>|null
     */
    public function getRow(): ?array
    {
        return $this->row;
    }

    public function getRequest(): ServerRequestInterface
    {
        return $this->request;
    }
}
