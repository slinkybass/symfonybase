// Contact link
import "./base/contact-link.js";

import Admin from "./shell/admin.js";
window.Admin = Admin;

document.addEventListener("DOMContentLoaded", () => {
    Admin.removeHashFromUrl();
    Admin.createSearchHighlight();
    Admin.createFilters();
    Admin.createBatchActions();
    Admin.createActionConfirmationModals();
    Admin.createDefaultRowAction();
    Admin.createActionHandlers();
});

import "./project/admin.js";
import "../css/admin.css";
