<?php

declare(strict_types=1);

namespace NEWEGO\NeAiLabel\Tests\Unit\Dto;

use NEWEGO\NeAiLabel\Domain\AiLabelStyle;
use NEWEGO\NeAiLabel\Domain\AiLabelType;
use NEWEGO\NeAiLabel\Dto\AiLabel;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class AiLabelTest extends TestCase
{
    #[Test]
    public function cssClassesContainTypeAndStyle(): void
    {
        $label = new AiLabel(AiLabelType::Generated, AiLabelStyle::Black, false, 'text');

        self::assertSame(
            ['ne-ai-label', 'ne-ai-label--generated', 'ne-ai-label--black'],
            $label->getCssClasses()
        );
    }

    #[Test]
    public function transparentLabelGetsItsOwnCssClass(): void
    {
        $label = new AiLabel(AiLabelType::Modified, AiLabelStyle::White, true, 'text');

        self::assertContains('ne-ai-label--transparent', $label->getCssClasses());
    }

    #[Test]
    public function additionalCssClassesAreAppendedWithoutDuplicates(): void
    {
        $label = new AiLabel(
            AiLabelType::Generic,
            AiLabelStyle::Black,
            false,
            'text',
            ['custom', 'ne-ai-label']
        );

        self::assertSame(
            ['ne-ai-label', 'ne-ai-label--generic', 'ne-ai-label--black', 'custom'],
            $label->getCssClasses()
        );
    }

    #[Test]
    public function listenersCanReplaceEveryProperty(): void
    {
        $label = new AiLabel(AiLabelType::Generated, AiLabelStyle::Black, false, 'before');

        $label->setType(AiLabelType::Generic);
        $label->setStyle(AiLabelStyle::White);
        $label->setTransparent(true);
        $label->setText('after');
        $label->setAdditionalCssClasses(['extra']);

        self::assertSame(AiLabelType::Generic, $label->getType());
        self::assertSame(AiLabelStyle::White, $label->getStyle());
        self::assertTrue($label->isTransparent());
        self::assertSame('after', $label->getText());
        self::assertSame(['extra'], $label->getAdditionalCssClasses());
    }
}
