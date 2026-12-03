<?php

declare(strict_types=1);

namespace NEWEGO\NeAiLabel\Tests\Unit\Rendering;

use NEWEGO\NeAiLabel\Context\FrontendContext;
use NEWEGO\NeAiLabel\Domain\AiLabelStyle;
use NEWEGO\NeAiLabel\Domain\AiLabelType;
use NEWEGO\NeAiLabel\Dto\AiLabel;
use NEWEGO\NeAiLabel\Rendering\AiLabelRecordProvider;
use NEWEGO\NeAiLabel\Rendering\AiLabelRenderer;
use NEWEGO\NeAiLabel\Rendering\AiLabelResolver;
use NEWEGO\NeAiLabel\Rendering\BadgeRenderer;
use NEWEGO\NeAiLabel\Rendering\MediaFileResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Resource\FileInterface;

final class AiLabelRendererTest extends TestCase
{
    private FrontendContext&MockObject $frontendContext;
    private MediaFileResolver&MockObject $fileResolver;
    private AiLabelResolver&MockObject $labelResolver;
    private AiLabelRecordProvider&MockObject $recordProvider;
    private BadgeRenderer&MockObject $badgeRenderer;
    private ServerRequestInterface&MockObject $request;
    private AiLabelRenderer $subject;

    protected function setUp(): void
    {
        $this->frontendContext = $this->createMock(FrontendContext::class);
        $this->fileResolver = $this->createMock(MediaFileResolver::class);
        $this->labelResolver = $this->createMock(AiLabelResolver::class);
        $this->recordProvider = $this->createMock(AiLabelRecordProvider::class);
        $this->badgeRenderer = $this->createMock(BadgeRenderer::class);
        $this->request = $this->createMock(ServerRequestInterface::class);

        $this->subject = new AiLabelRenderer(
            $this->frontendContext,
            $this->fileResolver,
            $this->labelResolver,
            $this->recordProvider,
            $this->badgeRenderer,
        );
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unsupportedMarkupProvider(): array
    {
        return [
            'plain text' => ['just text'],
            'link' => ['<a href="#">x</a>'],
            'picture element' => ['<picture><img src="a.jpg" alt=""></picture>'],
            'empty' => [''],
        ];
    }

    #[Test]
    #[DataProvider('unsupportedMarkupProvider')]
    public function markupThatIsNotAMediaTagIsReturnedUntouched(string $html): void
    {
        $this->frontendContext->expects(self::never())->method('resolveFrontendRequest');

        self::assertSame($html, $this->subject->wrapMedia($html, [], null));
    }

    #[Test]
    public function backendAndEmailRenderingKeepTheirOriginalMarkup(): void
    {
        $this->frontendContext->method('resolveFrontendRequest')->willReturn(null);
        $this->fileResolver->expects(self::never())->method('resolve');

        $html = '<img src="a.jpg" alt="">';

        self::assertSame($html, $this->subject->wrapMedia($html, [], null));
    }

    #[Test]
    public function anUnlabelledFileKeepsItsMediaTag(): void
    {
        $this->frontendContext->method('resolveFrontendRequest')->willReturn($this->request);
        $this->fileResolver->method('resolve')->willReturn($this->createMock(FileInterface::class));
        $this->labelResolver->method('resolve')->willReturn(null);

        $html = '<video src="a.mp4"></video>';

        self::assertSame($html, $this->subject->wrapMedia($html, [], null));
    }

    #[Test]
    public function aMissingIconLeavesTheMediaTagAloneInsteadOfWrappingNothing(): void
    {
        $this->frontendContext->method('resolveFrontendRequest')->willReturn($this->request);
        $this->fileResolver->method('resolve')->willReturn($this->createMock(FileInterface::class));
        $this->labelResolver->method('resolve')->willReturn($this->label());
        $this->badgeRenderer->method('render')->willReturn('');
        $this->badgeRenderer->expects(self::never())->method('wrap');

        $html = '<img src="a.jpg" alt="">';

        self::assertSame($html, $this->subject->wrapMedia($html, [], null));
    }

    #[Test]
    public function aLabelledFileGetsItsMediaTagWrapped(): void
    {
        $label = $this->label();
        $this->frontendContext->method('resolveFrontendRequest')->willReturn($this->request);
        $this->fileResolver->method('resolve')->willReturn($this->createMock(FileInterface::class));
        $this->labelResolver->method('resolve')->willReturn($label);
        $this->badgeRenderer->method('render')->willReturn('<svg/>');
        $this->badgeRenderer->expects(self::once())
            ->method('wrap')
            ->with('<img src="a.jpg" alt="">', '<svg/>', $label)
            ->willReturn('<span><img src="a.jpg" alt=""><svg/></span>');

        self::assertSame(
            '<span><img src="a.jpg" alt=""><svg/></span>',
            $this->subject->wrapMedia('<img src="a.jpg" alt="">', [], null)
        );
    }

    #[Test]
    public function aRecordBadgeOutsideTheFrontendIsEmpty(): void
    {
        $this->frontendContext->method('resolveFrontendRequest')->willReturn(null);
        $this->recordProvider->expects(self::never())->method('getRow');

        self::assertSame('', $this->subject->renderRecordBadge('pages', 5, null));
    }

    #[Test]
    public function aPageBadgeWithoutUidUsesTheCurrentPage(): void
    {
        $row = ['uid' => 7];
        $this->frontendContext->method('resolveFrontendRequest')->willReturn($this->request);
        $this->recordProvider->expects(self::once())
            ->method('getCurrentPageRow')
            ->with($this->request)
            ->willReturn($row);
        $this->recordProvider->expects(self::never())->method('getRow');
        $this->labelResolver->expects(self::once())
            ->method('resolveRecord')
            ->with('pages', $row, $this->request)
            ->willReturn($this->label());
        $this->badgeRenderer->method('render')->willReturn('<svg/>');

        self::assertSame('<svg/>', $this->subject->renderRecordBadge('pages', 0, null));
    }

    #[Test]
    public function anotherTableIsReadByUid(): void
    {
        $row = ['uid' => 12];
        $this->frontendContext->method('resolveFrontendRequest')->willReturn($this->request);
        $this->recordProvider->expects(self::once())
            ->method('getRow')
            ->with('tx_news_domain_model_news', 12, $this->request)
            ->willReturn($row);
        $this->labelResolver->method('resolveRecord')->willReturn($this->label());
        $this->badgeRenderer->method('render')->willReturn('<svg/>');

        self::assertSame(
            '<svg/>',
            $this->subject->renderRecordBadge('tx_news_domain_model_news', 12, null)
        );
    }

    #[Test]
    public function aRecordThatCannotBeReadYieldsNoBadge(): void
    {
        $this->frontendContext->method('resolveFrontendRequest')->willReturn($this->request);
        $this->recordProvider->method('getRow')->willReturn(null);
        $this->labelResolver->expects(self::never())->method('resolveRecord');

        self::assertSame('', $this->subject->renderRecordBadge('tx_news_domain_model_news', 12, null));
    }

    #[Test]
    public function theStandaloneBadgeSkipsTheWrapper(): void
    {
        $this->frontendContext->method('resolveFrontendRequest')->willReturn($this->request);
        $this->fileResolver->method('resolve')->willReturn($this->createMock(FileInterface::class));
        $this->labelResolver->method('resolve')->willReturn($this->label());
        $this->badgeRenderer->method('render')->willReturn('<svg/>');
        $this->badgeRenderer->expects(self::never())->method('wrap');

        self::assertSame('<svg/>', $this->subject->renderMediaBadge(['file' => 'a.jpg'], null));
    }

    private function label(): AiLabel
    {
        return new AiLabel(AiLabelType::Generated, AiLabelStyle::Black, false, 'AI');
    }
}
