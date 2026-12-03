<?php

declare(strict_types=1);

namespace NEWEGO\NeAiLabel\Rendering;

use NEWEGO\NeAiLabel\Dto\AiLabel;
use NEWEGO\NeAiLabel\Resource\IconRepository;

/**
 * Turns a label into the badge markup: the shipped SVG plus its accessible name.
 */
class BadgeRenderer
{
    private const ESCAPE_FLAGS = ENT_QUOTES | ENT_SUBSTITUTE;

    public function __construct(
        private readonly IconRepository $iconRepository,
    ) {
    }

    /**
     * @return string the badge markup, or an empty string if the icon is missing
     */
    public function render(AiLabel $label): string
    {
        $svg = $this->iconRepository->findByLabel($label);
        if ($svg === '') {
            return '';
        }

        $rootTagEnd = strpos($svg, '>');
        if ($rootTagEnd === false) {
            return '';
        }

        $text = htmlspecialchars($label->getText(), self::ESCAPE_FLAGS);

        return $this->addTitleChild($this->addRootAttributes($svg, $label, $text), $text);
    }

    /**
     * Wraps already rendered media markup so the badge can be positioned over it.
     */
    public function wrap(string $html, string $badge, AiLabel $label): string
    {
        return sprintf(
            '<span class="%s" data-ai-label="%s">%s%s</span>',
            htmlspecialchars(implode(' ', $label->getCssClasses()), self::ESCAPE_FLAGS),
            htmlspecialchars($label->getType()->value, self::ESCAPE_FLAGS),
            $html,
            $badge
        );
    }

    /**
     * aria-label carries the accessible name, the title attribute the tooltip.
     *
     * @param string $text already escaped label text
     */
    private function addRootAttributes(string $svg, AiLabel $label, string $text): string
    {
        return substr_replace(
            $svg,
            sprintf(
                // The type is carried on the badge itself so the notice can be reduced to
                // the types actually present, which only the DOM knows: page cache and non
                // cacheable plugins make a server side count unreliable.
                '<svg class="ne-ai-label__icon" data-ai-label-type="%2$s" role="img" focusable="false"'
                . ' aria-label="%1$s" title="%1$s" ',
                $text,
                htmlspecialchars($label->getType()->value, self::ESCAPE_FLAGS)
            ),
            0,
            strlen('<svg ')
        );
    }

    /**
     * The <title> child is the SVG counterpart of an alt attribute, which <svg> has not.
     *
     * @param string $text already escaped label text
     */
    private function addTitleChild(string $svg, string $text): string
    {
        $rootTagEnd = strpos($svg, '>');
        if ($rootTagEnd === false) {
            return $svg;
        }

        return substr_replace($svg, '<title>' . $text . '</title>', $rootTagEnd + 1, 0);
    }
}
