/**
 * Public cookie consent (AEPD-oriented): first-layer reject/configure/accept + granular categories.
 *
 * Apps gate optional scripts with CookieConsent.allows('analytics'|'marketing'|'preferences').
 */

const COOKIE_KEY = "cookieConsent";
const VERSION = 1;
const DAYS = 365;
const CATEGORIES = ["preferences", "analytics", "marketing"];

/** @type {Set<() => void>} */
const listeners = new Set();

const CookieConsent = {
    VERSION,
    CATEGORIES,

    /** @returns {{ v: number, categories: string[] }|null} */
    get() {
        return readConsent();
    },

    /** True when a consent choice exists for the current policy version. */
    hasChoice() {
        const consent = readConsent();
        return consent !== null && consent.v === VERSION;
    },

    /**
     * @param {string} category
     * @returns {boolean}
     */
    allows(category) {
        if (category === "essential") {
            return true;
        }
        const consent = readConsent();
        if (!consent || consent.v !== VERSION) {
            return false;
        }
        return consent.categories.includes(category);
    },

    acceptAll() {
        saveConsent([...CATEGORIES]);
        hideBanner();
        hideSettings();
    },

    rejectAll() {
        saveConsent([]);
        hideBanner();
        hideSettings();
    },

    /**
     * @param {string[]} categories
     */
    save(categories) {
        const cleaned = CATEGORIES.filter((name) => categories.includes(name));
        saveConsent(cleaned);
        hideBanner();
        hideSettings();
    },

    openBanner() {
        const banner = document.getElementById("cookieBanner");
        if (!banner) {
            return;
        }
        showOffcanvas(banner);
    },

    openSettings() {
        const settings = document.getElementById("cookieSettings");
        if (!settings) {
            return;
        }
        syncSettingsForm();
        showOffcanvas(settings);
    },

    /** @param {() => void} callback */
    onChange(callback) {
        listeners.add(callback);
        return () => listeners.delete(callback);
    },
};

window.CookieConsent = CookieConsent;

document.addEventListener("DOMContentLoaded", () => {
    const root = document.querySelector("[data-cookie-consent-root]");
    if (!root) {
        return;
    }

    document.querySelectorAll("[data-cookie-accept-all]").forEach((button) => {
        button.addEventListener("click", () => CookieConsent.acceptAll());
    });
    document.querySelectorAll("[data-cookie-reject-all]").forEach((button) => {
        button.addEventListener("click", () => CookieConsent.rejectAll());
    });
    document.querySelectorAll("[data-cookie-open-settings]").forEach((button) => {
        button.addEventListener("click", (event) => {
            event.preventDefault();
            CookieConsent.openSettings();
        });
    });
    document.querySelectorAll("[data-cookie-save-settings]").forEach((button) => {
        button.addEventListener("click", () => {
            const selected = CATEGORIES.filter((name) => {
                const input = document.getElementById(`cookie-cat-${name}`);
                return input instanceof HTMLInputElement && input.checked;
            });
            CookieConsent.save(selected);
        });
    });

    const bannerDisabled = root.hasAttribute("data-cookie-consent-banner-disabled");
    if (!CookieConsent.hasChoice() && !bannerDisabled && document.getElementById("cookieBanner")) {
        showOffcanvas(document.getElementById("cookieBanner"));
    }
});

/**
 * @returns {{ v: number, categories: string[] }|null}
 */
function readConsent() {
    const raw = getCookie(COOKIE_KEY);
    if (!raw) {
        return null;
    }

    // Legacy values from the first banner iteration.
    if (raw === "essential") {
        return { v: VERSION, categories: [] };
    }
    if (raw === "all") {
        return { v: VERSION, categories: [...CATEGORIES] };
    }

    try {
        const parsed = JSON.parse(decodeURIComponent(raw));
        if (!parsed || typeof parsed !== "object" || !Array.isArray(parsed.categories)) {
            return null;
        }
        return {
            v: Number(parsed.v) || 0,
            categories: parsed.categories.filter((name) => CATEGORIES.includes(name)),
        };
    } catch {
        return null;
    }
}

/**
 * @param {string[]} categories
 */
function saveConsent(categories) {
    const payload = encodeURIComponent(JSON.stringify({ v: VERSION, categories }));
    setCookie(COOKIE_KEY, payload, DAYS);
    for (const listener of listeners) {
        listener();
    }
}

function syncSettingsForm() {
    const consent = readConsent();
    const selected = new Set(consent?.categories ?? []);
    for (const name of CATEGORIES) {
        const input = document.getElementById(`cookie-cat-${name}`);
        if (input instanceof HTMLInputElement) {
            input.checked = selected.has(name);
        }
    }
}

/**
 * @param {HTMLElement|null} element
 */
function showOffcanvas(element) {
    if (!element || !window.bootstrap?.Offcanvas) {
        element?.classList.add("show");
        return;
    }
    window.bootstrap.Offcanvas.getOrCreateInstance(element).show();
}

/**
 * @param {HTMLElement|null} element
 */
function hideOffcanvas(element) {
    if (!element) {
        return;
    }
    if (!window.bootstrap?.Offcanvas) {
        element.classList.remove("show");
        return;
    }
    window.bootstrap.Offcanvas.getOrCreateInstance(element).hide();
}

function hideBanner() {
    hideOffcanvas(document.getElementById("cookieBanner"));
}

function hideSettings() {
    hideOffcanvas(document.getElementById("cookieSettings"));
}

/**
 * @param {string} name
 * @param {string} value
 * @param {number} days
 */
function setCookie(name, value, days = 365) {
    let expires = "";
    if (days) {
        const date = new Date();
        date.setTime(date.getTime() + days * 24 * 60 * 60 * 1000);
        expires = `; expires=${date.toUTCString()}`;
    }
    document.cookie = `${name}=${value || ""}${expires}; path=/; SameSite=Lax`;
}

/**
 * @param {string} name
 * @returns {string|null}
 */
function getCookie(name) {
    const prefix = `${name}=`;
    for (const raw of document.cookie.split(";")) {
        const part = raw.trimStart();
        if (part.startsWith(prefix)) {
            return part.slice(prefix.length);
        }
    }
    return null;
}

export default CookieConsent;
