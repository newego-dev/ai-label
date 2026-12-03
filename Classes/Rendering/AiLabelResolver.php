<?php

declare(strict_types=1);

namespace NEWEGO\NeAiLabel\Rendering;

use NEWEGO\NeAiLabel\Domain\AiLabelStyle;
use NEWEGO\NeAiLabel\Domain\AiLabelType;
use NEWEGO\NeAiLabel\Dto\AiLabel;
use NEWEGO\NeAiLabel\Event\ModifyAiLabelEvent;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Resource\FileInterface;
use TYPO3\CMS\Core\Resource\FileReference;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;

/**
 * Reads the AI labelling from a file or a record and turns it into a renderable value object.
 */
class AiLabelResolver
{
    private const LLL = 'LLL:EXT:ne_ai_label/Resources/Private/Language/locallang.xlf:';

    /**
     * Field names are identical for files, pages and records, which is what keeps this
     * one code path valid for all of them.
     */
    public const FIELD_TYPE = 'tx_neailabel_type';
    public const FIELD_STYLE = 'tx_neailabel_style';
    public const FIELD_TRANSPARENT = 'tx_neailabel_transparent';
    public const FIELD_TEXT = 'tx_neailabel_text';

    public function __construct(
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly LanguageServiceFactory $languageServiceFactory,
    ) {
    }

    public function resolve(FileInterface $file, ServerRequestInterface $request): ?AiLabel
    {
        // The labelling belongs to the image itself, not to the way it is used, so a
        // reference is always reduced to its original file.
        $originalFile = $file instanceof FileReference ? $file->getOriginalFile() : $file;

        $label = $this->buildLabel($this->readFileProperties($originalFile), $request);

        $event = $this->eventDispatcher->dispatch(
            new ModifyAiLabelEvent($label, $originalFile, $request)
        );

        return $event instanceof ModifyAiLabelEvent ? $event->getLabel() : $label;
    }

    /**
     * @param array<string, mixed> $row a record holding the tx_neailabel_* fields
     */
    public function resolveRecord(string $table, array $row, ServerRequestInterface $request): ?AiLabel
    {
        $label = $this->buildLabel($row, $request);

        $event = $this->eventDispatcher->dispatch(
            new ModifyAiLabelEvent($label, null, $request, $table, $row)
        );

        return $event instanceof ModifyAiLabelEvent ? $event->getLabel() : $label;
    }

    /**
     * @param array<string, mixed> $values
     */
    private function buildLabel(array $values, ServerRequestInterface $request): ?AiLabel
    {
        $type = AiLabelType::tryFrom((string)($values[self::FIELD_TYPE] ?? ''));
        if ($type === null) {
            return null;
        }

        // Unknown or empty style values fall back to the default instead of skipping the
        // label: the legally relevant marking must not disappear because of a bad value.
        $style = AiLabelStyle::tryFrom((string)($values[self::FIELD_STYLE] ?? ''))
            ?? AiLabelStyle::Black;

        $text = trim((string)($values[self::FIELD_TEXT] ?? ''));
        if ($text === '') {
            $text = $this->getDefaultText($type, $request);
        }

        return new AiLabel(
            $type,
            $style,
            (bool)($values[self::FIELD_TRANSPARENT] ?? false),
            $text
        );
    }

    /**
     * Metadata is not available for every file object, e.g. files referenced by an
     * EXT: path are not indexed at all.
     *
     * @return array<string, mixed>
     */
    private function readFileProperties(FileInterface $file): array
    {
        $values = [];
        foreach ([self::FIELD_TYPE, self::FIELD_STYLE, self::FIELD_TRANSPARENT, self::FIELD_TEXT] as $field) {
            try {
                $values[$field] = $file->hasProperty($field) ? $file->getProperty($field) : null;
            } catch (\Throwable) {
                $values[$field] = null;
            }
        }

        return $values;
    }

    private function getDefaultText(AiLabelType $type, ServerRequestInterface $request): string
    {
        $siteLanguage = $request->getAttribute('language');
        $languageService = $siteLanguage instanceof SiteLanguage
            ? $this->languageServiceFactory->createFromSiteLanguage($siteLanguage)
            : $this->languageServiceFactory->create('default');

        return $languageService->sL(self::LLL . $type->textKey());
    }
}
