<?php

declare(strict_types=1);

namespace NEWEGO\NeAiLabel\Context;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Http\ApplicationType;
use TYPO3Fluid\Fluid\Core\Rendering\RenderingContextInterface;

/**
 * Answers the one question the rendering code asks about its surroundings: is this a
 * frontend request, and which one?
 *
 * Backend previews and FluidEmail keep their original markup, so everything downstream
 * can rely on a non null return meaning "a visitor is looking at a website".
 */
class FrontendContext
{
    /**
     * @return ServerRequestInterface|null the frontend request, null in any other context
     */
    public function resolveFrontendRequest(?RenderingContextInterface $renderingContext): ?ServerRequestInterface
    {
        $request = $this->resolveRequest($renderingContext);

        return $request !== null && $this->isFrontend($request) ? $request : null;
    }

    private function resolveRequest(?RenderingContextInterface $renderingContext): ?ServerRequestInterface
    {
        // getAttribute() is typed to return the requested class, so hasAttribute() is the
        // only thing that can go wrong here.
        if ($renderingContext?->hasAttribute(ServerRequestInterface::class)) {
            return $renderingContext->getAttribute(ServerRequestInterface::class);
        }

        return ($GLOBALS['TYPO3_REQUEST'] ?? null) instanceof ServerRequestInterface
            ? $GLOBALS['TYPO3_REQUEST']
            : null;
    }

    private function isFrontend(ServerRequestInterface $request): bool
    {
        // fromRequest() throws when the request was not built by a TYPO3 application, which
        // here simply means "not a frontend request".
        if (!is_int($request->getAttribute('applicationType'))) {
            return false;
        }

        return ApplicationType::fromRequest($request)->isFrontend();
    }
}
