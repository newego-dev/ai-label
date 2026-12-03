<?php

declare(strict_types=1);

namespace NEWEGO\NeAiLabel\Tests\Unit\Tca;

use NEWEGO\NeAiLabel\Domain\AiLabelType;
use NEWEGO\NeAiLabel\Tca\AiLabelTca;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class AiLabelTcaTest extends TestCase
{
    #[Test]
    public function everyTableGetsTheSameFourColumns(): void
    {
        self::assertSame(
            [
                'tx_neailabel_type',
                'tx_neailabel_style',
                'tx_neailabel_transparent',
                'tx_neailabel_text',
            ],
            array_keys(AiLabelTca::columns())
        );
    }

    #[Test]
    public function theFieldListMatchesTheColumns(): void
    {
        self::assertSame(
            array_keys(AiLabelTca::columns()),
            explode(',', AiLabelTca::FIELD_LIST)
        );
    }

    #[Test]
    public function allTypesAreOfferedByDefaultPlusAnEmptyEntry(): void
    {
        $items = AiLabelTca::columns()['tx_neailabel_type']['config']['items'];

        self::assertCount(count(AiLabelType::cases()) + 1, $items);
        self::assertSame('', $items[0]['value']);
        self::assertSame(['', 'generated', 'modified', 'generic'], array_column($items, 'value'));
    }

    #[Test]
    public function theSelectableTypesCanBeRestricted(): void
    {
        $items = AiLabelTca::columns([AiLabelType::Generated, AiLabelType::Modified])
            ['tx_neailabel_type']['config']['items'];

        self::assertSame(['', 'generated', 'modified'], array_column($items, 'value'));
    }

    #[Test]
    public function theMarkingIsNotTranslatableSoItStaysIdenticalInEveryLanguage(): void
    {
        $columns = AiLabelTca::columns();

        self::assertSame('exclude', $columns['tx_neailabel_type']['l10n_mode']);
        self::assertSame('exclude', $columns['tx_neailabel_style']['l10n_mode']);
        self::assertSame('exclude', $columns['tx_neailabel_transparent']['l10n_mode']);
        self::assertArrayNotHasKey('l10n_mode', $columns['tx_neailabel_text']);
    }

    #[Test]
    public function theDetailFieldsOnlyShowOnceALabelWasChosen(): void
    {
        $columns = AiLabelTca::columns();

        foreach (['tx_neailabel_style', 'tx_neailabel_transparent', 'tx_neailabel_text'] as $field) {
            self::assertSame('FIELD:tx_neailabel_type:REQ:true', $columns[$field]['displayCond']);
        }
    }
}
