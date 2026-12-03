<?php

declare(strict_types=1);

namespace NEWEGO\NeAiLabel\Rendering;

use TYPO3\CMS\Core\Resource\FileInterface;
use TYPO3\CMS\Extbase\Service\ImageService;

/**
 * Turns the arguments of a media ViewHelper into the file they render.
 *
 * The argument names differ per ViewHelper, which is the only reason this mapping exists
 * as a class of its own: f:image uses image/src, f:media and neai:label use file.
 */
class MediaFileResolver
{
    public function __construct(
        private readonly ImageService $imageService,
    ) {
    }

    /**
     * @param array<string, mixed> $arguments ViewHelper arguments
     */
    public function resolve(array $arguments): ?FileInterface
    {
        $file = $arguments['image'] ?? $arguments['file'] ?? null;
        $src = (string)($arguments['src'] ?? '');

        if (is_string($file)) {
            $src = $file;
            $file = null;
        }

        if ($file === null && $src === '') {
            return null;
        }

        // External URLs are passed through untouched by the media ViewHelpers as well.
        if ($file === null && $this->isExternalUrl($src)) {
            return null;
        }

        try {
            return $this->imageService->getImage($src, $file, (bool)($arguments['treatIdAsReference'] ?? false));
        } catch (\Throwable) {
            return null;
        }
    }

    private function isExternalUrl(string $src): bool
    {
        return preg_match('#^(https?:)?//#', $src) === 1;
    }
}
