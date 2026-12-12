// Stimulus
import "../stimulus_bootstrap.js";

// Tabler
import * as bootstrap from "@tabler/core";
window.bootstrap = bootstrap;
import "@tabler/core/dist/css/tabler.min.css";
import "@tabler/core/dist/css/tabler-flags.min.css";

// DirtyForm
import DirtyForm from "dirty-form";
window.DirtyForm = DirtyForm;

// SweetAlert2
import _swal from "sweetalert2";
const Swal = _swal.mixin({
    customClass: {
        confirmButton: "btn btn-primary",
        denyButton: "btn btn-danger",
        cancelButton: "btn btn-secondary",
    },
    buttonsStyling: false,
});
window.Swal = Swal;
const Toast = Swal.mixin({
    toast: true,
    position: "bottom-end",
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true,
    didOpen: (toast) => {
        toast.onmouseenter = Swal.stopTimer;
        toast.onmouseleave = Swal.resumeTimer;
    },
});
window.Toast = Toast;
import "sweetalert2/dist/sweetalert2.min.css";

// Moment
import moment from "moment/min/moment-with-locales.min.js";
window.moment = moment;

// BasicLightbox
import basicLightbox from "basiclightbox";
window.basicLightbox = basicLightbox;
import "basiclightbox/dist/basicLightbox.min.css";

// HierarchyFields
import "./fields/helpers/hierarchy-fields.js";

// TomSelect
import Autocomplete from "./fields/helpers/autocomplete.js";
window.Autocomplete = Autocomplete;
import "@tabler/core/dist/libs/tom-select/dist/css/tom-select.bootstrap5.min.css";

// NoUISlider
import "nouislider/dist/nouislider.min.css";

// Tabler Vendors
import "@tabler/core/dist/css/tabler-vendors.min.css";

// UX Translator
import { trans } from "../translator.js";
window.trans = trans;

// Cookie consent
import "./base/cookie-consent.js";

// Page color scheme
import "./base/color-scheme.js";

import App from "./shell/app.js";
window.App = App;

document.addEventListener("DOMContentLoaded", () => {
    App.setMomentLocale();
    App.createAutoCompleteFields();
    App.persistSelectedTab();
    App.createUnsavedFormChangesWarning();
    App.createFieldsWithErrors();
    App.createLightboxes();
    App.setTabAsActive();
    App.preventMultipleFormSubmission();
    App.relocateTableModals();
});

document.addEventListener("ea.collection.item-added", () => {
    App.createAutoCompleteFields();
});

import "./project/app.js";
import "../css/app.css";
