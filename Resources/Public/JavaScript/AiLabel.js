/*
 * Wires the AI badges to the explanation block in the notice.
 *
 * The notice is rendered with every known label type and reduced here, because only the
 * DOM knows which badges a visitor really sees: on a page cache hit no PHP runs at all,
 * and non cacheable plugins are rendered after the footer.
 *
 * No anchor element is used on purpose: images are regularly wrapped in a link
 * (teasers, tiles), and an <a> inside an <a> makes the parser pull the badge out of its
 * positioning context.
 */
(function () {
    'use strict';

    var ICON_SELECTOR = '.ne-ai-label__icon';
    var ITEM_SELECTOR = '.ne-ai-label-notice__item';
    var TYPE_ATTRIBUTE = 'data-ai-label-type';
    var BOUND_ATTRIBUTE = 'data-ai-label-bound';
    var BODY_CLASS = 'ne-ai-label-notice-active';

    // Below this width the descriptions take up most of the screen, so they start closed.
    var COLLAPSE_QUERY = '(max-width: 991px)';

    var notice = document.querySelector('.ne-ai-label-notice');
    if (!notice) {
        // No explanation on this page, so the badge stays purely informative.
        return;
    }

    var hint = notice.getAttribute('data-ai-label-link-hint') || '';
    var onlyIfLabelled = notice.getAttribute('data-ai-label-only-if-labelled') !== '0';

    /**
     * A reveal footer is taken out of the flow, so it never moves in the viewport.
     */
    function hasFixedAncestor(element) {
        for (var node = element; node && node !== document.body; node = node.parentElement) {
            if (window.getComputedStyle(node).position === 'fixed') {
                return true;
            }
        }

        return false;
    }

    function jumpToNotice(event) {
        // Also keeps a surrounding image link from being followed.
        event.preventDefault();

        var behavior = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';

        if (hasFixedAncestor(notice)) {
            // scrollIntoView would be a no-op here, the end of the document is what
            // uncovers a fixed footer.
            window.scrollTo({ top: document.documentElement.scrollHeight, behavior: behavior });
        } else {
            notice.scrollIntoView({ behavior: behavior, block: 'start' });
        }

        notice.focus({ preventScroll: true });
    }

    function onKeydown(event) {
        if (event.key !== 'Enter' && event.key !== ' ' && event.key !== 'Spacebar') {
            return;
        }

        jumpToNotice(event);
    }

    function enhance(icon) {
        if (icon.hasAttribute(BOUND_ATTRIBUTE)) {
            return;
        }
        icon.setAttribute(BOUND_ATTRIBUTE, '');

        // Bound on the badge itself, not delegated: a click handler further up the tree
        // can stop the event before it ever reaches the document.
        icon.addEventListener('click', jumpToNotice);

        // Badges inside a link stay mouse only: a focusable element inside a link is
        // invalid and confusing for screen readers. Their information is still reachable,
        // the notice is regular page content.
        if (icon.closest('a')) {
            return;
        }

        icon.setAttribute('tabindex', '0');
        icon.setAttribute('role', 'link');
        // Extends the <title>, which is the accessible name. An aria-label would turn the
        // <title> into a description and make screen readers read the text twice.
        var title = icon.querySelector('title');
        if (hint !== '' && title) {
            title.textContent += ' – ' + hint;
        }
        icon.addEventListener('keydown', onKeydown);
    }

    /**
     * Hides the entries whose badge is absent, and the whole notice if none is present.
     */
    function update() {
        var icons = document.querySelectorAll(ICON_SELECTOR);
        var presentTypes = {};

        icons.forEach(function (icon) {
            enhance(icon);
            presentTypes[icon.getAttribute(TYPE_ATTRIBUTE) || ''] = true;
        });

        if (onlyIfLabelled) {
            var visible = 0;
            notice.querySelectorAll(ITEM_SELECTOR).forEach(function (item) {
                var matches = presentTypes[item.getAttribute(TYPE_ATTRIBUTE) || ''] === true;
                item.hidden = !matches;
                visible += matches ? 1 : 0;
            });

            notice.hidden = visible === 0;
        }

        // Lets the project react to the taller footer, e.g. by giving the page more room.
        document.body.classList.toggle(BODY_CLASS, !notice.hidden);
    }

    /**
     * The entries are rendered open, so their text is readable without JavaScript. Only
     * run on load and on a breakpoint change, never on every update: it would undo what
     * the visitor just opened or closed by hand.
     */
    function applyCollapsedState() {
        var collapsed = collapseQuery.matches;

        notice.querySelectorAll(ITEM_SELECTOR).forEach(function (item) {
            if (typeof item.open === 'boolean') {
                item.open = !collapsed;
            }
        });
    }

    var collapseQuery = window.matchMedia(COLLAPSE_QUERY);

    update();
    applyCollapsedState();
    collapseQuery.addEventListener('change', applyCollapsedState);

    // Sliders and non cacheable plugins inject markup after this script ran.
    if (typeof MutationObserver === 'function') {
        new MutationObserver(update).observe(document.body, { childList: true, subtree: true });
    }

    document.documentElement.classList.add('ne-ai-label-interactive');
})();
