<?php

declare(strict_types=1);

namespace NEWEGO\NeAiLabel\Dto;

use NEWEGO\NeAiLabel\Domain\AiLabelStyle;
use NEWEGO\NeAiLabel\Domain\AiLabelType;

/**
 * Everything needed to render one AI label. Mutable on purpose: listeners of
 * ModifyAiLabelEvent adjust it instead of overriding classes.
 */
final class AiLabel
{
    /**
     * @param string[] $additionalCssClasses
     */
    public function __construct(
        private AiLabelType $type,
        private AiLabelStyle $style,
        private bool $transparent,
        private string $text,
        private array $additionalCssClasses = [],
    ) {
    }

    public function getType(): AiLabelType
    {
        return $this->type;
    }

    public function setType(AiLabelType $type): void
    {
        $this->type = $type;
    }

    public function getStyle(): AiLabelStyle
    {
        return $this->style;
    }

    public function setStyle(AiLabelStyle $style): void
    {
        $this->style = $style;
    }

    public function isTransparent(): bool
    {
        return $this->transparent;
    }

    public function setTransparent(bool $transparent): void
    {
        $this->transparent = $transparent;
    }

    public function getText(): string
    {
        return $this->text;
    }

    public function setText(string $text): void
    {
        $this->text = $text;
    }

    /**
     * @return string[]
     */
    public function getAdditionalCssClasses(): array
    {
        return $this->additionalCssClasses;
    }

    /**
     * @param string[] $additionalCssClasses
     */
    public function setAdditionalCssClasses(array $additionalCssClasses): void
    {
        $this->additionalCssClasses = $additionalCssClasses;
    }

    /**
     * @return string[]
     */
    public function getCssClasses(): array
    {
        $classes = [
            'ne-ai-label',
            'ne-ai-label--' . $this->type->value,
            'ne-ai-label--' . $this->style->value,
        ];
        if ($this->transparent) {
            $classes[] = 'ne-ai-label--transparent';
        }

        return array_values(array_unique([...$classes, ...$this->additionalCssClasses]));
    }
}
