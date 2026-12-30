/** Keep Swagger UI dark-mode in sync with the Tabler cookie theme. */
function syncSwaggerTheme() {
    const dark = document.documentElement.getAttribute("data-bs-theme") === "dark";
    document.documentElement.classList.toggle("dark-mode", dark);
}

/** Put Authorize on the OpenAPI title row; Swagger renders it under Servers. */
function placeAuthorizeButton() {
    const info = document.querySelector("#swagger-ui .information-container .info");
    const auth = document.querySelector("#swagger-ui .auth-wrapper");
    if (!info || !auth || info.contains(auth)) {
        return;
    }
    info.appendChild(auth);
    document.getElementById("swagger-ui")?.classList.add("docs-auth-placed");
}

function syncDocsChrome() {
    syncSwaggerTheme();
    placeAuthorizeButton();
}

syncDocsChrome();
window.addEventListener("load", syncDocsChrome);

new MutationObserver(syncDocsChrome).observe(document.documentElement, {
    attributes: true,
    attributeFilter: ["class", "data-bs-theme"],
});

const swaggerRoot = document.getElementById("swagger-ui");
if (swaggerRoot) {
    new MutationObserver(placeAuthorizeButton).observe(swaggerRoot, {
        childList: true,
        subtree: true,
    });
}
