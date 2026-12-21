..  include:: /Includes.rst.txt
..  _introduction:

============
Introduction
============

What it does
============

The extension adds four fields to files, pages and any other table you register. An editor
picks a label, and the frontend renders the matching badge on every output of that content.

Three labels exist:

..  list-table::
    :header-rows: 1

    *   -   Label
        -   Meaning
    *   -   ``generated``
        -   The content was created entirely with AI.
    *   -   ``modified``
        -   Existing content was supplemented or altered with AI.
    *   -   ``generic``
        -   AI was involved, without saying how. Not offered for files, whose badge always
            states which of the two applies.

Next to the badges, the extension ships an explanatory notice that describes what the
labels mean. It is not rendered automatically, because the right place differs per project.

More about the extension and the background behind it:
`newego.de <https://www.newego.de/typo3-loesungen/typo3-entwicklung/typo3-extension-ai-act/>`__

Requirements
============

*   TYPO3 13.4 LTS
*   PHP 8.2 or newer

Optional: :composer:`georgringer/news`. If it is installed, news records get the fields out
of the box.

Features
========

*   Badges on :html:`<img>`, :html:`<video>`, :html:`<audio>` and :html:`<iframe>` output of
    labelled files, without changing a single template.
*   The same four fields for pages, news records and any table you register.
*   An explanatory notice that lists only the label types actually present on the page.
*   Keyboard accessible badges that jump to that explanation.
*   A PSR-14 event to change or suppress a label per project.
*   Translatable wording, overridable markup, CSS custom properties for size and position.
