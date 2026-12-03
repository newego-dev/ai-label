<?php

declare(strict_types=1);

namespace NEWEGO\NeAiLabel\Rendering;

use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\FrontendRestrictionContainer;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\SingletonInterface;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\Page\PageInformation;

/**
 * Loads the row a record label belongs to.
 *
 * Templates hand over a table and a uid instead of the fields themselves, because Extbase
 * models and Content Blocks rarely carry the raw tx_neailabel_* columns.
 */
class AiLabelRecordProvider implements SingletonInterface, LoggerAwareInterface
{
    use LoggerAwareTrait;

    /**
     * @var array<string, array<string, mixed>|null> Rows already loaded in this request.
     */
    private array $cache = [];

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly PageRepository $pageRepository,
        private readonly Context $context,
    ) {
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getRow(string $table, int $uid, ServerRequestInterface $request): ?array
    {
        if ($uid <= 0 || !$this->isLabelledTable($table)) {
            return null;
        }

        if ($table === 'pages') {
            $current = $this->getCurrentPageRow($request);
            if (($current['uid'] ?? null) === $uid) {
                return $current;
            }
        }

        $cacheKey = $table . '_' . $uid;
        if (!array_key_exists($cacheKey, $this->cache)) {
            $this->cache[$cacheKey] = $this->fetchRow($table, $uid);
        }

        return $this->cache[$cacheKey];
    }

    /**
     * The page row from the request is already overlaid and access checked, so it is used
     * as is instead of querying again.
     *
     * @return array<string, mixed>|null
     */
    public function getCurrentPageRow(ServerRequestInterface $request): ?array
    {
        $pageInformation = $request->getAttribute('frontend.page.information');

        return $pageInformation instanceof PageInformation ? $pageInformation->getPageRecord() : null;
    }

    /**
     * Only tables that were registered through AiLabelTca can be read here, so a template
     * cannot turn this into a generic record reader.
     */
    private function isLabelledTable(string $table): bool
    {
        return isset($GLOBALS['TCA'][$table]['columns'][AiLabelResolver::FIELD_TYPE]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function fetchRow(string $table, int $uid): ?array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
        $queryBuilder->setRestrictions(
            GeneralUtility::makeInstance(FrontendRestrictionContainer::class, $this->context)
        );

        try {
            $row = $queryBuilder
                ->select('*')
                ->from($table)
                ->where(
                    $queryBuilder->expr()->eq(
                        'uid',
                        $queryBuilder->createNamedParameter($uid, Connection::PARAM_INT)
                    )
                )
                ->setMaxResults(1)
                ->executeQuery()
                ->fetchAssociative();
        } catch (\Throwable $exception) {
            // A missing label must not take the page down, but it must not vanish without
            // a trace either: swallowing this hid a broken query once already.
            $this->logger?->error(
                'Could not read the AI label of {table}:{uid}',
                ['table' => $table, 'uid' => $uid, 'exception' => $exception]
            );

            return null;
        }

        if (!is_array($row)) {
            return null;
        }

        // The icon fields are l10n_mode: exclude, the description text is not, so the
        // overlay still matters.
        $overlaid = $this->pageRepository->getLanguageOverlay($table, $row);

        return is_array($overlaid) ? $overlaid : $row;
    }
}
