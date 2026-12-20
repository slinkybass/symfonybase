const copyTimers = new WeakMap();

function hideTooltip(element) {
    window.bootstrap?.Tooltip?.getInstance(element)?.hide();
}

function tooltipTip(tooltip) {
    return tooltip?._getTipElement() ?? null;
}

function setTooltipLabel(element, label) {
    element.removeAttribute("title");
    element.setAttribute("aria-label", label);
    element.setAttribute("data-bs-original-title", label);

    const tooltip = window.bootstrap?.Tooltip?.getInstance(element);
    const inner = tooltipTip(tooltip)?.querySelector(".tooltip-inner") ?? null;
    if (inner) {
        inner.textContent = label;
    }

    tooltip?.update();
}

function showTooltip(element) {
    const tooltip = window.bootstrap?.Tooltip?.getOrCreateInstance(element);
    if (tooltipTip(tooltip)?.classList.contains("show")) {
        return;
    }

    tooltip?.show();
}

async function copyText(value) {
    try {
        await navigator.clipboard.writeText(value);
        return;
    } catch {
        const helper = document.createElement("textarea");
        helper.value = value;
        helper.setAttribute("readonly", "");
        helper.style.position = "fixed";
        helper.style.left = "-9999px";
        document.body.appendChild(helper);
        helper.select();
        document.execCommand("copy");
        helper.remove();
    }
}

function contactLinkPopperConfig(defaultConfig) {
    return {
        ...defaultConfig,
        placement: "top",
        strategy: "fixed",
        modifiers: [...(defaultConfig.modifiers ?? []).map((modifier) => (modifier.name === "preventOverflow" ? { ...modifier, options: { ...modifier.options, boundary: "viewport" } } : modifier)), { name: "flip", enabled: false }],
    };
}

function ensureContactLinkDropdown(toggle) {
    const Dropdown = window.bootstrap?.Dropdown;
    if (!Dropdown || toggle.dataset.contactLinkReady === "1") {
        return;
    }

    Dropdown.getInstance(toggle)?.dispose();
    Dropdown.getOrCreateInstance(toggle, {
        autoClose: "outside",
        popperConfig: contactLinkPopperConfig,
    });
    toggle.dataset.contactLinkReady = "1";
}

function createContactLinkDropdowns() {
    document.querySelectorAll(".contact-link [data-bs-toggle='dropdown']").forEach((toggle) => {
        ensureContactLinkDropdown(toggle);
    });

    document.addEventListener(
        "click",
        (event) => {
            const toggle = event.target.closest(".contact-link [data-bs-toggle='dropdown']");
            if (toggle) {
                ensureContactLinkDropdown(toggle);
            }
        },
        true,
    );
}

function createContactLinkActions() {
    document.addEventListener("click", async (event) => {
        const copyButton = event.target.closest(".contact-link [data-copy-value]");
        if (!copyButton) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();

        await copyText(copyButton.getAttribute("data-copy-value") ?? "");

        const copied = copyButton.getAttribute("data-copied-label");
        const original = copyButton.getAttribute("data-copy-label");
        if (!copied || !original) {
            return;
        }

        copyButton.classList.add("is-copied");
        setTooltipLabel(copyButton, copied);
        showTooltip(copyButton);

        window.clearTimeout(copyTimers.get(copyButton));
        copyTimers.set(
            copyButton,
            window.setTimeout(() => {
                copyButton.classList.remove("is-copied");
                setTooltipLabel(copyButton, original);
                if (!copyButton.matches(":hover")) {
                    hideTooltip(copyButton);
                }
            }, 1500),
        );
    });
}

document.addEventListener("DOMContentLoaded", () => {
    createContactLinkDropdowns();
    createContactLinkActions();
});
