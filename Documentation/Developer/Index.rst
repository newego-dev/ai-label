..  include:: /Includes.rst.txt
..  _developer:

=========
Developer
=========

Architecture
============

..  list-table::
    :header-rows: 1

    *   -   Class
        -   Responsibility
    *   -   :php:`Context\FrontendContext`
        -   Answers whether this is a frontend request, and which one.
    *   -   :php:`Rendering\MediaFileResolver`
        -   Turns the arguments of a media ViewHelper into the file they render.
    *   -   :php:`Rendering\AiLabelRecordProvider`
        -   Loads the row a record label belongs to, including the language overlay.
    *   -   :php:`Rendering\AiLabelResolver`
        -   Turns raw field values into an :php:`AiLabel` and dispatches the event.
    *   -   :php:`Resource\IconRepository`
        -   Reads the shipped badge graphics.
    *   -   :php:`Rendering\BadgeRenderer`
        -   Builds the badge markup and the wrapper around a media tag.
    *   -   :php:`Rendering\AiLabelRenderer`
        -   Entry point for the ViewHelper and the decorators.

Modifying a label
=================

:php:`NEWEGO\NeAiLabel\Event\ModifyAiLabelEvent` is dispatched after the label was read
from the file metadata or from a record, and before it is rendered. Listeners can change
type, colour, transparency, text and CSS classes, or pass :php:`null` to suppress the label
entirely.

..  code-block:: php
    :caption: EXT:my_sitepackage/Classes/EventListener/HideAiLabelInTeasers.php

    <?php

    declare(strict_types=1);

    namespace MyVendor\MySitepackage\EventListener;

    use NEWEGO\NeAiLabel\Event\ModifyAiLabelEvent;
    use TYPO3\CMS\Core\Attribute\AsEventListener;

    final class HideAiLabelInTeasers
    {
        #[AsEventListener]
        public function __invoke(ModifyAiLabelEvent $event): void
        {
            if ($event->getTable() === 'tx_myext_domain_model_post') {
                $event->setLabel(null);
            }
        }
    }

Either :php:`getFile()` or :php:`getTable()`/:php:`getRow()` is set, depending on where the
label came from. :php:`getRequest()` always returns the frontend request.

Database fields
===============

Every labelled table uses the same four columns, which is what keeps one code path valid
for files, pages and records alike:

..  list-table::
    :header-rows: 1

    *   -   Column
        -   Type
        -   Values
    *   -   :sql:`tx_neailabel_type`
        -   select
        -   ``''``, ``generated``, ``modified``, ``generic``
    *   -   :sql:`tx_neailabel_style`
        -   select
        -   ``black``, ``white``
    *   -   :sql:`tx_neailabel_transparent`
        -   check
        -   ``0``, ``1``
    *   -   :sql:`tx_neailabel_text`
        -   input
        -   free text, 255 characters

An empty or unknown :sql:`tx_neailabel_type` means "no label". An unknown
:sql:`tx_neailabel_style` falls back to ``black`` instead of dropping the badge: the
marking must not disappear because of a bad stored value.

Quality checks
==============

..  code-block:: bash

    composer install
    composer test

..  list-table::
    :header-rows: 1

    *   -   Command
        -   What it does
    *   -   ``composer test:cs``
        -   Reports coding standard violations (PER-CS 3.0)
    *   -   ``composer fix:cs``
        -   Fixes them in place
    *   -   ``composer test:phpstan``
        -   Static analysis, PHPStan level 8
    *   -   ``composer test:unit``
        -   Unit tests

Known limits
============

*   Images inserted through the RTE are not covered.
*   The poster image of a video is not labelled, only the media file the ViewHelper
    renders.
*   Backend previews and FluidEmail are skipped on purpose.
*   Metadata changes become visible after the page cache is cleared.
