..  include:: /Includes.rst.txt
..  _editors:

===================
Labelling a content
===================

Files
=====

#.  Open the :guilabel:`Filelist` module and select the file.
#.  Switch to :guilabel:`Metadata`.
#.  Choose a label under :guilabel:`AI label`.

Every :html:`<f:image>` and :html:`<f:media>` output of that file now carries the badge.
Nothing has to be changed in the templates.

Pages
=====

The same fields sit in the page properties, under :guilabel:`AI labelling`. Where the badge
appears is decided by the template, see :ref:`integration-pages`.

Records
=======

Any table an integrator registered offers the same fields, see :ref:`integration-records`.

The fields
==========

..  list-table::
    :header-rows: 1

    *   -   Field
        -   Meaning
    *   -   AI label
        -   Which of the three labels, or none at all.
    *   -   Label colour
        -   Black on white, or white on black for dark backgrounds.
    *   -   Semi-transparent background
        -   A softer badge for busy images.
    *   -   Override description
        -   Replaces the default ARIA and tooltip text of the badge. Leave it empty to use
            the standard wording of the chosen label.

..  note::

    Label, colour and transparency are :php:`l10n_mode: exclude`. Whether AI was involved
    is a property of the content itself, not of a translation, so the legally relevant
    marking stays identical in every language. The description text is translatable.

When the badge appears
======================

The badge is rendered in the frontend only. Backend previews and FluidEmail keep their
original markup. After changing the metadata, the page cache has to be cleared before the
badge shows up.
