/* =========================================
   DawaLink - Main JavaScript
   Laravel REST API + session auth version
========================================= */

"use strict";

// =========================================
// 1. إعدادات عامة والحالة
// =========================================

const API_BASE = "/api";

const LOCALE = window.APP_LOCALE || "ar";
const UI = window.APP_UI || {};

function t(path, replacements) {
    const value = path
        .split(".")
        .reduce((node, key) => (node == null ? undefined : node[key]), UI);

    if (typeof value !== "string") {
        console.warn("[i18n] missing key:", path);
        return path;
    }

    return replacements
        ? value.replace(/:(\w+)/g, (match, key) => (replacements[key] ?? match))
        : value;
}

let csrfTokenValue =
    document.querySelector('meta[name="csrf-token"]')?.content ?? "";

const ROLE_LABELS = {
    admin: t("roles.admin"),
    pharmacy: t("roles.pharmacy"),
    supplier: t("roles.supplier"),
    user: t("roles.user")
};

const STATUS_LABELS = {
    pending: t("status.pending"),
    accepted: t("status.accepted"),
    rejected: t("status.rejected"),
    completed: t("status.completed")
};

const STOCK_LABELS = {
    available: t("stock.available"),
    medium: t("stock.medium"),
    low: t("stock.low")
};

const PAGE_ROLES = {
    pharmacy: ["pharmacy", "admin"],
    supplier: ["supplier", "admin"],
    admin: ["admin"]
};

const state = {
    user: null,
    currentPage: "home",
    pharmacyId: null,
    pharmacies: [],
    inventory: [],
    results: [],
    adminUsers: [],
    searchToken: 0
};

const $ = selector => document.querySelector(selector);

const searchInput = $("#medicineSearch");

const modalBackdrop = $("#modalBackdrop");
const modalContent = $("#modalContent");
const toastElement = $("#toast");

// =========================================
// 1.b الثيم (فاتح / داكن)
// =========================================

const THEME_KEY = "puls-theme";

const THEME_COLORS = {
    light: "#fbf8f8",
    dark: "#141013"
};

function currentTheme() {
    return document.documentElement.dataset.theme === "dark" ? "dark" : "light";
}

function applyTheme(theme, persist) {
    document.documentElement.dataset.theme = theme;

    const toggle = $("#themeToggle");
    if (toggle) {
        toggle.setAttribute("aria-pressed", String(theme === "dark"));
    }

    const meta = document.querySelector('meta[name="theme-color"]');
    if (meta) {
        meta.content = THEME_COLORS[theme];
    }

    if (!persist) {
        return;
    }

    try {
        localStorage.setItem(THEME_KEY, theme);
    } catch (error) {
        // storage can be unavailable (private mode) — the theme still applies
    }
}

function savedTheme() {
    try {
        return localStorage.getItem(THEME_KEY);
    } catch (error) {
        return null;
    }
}

function initTheme() {
    applyTheme(currentTheme(), false);

    $("#themeToggle")?.addEventListener("click", () => {
        applyTheme(currentTheme() === "dark" ? "light" : "dark", true);
    });

    window.matchMedia("(prefers-color-scheme: dark)").addEventListener?.("change", event => {
        if (!savedTheme()) {
            applyTheme(event.matches ? "dark" : "light", false);
        }
    });
}

// =========================================
// 2. أدوات مساعدة
// =========================================

function escapeHTML(value) {
    return String(value ?? "").replace(/[&<>"']/g, character => ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#039;"
    })[character]);
}

function formatNumber(value) {
    return Number(value || 0).toLocaleString(
        LOCALE === "ar" ? "ar-EG-u-nu-latn" : "en-US"
    );
}

function roleLabel(role) {
    return ROLE_LABELS[role] ?? t("common.unknown");
}

function statusLabel(status) {
    return STATUS_LABELS[status] ?? t("common.unknown");
}

function stockLabel(status) {
    return STOCK_LABELS[status] ?? t("common.unknown");
}

function showToast(message) {
    if (!toastElement) return;

    toastElement.textContent = message;
    toastElement.classList.add("show");

    clearTimeout(showToast.timer);

    showToast.timer = setTimeout(() => {
        toastElement.classList.remove("show");
    }, 3200);
}

function debounce(callback, delay) {
    let timer = null;

    return (...args) => {
        clearTimeout(timer);
        timer = setTimeout(() => callback(...args), delay);
    };
}

// =========================================
// 3. طبقة الاتصال بالـ API
// =========================================

class ApiError extends Error {
    constructor(status, payload) {
        super(payload?.message || t("errors.request_failed"));

        this.name = "ApiError";
        this.status = status;
        this.errors = payload?.errors ?? {};
    }
}

// التوكن بيتجدد بعد تسجيل الدخول، فبنجيبه من الصفحة تاني بدل ما نفضل بالقديم
async function refreshCsrfToken() {
    try {
        const response = await fetch("/", {
            credentials: "same-origin",
            headers: { Accept: "text/html" }
        });
        const html = await response.text();
        const match = html.match(/name="csrf-token"\s+content="([^"]+)"/);

        if (match) {
            csrfTokenValue = match[1];
            return true;
        }
    } catch (error) {
        // تجاهل: هنكمل بالتوكن القديم
    }

    return false;
}

async function apiRequest(path, options = {}, retried = false) {
    const { method = "GET", body = null } = options;

    const headers = {
        "Accept": "application/json",
        "X-CSRF-TOKEN": csrfTokenValue,
        "X-Requested-With": "XMLHttpRequest"
    };

    if (body !== null) {
        headers["Content-Type"] = "application/json";
    }

    const response = await fetch(`${API_BASE}${path}`, {
        method,
        headers,
        credentials: "same-origin",
        body: body === null ? null : JSON.stringify(body)
    });

    if (response.status === 419 && !retried && (await refreshCsrfToken())) {
        return apiRequest(path, options, true);
    }

    let payload = {};

    try {
        payload = await response.json();
    } catch (error) {
        payload = {};
    }

    if (!response.ok) {
        throw new ApiError(response.status, payload);
    }

    return payload;
}

function firstErrorMessage(error) {
    const errors = error?.errors ?? {};

    for (const messages of Object.values(errors)) {
        if (Array.isArray(messages) && messages.length > 0) {
            return messages[0];
        }

        if (typeof messages === "string" && messages !== "") {
            return messages;
        }
    }

    return null;
}

function describeError(error) {
    if (error?.status === 401) {
        return t("errors.unauthenticated");
    }

    if (error?.status === 403) {
        return error.message || t("errors.forbidden");
    }

    if (error?.status === 419) {
        return t("errors.session_expired");
    }

    if (error?.status === 404) {
        return t("errors.not_found");
    }

    if (error?.status === 422) {
        return firstErrorMessage(error) || error.message || t("errors.invalid");
    }

    return error?.message || t("errors.request_failed");
}

function handleApiError(error) {
    const message = describeError(error);

    if (error?.status === 401) {
        state.user = null;
        renderAuthUI();
        openLoginModal();
        return message;
    }

    if (error?.status === 403) {
        showToast(error.message || t("errors.forbidden"));
        return message;
    }

    showToast(message);

    return message;
}

function renderFormErrors(form, error) {
    form.querySelectorAll(".field-error").forEach(element => {
        element.textContent = "";
    });

    const errors = error?.errors ?? {};

    Object.entries(errors).forEach(([field, messages]) => {
        const message = Array.isArray(messages) ? messages[0] : String(messages);
        const target = form.querySelector(`[data-error-for="${field}"]`);

        if (target) {
            target.textContent = message;
        }
    });

    showToast(firstErrorMessage(error) || describeError(error));
}

function setFormBusy(form, busy, text = t("common.busy")) {
    const button = form.querySelector('button[type="submit"]');

    if (!button) return;

    if (busy) {
        button.dataset.originalText = button.textContent;
        button.textContent = text;
        button.disabled = true;
        return;
    }

    button.textContent = button.dataset.originalText || button.textContent;
    button.disabled = false;
}

// =========================================
// 4. النافذة المنبثقة
// =========================================

function openModal(content, variant) {
    if (!modalBackdrop || !modalContent) return;

    modalContent.innerHTML = content;
    modalBackdrop.querySelector(".modal")?.classList.toggle("modal-wide", variant === "wide");
    modalBackdrop.classList.remove("hidden");
    document.body.classList.add("modal-open");
}

function closeModal() {
    modalBackdrop?.classList.add("hidden");
    modalBackdrop.querySelector(".modal")?.classList.remove("modal-wide");
    document.body.classList.remove("modal-open");

    if (modalContent) {
        modalContent.innerHTML = "";
    }
}

function openAdminContact() {
    const email = t("home.admin_email");
    const phone = t("home.admin_phone");
    const phoneHref = phone.replace(/[^\d+]/g, "");

    openModal(`
        <div class="contact-body">
            <span class="contact-eyebrow">${t("home.admin_modal_label")}</span>
            <h2>${t("home.admin_modal_title")}</h2>
            <p>${t("home.admin_modal_intro")}</p>

            <div class="contact-list">
                <a class="contact-row" href="mailto:${email}">
                    <span class="contact-icon" aria-hidden="true">✉</span>
                    <span class="contact-text">
                        <small>${t("home.admin_email_label")}</small>
                        <strong dir="ltr">${email}</strong>
                    </span>
                </a>

                <a class="contact-row" href="tel:${phoneHref}">
                    <span class="contact-icon" aria-hidden="true">☎</span>
                    <span class="contact-text">
                        <small>${t("home.admin_phone_label")}</small>
                        <strong dir="ltr">${phone}</strong>
                    </span>
                </a>

                <div class="contact-row is-static">
                    <span class="contact-icon" aria-hidden="true">🕘</span>
                    <span class="contact-text">
                        <small>${t("home.admin_hours_label")}</small>
                        <strong>${t("home.admin_hours")}</strong>
                    </span>
                </div>
            </div>

            <p class="contact-note">${t("home.admin_note")}</p>
        </div>
    `);
}

// =========================================
// 5. التنقل بين الصفحات
// =========================================

const PAGE_IDS = {
    home: "homePage",
    search: "searchPage",
    pharmacy: "pharmacyPage",
    supplier: "supplierPage",
    admin: "adminPage"
};

function navigateTo(pageName) {
    if (!PAGE_IDS[pageName]) return;

    state.currentPage = pageName;

    document.querySelectorAll(".page").forEach(page => {
        page.classList.remove("active");
    });

    document.getElementById(PAGE_IDS[pageName])?.classList.add("active");

    document.querySelectorAll(".nav-link[data-page]").forEach(button => {
        button.classList.toggle("active", button.dataset.page === pageName);
    });

    document.querySelector(".nav")?.classList.remove("open");

    if (pageName === "pharmacy") loadPharmacyPage();
    if (pageName === "supplier") loadSupplierPage();
    if (pageName === "admin") loadAdminPage();
    if (pageName === "search") renderSearchResults(searchInput?.value || "");

    window.scrollTo({ top: 0, behavior: "smooth" });
}

// =========================================
// 6. المصادقة والواجهة العلوية
// =========================================

function canView(pageName) {
    const roles = PAGE_ROLES[pageName];

    if (!roles) return true;
    if (!state.user) return false;

    return roles.includes(state.user.role);
}

function renderAuthUI() {
    const user = state.user;

    $("#loginBtn")?.classList.toggle("hidden", Boolean(user));
    $("#registerBtn")?.classList.toggle("hidden", Boolean(user));
    $("#logoutBtn")?.classList.toggle("hidden", !user);

    const badge = $("#userBadge");

    if (badge) {
        if (user) {
            badge.innerHTML = `
                <span class="user-badge-name">${escapeHTML(user.name)}</span>
                <span class="user-badge-role">${roleLabel(user.role)}</span>
            `;
        } else {
            badge.innerHTML = "";
        }

        badge.classList.toggle("hidden", !user);
    }

    $("#navPharmacy")?.classList.toggle("hidden", !canView("pharmacy"));
    $("#navSupplier")?.classList.toggle("hidden", !canView("supplier"));
    $("#navAdmin")?.classList.toggle("hidden", !canView("admin"));

    // لو كانت الصفحة الحالية لم تعد مسموحة (بعد تسجيل الخروج مثلاً)
    if (!canView(state.currentPage)) {
        navigateTo("home");
    }
}

async function loadSession() {
    try {
        const data = await apiRequest("/auth/me");

        state.user = data.user ?? null;

        if (state.user?.role === "pharmacy" && state.user.pharmacy_id) {
            state.pharmacyId = state.user.pharmacy_id;
        }
    } catch (error) {
        state.user = null;
    }

    renderAuthUI();
}

async function logout() {
    try {
        await apiRequest("/auth/logout", { method: "POST" });

        state.user = null;
        state.pharmacyId = null;
        state.pharmacies = [];

        renderAuthUI();
        showToast(t("messages.logged_out"));
        navigateTo("home");
    } catch (error) {
        handleApiError(error);
    }
}

// =========================================
// 7. نماذج الدخول والتسجيل
// =========================================

function openLoginModal(prefillEmail = "") {
    openModal(`
        <h2>${t("auth.login_title")}</h2>
        <p>${t("auth.login_intro")}</p>

        <form id="loginForm" novalidate>
            <div class="form-group">
                <label for="loginEmail">${t("auth.email")}</label>
                <input id="loginEmail" name="email" type="email" dir="ltr"
                    value="${escapeHTML(prefillEmail)}" required autocomplete="email">
                <span class="field-error" data-error-for="email"></span>
            </div>

            <div class="form-group">
                <label for="loginPassword">${t("auth.password")}</label>
                <input id="loginPassword" name="password" type="password" dir="ltr"
                    required autocomplete="current-password">
                <span class="field-error" data-error-for="password"></span>
            </div>

            <label class="checkbox-row">
                <input type="checkbox" name="remember" value="1">
                ${t("auth.remember")}
            </label>

            <button class="btn primary" type="submit">${t("auth.login")}</button>

            <p class="modal-foot">
                ${t("auth.no_account")}
                <button type="button" class="link-btn" data-action="open-register">${t("auth.create_account")}</button>
            </p>
        </form>
    `);
}

function openRegisterModal() {
    openModal(`
        <h2>${t("auth.register_title")}</h2>
        <p>${t("auth.register_intro")}</p>

        <form id="registerForm" novalidate>
            <div class="form-group">
                <label for="registerName">${t("auth.name")}</label>
                <input id="registerName" name="name" type="text" required autocomplete="name">
                <span class="field-error" data-error-for="name"></span>
            </div>

            <div class="form-group">
                <label for="registerEmail">${t("auth.email")}</label>
                <input id="registerEmail" name="email" type="email" dir="ltr" required autocomplete="email">
                <span class="field-error" data-error-for="email"></span>
            </div>

            <div class="form-group">
                <label for="registerRole">${t("auth.account_type")}</label>
                <select id="registerRole" name="role">
                    <option value="user">${t("roles.user")}</option>
                    <option value="pharmacy">${t("roles.pharmacy")}</option>
                    <option value="supplier">${t("roles.supplier")}</option>
                </select>
                <span class="field-error" data-error-for="role"></span>
            </div>

            <div id="registerPharmacyFields" class="hidden">
                <div class="form-group">
                    <label for="registerPharmacyName">${t("auth.pharmacy_name")}</label>
                    <input id="registerPharmacyName" name="pharmacy_name" type="text">
                    <span class="field-error" data-error-for="pharmacy_name"></span>
                </div>

                <div class="form-group">
                    <label for="registerAddress">${t("auth.address")}</label>
                    <input id="registerAddress" name="address" type="text">
                    <span class="field-error" data-error-for="address"></span>
                </div>

                <div class="form-group">
                    <label for="registerPhone">${t("auth.phone")}</label>
                    <input id="registerPhone" name="phone" type="tel" dir="ltr">
                    <span class="field-error" data-error-for="phone"></span>
                </div>
            </div>

            <div class="form-group">
                <label for="registerPassword">${t("auth.password")}</label>
                <input id="registerPassword" name="password" type="password" dir="ltr"
                    required autocomplete="new-password" minlength="8">
                <span class="field-error" data-error-for="password"></span>
            </div>

            <div class="form-group">
                <label for="registerPasswordConfirmation">${t("auth.password_confirmation")}</label>
                <input id="registerPasswordConfirmation" name="password_confirmation"
                    type="password" dir="ltr" required autocomplete="new-password">
                <span class="field-error" data-error-for="password_confirmation"></span>
            </div>

            <button class="btn primary" type="submit">${t("auth.submit_register")}</button>

            <p class="modal-foot">
                ${t("auth.have_account")}
                <button type="button" class="link-btn" data-action="open-login">${t("auth.sign_in")}</button>
            </p>
        </form>
    `);
}

function syncRegisterPharmacyFields() {
    const roleSelect = $("#registerRole");
    const wrapper = $("#registerPharmacyFields");

    if (!roleSelect || !wrapper) return;

    wrapper.classList.toggle("hidden", roleSelect.value !== "pharmacy");
}

async function submitLogin(form) {
    const formData = new FormData(form);

    const payload = {
        email: String(formData.get("email") || "").trim(),
        password: String(formData.get("password") || ""),
        remember: formData.get("remember") === "1"
    };

    setFormBusy(form, true, t("auth.busy_login"));

    try {
        const data = await apiRequest("/auth/login", { method: "POST", body: payload });

        state.user = data.user;
        state.pharmacyId = data.user?.pharmacy_id ?? null;

        renderAuthUI();
        closeModal();
        showToast(data.message || t("messages.logged_in"));

        if (state.user?.role === "admin") {
            navigateTo("admin");
            return;
        }

        if (state.user?.role === "pharmacy") {
            navigateTo("pharmacy");
        }
    } catch (error) {
        setFormBusy(form, false);
        renderFormErrors(form, error);
    }
}

async function submitRegister(form) {
    const formData = new FormData(form);

    const role = String(formData.get("role") || "user");

    const payload = {
        name: String(formData.get("name") || "").trim(),
        email: String(formData.get("email") || "").trim(),
        role,
        password: String(formData.get("password") || ""),
        password_confirmation: String(formData.get("password_confirmation") || "")
    };

    if (role === "pharmacy") {
        payload.pharmacy_name = String(formData.get("pharmacy_name") || "").trim();
        payload.address = String(formData.get("address") || "").trim();
        payload.phone = String(formData.get("phone") || "").trim();
    }

    setFormBusy(form, true, t("auth.busy_register"));

    try {
        const data = await apiRequest("/auth/register", { method: "POST", body: payload });

        closeModal();

        showToast(data.message || t("messages.registered"));

        if (!data.user?.is_active) {
            return;
        }

        openLoginModal(payload.email);
    } catch (error) {
        setFormBusy(form, false);
        renderFormErrors(form, error);
    }
}

// =========================================
// 8. الإحصائيات العامة
// =========================================

async function loadStats() {
    try {
        const data = await apiRequest("/stats");

        if ($("#statPharmacies")) $("#statPharmacies").textContent = formatNumber(data.pharmacies);
        if ($("#statMedicines")) $("#statMedicines").textContent = formatNumber(data.medicines);
        if ($("#statLow")) $("#statLow").textContent = formatNumber(data.low_stock);

        $("#connectionPill")?.classList.remove("hidden");
    } catch (error) {
        handleApiError(error);
    }
}

// =========================================
// 9. البحث عن الأدوية
// =========================================

async function renderSearchResults(query = "") {
    if (!searchInput) return;

    const token = ++state.searchToken;

    try {
        const data = await apiRequest(
            `/medicines/search?q=${encodeURIComponent(query.trim())}`
        );

        if (token !== state.searchToken) return;

        const results = data.results ?? [];

        state.results = results;

        $("#resultsTitle").textContent = query.trim()
            ? t("search.results_query")
            : t("search.results_all");

        $("#resultsCount").textContent = t("search.count", {
            count: formatNumber(data.count ?? results.length)
        });

        $("#emptySearch")?.classList.toggle("hidden", results.length > 0);

        $("#searchResults").innerHTML = results.map(medicine => {
            const status = medicine.status ?? "available";
            const pharmacy = medicine.pharmacy ?? {};

            return `
                <article class="medicine-card" tabindex="0" role="button"
                    data-action="medicine-details" data-id="${medicine.id}">
                    <div class="medicine-card-top">
                        <span class="medicine-icon">💊</span>
                        <span class="stock-badge ${escapeHTML(status)}">
                            ${stockLabel(status)}
                        </span>
                    </div>

                    <h3>${escapeHTML(medicine.name)}</h3>

                    <p class="medicine-active">
                        ${t("search.active")} ${escapeHTML(medicine.active)}
                    </p>

                    <div class="medicine-details">
                        <span>🏪 ${escapeHTML(pharmacy.name ?? "")}</span>
                        <span>📍 ${escapeHTML(pharmacy.address ?? t("search.unregistered"))}</span>
                        <span>📦 ${t("search.quantity")} ${formatNumber(medicine.quantity)}</span>
                        <span>💰 ${t("search.price", { price: formatNumber(medicine.price) })}</span>
                    </div>

                    <span class="medicine-card-cta">
                        ${t("search.view_details")}
                        <span class="flip-rtl" aria-hidden="true">←</span>
                    </span>
                </article>
            `;
        }).join("");
    } catch (error) {
        if (token === state.searchToken) {
            handleApiError(error);
        }
    }
}

function findSearchResult(medicineId) {
    return state.results.find(medicine => Number(medicine.id) === Number(medicineId)) ?? null;
}

/**
 * خريطة مصغّرة مرسومة للصيدلية: الشارع والخريطة في الخلفية والدبوس على موقع الصيدلية.
 */
function pharmacyMapMarkup(pharmacy) {
    const seed = String(pharmacy?.name ?? "puls connect");
    let hash = 0;

    for (let index = 0; index < seed.length; index += 1) {
        hash = (hash * 31 + seed.charCodeAt(index)) % 9973;
    }

    const left = 32 + (hash % 34);
    const top = 46 + (hash % 16);

    return `
        <div class="detail-map">
            <svg class="detail-map-art" viewBox="0 0 600 220" preserveAspectRatio="xMidYMid slice"
                aria-hidden="true" focusable="false">
                <rect width="600" height="220" fill="var(--map-base)"/>
                <rect x="392" y="132" width="208" height="104" fill="var(--map-park)"/>
                <path d="M-20 198c92-34 168 18 262-8s112-58 200-44 90 30 178 16v80H-20Z" fill="var(--map-water)"/>
                <g fill="var(--map-block)">
                    <rect x="18" y="14" width="128" height="66" rx="10"/>
                    <rect x="170" y="14" width="112" height="46" rx="10"/>
                    <rect x="306" y="14" width="150" height="66" rx="10"/>
                    <rect x="480" y="14" width="102" height="46" rx="10"/>
                    <rect x="18" y="112" width="92" height="52" rx="10"/>
                    <rect x="134" y="112" width="120" height="52" rx="10"/>
                    <rect x="278" y="112" width="96" height="52" rx="10"/>
                    <rect x="170" y="182" width="112" height="30" rx="10"/>
                </g>
                <g stroke="var(--map-road)" stroke-width="16" stroke-linecap="round">
                    <path d="M-10 96h620"/>
                    <path d="M160 -10v240"/>
                    <path d="M446 -10v240"/>
                </g>
                <g stroke="var(--map-road)" stroke-width="10" stroke-linecap="round">
                    <path d="M-10 176h620"/>
                    <path d="M270 -10v240"/>
                </g>
                <g stroke="var(--map-line)" stroke-width="1.5" stroke-dasharray="7 8" opacity=".75">
                    <path d="M-10 96h620"/>
                    <path d="M160 -10v240"/>
                </g>
            </svg>

            <span class="detail-map-label">${t("search.details_map")}</span>

            <span class="detail-map-pin" style="left:${left}%;top:${top}%" aria-hidden="true">
                <span class="detail-map-ring"></span>
                <svg viewBox="0 0 24 24">
                    <path d="M12 21s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12Z"/>
                    <circle cx="12" cy="9" r="2.6" fill="var(--map-base)"/>
                </svg>
            </span>

            <span class="detail-map-caption">
                <b>${escapeHTML(pharmacy?.name ?? "")}</b>
                <small>${escapeHTML(pharmacy?.address ?? t("search.unregistered"))}</small>
            </span>
        </div>
    `;
}

function openMedicineDetails(medicineId) {
    const medicine = findSearchResult(medicineId);

    if (!medicine) return;

    const status = medicine.status ?? "available";
    const pharmacy = medicine.pharmacy ?? {};
    const phone = pharmacy.phone ? String(pharmacy.phone) : "";

    openModal(`
        ${pharmacyMapMarkup(pharmacy)}

        <div class="detail-body">
            <span class="stock-badge ${escapeHTML(status)}">${stockLabel(status)}</span>
            <h2>${escapeHTML(medicine.name)}</h2>
            <p class="medicine-active">${t("search.active")} ${escapeHTML(medicine.active ?? "")}</p>

            <div class="detail-stats">
                <div class="detail-stat">
                    <small>${t("pharmacy.table_quantity")}</small>
                    <strong>${formatNumber(medicine.quantity)}</strong>
                </div>

                <div class="detail-stat">
                    <small>${t("search.price_label")}</small>
                    <strong>${formatNumber(medicine.price)}</strong>
                </div>

                <div class="detail-stat">
                    <small>${t("pharmacy.table_status")}</small>
                    <strong>${stockLabel(status)}</strong>
                </div>
            </div>

            <div class="detail-pharmacy">
                <span class="detail-pharmacy-icon" aria-hidden="true">🏪</span>

                <div>
                    <small>${t("admin.table_pharmacy")}</small>
                    <strong>${escapeHTML(pharmacy.name ?? "")}</strong>
                    <p>${escapeHTML(pharmacy.address ?? t("search.unregistered"))}</p>
                </div>

                ${
                    phone
                        ? `<a class="btn primary small" href="tel:${escapeHTML(phone)}">${t("search.call")}</a>`
                        : ""
                }
            </div>
        </div>
    `, "wide");
}

// =========================================
// 10. لوحة الصيدلية
// =========================================

async function loadPharmacyPage() {
    const notice = $("#pharmacyAccessNotice");
    const workspace = $("#pharmacyWorkspace");

    const allowed = canView("pharmacy");

    notice?.classList.toggle("hidden", allowed);
    workspace?.classList.toggle("hidden", !allowed);

    if (!allowed) return;

    $("#pharmacySelectWrap")?.classList.toggle("hidden", state.user?.role !== "admin");

    try {
        if (state.user?.role === "admin" && !state.pharmacyId) {
            const list = await apiRequest("/admin/pharmacies");
            state.pharmacies = list.pharmacies ?? [];

            if (state.pharmacies.length === 0) {
                showToast(t("pharmacy.no_pharmacies"));
                renderPharmacySelect([]);
                return;
            }

            state.pharmacyId = state.pharmacies[0].id;
        }

        const query = state.user?.role === "admin" && state.pharmacyId
            ? `?pharmacy_id=${state.pharmacyId}`
            : "";

        const data = await apiRequest(`/pharmacy/dashboard${query}`);

        state.pharmacyId = data.pharmacy?.id ?? state.pharmacyId;
        state.pharmacies = data.pharmacies ?? state.pharmacies;

        renderPharmacySelect(state.pharmacies);
        renderPharmacyStats(data);
        renderInventory(data.inventory ?? []);
        renderPharmacyAlerts(data.alerts ?? []);
        renderPharmacyRequests(data.requests ?? []);
    } catch (error) {
        if (error?.status === 422) {
            showToast(t("pharmacy.no_linked_pharmacy"));
            return;
        }

        handleApiError(error);
    }
}

function renderPharmacySelect(pharmacies) {
    const select = $("#pharmacySelect");

    if (!select) return;

    select.innerHTML = (pharmacies ?? []).map(pharmacy => `
        <option value="${pharmacy.id}">${escapeHTML(pharmacy.name)}</option>
    `).join("");

    if (state.pharmacyId !== null) {
        select.value = String(state.pharmacyId);
    }
}

function renderPharmacyStats(data) {
    const container = $("#pharmacyStats");
    const stats = data.stats ?? {};

    if (!container) return;

    container.innerHTML = `
        <article class="stat-card">
            <div>
                <strong>${formatNumber(stats.inventory)}</strong>
                <small>${t("pharmacy.stat_inventory")}</small>
            </div>
        </article>

        <article class="stat-card">
            <div>
                <strong>${formatNumber(stats.available)}</strong>
                <small>${t("pharmacy.stat_available")}</small>
            </div>
        </article>

        <article class="stat-card">
            <div>
                <strong>${formatNumber(stats.low_stock)}</strong>
                <small>${t("pharmacy.stat_low")}</small>
            </div>
        </article>

        <article class="stat-card">
            <div>
                <strong>${formatNumber(stats.open_requests)}</strong>
                <small>${t("pharmacy.stat_open_requests")}</small>
            </div>
        </article>
    `;
}

function renderInventory(medicines) {
    const body = $("#inventoryBody");

    if (!body) return;

    state.inventory = medicines;

    $("#inventoryEmpty")?.classList.toggle("hidden", medicines.length > 0);

    body.innerHTML = medicines.map(medicine => `
        <tr>
            <td><strong>${escapeHTML(medicine.name)}</strong></td>
            <td>${escapeHTML(medicine.active)}</td>
            <td>${formatNumber(medicine.quantity)}</td>
            <td>
                <span class="stock-badge ${escapeHTML(medicine.status)}">
                    ${stockLabel(medicine.status)}
                </span>
            </td>
            <td class="row-actions">
                <button class="text-btn" type="button"
                    data-action="edit-medicine" data-id="${medicine.id}">
                    ${t("common.edit")}
                </button>
                <button class="text-btn danger" type="button"
                    data-action="delete-medicine" data-id="${medicine.id}">
                    ${t("common.delete")}
                </button>
            </td>
        </tr>
    `).join("");
}

function renderPharmacyAlerts(medicines) {
    const container = $("#pharmacyAlerts");

    if (!container) return;

    if (medicines.length === 0) {
        container.innerHTML = `<div class="empty-inline">${t("pharmacy.empty_alerts")}</div>`;
        return;
    }

    container.innerHTML = medicines.map(medicine => `
        <div class="alert-item">
            <div>
                <strong>${escapeHTML(medicine.name)}</strong>
                <small>${t("pharmacy.remaining", { count: formatNumber(medicine.quantity) })}</small>
            </div>

            <button class="btn primary small" type="button"
                data-action="create-request" data-id="${medicine.id}">
                ${t("pharmacy.request_supply")}
            </button>
        </div>
    `).join("");
}

function renderPharmacyRequests(requests) {
    const container = $("#pharmacyRequests");

    if (!container) return;

    if (requests.length === 0) {
        container.innerHTML = `<div class="empty-inline">${t("pharmacy.empty_requests")}</div>`;
        return;
    }

    container.innerHTML = requests.map(request => `
        <div class="request-item">
            <div>
                <strong>${escapeHTML(request.medicine?.name ?? "")}</strong>
                <small>
                    ${t("pharmacy.requested_quantity", { count: formatNumber(request.quantity) })}
                    • ${escapeHTML(request.request_date ?? "")}
                </small>
            </div>

            <span class="request-status ${escapeHTML(request.status)}">
                ${statusLabel(request.status)}
            </span>
        </div>
    `).join("");
}

function findMedicine(medicineId) {
    return state.inventory.find(medicine => Number(medicine.id) === Number(medicineId)) ?? null;
}

function openMedicineForm(medicine = null) {
    const isEdit = medicine !== null;

    openModal(`
        <h2>${isEdit ? t("pharmacy.medicine_edit_title") : t("pharmacy.medicine_create_title")}</h2>
        <p>${isEdit
            ? t("pharmacy.medicine_edit_intro")
            : t("pharmacy.medicine_create_intro")}</p>

        <form id="medicineForm" data-mode="${isEdit ? "edit" : "create"}"
            data-id="${isEdit ? medicine.id : ""}" novalidate>
            <div class="form-group">
                <label for="medicineName">${t("pharmacy.medicine_name")}</label>
                <input id="medicineName" name="name" type="text" required
                    value="${escapeHTML(medicine?.name ?? "")}">
                <span class="field-error" data-error-for="name"></span>
            </div>

            <div class="form-group">
                <label for="medicineActive">${t("pharmacy.table_active")}</label>
                <input id="medicineActive" name="active" type="text" required
                    value="${escapeHTML(medicine?.active ?? "")}">
                <span class="field-error" data-error-for="active"></span>
            </div>

            <div class="form-group">
                <label for="medicineQuantity">${t("pharmacy.table_quantity")}</label>
                <input id="medicineQuantity" name="quantity" type="number" min="0" required
                    value="${isEdit ? medicine.quantity : 0}">
                <span class="field-error" data-error-for="quantity"></span>
            </div>

            <div class="form-group">
                <label for="medicinePrice">${t("pharmacy.medicine_price")}</label>
                <input id="medicinePrice" name="price" type="number" min="0" step="0.01" required
                    value="${isEdit ? medicine.price : 0}">
                <span class="field-error" data-error-for="price"></span>
            </div>

            <button class="btn primary" type="submit">
                ${isEdit ? t("pharmacy.save_edit") : t("pharmacy.save_create")}
            </button>
        </form>
    `);
}

async function submitMedicineForm(form) {
    const formData = new FormData(form);
    const isEdit = form.dataset.mode === "edit";

    const payload = {
        name: String(formData.get("name") || "").trim(),
        active: String(formData.get("active") || "").trim(),
        quantity: Number(formData.get("quantity")),
        price: Number(formData.get("price"))
    };

    if (state.user?.role === "admin" && !isEdit) {
        payload.pharmacy_id = state.pharmacyId;
    }

    setFormBusy(form, true, t("common.saving"));

    try {
        const data = isEdit
            ? await apiRequest(`/medicines/${form.dataset.id}`, { method: "PUT", body: payload })
            : await apiRequest("/medicines", { method: "POST", body: payload });

        closeModal();
        showToast(data.message || t("messages.medicine_saved"));

        await Promise.all([loadPharmacyPage(), loadStats()]);
    } catch (error) {
        setFormBusy(form, false);
        renderFormErrors(form, error);
    }
}

async function deleteMedicine(medicineId) {
    if (!confirm(t("confirm.delete_medicine"))) return;

    try {
        const data = await apiRequest(`/medicines/${medicineId}`, { method: "DELETE" });

        showToast(data.message || t("messages.medicine_deleted"));

        await Promise.all([loadPharmacyPage(), loadStats()]);
    } catch (error) {
        handleApiError(error);
    }
}

function openSupplyRequestForm(medicineId) {
    const medicine = findMedicine(medicineId);

    openModal(`
        <h2>${t("pharmacy.supply_title")}</h2>
        <p>${t("pharmacy.supply_medicine")} <strong>${escapeHTML(medicine?.name ?? "")}</strong></p>

        <form id="supplyRequestForm" data-id="${medicineId}" novalidate>
            <div class="form-group">
                <label for="requestQuantity">${t("pharmacy.supply_quantity")}</label>
                <input id="requestQuantity" name="quantity" type="number" min="1" value="20" required>
                <span class="field-error" data-error-for="quantity"></span>
            </div>

            <button class="btn primary" type="submit">${t("pharmacy.supply_submit")}</button>
        </form>
    `);
}

async function submitSupplyRequestForm(form) {
    const payload = {
        medicine_id: Number(form.dataset.id),
        quantity: Number(new FormData(form).get("quantity"))
    };

    setFormBusy(form, true, t("pharmacy.busy_sending"));

    try {
        const data = await apiRequest("/supply-requests", { method: "POST", body: payload });

        closeModal();
        showToast(data.message || t("messages.request_sent"));

        await loadPharmacyPage();
    } catch (error) {
        setFormBusy(form, false);

        const duplicate = firstErrorMessage(error);

        if (error?.status === 422 && duplicate) {
            showToast(duplicate);
            closeModal();
            return;
        }

        renderFormErrors(form, error);
    }
}

// =========================================
// 11. لوحة شركات التوزيع
// =========================================

async function loadSupplierPage() {
    const notice = $("#supplierAccessNotice");
    const workspace = $("#supplierWorkspace");

    const allowed = canView("supplier");

    notice?.classList.toggle("hidden", allowed);
    workspace?.classList.toggle("hidden", !allowed);

    if (!allowed) return;

    try {
        const data = await apiRequest("/supplier/dashboard");

        renderSupplierStats(data.stats ?? {});
        renderSupplierRequests(data.requests ?? []);
        renderShortageList(data.shortage ?? []);
    } catch (error) {
        handleApiError(error);
    }
}

function renderSupplierStats(stats) {
    const container = $("#supplierStats");

    if (!container) return;

    container.innerHTML = `
        <article class="stat-card">
            <div><strong>${formatNumber(stats.total)}</strong><small>${t("supplier.stat_total")}</small></div>
        </article>
        <article class="stat-card">
            <div><strong>${formatNumber(stats.pending)}</strong><small>${t("supplier.stat_pending")}</small></div>
        </article>
        <article class="stat-card">
            <div><strong>${formatNumber(stats.accepted)}</strong><small>${t("supplier.stat_accepted")}</small></div>
        </article>
        <article class="stat-card">
            <div><strong>${formatNumber(stats.completed)}</strong><small>${t("supplier.stat_completed")}</small></div>
        </article>
    `;
}

function renderSupplierRequests(requests) {
    const container = $("#supplierRequests");

    if (!container) return;

    if (requests.length === 0) {
        container.innerHTML = `<div class="empty-inline">${t("supplier.empty_requests")}</div>`;
        return;
    }

    container.innerHTML = requests.map(request => {
        const actions = [];

        if (request.status === "pending") {
            actions.push(`
                <button class="btn primary small" type="button"
                    data-action="request-status" data-id="${request.id}" data-status="accepted">${t("supplier.accept")}</button>
                <button class="btn light small" type="button"
                    data-action="request-status" data-id="${request.id}" data-status="rejected">${t("supplier.reject")}</button>
            `);
        }

        if (request.status === "accepted") {
            actions.push(`
                <button class="btn primary small" type="button"
                    data-action="request-status" data-id="${request.id}" data-status="completed">${t("supplier.complete")}</button>
            `);
        }

        return `
            <article class="supplier-request">
                <div>
                    <h3>${escapeHTML(request.medicine?.name ?? "")}</h3>
                    <p>${t("supplier.pharmacy")} ${escapeHTML(request.pharmacy?.name ?? "")}</p>
                    <p>${t("supplier.requested_quantity")} ${formatNumber(request.quantity)}</p>
                    <small>${escapeHTML(request.request_date ?? "")}</small>
                </div>

                <div class="request-actions">
                    <span class="request-status ${escapeHTML(request.status)}">
                        ${statusLabel(request.status)}
                    </span>
                    ${actions.join("")}
                </div>
            </article>
        `;
    }).join("");
}

function renderShortageList(shortage) {
    const container = $("#shortageList");

    if (!container) return;

    if (shortage.length === 0) {
        container.innerHTML = `<div class="empty-inline">${t("supplier.empty_shortage")}</div>`;
        return;
    }

    container.innerHTML = shortage.map(item => `
        <div class="shortage-item">
            <strong>${escapeHTML(item.name)}</strong>
            <span>${t("supplier.pharmacies_count", { count: formatNumber(item.pharmacies) })}</span>
        </div>
    `).join("");
}

async function updateRequestStatus(requestId, status) {
    if (status === "completed" && !confirm(t("confirm.complete_request"))) {
        return;
    }

    try {
        const data = await apiRequest(`/supply-requests/${requestId}/status`, {
            method: "PATCH",
            body: { status }
        });

        showToast(data.message || t("messages.request_status"));

        await Promise.all([loadSupplierPage(), loadStats()]);
    } catch (error) {
        handleApiError(error);
    }
}

// =========================================
// 12. لوحة الإدارة
// =========================================

async function loadAdminPage() {
    const notice = $("#adminAccessNotice");
    const workspace = $("#adminWorkspace");

    const allowed = canView("admin");

    notice?.classList.toggle("hidden", allowed);
    workspace?.classList.toggle("hidden", !allowed);

    if (!allowed) return;

    try {
        const [overview, pharmacies] = await Promise.all([
            apiRequest("/admin/overview"),
            apiRequest("/admin/pharmacies")
        ]);

        state.pharmacies = pharmacies.pharmacies ?? [];

        renderAdminStats(overview.stats ?? {});
        renderAdminRequestSummary(overview.stats?.requests_by_status ?? {});
        renderAdminPharmacies(state.pharmacies);

        await loadAdminUsers();
    } catch (error) {
        handleApiError(error);
    }
}

function renderAdminStats(stats) {
    const container = $("#adminStats");

    if (!container) return;

    container.innerHTML = `
        <article class="stat-card">
            <div><strong>${formatNumber(stats.users)}</strong><small>${t("admin.stat_users")}</small></div>
        </article>
        <article class="stat-card">
            <div><strong>${formatNumber(stats.pending_approvals)}</strong><small>${t("admin.stat_pending")}</small></div>
        </article>
        <article class="stat-card">
            <div><strong>${formatNumber(stats.pharmacies)}</strong><small>${t("admin.stat_pharmacies")}</small></div>
        </article>
        <article class="stat-card">
            <div><strong>${formatNumber(stats.supply_requests)}</strong><small>${t("admin.stat_requests")}</small></div>
        </article>
    `;
}

function renderAdminRequestSummary(byStatus) {
    const container = $("#adminRequestSummary");

    if (!container) return;

    container.innerHTML = Object.keys(STATUS_LABELS).map(status => `
        <div class="summary-row">
            <span>${statusLabel(status)}</span>
            <strong>${formatNumber(byStatus[status])}</strong>
        </div>
    `).join("");
}

async function loadAdminUsers() {
    const role = $("#adminRoleFilter")?.value || "";
    const status = $("#adminStatusFilter")?.value || "";

    const params = new URLSearchParams();

    if (role) params.set("role", role);
    if (status !== "") params.set("is_active", status);

    const query = params.toString() ? `?${params.toString()}` : "";

    try {
        const [filtered, pending] = await Promise.all([
            apiRequest(`/admin/users${query}`),
            apiRequest("/admin/users?is_active=0")
        ]);

        renderAdminUsers(filtered.users ?? []);
        renderPendingApprovals(
            (pending.users ?? []).filter(user => ["pharmacy", "supplier"].includes(user.role))
        );
    } catch (error) {
        handleApiError(error);
    }
}

function renderPendingApprovals(users) {
    const container = $("#pendingApprovals");

    if (!container) return;

    const badge = $("#adminPendingBadge");

    if (badge) badge.textContent = formatNumber(users.length);

    if (users.length === 0) {
        container.innerHTML = `<div class="empty-inline">${t("admin.empty_approvals")}</div>`;
        return;
    }

    container.innerHTML = users.map(user => `
        <div class="approval-item">
            <div>
                <strong>${escapeHTML(user.name)}</strong>
                <small>
                    ${roleLabel(user.role)}
                    • ${escapeHTML(user.email)}
                    ${user.pharmacy ? ` • ${escapeHTML(user.pharmacy.name)}` : ""}
                </small>
            </div>

            <button class="btn primary small" type="button"
                data-action="toggle-user" data-id="${user.id}">
                ${t("admin.activate")}
            </button>
        </div>
    `).join("");
}

function renderAdminUsers(users) {
    const body = $("#adminUsersBody");

    if (!body) return;

    state.adminUsers = users;

    $("#adminUsersEmpty")?.classList.toggle("hidden", users.length > 0);

    body.innerHTML = users.map(user => {
        const isSelf = state.user?.id === user.id;

        return `
            <tr>
                <td><strong>${escapeHTML(user.name)}</strong></td>
                <td dir="ltr">${escapeHTML(user.email)}</td>
                <td>${roleLabel(user.role)}</td>
                <td>${user.pharmacy ? escapeHTML(user.pharmacy.name) : "—"}</td>
                <td>
                    <span class="badge ${user.is_active ? "success" : "muted"}">
                                                    ${user.is_active ? t("admin.active") : t("admin.suspended")}
                    </span>
                </td>
                <td class="row-actions">
                    <button class="text-btn" type="button"
                        data-action="change-role" data-id="${user.id}">
                        ${t("admin.change_role")}
                    </button>

                    ${
                        isSelf
                            ? `<span class="self-hint">${t("admin.self")}</span>`
                            : `
                                <button class="text-btn" type="button"
                                    data-action="toggle-user" data-id="${user.id}">
                                    ${user.is_active ? t("admin.deactivate") : t("admin.activate")}
                                </button>

                                <button class="text-btn danger" type="button"
                                    data-action="delete-user" data-id="${user.id}">
                                    ${t("common.delete")}
                                </button>
                            `
                    }
                </td>
            </tr>
        `;
    }).join("");
}

function renderAdminPharmacies(pharmacies) {
    const body = $("#adminPharmaciesBody");

    if (!body) return;

    $("#adminPharmaciesEmpty")?.classList.toggle("hidden", pharmacies.length > 0);

    body.innerHTML = pharmacies.map(pharmacy => `
        <tr>
            <td><strong>${escapeHTML(pharmacy.name)}</strong></td>
            <td>${escapeHTML(pharmacy.address ?? "—")}</td>
            <td dir="ltr">${escapeHTML(pharmacy.phone ?? "—")}</td>
            <td>${formatNumber(pharmacy.medicines_count)}</td>
            <td>${formatNumber(pharmacy.users_count)}</td>
            <td class="row-actions">
                <button class="text-btn danger" type="button"
                    data-action="delete-pharmacy" data-id="${pharmacy.id}">
                    ${t("common.delete")}
                </button>
            </td>
        </tr>
    `).join("");
}

function openRoleModal(userId) {
    const user = findAdminUser(userId);

    if (!user) return;

    const options = state.pharmacies.map(pharmacy => `
        <option value="${pharmacy.id}" ${user.pharmacy_id === pharmacy.id ? "selected" : ""}>
            ${escapeHTML(pharmacy.name)}
        </option>
    `).join("");

    openModal(`
        <h2>${t("admin.role_title")}</h2>
        <p>${escapeHTML(user.name)} — ${escapeHTML(user.email)}</p>

        <form id="roleForm" data-id="${user.id}" novalidate>
            <div class="form-group">
                <label for="roleSelect">${t("admin.role_label")}</label>
                <select id="roleSelect" name="role">
                    <option value="user" ${user.role === "user" ? "selected" : ""}>${t("roles.user")}</option>
                    <option value="pharmacy" ${user.role === "pharmacy" ? "selected" : ""}>${t("roles.pharmacy")}</option>
                    <option value="supplier" ${user.role === "supplier" ? "selected" : ""}>${t("roles.supplier")}</option>
                    <option value="admin" ${user.role === "admin" ? "selected" : ""}>${t("roles.admin")}</option>
                </select>
                <span class="field-error" data-error-for="role"></span>
            </div>

            <div class="form-group ${user.role === "pharmacy" ? "" : "hidden"}" id="rolePharmacyWrap">
                <label for="rolePharmacy">${t("admin.linked_pharmacy")}</label>
                <select id="rolePharmacy" name="pharmacy_id">
                    <option value="">${t("admin.choose_pharmacy")}</option>
                    ${options}
                </select>
                <span class="field-error" data-error-for="pharmacy_id"></span>
            </div>

            <button class="btn primary" type="submit">${t("admin.save_role")}</button>
        </form>
    `);
}

function findAdminUser(userId) {
    return state.adminUsers.find(user => Number(user.id) === Number(userId)) ?? null;
}

async function submitRoleForm(form) {
    const formData = new FormData(form);
    const role = String(formData.get("role") || "user");

    const payload = { role };

    if (role === "pharmacy") {
        const pharmacyId = formData.get("pharmacy_id");
        payload.pharmacy_id = pharmacyId ? Number(pharmacyId) : null;
    }

    setFormBusy(form, true, t("common.saving"));

    try {
        const data = await apiRequest(`/admin/users/${form.dataset.id}/role`, {
            method: "PATCH",
            body: payload
        });

        closeModal();
        showToast(data.message || t("messages.role_updated"));

        await loadAdminPage();
    } catch (error) {
        setFormBusy(form, false);
        renderFormErrors(form, error);
    }
}

async function toggleUser(userId) {
    try {
        const data = await apiRequest(`/admin/users/${userId}/toggle-status`, {
            method: "PATCH"
        });

        showToast(data.message || t("messages.user_status"));

        await loadAdminPage();
    } catch (error) {
        handleApiError(error);
    }
}

async function deleteUser(userId) {
    if (!confirm(t("confirm.delete_user"))) return;

    try {
        const data = await apiRequest(`/admin/users/${userId}`, { method: "DELETE" });

        showToast(data.message || t("messages.user_deleted"));

        await loadAdminPage();
    } catch (error) {
        handleApiError(error);
    }
}

function openPharmacyForm() {
    openModal(`
        <h2>${t("admin.pharmacy_title")}</h2>
        <p>${t("admin.pharmacy_intro")}</p>

        <form id="pharmacyForm" novalidate>
            <div class="form-group">
                <label for="newPharmacyName">${t("auth.pharmacy_name")}</label>
                <input id="newPharmacyName" name="name" type="text" required>
                <span class="field-error" data-error-for="name"></span>
            </div>

            <div class="form-group">
                <label for="newPharmacyAddress">${t("auth.address")}</label>
                <input id="newPharmacyAddress" name="address" type="text">
                <span class="field-error" data-error-for="address"></span>
            </div>

            <div class="form-group">
                <label for="newPharmacyPhone">${t("auth.phone")}</label>
                <input id="newPharmacyPhone" name="phone" type="tel" dir="ltr">
                <span class="field-error" data-error-for="phone"></span>
            </div>

            <button class="btn primary" type="submit">${t("admin.save_pharmacy")}</button>
        </form>
    `);
}

async function submitPharmacyForm(form) {
    const formData = new FormData(form);

    const payload = {
        name: String(formData.get("name") || "").trim(),
        address: String(formData.get("address") || "").trim(),
        phone: String(formData.get("phone") || "").trim()
    };

    setFormBusy(form, true, t("common.saving"));

    try {
        const data = await apiRequest("/admin/pharmacies", { method: "POST", body: payload });

        closeModal();
        showToast(data.message || t("messages.pharmacy_added"));

        await Promise.all([loadAdminPage(), loadStats()]);
    } catch (error) {
        setFormBusy(form, false);
        renderFormErrors(form, error);
    }
}

async function deletePharmacy(pharmacyId) {
    if (!confirm(t("confirm.delete_pharmacy"))) return;

    try {
        const data = await apiRequest(`/admin/pharmacies/${pharmacyId}`, { method: "DELETE" });

        showToast(data.message || t("messages.pharmacy_deleted"));

        await Promise.all([loadAdminPage(), loadStats()]);
    } catch (error) {
        handleApiError(error);
    }
}

// =========================================
// 12.b حركة ظهور البطاقات مع التمرير
// =========================================

const REVEAL_SELECTOR = [
    ".hero-copy",
    ".hero-art",
    ".dashboard-heading",
    ".page-intro",
    ".section-heading",
    ".search-panel",
    ".stat-card",
    ".feature-card",
    ".panel",
    ".dashboard-card",
    ".medicine-card",
    ".request-item",
    ".supplier-request",
    ".supplier-row",
    ".notice",
    ".empty-state"
].join(",");

const motionPreference = window.matchMedia("(prefers-reduced-motion: reduce)");

const revealTracked = new WeakSet();

let revealObserver = null;
let revealTimer = null;

/**
 * يضيف صنف الحركة لكل بطاقة جديدة. الحركة تتكرر كل مرة البطاقة تدخل الشاشة.
 */
function prepareReveal() {
    if (!revealObserver || motionPreference.matches) return;

    const counters = new Map();

    document.querySelectorAll(REVEAL_SELECTOR).forEach(element => {
        if (revealTracked.has(element)) return;

        revealTracked.add(element);
        element.classList.add("reveal");

        // تأخير بسيط لكل بطاقة عن اللي قبلها في نفس المجموعة (إحساس البرزنتيشن)
        const index = counters.get(element.parentElement) || 0;

        counters.set(element.parentElement, index + 1);
        element.style.setProperty("--reveal-delay", `${Math.min(index, 7) * 65}ms`);

        revealObserver.observe(element);
    });
}

function initReveal() {
    if (motionPreference.matches) return;

    revealObserver = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            entry.target.classList.toggle("is-visible", entry.isIntersecting);
        });
    }, { threshold: 0.12, rootMargin: "0px 0px -5% 0px" });

    prepareReveal();

    // محتوى بيترسم بعد التحميل (نتائج البحث / لوحات التحكم) ياخد نفس الحركة
    const main = document.querySelector("main");

    if (!main) return;

    new MutationObserver(() => {
        clearTimeout(revealTimer);
        revealTimer = setTimeout(prepareReveal, 120);
    }).observe(main, { childList: true, subtree: true });
}

// =========================================
// 13. ربط الأحداث
// =========================================

function bindEvents() {
    document.addEventListener("click", event => {
        const pageButton = event.target.closest("[data-page]");

        if (pageButton) {
            event.preventDefault();
            navigateTo(pageButton.dataset.page);
            return;
        }

        const actionButton = event.target.closest("[data-action]");

        if (actionButton) {
            handleAction(actionButton);
        }
    });

    $("#menuBtn")?.addEventListener("click", () => {
        $(".nav")?.classList.toggle("open");
    });

    $("#loginBtn")?.addEventListener("click", () => openLoginModal());
    $("#registerBtn")?.addEventListener("click", () => openRegisterModal());
    $("#logoutBtn")?.addEventListener("click", logout);

    $("#modalClose")?.addEventListener("click", closeModal);

    modalBackdrop?.addEventListener("click", event => {
        if (event.target === modalBackdrop) closeModal();
    });

    document.addEventListener("keydown", event => {
        if (event.key === "Escape") closeModal();

        if ((event.key === "Enter" || event.key === " ") && event.target instanceof HTMLElement) {
            const actionable = event.target.closest('[data-action][tabindex="0"]');

            if (actionable) {
                event.preventDefault();
                handleAction(actionable);
            }
        }
    });

    // تغيير نوع الحساب في التسجيل
    document.addEventListener("change", event => {
        if (event.target.id === "registerRole") {
            syncRegisterPharmacyFields();
        }

        if (event.target.id === "roleSelect") {
            const wrapper = $("#rolePharmacyWrap");

            wrapper?.classList.toggle("hidden", event.target.value !== "pharmacy");
        }

        if (event.target.id === "pharmacySelect") {
            state.pharmacyId = Number(event.target.value);
            loadPharmacyPage();
        }

        if (event.target.id === "adminRoleFilter" || event.target.id === "adminStatusFilter") {
            loadAdminUsers();
        }
    });

    document.addEventListener("submit", event => {
        const form = event.target;

        if (!(form instanceof HTMLFormElement)) return;

        if (form.id === "loginForm") {
            event.preventDefault();
            submitLogin(form);
        }

        if (form.id === "registerForm") {
            event.preventDefault();
            submitRegister(form);
        }

        if (form.id === "medicineForm") {
            event.preventDefault();
            submitMedicineForm(form);
        }

        if (form.id === "supplyRequestForm") {
            event.preventDefault();
            submitSupplyRequestForm(form);
        }

        if (form.id === "roleForm") {
            event.preventDefault();
            submitRoleForm(form);
        }

        if (form.id === "pharmacyForm") {
            event.preventDefault();
            submitPharmacyForm(form);
        }
    });

    const debouncedSearch = debounce(value => renderSearchResults(value), 250);

    searchInput?.addEventListener("input", () => {
        debouncedSearch(searchInput.value);
    });

    $("#clearSearch")?.addEventListener("click", () => {
        if (!searchInput) return;

        searchInput.value = "";
        renderSearchResults("");
        searchInput.focus();
    });

    document.querySelectorAll(".chip").forEach(chip => {
        chip.addEventListener("click", () => {
            if (!searchInput) return;

            searchInput.value = chip.dataset.query;
            renderSearchResults(chip.dataset.query);
        });
    });

    $("#addMedicineBtn")?.addEventListener("click", () => openMedicineForm());
    $("#addPharmacyBtn")?.addEventListener("click", openPharmacyForm);

    $("#adminRefreshBtn")?.addEventListener("click", () => {
        loadAdminPage();
        loadStats();
    });

    $("#pharmacyAccessLogin")?.addEventListener("click", () => openLoginModal());
    $("#supplierAccessLogin")?.addEventListener("click", () => openLoginModal());
    $("#adminAccessLogin")?.addEventListener("click", () => openLoginModal());
}

function handleAction(button) {
    const action = button.dataset.action;
    const id = Number(button.dataset.id);

    switch (action) {
        case "open-login":
            openLoginModal();
            break;

        case "open-register":
            openRegisterModal();
            break;

        case "edit-medicine":
            openMedicineForm(findMedicine(id));
            break;

        case "delete-medicine":
            deleteMedicine(id);
            break;

        case "create-request":
            openSupplyRequestForm(id);
            break;

        case "medicine-details":
            openMedicineDetails(id);
            break;

        case "contact-admin":
            openAdminContact();
            break;

        case "request-status":
            updateRequestStatus(id, button.dataset.status);
            break;

        case "toggle-user":
            toggleUser(id);
            break;

        case "change-role":
            openRoleModal(id);
            break;

        case "delete-user":
            deleteUser(id);
            break;

        case "delete-pharmacy":
            deletePharmacy(id);
            break;

        default:
            break;
    }
}

// =========================================
// 14. التشغيل
// =========================================

async function initializeDawaLink() {
    initTheme();
    bindEvents();
    initReveal();
    renderAuthUI();

    await Promise.all([
        loadStats(),
        loadSession(),
        renderSearchResults("")
    ]);
}

document.addEventListener("DOMContentLoaded", initializeDawaLink);
