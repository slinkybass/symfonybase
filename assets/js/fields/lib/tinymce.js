/**
 * TinyMCE helpers for the texteditor field plugin.
 *
 * Autor: slinkybass
 * Version: 1.0
 *
 * HTML contract. Bool: omitted → default; "false"|"0" → false; else true.
 * Attr present → overrides default.
 *
 * Mapped: resize (bool|both), browser-spellcheck, toolbar, menubar, plugins,
 * height, min-height, max-height, language, readonly, branding,
 * elementpath, statusbar, toolbar-mode, toolbar-sticky, autoresize-bottom-margin,
 * convert-urls, paste-as-text, contextmenu, quickbars-selection-toolbar,
 * quickbars-insert-toolbar, content-style (appended after Tabler theme style).
 * Placeholder / readonly: native HTML `placeholder` / `readonly`
 * (FieldTrait::setPlaceholder / isReadonly) → TinyMCE options. Placeholder
 * content CSS is injected because `content_css` is false.
 *
 * Presets (`data-texteditor-preset`): named bundles applied after defaults and
 * before per-option attrs (explicit attrs win). `basic` ≈ safe public content
 * (no chrome; autoresize; min 120 / max 200; toolbar: undo/redo, b/i/u, lists,
 * link, emoticons, charmap, preview; paste_as_text + valid_elements).
 * `email` ≈ real mail chrome from `data-texteditor-email-chrome` (base ± layout;
 * editable `#mce-email-body` only; GetContent strips chrome). Fallback content_style
 * card when chrome attr is absent. Web-safe fonts; no Tabler theme.
 *
 * Height vs autoresize: TinyMCE ignores `height` while `autoresize` is loaded.
 * `data-texteditor-height` drops `autoresize` from the default plugin list (fixed
 * height). If `data-texteditor-plugins` still includes autoresize, `height` is
 * applied as `min_height` when min-height was not set. Use min/max-height for
 * autoresize bounds.
 *
 * App infra (not data-*): oxide/oxide-dark skin toggle via data-bs-theme;
 * content body colors from Tabler CSS vars (skipped for `email` preset);
 * license_key gpl; skin/content_css false; entity_encoding raw (UTF-8 literals
 * instead of named HTML entities).
 *
 * Not mapped: setup/init callbacks; file_picker_callback; custom formats/style_formats;
 * images_upload_*; paste_preprocess; dynamic plugin loading beyond the bundled set.
 */

import tinymce from "tinymce";
import "tinymce/models/dom/model";
import "tinymce/themes/silver";
import "tinymce/icons/default";
import "tinymce/skins/ui/oxide/skin.min.css";
import "tinymce/skins/ui/oxide-dark/skin.min.css";

import "tinymce-i18n/langs/es.js";
import esExtra from "../i18n/tinymce.es.js";

import "tinymce/plugins/accordion";
import "tinymce/plugins/advlist";
import "tinymce/plugins/anchor";
import "tinymce/plugins/autolink";
import "tinymce/plugins/autoresize";
import "tinymce/plugins/autosave";
import "tinymce/plugins/charmap";
import "tinymce/plugins/code";
import "tinymce/plugins/codesample";
import "tinymce/plugins/directionality";
import "tinymce/plugins/emoticons";
import "tinymce/plugins/emoticons/js/emojis";
import "tinymce/plugins/fullscreen";
import "tinymce/plugins/image";
import "tinymce/plugins/importcss";
import "tinymce/plugins/insertdatetime";
import "tinymce/plugins/link";
import "tinymce/plugins/lists";
import "tinymce/plugins/media";
import "tinymce/plugins/nonbreaking";
import "tinymce/plugins/pagebreak";
import "tinymce/plugins/preview";
import "tinymce/plugins/quickbars";
import "tinymce/plugins/save";
import "tinymce/plugins/searchreplace";
import "tinymce/plugins/table";
import "tinymce/plugins/visualblocks";
import "tinymce/plugins/visualchars";
import "tinymce/plugins/wordcount";

import { appLocale, boolAttr, intAttr, strAttr } from "./plugin.js";

tinymce.addI18n("es", esExtra);

export const ATTR = {
    PLUGIN: "data-texteditor-field",
    PRESET: "data-texteditor-preset",
    RESIZE: "data-texteditor-resize",
    SPELLCHECK: "data-texteditor-spellcheck",
    TOOLBAR: "data-texteditor-toolbar",
    MENUBAR: "data-texteditor-menubar",
    PLUGINS: "data-texteditor-plugins",
    HEIGHT: "data-texteditor-height",
    MIN_HEIGHT: "data-texteditor-min-height",
    MAX_HEIGHT: "data-texteditor-max-height",
    LANGUAGE: "data-texteditor-language",
    PLACEHOLDER: "placeholder",
    READONLY: "readonly",
    BRANDING: "data-texteditor-branding",
    ELEMENTPATH: "data-texteditor-elementpath",
    STATUSBAR: "data-texteditor-statusbar",
    TOOLBAR_MODE: "data-texteditor-toolbar-mode",
    TOOLBAR_STICKY: "data-texteditor-toolbar-sticky",
    AUTORESIZE_BOTTOM_MARGIN: "data-texteditor-autoresize-bottom-margin",
    CONVERT_URLS: "data-texteditor-convert-urls",
    PASTE_AS_TEXT: "data-texteditor-paste-as-text",
    CONTEXTMENU: "data-texteditor-contextmenu",
    QUICKBARS_SELECTION_TOOLBAR: "data-texteditor-quickbars-selection-toolbar",
    QUICKBARS_INSERT_TOOLBAR: "data-texteditor-quickbars-insert-toolbar",
    CONTENT_STYLE: "data-texteditor-content-style",
    EMAIL_CHROME: "data-texteditor-email-chrome",
};

/** Placeholder in `data-texteditor-email-chrome` HTML; swapped for `#mce-email-body`. */
export const EMAIL_BODY_MARKER = "[[[MCE_EMAIL_BODY]]]";
export const EMAIL_BODY_ID = "mce-email-body";

export const PRESET_BASIC = "basic";
export const PRESET_EMAIL = "email";

/** Default canvas/card theme when email chrome HTML is absent (not Tabler admin theme). */
export const EMAIL_CONTENT_THEME = {
    canvas: "#f6f6f6",
    background: "#ffffff",
    color: "#182433",
    fontFamily: "sans-serif",
    fontSize: "14px",
    lineHeight: "1.5",
};

/** Named option bundles. Applied before per-attr overrides. */
export const PRESETS = {
    // Safe for public HTML dumps: semantic marks/lists/links only (no fonts/colors/blocks).
    [PRESET_BASIC]: {
        plugins: ["autolink", "autoresize", "charmap", "emoticons", "link", "lists", "preview"],
        toolbar: "undo redo | bold italic underline | bullist numlist | link emoticons charmap | preview",
        menubar: false,
        statusbar: false,
        elementpath: false,
        contextmenu: false,
        quickbars_selection_toolbar: false,
        quickbars_insert_toolbar: false,
        browser_spellcheck: true,
        resize: false,
        min_height: 120,
        max_height: 200,
        paste_as_text: true,
        valid_elements: "p,br,strong/b,em/i,u,a[href|target|rel],ul,ol,li",
    },
    // Email body: optional chrome via data-texteditor-email-chrome; web-safe fonts.
    // table_toolbar false: default floats on any <td> ancestor; re-enabled only for
    // tables inside #mce-email-body.
    [PRESET_EMAIL]: {
        plugins: ["advlist", "autolink", "autoresize", "charmap", "code", "emoticons", "image", "link", "lists", "preview", "table", "wordcount"],
        toolbar: "undo redo | bold italic underline strikethrough | fontfamily fontsize | alignleft aligncenter alignright alignjustify | outdent indent | numlist bullist | forecolor removeformat | link image table | emoticons charmap | code preview",
        font_family_formats:
            "Sans Serif=sans-serif;Arial=arial,helvetica,sans-serif;Georgia=georgia,palatino,serif;Courier New=courier new,courier,monospace;Tahoma=tahoma,arial,helvetica,sans-serif;Times New Roman=times new roman,times,serif;Verdana=verdana,geneva,sans-serif",
        table_toolbar: false,
        menubar: false,
        contextmenu: false,
        quickbars_selection_toolbar: false,
        quickbars_insert_toolbar: false,
        browser_spellcheck: true,
        resize: false,
        min_height: 280,
        convert_urls: false,
    },
};

export const DEFAULT_PLUGINS = ["accordion", "advlist", "anchor", "autolink", "autoresize", "autosave", "charmap", "code", "codesample", "directionality", "emoticons", "fullscreen", "image", "importcss", "insertdatetime", "link", "lists", "media", "nonbreaking", "pagebreak", "preview", "quickbars", "save", "searchreplace", "table", "visualblocks", "visualchars", "wordcount"];

export const DEFAULT_TOOLBAR = "undo redo | bold italic underline strikethrough | fontfamily fontsize blocks | alignleft aligncenter alignright alignjustify | outdent indent | numlist bullist | forecolor backcolor removeformat | link image media table | emoticons charmap | pagebreak anchor | codesample code | preview fullscreen";

export const TOOLBAR_MODE_FLOATING = "floating";
export const TOOLBAR_MODE_SLIDING = "sliding";
export const TOOLBAR_MODE_SCROLLING = "scrolling";
export const TOOLBAR_MODE_WRAP = "wrap";

export const RESIZE_BOTH = "both";

/** App defaults (preserve prior form-type-texteditor behaviour). */
export function editorDefaults() {
    return {
        plugins: [...DEFAULT_PLUGINS],
        language: defaultLanguage(),
        resize: false,
        browser_spellcheck: true,
        toolbar: DEFAULT_TOOLBAR,
        menubar: false,
        contextmenu: false,
        quickbars_selection_toolbar: false,
        quickbars_insert_toolbar: false,
        autoresize_bottom_margin: 0,
        skin: false,
        content_css: false,
        branding: false,
        convert_urls: false,
        entity_encoding: "raw",
        license_key: "gpl",
    };
}

/**
 * @param {Element} el
 * @param {Record<string, unknown>} [defaults]
 */
export function editorOptsFromElement(el, defaults = editorDefaults()) {
    const opts = { ...defaults };

    applyPreset(opts, strAttr(el, ATTR.PRESET, null));

    if (el.hasAttribute(ATTR.RESIZE)) {
        const raw = strAttr(el, ATTR.RESIZE, "");
        opts.resize = raw === RESIZE_BOTH ? RESIZE_BOTH : boolAttr(el, ATTR.RESIZE, false);
    }
    if (el.hasAttribute(ATTR.SPELLCHECK)) {
        opts.browser_spellcheck = boolAttr(el, ATTR.SPELLCHECK, true);
    }
    if (el.hasAttribute(ATTR.TOOLBAR)) {
        opts.toolbar = strAttr(el, ATTR.TOOLBAR, DEFAULT_TOOLBAR);
    }
    if (el.hasAttribute(ATTR.MENUBAR)) {
        const raw = strAttr(el, ATTR.MENUBAR, "");
        if (raw === "false" || raw === "0") {
            opts.menubar = false;
        } else if (raw === "true" || raw === "1") {
            opts.menubar = true;
        } else {
            opts.menubar = raw;
        }
    }
    if (el.hasAttribute(ATTR.PLUGINS)) {
        opts.plugins = listAttr(el, ATTR.PLUGINS);
    }
    if (el.hasAttribute(ATTR.MIN_HEIGHT)) {
        opts.min_height = intAttr(el, ATTR.MIN_HEIGHT, 0, 0);
    }
    if (el.hasAttribute(ATTR.MAX_HEIGHT)) {
        opts.max_height = intAttr(el, ATTR.MAX_HEIGHT, 0, 0);
    }
    if (el.hasAttribute(ATTR.HEIGHT)) {
        applyFixedHeight(opts, intAttr(el, ATTR.HEIGHT, 0, 0), {
            pluginsExplicit: el.hasAttribute(ATTR.PLUGINS),
            minHeightExplicit: el.hasAttribute(ATTR.MIN_HEIGHT),
        });
    }
    if (el.hasAttribute(ATTR.LANGUAGE)) {
        opts.language = strAttr(el, ATTR.LANGUAGE, opts.language);
    }
    const placeholder = strAttr(el, ATTR.PLACEHOLDER, null);
    if (placeholder !== null && placeholder !== "") {
        opts.placeholder = placeholder;
    }
    if (el.hasAttribute(ATTR.READONLY)) {
        opts.readonly = boolAttr(el, ATTR.READONLY, false);
    }
    if (el.hasAttribute(ATTR.BRANDING)) {
        opts.branding = boolAttr(el, ATTR.BRANDING, false);
    }
    if (el.hasAttribute(ATTR.ELEMENTPATH)) {
        opts.elementpath = boolAttr(el, ATTR.ELEMENTPATH, true);
    }
    if (el.hasAttribute(ATTR.STATUSBAR)) {
        opts.statusbar = boolAttr(el, ATTR.STATUSBAR, true);
    }
    if (el.hasAttribute(ATTR.TOOLBAR_MODE)) {
        opts.toolbar_mode = strAttr(el, ATTR.TOOLBAR_MODE, TOOLBAR_MODE_FLOATING);
    }
    if (el.hasAttribute(ATTR.TOOLBAR_STICKY)) {
        opts.toolbar_sticky = boolAttr(el, ATTR.TOOLBAR_STICKY, false);
    }
    if (el.hasAttribute(ATTR.AUTORESIZE_BOTTOM_MARGIN)) {
        opts.autoresize_bottom_margin = intAttr(el, ATTR.AUTORESIZE_BOTTOM_MARGIN, 0, 0);
    }
    if (el.hasAttribute(ATTR.CONVERT_URLS)) {
        opts.convert_urls = boolAttr(el, ATTR.CONVERT_URLS, false);
    }
    if (el.hasAttribute(ATTR.PASTE_AS_TEXT)) {
        opts.paste_as_text = boolAttr(el, ATTR.PASTE_AS_TEXT, false);
    }
    if (el.hasAttribute(ATTR.CONTEXTMENU)) {
        const raw = strAttr(el, ATTR.CONTEXTMENU, "");
        opts.contextmenu = raw === "false" || raw === "0" ? false : raw;
    }
    if (el.hasAttribute(ATTR.QUICKBARS_SELECTION_TOOLBAR)) {
        const raw = strAttr(el, ATTR.QUICKBARS_SELECTION_TOOLBAR, "");
        opts.quickbars_selection_toolbar = raw === "false" || raw === "0" ? false : raw;
    }
    if (el.hasAttribute(ATTR.QUICKBARS_INSERT_TOOLBAR)) {
        const raw = strAttr(el, ATTR.QUICKBARS_INSERT_TOOLBAR, "");
        opts.quickbars_insert_toolbar = raw === "false" || raw === "0" ? false : raw;
    }

    const extraContentStyle = el.hasAttribute(ATTR.CONTENT_STYLE) ? strAttr(el, ATTR.CONTENT_STYLE, "") : "";
    opts.content_style = [editorContentStyle(el), extraContentStyle].filter(Boolean).join(" ");

    return opts;
}

/**
 * @param {HTMLElement} el
 * @param {Record<string, unknown>} [opts]
 */
export function createEditor(el, opts = editorOptsFromElement(el)) {
    return tinymce.init({
        ...opts,
        target: el,
        setup: (editor) => {
            bindEmailChrome(editor, el);
            editor.on("init", () => {
                applyEditorContentTheme(editor);
                // TinyMCE paints the iframe element white by default; for email
                // preset that hides the gray canvas around the 580px card.
                if (isEmailPreset(el) && editor.iframeElement) {
                    editor.iframeElement.style.backgroundColor = EMAIL_CONTENT_THEME.canvas;
                }
                // TinyMCE autoresize can lock onto a wrong chrome height on first
                // paint and then skip later mceAutoResize when contentHeight is unchanged.
                scheduleAutoresize(editor);
            });
        },
    });
}

let themeBound = false;

/** Call once from the entrypoint `onReady`. */
export function bindThemeSync() {
    if (themeBound) {
        return;
    }
    themeBound = true;
    syncTinyMceSkin();
    new MutationObserver(syncTinyMceSkin).observe(document.documentElement, {
        attributes: true,
        attributeFilter: ["data-bs-theme"],
    });
    // Editors in inactive Bootstrap/EA tabs init with a collapsed height.
    document.addEventListener("shown.bs.tab", (event) => {
        const trigger = event.target;
        if (!(trigger instanceof Element)) {
            return;
        }
        const selector = trigger.getAttribute("data-bs-target") || trigger.getAttribute("href");
        if (!selector || !selector.startsWith("#")) {
            return;
        }
        const pane = document.querySelector(selector);
        if (!pane) {
            return;
        }
        pane.querySelectorAll(`textarea[${ATTR.PLUGIN}]`).forEach((textarea) => {
            const editor = tinymce.get(textarea.id);
            if (editor) {
                scheduleAutoresize(editor);
            }
        });
    });
}

/** Re-measure after paint (and on tab show). Bypasses TinyMCE's skip-if-same-contentHeight. */
function scheduleAutoresize(editor) {
    if (!editor.plugins?.autoresize) {
        return;
    }
    const run = () => {
        if (!editor.removed) {
            resizeEditorToContent(editor);
        }
    };
    requestAnimationFrame(() => {
        requestAnimationFrame(run);
    });
}

/**
 * Set container height from document offsetHeight + editor chrome.
 * Prefer offsetHeight over scrollHeight: the latter grows with the iframe.
 */
function resizeEditorToContent(editor) {
    const doc = editor.getDoc();
    const body = editor.getBody();
    const container = editor.getContainer();
    const contentArea = editor.getContentAreaContainer();
    if (!doc || !body || !container || !contentArea) {
        return;
    }

    const html = doc.documentElement;
    editor.dom.setStyles(html, { height: "auto", "min-height": 0 });
    editor.dom.setStyles(body, { "min-height": "inherit" });

    const marginTop = Number.parseInt(editor.dom.getStyle(html, "margin-top", true) || "0", 10) || 0;
    const marginBottom = Number.parseInt(editor.dom.getStyle(html, "margin-bottom", true) || "0", 10) || 0;
    const bottomMargin = Number(editor.options.get("autoresize_bottom_margin")) || 0;
    const contentHeight = html.offsetHeight + marginTop + marginBottom + bottomMargin;
    const chrome = Math.max(0, container.offsetHeight - contentArea.offsetHeight);
    const minHeight = Number(editor.options.get("min_height")) || 100;
    const maxHeight = editor.options.get("max_height");

    let height = Math.max(minHeight, contentHeight + chrome);
    let atMax = false;
    if (maxHeight && height > maxHeight) {
        height = maxHeight;
        atMax = true;
    }

    body.style.overflowY = atMax ? "" : "hidden";
    editor.dom.setStyle(container, "height", `${height}px`);
}

function defaultLanguage() {
    return appLocale("es");
}

/**
 * @param {Record<string, unknown>} opts
 * @param {string|null} preset
 */
function applyPreset(opts, preset) {
    if (!preset || !PRESETS[preset]) {
        return;
    }
    const bundle = PRESETS[preset];
    for (const [key, value] of Object.entries(bundle)) {
        opts[key] = Array.isArray(value) ? [...value] : value;
    }
}

/** CSV or space-separated list. */
function listAttr(el, name) {
    const raw = strAttr(el, name);
    if (raw === null || raw === "") {
        return [];
    }
    if (raw.includes(",")) {
        return raw
            .split(",")
            .map((part) => part.trim())
            .filter(Boolean);
    }
    return raw
        .split(/\s+/)
        .map((part) => part.trim())
        .filter(Boolean);
}

/**
 * @param {unknown} plugins
 * @returns {string[]}
 */
function normalizePlugins(plugins) {
    if (Array.isArray(plugins)) {
        return plugins.map(String).filter(Boolean);
    }
    if (typeof plugins !== "string" || plugins === "") {
        return [];
    }
    return plugins
        .split(/[,\s]+/)
        .map((part) => part.trim())
        .filter(Boolean);
}

/**
 * @param {Record<string, unknown>} opts
 * @param {number} height
 * @param {{ pluginsExplicit: boolean, minHeightExplicit: boolean }} flags
 */
function applyFixedHeight(opts, height, { pluginsExplicit, minHeightExplicit }) {
    opts.height = height;

    const plugins = normalizePlugins(opts.plugins);
    if (!plugins.includes("autoresize")) {
        return;
    }

    if (!pluginsExplicit) {
        // Default plugin set: fixed height wins over autoresize.
        opts.plugins = plugins.filter((name) => name !== "autoresize");
        return;
    }

    // Custom plugins still use autoresize — height is ignored by TinyMCE; use min_height.
    if (!minHeightExplicit) {
        opts.min_height = height;
    }
}

function isDarkTheme() {
    return document.documentElement.getAttribute("data-bs-theme") === "dark";
}

function resolvedTablerValue(property, variable) {
    const probe = document.createElement("span");
    probe.style[property] = `var(${variable})`;
    document.documentElement.appendChild(probe);
    const value = getComputedStyle(probe)[property];
    probe.remove();

    return value;
}

function tablerContentTheme() {
    return {
        background: resolvedTablerValue("backgroundColor", "--tblr-bg-surface"),
        color: resolvedTablerValue("color", "--tblr-body-color"),
        fontFamily: resolvedTablerValue("fontFamily", "--tblr-body-font-family"),
    };
}

/**
 * @param {Element|null|undefined} el
 * @returns {boolean}
 */
function isEmailPreset(el) {
    if (!el || typeof el.hasAttribute !== "function") {
        return false;
    }

    return strAttr(el, ATTR.PRESET, null) === PRESET_EMAIL;
}

/**
 * Chrome HTML from the textarea or a wrapping `[data-texteditor-email-chrome]`.
 *
 * @param {Element|null|undefined} el
 * @returns {string|null}
 */
function emailChromeTemplate(el) {
    if (!el) {
        return null;
    }
    const own = strAttr(el, ATTR.EMAIL_CHROME, null);
    if (own) {
        return own;
    }
    const wrap = el.closest?.(`[${ATTR.EMAIL_CHROME}]`);
    if (!wrap) {
        return null;
    }

    return wrap.getAttribute(ATTR.EMAIL_CHROME);
}

/**
 * @param {Element|null|undefined} el
 * @returns {boolean}
 */
function hasEmailChrome(el) {
    const chrome = emailChromeTemplate(el);

    return Boolean(chrome && chrome.includes(EMAIL_BODY_MARKER));
}

/**
 * Wrap stored body HTML in `data-texteditor-email-chrome` for WYSIWYG editing.
 *
 * @param {string} bodyHtml
 * @param {string} chrome
 * @returns {string}
 */
function wrapEmailBody(bodyHtml, chrome) {
    return chrome.replaceAll(
        EMAIL_BODY_MARKER,
        `<div id="${EMAIL_BODY_ID}" contenteditable="true">${bodyHtml}</div>`,
    );
}

/**
 * Lock chrome nodes; keep `#mce-email-body` as the only editable island.
 *
 * @param {import('tinymce').Editor} editor
 */
function lockEmailChrome(editor) {
    const root = editor.getBody?.();
    const editable = root?.querySelector?.(`#${EMAIL_BODY_ID}`);
    if (!root || !editable) {
        return;
    }
    editable.setAttribute("contenteditable", "true");
    root.querySelectorAll("*").forEach((node) => {
        if (node === editable || editable.contains(node)) {
            if (node !== editable) {
                node.removeAttribute("contenteditable");
            }
            return;
        }
        node.setAttribute("contenteditable", "false");
    });
}

/**
 * Wire BeforeSetContent / GetContent / SetContent so only the body is persisted.
 *
 * @param {import('tinymce').Editor} editor
 * @param {HTMLElement} el
 */
function bindEmailChrome(editor, el) {
    if (!hasEmailChrome(el)) {
        return;
    }

    editor.on("BeforeSetContent", (event) => {
        if (event.selection) {
            return;
        }
        // Re-read from DOM so callers can swap `data-texteditor-email-chrome` live.
        const chrome = emailChromeTemplate(el);
        if (!chrome || !chrome.includes(EMAIL_BODY_MARKER)) {
            return;
        }
        const html = String(event.content ?? "");
        if (html.includes(`id="${EMAIL_BODY_ID}"`) || html.includes(`id='${EMAIL_BODY_ID}'`)) {
            return;
        }
        event.content = wrapEmailBody(html, chrome);
    });

    editor.on("GetContent", (event) => {
        if (event.selection) {
            return;
        }
        const editable = editor.getBody()?.querySelector(`#${EMAIL_BODY_ID}`);
        if (!editable) {
            return;
        }
        if (event.format === "text") {
            event.content = editable.innerText ?? editable.textContent ?? "";
            return;
        }
        event.content = editable.innerHTML;
    });

    editor.on("SetContent", () => {
        lockEmailChrome(editor);
    });

    editor.on("init", () => {
        lockEmailChrome(editor);
        bindEmailBodyTableToolbar(editor);
        const editable = editor.getBody()?.querySelector(`#${EMAIL_BODY_ID}`);
        if (editable) {
            editor.selection.select(editable, true);
            editor.selection.collapse(true);
        }
    });
}

/**
 * Table floating UI only for tables the user inserted inside `#mce-email-body`
 * (not chrome / layout ancestors).
 *
 * @param {import('tinymce').Editor} editor
 */
function bindEmailBodyTableToolbar(editor) {
    editor.ui.registry.addContextToolbar("emailbodytable", {
        predicate: (node) => {
            const emailBody = editor.getBody()?.querySelector(`#${EMAIL_BODY_ID}`);
            if (!emailBody) {
                return false;
            }
            const table = editor.dom.getParent(node, "table");
            return Boolean(table && emailBody.contains(table));
        },
        items: "tableprops tabledelete | tableinsertrowbefore tableinsertrowafter tabledeleterow | tableinsertcolbefore tableinsertcolafter tabledeletecol",
        scope: "node",
        position: "node",
    });
}

/**
 * @param {Element|null|undefined} el
 * @returns {{ background: string, color: string, fontFamily: string, fontSize?: string, lineHeight?: string, canvas?: string }}
 */
function contentThemeFor(el) {
    if (isEmailPreset(el)) {
        return EMAIL_CONTENT_THEME;
    }

    return tablerContentTheme();
}

/**
 * @param {Element|null|undefined} el
 */
function editorContentStyle(el) {
    const theme = contentThemeFor(el);
    // content_css is disabled for Tabler theming; resolve CSS vars in the parent
    // document and inject computed values (iframe cannot see --tblr-* otherwise).
    // Placeholder ::before is normally shipped in the content skin.
    if (isEmailPreset(el) && hasEmailChrome(el)) {
        // Real chrome HTML supplies the card; only theme the canvas + editable island.
        return [
            `html, body { background-color: ${theme.canvas}; margin: 0; padding: 0; }`,
            `body { font-family: ${theme.fontFamily}; font-size: ${theme.fontSize}; line-height: ${theme.lineHeight}; color: ${theme.color}; }`,
            // Zero first/last child margins so gaps to layout siblings match preview
            // margin-collapse (a wrapping div otherwise doubles the space).
            `#${EMAIL_BODY_ID} { min-height: 1.5em; outline: none; margin: 0; padding: 0; }`,
            `#${EMAIL_BODY_ID} > :first-child { margin-top: 0; }`,
            `#${EMAIL_BODY_ID} > :last-child { margin-bottom: 0; }`,
            `.mce-content-body[data-mce-placeholder]:not(.mce-visualblocks)::before {`,
            `content: attr(data-mce-placeholder); position: absolute; opacity: 0.5;`,
            `pointer-events: none; color: ${theme.color};`,
            `}`,
        ].join(" ");
    }
    // Email preset without chrome attr: simulate the base content card.
    if (isEmailPreset(el)) {
        return [
            `html { background-color: ${theme.canvas}; }`,
            `body {`,
            `box-sizing: border-box; max-width: 580px; margin: 20px auto; padding: 24px;`,
            `background-color: ${theme.background}; color: ${theme.color};`,
            `font-family: ${theme.fontFamily}; font-size: ${theme.fontSize}; line-height: ${theme.lineHeight};`,
            `border-radius: 4px; position: relative;`,
            `}`,
            `.mce-content-body[data-mce-placeholder]:not(.mce-visualblocks)::before {`,
            `content: attr(data-mce-placeholder); position: absolute; opacity: 0.5;`,
            `pointer-events: none; color: ${theme.color};`,
            `}`,
        ].join(" ");
    }

    return [
        `body { background-color: ${theme.background}; color: ${theme.color}; font-family: ${theme.fontFamily}; position: relative; }`,
        `.mce-content-body[data-mce-placeholder]:not(.mce-visualblocks)::before {`,
        `content: attr(data-mce-placeholder); position: absolute; opacity: 0.5;`,
        `pointer-events: none; color: ${theme.color};`,
        `}`,
    ].join(" ");
}

function applyEditorContentTheme(editor) {
    const body = editor.getBody?.();
    if (!body) {
        return;
    }
    const el = editor.getElement?.();
    const theme = contentThemeFor(el);
    // Email + real chrome: canvas gray on the iframe body (card comes from HTML).
    if (isEmailPreset(el) && hasEmailChrome(el)) {
        body.style.backgroundColor = theme.canvas;
        body.style.color = theme.color;
        body.style.fontFamily = theme.fontFamily;
        body.style.fontSize = theme.fontSize;
        body.style.lineHeight = theme.lineHeight;
        body.style.margin = "0";
        body.style.padding = "0";
        return;
    }
    // Email fallback card simulation.
    if (isEmailPreset(el)) {
        body.style.backgroundColor = theme.background;
        body.style.color = theme.color;
        body.style.fontFamily = theme.fontFamily;
        body.style.fontSize = theme.fontSize;
        body.style.lineHeight = theme.lineHeight;
        return;
    }
    body.style.backgroundColor = theme.background;
    body.style.color = theme.color;
    body.style.fontFamily = theme.fontFamily;
}

function syncTinyMceSkin() {
    const dark = isDarkTheme();
    document.querySelectorAll('link[rel="stylesheet"]').forEach((link) => {
        const href = link.href;
        if (href.includes("/skins/ui/oxide-dark/")) {
            link.disabled = !dark;
        } else if (href.includes("/skins/ui/oxide/")) {
            link.disabled = dark;
        }
    });
    tinymce.get().forEach(applyEditorContentTheme);
}
