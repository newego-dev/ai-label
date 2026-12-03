<?php

declare(strict_types=1);

namespace NEWEGO\NeAiLabel\Resource;

use NEWEGO\NeAiLabel\Dto\AiLabel;
use TYPO3\CMS\Core\SingletonInterface;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Reads the badge graphics that ship with this extension.
 *
 * The file name is derived from validated enum values only, so no external input can
 * reach the file system. Contents are cached per request because the same badge is
 * usually rendered many times on one page.
 */
class IconRepository implements SingletonInterface
{
    private const ICON_PATH = 'EXT:ne_ai_label/Resources/Public/Icons/AiLabel/';

    /**
     * @var array<string, string> SVG markup, keyed by absolute path.
     */
    private array $cache = [];

    /**
     * @return string the raw SVG markup, or an empty string if there is no usable file
     */
    public function findByLabel(AiLabel $label): string
    {
        return $this->load($this->buildPath($label));
    }

    private function buildPath(AiLabel $label): string
    {
        return self::ICON_PATH . sprintf(
            'ai-%s-%s%s.svg',
            $label->getType()->value,
            $label->getStyle()->value,
            $label->isTransparent() ? '-transparent' : ''
        );
    }

    private function load(string $extPath): string
    {
        $absolutePath = GeneralUtility::getFileAbsFileName($extPath);
        if ($absolutePath === '') {
            return '';
        }

        if (!isset($this->cache[$absolutePath])) {
            $svg = is_file($absolutePath) ? trim((string)file_get_contents($absolutePath)) : '';
            $this->cache[$absolutePath] = str_starts_with($svg, '<svg ') ? $svg : '';
        }

        return $this->cache[$absolutePath];
    }
}
