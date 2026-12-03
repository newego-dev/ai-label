<?php

declare(strict_types=1);

use NEWEGO\NeAiLabel\Tca\AiLabelTca;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') or die();

// News articles are a common place for AI written text, so the fields are offered out of
// the box. Without EXT:news installed this is a no-op.
if (ExtensionManagementUtility::isLoaded('news')) {
    AiLabelTca::addToTable('tx_news_domain_model_news', 'after:bodytext');
}
