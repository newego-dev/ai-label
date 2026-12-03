<?php

declare(strict_types=1);

namespace NEWEGO\NeAiLabel\Domain;

/**
 * Colour variant of the label graphic. Backed values are stored in sys_file_metadata.
 */
enum AiLabelStyle: string
{
    /** Black badge with white lettering. */
    case Black = 'black';

    /** White badge with black lettering. */
    case White = 'white';
}
