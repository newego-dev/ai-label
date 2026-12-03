<?php

declare(strict_types=1);

namespace NEWEGO\NeAiLabel\Tests\Unit\Rendering;

use NEWEGO\NeAiLabel\Domain\AiLabelStyle;
use NEWEGO\NeAiLabel\Domain\AiLabelType;
use NEWEGO\NeAiLabel\Dto\AiLabel;
use NEWEGO\NeAiLabel\Event\ModifyAiLabelEvent;
use NEWEGO\NeAiLabel\Rendering\AiLabelResolver;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;

final class AiLabelResolverTest extends TestCase
{
    private EventDispatcherInterface&MockObject $eventDispatcher;
    private LanguageServiceFactory&MockObject $languageServiceFactory;
    private ServerRequestInterface&MockObject $request;
    private AiLabelResolver $subject;

    protected function setUp(): void
    {
        $this->eventDispatcher = $this->createMock(EventDispatcherInterface::class);
        $this->eventDispatcher->method('dispatch')->willReturnArgument(0);

        $languageService = $this->createMock(LanguageService::class);
        $languageService->method('sL')->willReturnCallback(
            static fn(string $key): string => 'translated:' . substr($key, (int)strrpos($key, ':') + 1)
        );

        $this->languageServiceFactory = $this->createMock(LanguageServiceFactory::class);
        $this->languageServiceFactory->method('create')->willReturn($languageService);
        $this->languageServiceFactory->method('createFromSiteLanguage')->willReturn($languageService);

        $this->request = $this->createMock(ServerRequestInterface::class);
        $this->request->method('getAttribute')->willReturn(null);

        $this->subject = new AiLabelResolver($this->eventDispatcher, $this->languageServiceFactory);
    }

    #[Test]
    public function unlabelledRecordsYieldNoLabel(): void
    {
        self::assertNull($this->subject->resolveRecord('pages', ['uid' => 1], $this->request));
    }

    #[Test]
    public function anUnknownTypeIsTreatedAsNoLabel(): void
    {
        $row = [AiLabelResolver::FIELD_TYPE => 'whatever'];

        self::assertNull($this->subject->resolveRecord('pages', $row, $this->request));
    }

    #[Test]
    public function aLabelledRecordCarriesTypeStyleAndTransparency(): void
    {
        $row = [
            AiLabelResolver::FIELD_TYPE => 'modified',
            AiLabelResolver::FIELD_STYLE => 'white',
            AiLabelResolver::FIELD_TRANSPARENT => 1,
            AiLabelResolver::FIELD_TEXT => 'Custom text',
        ];

        $label = $this->subject->resolveRecord('pages', $row, $this->request);

        self::assertInstanceOf(AiLabel::class, $label);
        self::assertSame(AiLabelType::Modified, $label->getType());
        self::assertSame(AiLabelStyle::White, $label->getStyle());
        self::assertTrue($label->isTransparent());
        self::assertSame('Custom text', $label->getText());
    }

    #[Test]
    public function aBrokenStyleValueFallsBackInsteadOfDroppingTheMarking(): void
    {
        $row = [
            AiLabelResolver::FIELD_TYPE => 'generated',
            AiLabelResolver::FIELD_STYLE => 'turquoise',
        ];

        $label = $this->subject->resolveRecord('pages', $row, $this->request);

        self::assertInstanceOf(AiLabel::class, $label);
        self::assertSame(AiLabelStyle::Black, $label->getStyle());
    }

    #[Test]
    public function anEmptyTextFallsBackToTheTranslatedDefault(): void
    {
        $row = [
            AiLabelResolver::FIELD_TYPE => 'generic',
            AiLabelResolver::FIELD_TEXT => '   ',
        ];

        $label = $this->subject->resolveRecord('pages', $row, $this->request);

        self::assertInstanceOf(AiLabel::class, $label);
        self::assertSame('translated:label.generic', $label->getText());
    }

    #[Test]
    public function aListenerCanSuppressTheLabel(): void
    {
        $dispatcher = $this->createMock(EventDispatcherInterface::class);
        $dispatcher->method('dispatch')->willReturnCallback(
            static function (ModifyAiLabelEvent $event): ModifyAiLabelEvent {
                $event->setLabel(null);

                return $event;
            }
        );
        $subject = new AiLabelResolver($dispatcher, $this->languageServiceFactory);

        $row = [AiLabelResolver::FIELD_TYPE => 'generated'];

        self::assertNull($subject->resolveRecord('pages', $row, $this->request));
    }

    #[Test]
    public function theEventKnowsWhereTheLabelCameFrom(): void
    {
        $seen = null;
        $dispatcher = $this->createMock(EventDispatcherInterface::class);
        $dispatcher->method('dispatch')->willReturnCallback(
            static function (ModifyAiLabelEvent $event) use (&$seen): ModifyAiLabelEvent {
                $seen = $event;

                return $event;
            }
        );
        $subject = new AiLabelResolver($dispatcher, $this->languageServiceFactory);

        $row = [AiLabelResolver::FIELD_TYPE => 'generated'];
        $subject->resolveRecord('tx_news_domain_model_news', $row, $this->request);

        self::assertInstanceOf(ModifyAiLabelEvent::class, $seen);
        self::assertSame('tx_news_domain_model_news', $seen->getTable());
        self::assertSame($row, $seen->getRow());
        self::assertNull($seen->getFile());
        self::assertSame($this->request, $seen->getRequest());
    }
}
