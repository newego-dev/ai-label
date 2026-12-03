<?php

declare(strict_types=1);

namespace NEWEGO\NeAiLabel\Domain;

/**
 * How a file, page or record was touched by AI. Backed values are stored in the
 * tx_neailabel_type column of the labelled table.
 */
enum AiLabelType: string
{
    case Generated = 'generated';
    case Modified = 'modified';

    /**
     * Unspecific marking for content where the distinction between created and edited
     * does not fit, e.g. a text written with AI support. Not offered for files, whose
     * badge always states which of the two applies.
     */
    case Generic = 'generic';

    /**
     * Label text key inside locallang.xlf.
     */
    public function textKey(): string
    {
        return 'label.' . $this->value;
    }
}
