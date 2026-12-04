<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ __('ui.meta.title') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <meta name="theme-color" content="#fbf8f8">

    {{-- Theme: resolve light/dark before first paint so the palette never flashes --}}
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('puls-theme');
                var theme = (saved === 'light' || saved === 'dark')
                    ? saved
                    : (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');

                document.documentElement.dataset.theme = theme;
            } catch (error) {
                document.documentElement.dataset.theme = 'light';
            }
        })();
    </script>

    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>

<body>

<header class="topbar">

    <a class="brand" href="#" data-page="home">
        <span class="brand-mark" aria-hidden="true">
            <span class="capsule-symbol"><i></i></span>
            <svg class="brand-location" viewBox="0 0 24 24" role="img" aria-label="{{ __('ui.meta.location') }}">
                <path d="M12 21s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12Z" />
                <circle cx="12" cy="9" r="2.4" />
            </svg>
        </span>
        <span>
            <b>puls connect</b>
            <small>{{ __('ui.meta.tagline') }}</small>
        </span>
    </a>

    <nav class="nav" id="mainNav">
        <button class="nav-link active" data-page="home">{{ __('ui.nav.home') }}</button>
        <button class="nav-link" data-page="search">{{ __('ui.nav.search') }}</button>
        <button class="nav-link hidden" id="navPharmacy" data-page="pharmacy">{{ __('ui.nav.pharmacy') }}</button>
        <button class="nav-link hidden" id="navSupplier" data-page="supplier">{{ __('ui.nav.supplier') }}</button>
        <button class="nav-link hidden" id="navAdmin" data-page="admin">{{ __('ui.nav.admin') }}</button>
    </nav>

    <div class="top-actions">
        <span class="user-badge hidden" id="userBadge"></span>

        <button class="btn primary small hidden" id="loginBtn" type="button">{{ __('ui.auth.login') }}</button>
        <button class="btn light small hidden" id="registerBtn" type="button">{{ __('ui.auth.register') }}</button>
        <button class="btn light small hidden" id="logoutBtn" type="button">{{ __('ui.auth.logout') }}</button>

        <a class="lang-toggle" id="langToggle"
           href="{{ route('locale.switch', app()->getLocale() === 'ar' ? 'en' : 'ar') }}"
           hreflang="{{ app()->getLocale() === 'ar' ? 'en' : 'ar' }}"
           lang="{{ app()->getLocale() === 'ar' ? 'en' : 'ar' }}"
           title="{{ __('ui.lang.switch_to') }}">{{ __('ui.lang.switch_to') }}</a>

        <button class="theme-toggle" id="themeToggle" type="button"
                aria-pressed="false"
                aria-label="{{ __('ui.theme.toggle') }}"
                title="{{ __('ui.theme.toggle') }}">
            <svg class="icon-sun" viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="12" cy="12" r="4.2"></circle>
                <path d="M12 2.6v2.2M12 19.2v2.2M2.6 12h2.2M19.2 12h2.2M5.4 5.4l1.6 1.6M17 17l1.6 1.6M18.6 5.4 17 7M7 17l-1.6 1.6"></path>
            </svg>
            <svg class="icon-moon" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M20.2 14.4A8.4 8.4 0 0 1 9.6 3.8a8.4 8.4 0 1 0 10.6 10.6Z"></path>
            </svg>
        </button>

        <span class="demo-pill" id="connectionPill">{{ __('ui.common.connected') }}</span>
        <button class="menu-btn" id="menuBtn" type="button">☰</button>
    </div>

</header>

<main>

<!-- الصفحة الرئيسية -->

<section id="homePage" class="page active">

    <div class="hero">

        <div class="hero-copy">

            <span class="eyebrow">{{ __('ui.home.eyebrow') }}</span>

            <h1>
                {{ __('ui.home.title_lead') }}
                <br>
                <em>{{ __('ui.home.title_em') }}</em>
            </h1>

            <p>{{ __('ui.home.intro') }}</p>

            <div class="hero-actions">
                <button class="btn primary" data-page="search">
                    {{ __('ui.home.cta_search') }}
                    <span class="flip-rtl" aria-hidden="true">←</span>
                </button>

                <button class="btn light" data-page="pharmacy">
                    {{ __('ui.home.cta_pharmacy') }}
                </button>
            </div>

            <div class="hero-note">
                {{ __('ui.home.note') }}
            </div>

        </div>

        <div class="hero-art">
            <div class="orbit orbit-one"></div>
            <div class="orbit orbit-two"></div>

            <div class="medical-card card-a">
                <span>💊</span>
                <div>
                    <b>{{ __('ui.home.card_search') }}</b>
                    <small>{{ __('ui.home.card_search_hint') }}</small>
                </div>
            </div>

            <div class="medical-card card-b">
                <span>📍</span>
                <div>
                    <b>{{ __('ui.home.card_nearby') }}</b>
                    <small>{{ __('ui.home.card_nearby_hint') }}</small>
                </div>
            </div>

            <div class="big-cross">✚</div>
        </div>

    </div>

    <section class="stats-grid">

        <article class="stat-card">
            <span class="stat-icon mint">🏪</span>
            <div>
                <strong id="statPharmacies">0</strong>
                <small>{{ __('ui.home.stat_pharmacies') }}</small>
            </div>
        </article>

        <article class="stat-card">
            <span class="stat-icon lilac">💊</span>
            <div>
                <strong id="statMedicines">0</strong>
                <small>{{ __('ui.home.stat_medicines') }}</small>
            </div>
        </article>

        <article class="stat-card">
            <span class="stat-icon peach">⚠️</span>
            <div>
                <strong id="statLow">0</strong>
                <small>{{ __('ui.home.stat_low') }}</small>
            </div>
        </article>

    </section>

    <section class="section">

        <div class="section-heading">
            <div>
                <span class="eyebrow">{{ __('ui.home.features_eyebrow') }}</span>
                <h2>{{ __('ui.home.features_title') }}</h2>
            </div>
        </div>

        <div class="feature-grid">

            <article class="feature-card">
                <div class="feature-icon blue">⌕</div>
                <h3>{{ __('ui.home.users_title') }}</h3>
                <p>{{ __('ui.home.users_text') }}</p>
                <button class="text-btn" data-page="search">
                    {{ __('ui.home.users_cta') }}
                    <span class="flip-rtl" aria-hidden="true">←</span>
                </button>
            </article>

            <article class="feature-card">
                <div class="feature-icon green">＋</div>
                <h3>{{ __('ui.home.pharmacy_title') }}</h3>
                <p>{{ __('ui.home.pharmacy_text') }}</p>
                <button class="text-btn" data-page="pharmacy">
                    {{ __('ui.home.pharmacy_cta') }}
                    <span class="flip-rtl" aria-hidden="true">←</span>
                </button>
            </article>

            <article class="feature-card">
                <div class="feature-icon orange">⇄</div>
                <h3>{{ __('ui.home.supplier_title') }}</h3>
                <p>{{ __('ui.home.supplier_text') }}</p>
                <button class="text-btn" data-page="supplier">
                    {{ __('ui.home.supplier_cta') }}
                    <span class="flip-rtl" aria-hidden="true">←</span>
                </button>
            </article>

            <article class="feature-card">
                <div class="feature-icon rose">☎</div>
                <h3>{{ __('ui.home.admin_title') }}</h3>
                <p>{{ __('ui.home.admin_text') }}</p>
                <button class="text-btn" type="button" data-action="contact-admin">
                    {{ __('ui.home.admin_cta') }}
                    <span class="flip-rtl" aria-hidden="true">←</span>
                </button>
            </article>

        </div>

    </section>

    <div class="notice">
        <span>ⓘ</span>
        <p>{{ __('ui.home.notice') }}</p>
    </div>

</section>


<!-- صفحة البحث -->

<section id="searchPage" class="page">

    <div class="page-intro">
        <span class="eyebrow">{{ __('ui.search.eyebrow') }}</span>
        <h1>{{ __('ui.search.title') }}</h1>
        <p>{{ __('ui.search.intro') }}</p>
    </div>

    <div class="search-panel">

        <div class="search-input-wrap">
            <span>⌕</span>

            <input
                id="medicineSearch"
                type="search"
                placeholder="{{ __('ui.search.placeholder') }}"
                autocomplete="off"
            >

            <button id="clearSearch" class="clear-btn" type="button">
                {{ __('ui.search.clear') }}
            </button>
        </div>

        <div class="search-hints">
            <span>{{ __('ui.search.try') }}</span>

            <button class="chip" data-query="باراسيتامول">{{ __('ui.search.chip_paracetamol') }}</button>
            <button class="chip" data-query="فيتامين">{{ __('ui.search.chip_vitamin') }}</button>
            <button class="chip" data-query="سيتريزين">{{ __('ui.search.chip_cetirizine') }}</button>
        </div>

    </div>

    <div class="results-header">
        <div>
            <h2 id="resultsTitle">{{ __('ui.search.results_all') }}</h2>
            <p id="resultsCount"></p>
        </div>
    </div>

    <div id="searchResults" class="medicine-grid"></div>

    <div id="emptySearch" class="empty-state hidden">
        <span>🔎</span>
        <h3>{{ __('ui.search.empty_title') }}</h3>
        <p>{{ __('ui.search.empty_text') }}</p>
    </div>

</section>


<!-- لوحة الصيدلية -->

<section id="pharmacyPage" class="page">

    <div class="dashboard-heading">
        <div>
            <span class="eyebrow">{{ __('ui.pharmacy.eyebrow') }}</span>
            <h1>{{ __('ui.pharmacy.title') }}</h1>
            <p>{{ __('ui.pharmacy.intro') }}</p>
        </div>

        <div class="select-wrap hidden" id="pharmacySelectWrap">
            <label for="pharmacySelect">{{ __('ui.pharmacy.select_label') }}</label>
            <select id="pharmacySelect"></select>
        </div>
    </div>

    <div id="pharmacyAccessNotice" class="empty-state hidden">
        <span>🔐</span>
        <h3>{{ __('ui.pharmacy.access_title') }}</h3>
        <p>{{ __('ui.pharmacy.access_text') }}</p>
        <button class="btn primary" id="pharmacyAccessLogin" type="button">{{ __('ui.pharmacy.sign_in') }}</button>
    </div>

    <div id="pharmacyWorkspace" class="hidden">

        <div class="dashboard-stats" id="pharmacyStats"></div>

        <div class="dashboard-layout">

            <section class="panel inventory-panel">

                <div class="panel-heading">
                    <div>
                        <h2>{{ __('ui.pharmacy.inventory_title') }}</h2>
                        <p>{{ __('ui.pharmacy.inventory_intro') }}</p>
                    </div>

                    <button class="btn primary small" id="addMedicineBtn" type="button">
                        ＋ {{ __('ui.pharmacy.add_medicine') }}
                    </button>
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>{{ __('ui.pharmacy.table_medicine') }}</th>
                                <th>{{ __('ui.pharmacy.table_active') }}</th>
                                <th>{{ __('ui.pharmacy.table_quantity') }}</th>
                                <th>{{ __('ui.pharmacy.table_status') }}</th>
                                <th>{{ __('ui.pharmacy.table_actions') }}</th>
                            </tr>
                        </thead>

                        <tbody id="inventoryBody"></tbody>
                    </table>
                </div>

                <div id="inventoryEmpty" class="empty-inline hidden">
                    {{ __('ui.pharmacy.empty_inventory') }}
                </div>

            </section>

            <aside class="panel side-panel">
                <div class="panel-heading">
                    <div>
                        <h2>{{ __('ui.pharmacy.alerts_title') }}</h2>
                        <p>{{ __('ui.pharmacy.alerts_intro') }}</p>
                    </div>
                </div>

                <div id="pharmacyAlerts" class="alert-list"></div>
            </aside>

        </div>

        <section class="panel request-panel">
            <div class="panel-heading">
                <div>
                    <h2>{{ __('ui.pharmacy.requests_title') }}</h2>
                    <p>{{ __('ui.pharmacy.requests_intro') }}</p>
                </div>
            </div>

            <div id="pharmacyRequests" class="request-list"></div>
        </section>

    </div>

</section>


<!-- لوحة شركات التوزيع -->

<section id="supplierPage" class="page">

    <div class="dashboard-heading">
        <div>
            <span class="eyebrow">{{ __('ui.supplier.eyebrow') }}</span>
            <h1>{{ __('ui.supplier.title') }}</h1>
            <p>{{ __('ui.supplier.intro') }}</p>
        </div>
    </div>

    <div id="supplierAccessNotice" class="empty-state hidden">
        <span>🔐</span>
        <h3>{{ __('ui.supplier.access_title') }}</h3>
        <p>{{ __('ui.supplier.access_text') }}</p>
        <button class="btn primary" id="supplierAccessLogin" type="button">{{ __('ui.pharmacy.sign_in') }}</button>
    </div>

    <div id="supplierWorkspace" class="hidden">

        <div class="dashboard-stats" id="supplierStats"></div>

        <div class="dashboard-layout supplier-layout">

            <section class="panel">

                <div class="panel-heading">
                    <div>
                        <h2>{{ __('ui.supplier.requests_title') }}</h2>
                        <p>{{ __('ui.supplier.requests_intro') }}</p>
                    </div>
                </div>

                <div id="supplierRequests" class="supplier-request-list"></div>

            </section>

            <aside class="panel side-panel">

                <div class="panel-heading">
                    <div>
                        <h2>{{ __('ui.supplier.shortage_title') }}</h2>
                        <p>{{ __('ui.supplier.shortage_intro') }}</p>
                    </div>
                </div>

                <div id="shortageList" class="shortage-list"></div>

            </aside>

        </div>

    </div>

</section>


<!-- لوحة الإدارة -->

<section id="adminPage" class="page">

    <div class="dashboard-heading">
        <div>
            <span class="eyebrow">{{ __('ui.admin.eyebrow') }}</span>
            <h1>{{ __('ui.admin.title') }}</h1>
            <p>{{ __('ui.admin.intro') }}</p>
        </div>

        <button class="btn light small" id="adminRefreshBtn" type="button">
            ↻ {{ __('ui.admin.refresh') }}
        </button>
    </div>

    <div id="adminAccessNotice" class="empty-state hidden">
        <span>🔐</span>
        <h3>{{ __('ui.admin.access_title') }}</h3>
        <p>{{ __('ui.admin.access_text') }}</p>
        <button class="btn primary" id="adminAccessLogin" type="button">{{ __('ui.pharmacy.sign_in') }}</button>
    </div>

    <div id="adminWorkspace" class="hidden">

        <div class="dashboard-stats admin-stats" id="adminStats"></div>

        <div class="dashboard-layout">

            <section class="panel">

                <div class="panel-heading">
                    <div>
                        <h2>{{ __('ui.admin.approvals_title') }}</h2>
                        <p>{{ __('ui.admin.approvals_intro') }}</p>
                    </div>

                    <span class="badge warn" id="adminPendingBadge">0</span>
                </div>

                <div id="pendingApprovals" class="approval-list"></div>

            </section>

            <aside class="panel side-panel">

                <div class="panel-heading">
                    <div>
                        <h2>{{ __('ui.admin.summary_title') }}</h2>
                        <p>{{ __('ui.admin.summary_intro') }}</p>
                    </div>
                </div>

                <div id="adminRequestSummary" class="summary-list"></div>

            </aside>

        </div>

        <section class="panel admin-section">

            <div class="panel-heading">
                <div>
                    <h2>{{ __('ui.admin.users_title') }}</h2>
                    <p>{{ __('ui.admin.users_intro') }}</p>
                </div>

                <div class="filter-bar">
                    <select id="adminRoleFilter" aria-label="{{ __('ui.admin.filter_role') }}">
                        <option value="">{{ __('ui.admin.all_roles') }}</option>
                        <option value="admin">{{ __('ui.roles.admin') }}</option>
                        <option value="pharmacy">{{ __('ui.roles.pharmacy') }}</option>
                        <option value="supplier">{{ __('ui.roles.supplier') }}</option>
                        <option value="user">{{ __('ui.roles.user') }}</option>
                    </select>

                    <select id="adminStatusFilter" aria-label="{{ __('ui.admin.filter_status') }}">
                        <option value="">{{ __('ui.admin.all_statuses') }}</option>
                        <option value="1">{{ __('ui.admin.active') }}</option>
                        <option value="0">{{ __('ui.admin.suspended') }}</option>
                    </select>
                </div>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>{{ __('ui.admin.table_name') }}</th>
                            <th>{{ __('ui.admin.table_email') }}</th>
                            <th>{{ __('ui.admin.table_role') }}</th>
                            <th>{{ __('ui.admin.table_pharmacy') }}</th>
                            <th>{{ __('ui.admin.table_status') }}</th>
                            <th>{{ __('ui.admin.table_actions') }}</th>
                        </tr>
                    </thead>

                    <tbody id="adminUsersBody"></tbody>
                </table>
            </div>

            <div id="adminUsersEmpty" class="empty-inline hidden">
                {{ __('ui.admin.empty_users') }}
            </div>

        </section>

        <section class="panel admin-section">

            <div class="panel-heading">
                <div>
                    <h2>{{ __('ui.admin.pharmacies_title') }}</h2>
                    <p>{{ __('ui.admin.pharmacies_intro') }}</p>
                </div>

                <button class="btn primary small" id="addPharmacyBtn" type="button">
                    ＋ {{ __('ui.admin.add_pharmacy') }}
                </button>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>{{ __('ui.admin.table_pharmacy') }}</th>
                            <th>{{ __('ui.admin.table_address') }}</th>
                            <th>{{ __('ui.admin.table_phone') }}</th>
                            <th>{{ __('ui.admin.table_items') }}</th>
                            <th>{{ __('ui.admin.table_accounts') }}</th>
                            <th>{{ __('ui.admin.table_actions') }}</th>
                        </tr>
                    </thead>

                    <tbody id="adminPharmaciesBody"></tbody>
                </table>
            </div>

            <div id="adminPharmaciesEmpty" class="empty-inline hidden">
                {{ __('ui.admin.empty_pharmacies') }}
            </div>

        </section>

    </div>

</section>

</main>


<footer>
    <div class="footer-brand"><span class="footer-capsule" aria-hidden="true"></span> puls connect</div>
    <p>{{ __('ui.footer.tagline') }}</p>
    <small>{{ __('ui.footer.copyright') }}</small>
</footer>


<!-- نافذة منبثقة عامة -->

<div class="modal-backdrop hidden" id="modalBackdrop">

    <div class="modal">

        <button class="modal-close" id="modalClose" type="button" aria-label="{{ __('ui.common.close') }}">×</button>

        <div id="modalContent"></div>

    </div>

</div>

<div id="toast" class="toast"></div>

<script>
    window.APP_LOCALE = @json(app()->getLocale());
    window.APP_UI = @json(trans('ui'));
</script>

<script src="{{ asset('js/script.js') }}" defer></script>

</body>
</html>
