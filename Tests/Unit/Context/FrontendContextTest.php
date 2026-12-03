<?php

declare(strict_types=1);

namespace NEWEGO\NeAiLabel\Tests\Unit\Context;

use NEWEGO\NeAiLabel\Context\FrontendContext;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3Fluid\Fluid\Core\Rendering\RenderingContextInterface;

final class FrontendContextTest extends TestCase
{
    private FrontendContext $subject;

    /**
     * @var mixed
     */
    private $globalRequestBackup;

    protected function setUp(): void
    {
        $this->subject = new FrontendContext();
        $this->globalRequestBackup = $GLOBALS['TYPO3_REQUEST'] ?? null;
        unset($GLOBALS['TYPO3_REQUEST']);
    }

    protected function tearDown(): void
    {
        if ($this->globalRequestBackup === null) {
            unset($GLOBALS['TYPO3_REQUEST']);
        } else {
            $GLOBALS['TYPO3_REQUEST'] = $this->globalRequestBackup;
        }
    }

    #[Test]
    public function withoutAnyRequestThereIsNoFrontend(): void
    {
        self::assertNull($this->subject->resolveFrontendRequest(null));
    }

    #[Test]
    public function theRenderingContextIsPreferredOverTheGlobal(): void
    {
        $GLOBALS['TYPO3_REQUEST'] = $this->request(SystemEnvironmentBuilder::REQUESTTYPE_FE);
        $fromContext = $this->request(SystemEnvironmentBuilder::REQUESTTYPE_FE);

        self::assertSame(
            $fromContext,
            $this->subject->resolveFrontendRequest($this->renderingContext($fromContext))
        );
    }

    #[Test]
    public function theGlobalRequestIsTheFallback(): void
    {
        $request = $this->request(SystemEnvironmentBuilder::REQUESTTYPE_FE);
        $GLOBALS['TYPO3_REQUEST'] = $request;

        self::assertSame($request, $this->subject->resolveFrontendRequest(null));
    }

    #[Test]
    public function backendRequestsAreRejected(): void
    {
        $request = $this->request(SystemEnvironmentBuilder::REQUESTTYPE_BE);

        self::assertNull($this->subject->resolveFrontendRequest($this->renderingContext($request)));
    }

    #[Test]
    public function aRequestWithoutApplicationTypeIsRejectedInsteadOfThrowing(): void
    {
        $request = $this->request(null);

        self::assertNull($this->subject->resolveFrontendRequest($this->renderingContext($request)));
    }

    private function request(?int $applicationType): ServerRequestInterface
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getAttribute')->willReturnCallback(
            static fn(string $name) => $name === 'applicationType' ? $applicationType : null
        );

        return $request;
    }

    private function renderingContext(ServerRequestInterface $request): RenderingContextInterface
    {
        $renderingContext = $this->createMock(RenderingContextInterface::class);
        $renderingContext->method('hasAttribute')->willReturn(true);
        $renderingContext->method('getAttribute')->willReturn($request);

        return $renderingContext;
    }
}
