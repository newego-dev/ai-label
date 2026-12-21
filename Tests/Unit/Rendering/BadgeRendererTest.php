<?php

declare(strict_types=1);

namespace NEWEGO\NeAiLabel\Tests\Unit\Rendering;

use NEWEGO\NeAiLabel\Domain\AiLabelStyle;
use NEWEGO\NeAiLabel\Domain\AiLabelType;
use NEWEGO\NeAiLabel\Dto\AiLabel;
use NEWEGO\NeAiLabel\Rendering\BadgeRenderer;
use NEWEGO\NeAiLabel\Resource\IconRepository;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class BadgeRendererTest extends TestCase
{
    private const SVG = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><path d="M0,0"/></svg>';

    private IconRepository&MockObject $iconRepository;
    private BadgeRenderer $subject;

    protected function setUp(): void
    {
        $this->iconRepository = $this->createMock(IconRepository::class);
        $this->subject = new BadgeRenderer($this->iconRepository);
    }

    #[Test]
    public function missingIconYieldsNoBadgeInsteadOfBrokenMarkup(): void
    {
        $this->iconRepository->method('findByLabel')->willReturn('');

        self::assertSame('', $this->subject->render($this->label()));
    }

    #[Test]
    public function badgeCarriesTypeAndAccessibleName(): void
    {
        $this->iconRepository->method('findByLabel')->willReturn(self::SVG);

        $badge = $this->subject->render($this->label('AI GENERATED'));

        self::assertStringContainsString('class="ne-ai-label__icon"', $badge);
        self::assertStringContainsString('data-ai-label-type="generated"', $badge);
        self::assertStringContainsString('role="img"', $badge);
        self::assertStringContainsString('focusable="false"', $badge);
        self::assertStringContainsString('<title>AI GENERATED</title>', $badge);
        // The text appears once only, so screen readers do not read it as name and description.
        self::assertSame(1, substr_count($badge, 'AI GENERATED'));
    }

    #[Test]
    public function titleChildIsTheFirstNodeInsideTheRootElement(): void
    {
        $this->iconRepository->method('findByLabel')->willReturn(self::SVG);

        $badge = $this->subject->render($this->label());

        self::assertStringContainsString('><title>', $badge);
        self::assertLessThan(strpos($badge, '<path'), (int)strpos($badge, '<title>'));
    }

    #[Test]
    public function editorTextIsEscapedInEveryPlaceItAppears(): void
    {
        $this->iconRepository->method('findByLabel')->willReturn(self::SVG);

        $badge = $this->subject->render($this->label('"><script>alert(1)</script>'));

        self::assertStringNotContainsString('<script>', $badge);
        self::assertStringContainsString('&quot;&gt;&lt;script&gt;', $badge);
    }

    #[Test]
    public function svgWithoutAClosingRootTagIsRejected(): void
    {
        $this->iconRepository->method('findByLabel')->willReturn('<svg broken');

        self::assertSame('', $this->subject->render($this->label()));
    }

    #[Test]
    public function wrapKeepsTheMediaTagAndAddsThePositioningContext(): void
    {
        $html = $this->subject->wrap('<img src="a.jpg" alt="">', '<svg/>', $this->label());

        self::assertStringStartsWith('<span class="ne-ai-label ne-ai-label--generated', $html);
        self::assertStringContainsString('data-ai-label="generated"', $html);
        self::assertStringContainsString('<img src="a.jpg" alt="">', $html);
        self::assertStringEndsWith('<svg/></span>', $html);
    }

    private function label(string $text = 'AI'): AiLabel
    {
        return new AiLabel(AiLabelType::Generated, AiLabelStyle::Black, false, $text);
    }
}
