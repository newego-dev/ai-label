..  include:: /Includes.rst.txt
..  _configuration:

=============
Configuration
=============

Site settings
=============

Both settings are overridable per site in :file:`config/sites/<identifier>/settings.yaml`
and editable in the backend under :guilabel:`Site Management > Sites > Settings`.

..  confval:: neAiLabel.notice.onlyIfLabelled
    :name: neailabel-notice-onlyiflabelled
    :type: bool
    :Default: true

    Render :typoscript:`lib.aiLabelNotice` only if at least one badge was output on the
    page. Set it to ``false`` to always show the notice.

..  confval:: neAiLabel.notice.iconStyle
    :name: neailabel-notice-iconstyle
    :type: string
    :Default: 'black'

    Badge variant shown inside the notice, ``black`` or ``white``. Use ``white`` on dark
    backgrounds.

..  note::

    Site settings instead of TypoScript constants on purpose: this set is usually the last
    dependency of a site, so constants defined here would win over a project override.

CSS custom properties
=====================

Only layout basics ship with the extension, the visual design belongs to the project
stylesheet.

..  list-table::
    :header-rows: 1

    *   -   Property
        -   Default
        -   Applies to
    *   -   ``--ne-ai-label-offset-x``
        -   ``-15px``
        -   Badge position on media
    *   -   ``--ne-ai-label-offset-y``
        -   ``-15px``
        -   Badge position on media
    *   -   ``--ne-ai-label-width``
        -   ``120px``
        -   Badge width
    *   -   ``--ne-ai-label-width-mobile``
        -   ``90px``
        -   Badge width below 768px
    *   -   ``--ne-ai-label-width-generic``
        -   ``45px``
        -   The generic badge is a circle, not a wide pill
    *   -   ``--ne-ai-label-width-generic-mobile``
        -   ``35px``
        -   Same, below 768px
    *   -   ``--ne-ai-label-notice-scroll-margin``
        -   ``100px``
        -   Keeps the notice clear of a fixed header
    *   -   ``--ne-ai-label-notice-badge-width``
        -   ``90px``
        -   Badge inside the notice
    *   -   ``--ne-ai-label-notice-badge-width-generic``
        -   ``34px``
        -   Generic badge inside the notice

The badge sits at :css:`right/bottom: -15px` by default, so a container using
:css:`overflow: hidden` clips it. Override it per element:

..  code-block:: css

    .your-image-container {
        --ne-ai-label-offset-x: 10px;
        --ne-ai-label-offset-y: 10px;
    }

Body class while the notice is visible
--------------------------------------

While the notice is shown, :html:`<body>` carries :css:`ne-ai-label-notice-active`. Use it
to give the notice room, for example where a fixed footer only shows as much as the page
leaves free:

..  code-block:: css

    body.ne-ai-label-notice-active .page {
        margin-bottom: 520px;
    }

The class is set by the same script that hides the notice, so without JavaScript it is
missing while the notice itself is shown.

..  note::

    A :html:`<summary>` styled with :css:`display: flex` loses its native marker, so the
    project stylesheet has to provide one.

Overriding the notice
=====================

From cheap to complete:

..  list-table::
    :header-rows: 1

    *   -   Goal
        -   Way
    *   -   Only the wording
        -   :php:`$GLOBALS['TYPO3_CONF_VARS']['SYS']['locallangXMLOverride']['EXT:ne_ai_label/Resources/Private/Language/locallang.xlf'][] = 'EXT:my_sitepackage/Resources/Private/Language/AiLabel.xlf';`
            in the sitepackage :file:`ext_localconf.php`
    *   -   Markup of one entry
        -   :typoscript:`lib.aiLabelNotice.partialRootPaths.20 = EXT:my_sitepackage/Resources/Private/AiLabel/Partials/`,
            then override :file:`Notice/Item.html`
    *   -   Whole markup
        -   :typoscript:`lib.aiLabelNotice.templateRootPaths.20 = EXT:my_sitepackage/Resources/Private/AiLabel/Templates/`,
            then override :file:`Notice.html`
    *   -   Position
        -   the :html:`<f:cObject>` call in the page template

Accessibility behaviour
=======================

*   Clicking a badge scrolls to the notice. The script stays inert if the page has no
    :css:`.ne-ai-label-notice`.
*   No anchor element is used: images are regularly wrapped in a link, and an :html:`<a>`
    inside an :html:`<a>` makes the HTML parser pull the badge out of its positioning
    context.
*   Badges **outside** a link get :html:`tabindex="0"`, :html:`role="link"` and react to
    :kbd:`Enter` and :kbd:`Space`. Badges **inside** a link stay mouse only, because a
    focusable element inside a link is invalid markup. Their information stays reachable:
    the notice is regular page content.
*   Each notice entry is a :html:`<details>` element, rendered open. Below 992px the script
    closes them so the descriptions do not fill a phone screen. Without JavaScript they
    stay open everywhere.
*   The badge carries its text once, as an SVG :html:`<title>` child, which is the SVG
    counterpart of an :html:`alt` attribute. It provides both the accessible name and the
    tooltip. SEO tools that count every :html:`<title>` in the markup may report these as
    extra page titles. Browsers and search engines do not: inside :html:`<svg>` it is an
    SVG element.
*   Scrolling respects :css:`prefers-reduced-motion`.
