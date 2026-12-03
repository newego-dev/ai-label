<?php

declare(strict_types=1);

use NEWEGO\NeAiLabel\Tca\AiLabelTca;

defined('TYPO3') or die();

// Page properties are the fallback for content that is not a file and not a record of its
// own, e.g. a text page written with AI support.
AiLabelTca::addToTable('pages');
