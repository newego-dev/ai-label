<?php

declare(strict_types=1);

defined('TYPO3') or die();

// Register ViewHelper namespace globally, so <neai:label> works in every template.
$GLOBALS['TYPO3_CONF_VARS']['SYS']['fluid']['namespaces']['neai'] = ['NEWEGO\\NeAiLabel\\ViewHelpers'];
