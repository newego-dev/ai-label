..  include:: /Includes.rst.txt
..  _installation:

============
Installation
============

Install the extension
=====================

With Composer:

..  code-block:: bash

    composer require newego/ne-ai-label

Without Composer, install the extension key ``ne_ai_label`` from the TYPO3 Extension
Repository through the Extension Manager.

Add the site set
================

The CSS, the JavaScript and the TypoScript object :typoscript:`lib.aiLabelNotice` come from
a site set. Add it to the dependencies of your site in
:file:`config/sites/<identifier>/config.yaml`:

..  code-block:: yaml
    :caption: config/sites/my-site/config.yaml

    dependencies:
      - newego/ne-ai-label

Update the database
===================

The four columns are generated from the TCA, so the database analysis only adds columns, it
never drops anything.

..  code-block:: bash

    vendor/bin/typo3 database:updateschema

Alternatively run :guilabel:`Admin Tools > Maintenance > Analyze Database Structure`.

Render the explanation
======================

Put the notice where it fits your design, usually into the footer of your page template:

..  code-block:: html
    :caption: EXT:my_sitepackage/Resources/Private/Templates/Page/Default.html

    <f:cObject typoscriptObjectPath="lib.aiLabelNotice"/>

..  important::

    The notice has to be rendered **after** the page content. By default it only lists the
    label types that were actually output on the page, and that information does not exist
    yet at the top of the page.

That is the whole setup. Labelled files are badged from now on.
