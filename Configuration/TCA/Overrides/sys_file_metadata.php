<?php

declare(strict_types=1);

use NEWEGO\NeAiLabel\Domain\AiLabelType;
use NEWEGO\NeAiLabel\Tca\AiLabelTca;

defined('TYPO3') or die();

// Files always state whether they were generated or edited, so the unspecific label is
// not offered here.
AiLabelTca::addToTable('sys_file_metadata', '', [AiLabelType::Generated, AiLabelType::Modified]);
