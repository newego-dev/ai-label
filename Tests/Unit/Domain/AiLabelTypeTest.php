<?php

declare(strict_types=1);

namespace NEWEGO\NeAiLabel\Tests\Unit\Domain;

use NEWEGO\NeAiLabel\Domain\AiLabelType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class AiLabelTypeTest extends TestCase
{
    /**
     * @return array<string, array{AiLabelType, string}>
     */
    public static function textKeyProvider(): array
    {
        return [
            'generated' => [AiLabelType::Generated, 'label.generated'],
            'modified' => [AiLabelType::Modified, 'label.modified'],
            'generic' => [AiLabelType::Generic, 'label.generic'],
        ];
    }

    #[Test]
    #[DataProvider('textKeyProvider')]
    public function textKeyMatchesTheTranslationFile(AiLabelType $type, string $expected): void
    {
        self::assertSame($expected, $type->textKey());
    }

    #[Test]
    public function storedValuesStayStableBecauseTheyLiveInTheDatabase(): void
    {
        self::assertSame(
            ['generated', 'modified', 'generic'],
            array_map(static fn(AiLabelType $type): string => $type->value, AiLabelType::cases())
        );
    }
}
