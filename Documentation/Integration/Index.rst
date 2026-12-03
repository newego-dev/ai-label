..  include:: /Includes.rst.txt
..  _integration:

===========
Integration
===========

..  _integration-files:

Files
=====

Nothing to do. The extension registers Symfony service decorators for
:php:`TYPO3\CMS\Fluid\ViewHelpers\ImageViewHelper` and
:php:`TYPO3\CMS\Fluid\ViewHelpers\MediaViewHelper` and post-processes the rendered string.

Supported output tags are :html:`<img>`, :html:`<video>`, :html:`<audio>` and
:html:`<iframe>`. Anything else is returned untouched.

..  note::

    Decoration chains, so another extension decorating the same ViewHelper keeps working.
    Everything except the rendered output is passed through unchanged, which means a
    conflict can only ever cost the badge, never break the markup.

Templates that build their media tag by hand
--------------------------------------------

A template writing a raw :html:`<video>`, :html:`<img>` or :html:`<iframe>` is not covered
by the decorators. Add the badge explicitly:

..  code-block:: html

    <neai:label file="{data.video.0}"/>

The badge renders as an inline element, so overlaying the medium is up to the project CSS.
The surrounding element needs :css:`position: relative`.

The :html:`neai` namespace is registered globally, so no :html:`xmlns` declaration is
needed.

..  _integration-pages:

Pages
=====

There is no media tag to hook into, so the badge is placed by the template. Where it
belongs differs per project: after the headline, in the header, at the top of the page.

..  code-block:: html

    <neai:label table="pages"/>

Without a :html:`uid` argument the current page is used.

..  _integration-news:

News (EXT:news)
===============

If :composer:`georgringer/news` is installed, the fields are added to
:sql:`tx_news_domain_model_news` automatically, after the body text. Nothing has to be
configured.

Render the badge in your News templates, for example next to the headline of the detail
view and in the list item partial:

..  code-block:: html
    :caption: EXT:my_sitepackage/Resources/Private/Extensions/News/Templates/News/Detail.html

    <h1>
        {newsItem.title}
        <neai:label table="tx_news_domain_model_news" uid="{newsItem.uid}"/>
    </h1>

..  code-block:: html
    :caption: EXT:my_sitepackage/Resources/Private/Extensions/News/Partials/List/Item.html

    <neai:label table="tx_news_domain_model_news" uid="{newsItem.uid}"/>

The extension reads the row itself, including the language overlay, so the fields do not
have to be mapped into the Extbase model.

..  _integration-records:

Your own records
================

Register the fields from :file:`Configuration/TCA/Overrides/<table>.php`:

..  code-block:: php
    :caption: EXT:my_extension/Configuration/TCA/Overrides/tx_myext_domain_model_post.php

    <?php

    declare(strict_types=1);

    use NEWEGO\NeAiLabel\Tca\AiLabelTca;

    defined('TYPO3') or die();

    AiLabelTca::addToTable('tx_myext_domain_model_post', 'after:headline');

..  confval:: position
    :name: ailabeltca-position
    :type: string
    :Default: ''

    Where to put the fields, for example ``after:headline`` or ``before:bodytext``. An
    empty value puts them into a tab of their own at the end of the form.

..  confval:: types
    :name: ailabeltca-types
    :type: array of AiLabelType, or null
    :Default: null

    Restricts the selectable labels. ``null`` offers all three.

    ..  code-block:: php

        use NEWEGO\NeAiLabel\Domain\AiLabelType;

        AiLabelTca::addToTable(
            'tx_myext_domain_model_post',
            '',
            [AiLabelType::Generated, AiLabelType::Modified]
        );

The columns are created by the TCA based schema management of TYPO3, so no
:file:`ext_tables.sql` entry is needed. Only the database analysis has to be run.

For a table owned by a third party extension, put the call into your sitepackage and guard
it:

..  code-block:: php

    use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

    if (ExtensionManagementUtility::isLoaded('some_extension')) {
        AiLabelTca::addToTable('tx_someextension_domain_model_thing', 'after:title');
    }

Then output the badge:

..  code-block:: html

    <neai:label table="tx_myext_domain_model_post" uid="{post.uid}"/>

..  note::

    Only tables registered through :php:`AiLabelTca` can be read this way, so a template
    cannot turn the ViewHelper into a generic record reader.

ViewHelper reference
====================

..  code-block:: html

    <neai:label file="{file}"/>
    <neai:label src="1:/user_upload/image.jpg"/>
    <neai:label table="pages"/>
    <neai:label table="tx_news_domain_model_news" uid="{newsItem.uid}"/>

..  confval:: file
    :name: labelviewhelper-file
    :type: mixed

    A FAL object (:php:`File`, :php:`FileReference` or Extbase :php:`FileReference`) or a
    file identifier.

..  confval:: src
    :name: labelviewhelper-src
    :type: string
    :Default: ''

    A path to a file, a combined FAL identifier or a uid. Alternative to ``file``.

..  confval:: table
    :name: labelviewhelper-table
    :type: string
    :Default: ''

    Table of a labelled record, for example ``pages``. Alternative to ``file``.

..  confval:: uid
    :name: labelviewhelper-uid
    :type: int
    :Default: 0

    Uid of the labelled record. Omit it for the current page.
