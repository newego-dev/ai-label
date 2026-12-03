<?php

declare(strict_types=1);

namespace NEWEGO\NeAiLabel\Tests\Unit\Rendering;

use NEWEGO\NeAiLabel\Rendering\MediaFileResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Resource\FileInterface;
use TYPO3\CMS\Extbase\Service\ImageService;

final class MediaFileResolverTest extends TestCase
{
    private ImageService&MockObject $imageService;
    private MediaFileResolver $subject;

    protected function setUp(): void
    {
        $this->imageService = $this->createMock(ImageService::class);
        $this->subject = new MediaFileResolver($this->imageService);
    }

    #[Test]
    public function argumentsWithoutAnyFileReferenceResolveToNothing(): void
    {
        $this->imageService->expects(self::never())->method('getImage');

        self::assertNull($this->subject->resolve([]));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function externalUrlProvider(): array
    {
        return [
            'https' => ['https://example.org/a.jpg'],
            'http' => ['http://example.org/a.jpg'],
            'protocol relative' => ['//example.org/a.jpg'],
        ];
    }

    #[Test]
    #[DataProvider('externalUrlProvider')]
    public function externalUrlsAreLeftToTheViewHelper(string $src): void
    {
        $this->imageService->expects(self::never())->method('getImage');

        self::assertNull($this->subject->resolve(['src' => $src]));
    }

    #[Test]
    public function imageArgumentIsPreferredOverSrc(): void
    {
        $file = $this->createMock(FileInterface::class);
        $this->imageService->expects(self::once())
            ->method('getImage')
            ->with('', $file, false)
            ->willReturn($file);

        self::assertSame($file, $this->subject->resolve(['image' => $file]));
    }

    #[Test]
    public function aFileGivenAsStringIsTreatedAsIdentifier(): void
    {
        $file = $this->createMock(FileInterface::class);
        $this->imageService->expects(self::once())
            ->method('getImage')
            ->with('1:/user_upload/a.jpg', null, false)
            ->willReturn($file);

        self::assertSame($file, $this->subject->resolve(['file' => '1:/user_upload/a.jpg']));
    }

    #[Test]
    public function treatIdAsReferenceIsPassedThrough(): void
    {
        $file = $this->createMock(FileInterface::class);
        $this->imageService->expects(self::once())
            ->method('getImage')
            ->with('42', null, true)
            ->willReturn($file);

        self::assertSame($file, $this->subject->resolve(['src' => '42', 'treatIdAsReference' => true]));
    }

    #[Test]
    public function anUnresolvableFileCostsTheLabelButNotThePage(): void
    {
        $this->imageService->method('getImage')->willThrowException(new \RuntimeException('gone', 1700000000));

        self::assertNull($this->subject->resolve(['src' => '1:/missing.jpg']));
    }
}
