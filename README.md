# AI Label for TYPO3

Transparency labelling for AI generated content. Editors mark an image, a video, a page or
any other record as created or edited with AI, and the frontend renders the matching badge
on every output of that content, plus an explanatory notice that says what the badges mean.

Three labels exist:

| Label | Meaning |
|---|---|
| `generated` | The content was created entirely with AI. |
| `modified` | Existing content was supplemented or altered with AI. |
| `generic` | AI was involved, without saying how. Not offered for files. |

## Requirements

- TYPO3 13.4 LTS
- PHP 8.2 or newer

## Installation

```bash
composer require newego/ne-ai-label
```

Without Composer, install the extension key `ne_ai_label` from the Extension Manager.

Then:

1. **Add the site set.** In `config/sites/<identifier>/config.yaml`, add the set to the
   site's dependencies. This loads the CSS, the JavaScript and the TypoScript object
   `lib.aiLabelNotice`:

   ```yaml
   dependencies:
     - newego/ne-ai-label
   ```

2. **Run the database analysis** in the Install Tool or via
   `vendor/bin/typo3 database:updateschema`. The four columns are generated from the TCA,
   so this only adds columns, it never drops anything.

3. **Render the explanation** somewhere after the page content, usually in the footer of
   your page template:

   ```html
   <f:cObject typoscriptObjectPath="lib.aiLabelNotice"/>
   ```

   It has to come **after** the content, because by default the notice only lists the label
   types that were actually output on the page, and that is not known at the top.

That is the whole setup. Labelled files are now badged automatically.

## Labelling files

Open a file in the **Filelist** module, switch to **Metadata** and choose a label. Every
`f:image` and `f:media` output of that file then carries the badge.

This works without touching your templates: the extension registers a Symfony service
decorator for `TYPO3\CMS\Fluid\ViewHelpers\ImageViewHelper` and
`TYPO3\CMS\Fluid\ViewHelpers\MediaViewHelper` and post-processes only the rendered string.
Decoration chains, so another extension decorating the same ViewHelper keeps working, and a
conflict can only ever cost the badge, it can never break your markup.

Supported output tags are `<img>`, `<video>`, `<audio>` and `<iframe>`. Anything else is
returned untouched.

### Templates that build their media tag by hand

A template writing a raw `<video>`, `<img>` or `<iframe>` is not covered by the decorators.
Add the badge yourself. It renders as an inline element, so positioning it over the medium
is up to your CSS, and the surrounding element needs `position: relative`:

```html
<neai:label file="{data.video.0}"/>
```

The `neai` namespace is registered globally, so no `xmlns` declaration is needed.

## Labelling pages

Pages carry the same four fields out of the box, under **Page properties**. There is no
media tag to hook into, so the badge is placed by your template, wherever it belongs in
your design:

```html
<neai:label table="pages"/>
```

Without a `uid` the current page is used.

## Labelling news (EXT:news)

If `georgringer/news` is installed, the fields are added to `tx_news_domain_model_news`
automatically, after the body text. Nothing has to be configured.

In your News templates, render the badge where it fits, for example in
`Templates/News/Detail.html` next to the headline:

```html
<neai:label table="tx_news_domain_model_news" uid="{newsItem.uid}"/>
```

And in `Partials/List/Item.html` for the teaser:

```html
<neai:label table="tx_news_domain_model_news" uid="{newsItem.uid}"/>
```

The extension reads the row itself, including the language overlay, so the fields do not
have to be mapped into the Extbase model.

## Labelling your own records

Register the fields on any table from `Configuration/TCA/Overrides/<table>.php`:

```php
<?php

declare(strict_types=1);

use NEWEGO\NeAiLabel\Tca\AiLabelTca;

defined('TYPO3') or die();

AiLabelTca::addToTable('tx_myext_domain_model_post', 'after:headline');
```

- The second argument is the position, e.g. `after:headline` or `before:bodytext`. Leave it
  empty to put the fields into a tab of their own at the end of the form.
- The third argument restricts the selectable labels:

  ```php
  use NEWEGO\NeAiLabel\Domain\AiLabelType;

  AiLabelTca::addToTable('tx_myext_domain_model_post', '', [AiLabelType::Generated, AiLabelType::Modified]);
  ```

The columns are created by the TCA based schema management of TYPO3, so no `ext_tables.sql`
entry is needed. Only the database analysis has to be run afterwards.

For a table owned by a third party extension, put the call into your sitepackage and guard
it with `ExtensionManagementUtility::isLoaded()`.

Then output the badge:

```html
<neai:label table="tx_myext_domain_model_post" uid="{post.uid}"/>
```

Only tables registered this way can be read, so a template cannot turn the ViewHelper into
a generic record reader.

## The fields an editor sees

| Field | Meaning |
|---|---|
| AI label | Which of the three labels, or none. |
| Label colour | Black on white, or white on black for dark backgrounds. |
| Semi-transparent background | Softer badge for busy images. |
| Override description | Replaces the default ARIA/title text of the badge. Leave empty for the standard wording. |

The first three fields are `l10n_mode: exclude`: whether AI was involved is a property of
the content, not of a translation, so the marking stays identical in every language. The
description text is translatable.

## Configuration

### Site settings

Both are overridable per site in `config/sites/<identifier>/settings.yaml` and editable in
the backend under **Site Management > Sites > Settings**:

| Setting | Default | Meaning |
|---|---|---|
| `neAiLabel.notice.onlyIfLabelled` | `true` | Render the notice only if at least one badge was output on the page. Set to `false` to always show it. |
| `neAiLabel.notice.iconStyle` | `black` | Badge variant inside the notice. Use `white` on dark backgrounds. |

Site settings rather than TypoScript constants on purpose: this set is usually the last
dependency of a site, so constants defined here would win over a project override.

### CSS custom properties

Only layout basics ship with the extension, the visual design belongs to your stylesheet.
The badge sits at `right/bottom: -15px` by default, so a container with `overflow: hidden`
clips it. Override per element:

```css
.your-image-container {
    --ne-ai-label-offset-x: 10px;
    --ne-ai-label-offset-y: 10px;
}
```

| Property | Default | Applies to |
|---|---|---|
| `--ne-ai-label-offset-x` | `-15px` | Badge position on media |
| `--ne-ai-label-offset-y` | `-15px` | Badge position on media |
| `--ne-ai-label-width` | `120px` | Badge width |
| `--ne-ai-label-width-mobile` | `90px` | Badge width below 768px |
| `--ne-ai-label-width-generic` | `45px` | The generic badge is a circle, not a pill |
| `--ne-ai-label-width-generic-mobile` | `35px` | Same, below 768px |
| `--ne-ai-label-notice-scroll-margin` | `100px` | Keeps the notice clear of a fixed header |
| `--ne-ai-label-notice-badge-width` | `90px` | Badge inside the notice |
| `--ne-ai-label-notice-badge-width-generic` | `34px` | Generic badge inside the notice |

While the notice is visible, `<body>` carries `ne-ai-label-notice-active`. Use it to give
the notice room, for example where a fixed footer only shows as much as the page leaves
free:

```css
body.ne-ai-label-notice-active .page {
    margin-bottom: 520px;
}
```

A `<summary>` styled with `display: flex` loses its native marker, so your stylesheet has
to provide one.

### Overriding the notice

From cheap to complete:

| Goal | Way |
|---|---|
| Only the wording | `$GLOBALS['TYPO3_CONF_VARS']['SYS']['locallangXMLOverride']['EXT:ne_ai_label/Resources/Private/Language/locallang.xlf'][] = 'EXT:my_sitepackage/Resources/Private/Language/AiLabel.xlf';` in your `ext_localconf.php` |
| Markup of one entry | `lib.aiLabelNotice.partialRootPaths.20 = EXT:my_sitepackage/Resources/Private/AiLabel/Partials/`, then override `Notice/Item.html` |
| Whole markup | `lib.aiLabelNotice.templateRootPaths.20 = EXT:my_sitepackage/Resources/Private/AiLabel/Templates/`, then override `Notice.html` |
| Position | the `f:cObject` call |

## Behaviour and accessibility

- Clicking a badge scrolls to the notice. The script stays inert if the page has no
  `.ne-ai-label-notice`.
- No anchor element is used: images are regularly wrapped in a link, and an `<a>` inside an
  `<a>` makes the HTML parser pull the badge out of its positioning context.
- Badges **outside** a link get `tabindex="0"`, `role="link"` and react to Enter and Space.
  Badges **inside** a link stay mouse only, because a focusable element inside a link is
  invalid markup. Their information stays reachable: the notice is regular page content.
- Each notice entry is a `<details>` element, rendered open. Below 992px the script closes
  them so the descriptions do not fill a phone screen. Without JavaScript they stay open
  everywhere, so the full text is always readable.
- The badge carries its text as `aria-label` and as an SVG `<title>` child, which is the
  SVG counterpart of an `alt` attribute.
- Scrolling respects `prefers-reduced-motion`.

## Extension point

`NEWEGO\NeAiLabel\Event\ModifyAiLabelEvent` is dispatched after the label was read from the
file metadata or from a record, and before it is rendered. Listeners can change type,
colour, transparency, text and CSS classes, or pass `null` to suppress the label entirely.

```php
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
```

Either `getFile()` or `getTable()`/`getRow()` is set, depending on where the label came
from. `getRequest()` always returns the frontend request.

## Known limits

- Images inserted through the RTE are not covered.
- The poster image of a video is not labelled, only the media file the ViewHelper renders.
- Backend previews and FluidEmail are skipped on purpose.
- Metadata changes become visible after the page cache is cleared.

## Development

```bash
composer install
composer test
```

`composer test` runs the coding standards check, the static analysis and the unit tests.
Individually:

| Command | What it does |
|---|---|
| `composer test:cs` | Reports coding standard violations (PER-CS 3.0) |
| `composer fix:cs` | Fixes them in place |
| `composer test:phpstan` | Static analysis, PHPStan level 8 |
| `composer test:unit` | Unit tests |

## Releasing

Releases go to the TER through [typo3/tailor](https://github.com/TYPO3/tailor), driven by
the GitHub Action in `.github/workflows/ter-release.yml`.

One-time setup:

1. Register the extension key:

   ```bash
   composer exec -- tailor ter:register ne_ai_label
   ```

2. Create a TYPO3 access token with the scope `extension:write` at
   [my.typo3.org](https://my.typo3.org) and store it as the repository secret
   `TYPO3_API_TOKEN`.

Per release:

```bash
composer exec -- tailor set-version 1.2.3
git commit -am "[RELEASE] 1.2.3"
git tag 1.2.3
git push --follow-tags
```

The workflow checks that `ext_emconf.php` matches the tag and refuses to publish if it does
not.

## Legal notice

This extension is a technical building block. It does not decide which of your content has
to be labelled, and using it does not by itself make a website compliant with any law.

The shipped wordings refer to the transparency obligations of Article 50 of the European AI
Act. Whether, how and where your content has to be marked is your responsibility as the
operator of the website. The texts are a starting point, not legal advice. Have them
reviewed, and adapt them to your case via `locallangXMLOverride` if needed.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
