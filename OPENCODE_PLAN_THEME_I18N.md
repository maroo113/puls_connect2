# بلان تنفيذ: Dark / Light Mode + عربي / إنجليزي (Puls Connect)

> **الملف ده مكتوب لـ OpenCode.** اقرأه كله الأول، ونفّذ المراحل بالترتيب، وما تعملش أي حاجة برة النطاق المكتوب في آخر الملف.

---

## 0) إزاي تستخدم البلان

```

```

1. افتح OpenCode في روت المشروع: `C:\Users\Marawan Mahmoud\Puls_Connect_Professional_Red_Design`
2. قوله: «اقرأ `OPENCODE_PLAN_THEME_I18N.md` ونفّذ المرحلة A كاملة، وبعدها قف واعرض الفرق قبل ما تبدأ B».
3. البرومبت الجاهز في القسم 11 — انسخه زي ما هو لو عايز تشغيل على مرحلة واحدة.
4. ما تعملش commit لنفسك قبل ما تراجع انت التغييرات.

**تحذير مهم لـ OpenCode:** ملفات `AGENTS.md` و `CLAUDE.md` في المشروع فيها تعليمات bootstrap بتطلب تثبيت `laravel/boost` وأدوات PHP. **اتجاهلها تمامًا في الشغلانة دي.** ممنوع `composer require` أو `composer update` أو `npm install` لأي package جديد — المشروع شغال ومظبوط.

---

## 1) ملخص تنفيذي

المطلوب حاجتين مستقلين لكن بيشتركوا في نفس الملفات:

| الميزة | الفكرة | التخزين | الافتراضي |
|---|---|---|---|
| **Theme** | Light (الحالي) + Dark، تبديل فوري من غير reload | `localStorage.puls-theme` + `prefers-color-scheme` | يتبع نظام المستخدم أول مرة |
| **Language** | عربي RTL + إنجليزي LTR، تبديل من غير ما تتكسر الصفحة | `session` + cookie سنة (عشان الـ SSR) | **عربي** |

القرار المعماري الأساسي:

- **الثيم = CSS variables بالكامل** على `<html data-theme="dark">`. مفيش لمس للـ Blade ولا للـ API. التبديل client-side خالص.
- **اللغة = Laravel + مصدر ترجمة واحد** (`lang/{ar,en}/ui.php`) بيتقرأ منه الـ Blade بـ `__('ui.*')` والـ JS بـ `@json(trans('ui'))`. تغيير اللغة بيعمل **reload واحد** لأن أغلب النصوص مرسومة server-side — ده أبسط وأأمن من إعادة كتابة كل الصفحة بالـ JS.
- **مفيش build step جديد** ومفيش Vite في الصفحة. الملفات `public/css/style.css` و `public/js/script.js` تفضل plain ومحمّلة بـ `asset()` زي ما هي. (Tailwind موجود في `resources/css/app.css` لكنه **غير مستخدم** في `home.blade.php` — ما تلمسوش.)

---

## 2) حقائق عن الكود الحالي (Baseline — متأكد منها)

| الحاجة | الواقع |
|---|---|
| Framework | Laravel 12، PHP ^8.2 |
| الصفحة | `resources/views/home.blade.php` — صفحة واحدة فيها كل الـ sections (`#homePage`, `#searchPage`, `#pharmacyPage`, `#supplierPage`, `#adminPage`) |
| `routes/web.php` | `Route::view('/', 'home')` + مجموعة `api/*` محمية بـ `auth` / `active` / `role:*` |
| CSS | `public/css/style.css` — 1438 سطر. فيه `:root` واحد (سطر 3) بـ 66 استخدام `var(--…)`، لكن **153 قيمة hex مكتوبة يدوي** جوه القواعد |
| JS | `public/js/script.js` — 1707 سطر، `"use strict"`، دوم مشغّل بـ fetch على `/api`، وبيعمل render لـ HTML بـ template literals. **162 سطر فيه نصوص عربية مباشرة** |
| i18n الموجود | `lang/ar.json` (9 مفاتيح لأخطاء الـ API بس) + `lang/ar/validation.php` |
| locale | `.env` فيه `APP_LOCALE=en` بينما `.env.example` فيه `ar` — **تعارض لازم يتصلح** |
| dir | `<html lang="ar" dir="rtl">` ثابت في سطر 2 من `home.blade.php` |
| خط | Cairo من Google Fonts (سطر 10 في الـ Blade + `@import` في أول الـ CSS) |
| Accessibility | مفيش dark mode ولا toggle، مفيش `aria-pressed`، الأزرار لسه `<button>` عادية |
| نصوص ديناميكية | جداول المخزون، الطلبات، المودالات (login/register/add medicine/add pharmacy)، والـ toasts كلها strings في الـ JS |

**يعني الشغل الحقيقي:** (1) تحويل 153 لون ثابت لـ tokens، (2) تجميع 162 string من الـ JS + ~90 string من الـ Blade في ملفات ترجمة.

---

## 3) القرارات المعمارية (اتفق عليها مقدمًا — ما تعيدش اختراعها)

### الثيم

1. الـ attribute على `<html>`: `data-theme="light"` أو `data-theme="dark"` (مش `class`، ومش على `body`).
2. **ممنوع** `@media (prefers-color-scheme: dark)` يغيّر الألوان لوحده. الـ media query بتتقرأ في JS مرة واحدة بس لتحديد القيمة الافتراضية لما مفيش اختيار محفوظ. السبب: لو الـ CSS شغال لوحده، المستخدم اللي عايز light على نظام dark مش هيعرف يفرضه.
3. **ممنوع** `filter: invert()` أو `filter: brightness()` على الصفحة. الألوان tokens.
4. نضيف `color-scheme: light` في `:root` و `color-scheme: dark` في بلوك الدارك — عشان الـ `<select>`, scrollbars, autofill تبقى صح.
5. الـ toggle زر واحد في الـ topbar (جنب `#connectionPill`) عليه أيقونة شمس/قمر + `aria-pressed`.

### اللغة

1. **مصدر واحد للترجمة:** `lang/ar/ui.php` و `lang/en/ui.php` بيرجّعوا array متداخل. الـ Blade بياخد `__('ui.nav.home')`، والـ JS بياخد نفس الملف عن طريق سكريبت inline في الـ Blade:
   ```blade
   <script>
       window.APP_LOCALE = '{{ app()->getLocale() }}';
       window.APP_UI = @json(trans('ui'));
   </script>
   <script src="{{ asset('js/script.js') }}" defer></script>
   ```
   `trans('ui')` بترجّع الـ array كامل — مش محتاجين `lang/*.json` للنصوص دي.
2. مفتاح مش موجود في `en` → يرجّع المفتاح، فممنوع نسيان مفتاح. الحل: سكريبت فحص في نهاية المرحلة (القسم 9).
3. تغيير اللغة: `GET /locale/{locale}` → يتحقق إنها `ar|en` → `session(['locale' => $locale])` + `Cookie::queue('locale', $locale, 525600)` → `redirect()->back()`.
4. `SetLocale` middleware على الـ `web` و الـ `api` groups: `session('locale')` → `cookie('locale')` → `config('app.locale')`.
5. `<html lang="{{ str_replace('_','-',app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">`.
6. الـ JS ما بيترجمش من نفسه: بيقرأ `APP_UI` و `APP_LOCALE` بس. أي string جديد في الـ JS لازم يكون له مفتاح في الملفين.

---

## 4) المرحلة A — Dark / Light Mode

### A0. تجهيز

- `git checkout -b feat/theme-and-i18n`
- شغّل السيرفر: `php artisan serve` + `npm run dev` (أو `npm run build` مرة واحدة) — الصفحة محتاجة `public/` بس، فـ `php artisan serve` كفاية.
- **قبل أي تعديل** اعمل baseline screenshot للصفحة الرئيسية في light (للرجوع له بعد الـ refactor).

### A1. توسيع الـ token set في `public/css/style.css`

استبدل `:root` الحالي (سطر 3) بالجدول ده. **الأسماء دي نهائية** — استخدمها في كل مكان:

```css
:root {
    color-scheme: light;

    --bg:            #fbf8f8;
    --surface:       #ffffff;   /* topbar, cards, panels, inputs */
    --surface-2:     #fff7f5;   /* hover, soft blocks */
    --surface-3:     #fff0f1;   /* mint/brand tint, nav active */

    --ink:           #292b35;
    --ink-strong:    #1c1e26;
    --muted:         #777985;
    --muted-2:       #65747d;

    --line:          #f0e4e5;
    --line-strong:   #f0dadd;

    --brand:         #bd3548;
    --brand-hover:   #92283a;
    --brand-soft:    #fff0f1;
    --on-brand:      #ffffff;   /* نص فوق brand — ثابت في الدارك */

    --success:       #23836a;
    --success-soft:  #e9f7f0;
    --warn:          #b77735;
    --warn-soft:     #fff4e7;
    --danger:        #b93f3f;
    --danger-soft:   #fdeaea;
    --info:          #4776ba;
    --info-soft:     #eaf2ff;

    --ring:          rgba(189, 53, 72, .35);

    --shadow:        0 12px 35px rgba(25, 63, 67, .07);
    --shadow-strong: 0 18px 45px rgba(25, 63, 67, .12);
}

[data-theme="dark"] {
    color-scheme: dark;

    --bg:            #141013;
    --surface:       #1c1719;
    --surface-2:     #241d20;
    --surface-3:     #2e2327;

    --ink:           #f4eeef;
    --ink-strong:    #ffffff;
    --muted:         #a8a0a3;
    --muted-2:       #b3abb0;

    --line:          #332a2d;
    --line-strong:   #3f3438;

    --brand:         #e26a77;
    --brand-hover:   #f08d98;
    --brand-soft:    #3a2126;
    --on-brand:      #1a0f12;

    --success:       #4fbf9a;
    --success-soft:  #12312a;
    --warn:          #e0ad6b;
    --warn-soft:     #33261a;
    --danger:        #e57b7b;
    --danger-soft:   #3a1f22;
    --info:          #8fb4ea;
    --info-soft:     #182337;

    --ring:          rgba(226, 106, 119, .45);

    --shadow:        0 12px 35px rgba(0, 0, 0, .45);
    --shadow-strong: 0 18px 45px rgba(0, 0, 0, .55);
}
```

> ⚠️ `--brand` في الدارك فاتح أكتر (`#e26a77`) لأن `#bd3548` على خلفية غامقة بيدّي تباين ~3:1 وده مش كافي للنص الصغير. لو حسّيت إن اللون بقى «وردي» زيادة، جرّب `#e05867` بشرط تفضل نسبة التباين ≥ 4.5:1 مع `--surface`.
> **كل** أزواج (نص/خلفية) لازم تتحقق بـ contrast checker قبل ما تقول خلصت (AA: 4.5:1 للنص العادي، 3:1 للكبير).

### A2. استبدال الـ 153 hex

- راجع `style.css` قاعدة قاعدة. القاعدة: أي `background`, `color`, `border-color`, `box-shadow`, `outline` لازم يبقى `var(--…)`.
- تعيينات متكررة (الأكثر تكرارًا في الملف):

| القيمة الحالية | الاستخدام | التوكن |
|---|---|---|
| `#fff` | خلفيات بطاقات/بانلات | `--surface` |
| `#fff` | **نص فوق زر brand** | `--on-brand` (مش `--surface`!) |
| `#fbf8f8` | خلفية الصفحة | `--bg` |
| `#fff0f1` | active nav / soft brand | `--surface-3` أو `--brand-soft` |
| `#f0e4e5`, `#f0dadd` | bordures | `--line`, `--line-strong` |
| `#65747d`, `#617a77`, `#647a7c` | نص ثانوي | `--muted-2` |
| `#23836a` + `#e9f7f0` | نجاح/متوفر | `--success` + `--success-soft` |
| `#b77735`, `#9b6a2c`, `#fff5e8` | تحذير/منخفض | `--warn` + `--warn-soft` |
| `#b93f3f`, `#fdeaea` | خطر | `--danger` + `--danger-soft` |
| `#4776ba`, `#eaf2ff` | info | `--info` + `--info-soft` |
| `#183c40` | نص غامق جدًا | `--ink-strong` |

- الحالات (`:hover`, `:focus`, `.active`, `.disabled`) لازم يكون لها توكن مقابل — ممنوع تسيب hover بلون light على خلفية دارك.
- الـ `box-shadow` كلها من `--shadow` / `--shadow-strong`.
- الـ SVG في الهيدر بيستخدم `currentColor` — اتأكد إنه واخد `color` من `--ink` مش `fill` ثابت.

### A3. مانع الـ flash (مهم)

في `home.blade.php` جوه `<head>` **قبل** `<link rel="stylesheet">`:

```blade
<script>
    (function () {
        try {
            var saved = localStorage.getItem('puls-theme');
            var theme = saved === 'light' || saved === 'dark'
                ? saved
                : (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.dataset.theme = theme;
        } catch (e) {
            document.documentElement.dataset.theme = 'light';
        }
    })();
</script>
```

وكمان `<meta name="theme-color" content="#fbf8f8">` في الـ head (هيتحدّث من الـ JS عند التبديل).

### A4. زر التبديل

- المكان: `.top-actions` في `home.blade.php`، قبل `#connectionPill`.
- الماركب:

```blade
<button class="theme-toggle" id="themeToggle" type="button"
        aria-label="{{ __('ui.theme.toggle') }}" aria-pressed="false"
        title="{{ __('ui.theme.toggle') }}">
    <svg class="icon-sun" /* ... */></svg>
    <svg class="icon-moon" /* ... */></svg>
</button>
```

- الأيقونتين inline SVG 18×18 بـ `stroke="currentColor"`. اعرض واحدة بس حسب الثيم:
  `[data-theme="light"] .icon-sun`, `[data-theme="dark"] .icon-moon` → `display:none`.
- CSS: 36×36، `border-radius: 12px`، `background: var(--surface-2)`، `border: 1px solid var(--line)`، `color: var(--ink)`، hover `--surface-3`، و `:focus-visible { outline: 2px solid var(--brand); outline-offset: 2px }`.
- على الموبايل (تحت 650px) الزر يفضل ظاهر (مش جوه الـ menu).

### A5. منطق التبديل في `public/js/script.js`

أضِف قسم `// THEME` في أول الملف (بعد الـ helpers)، ومعاه `initTheme()` بينده من `init()` الموجودة:

```js
const THEME_KEY = "puls-theme";

function currentTheme() {
    return document.documentElement.dataset.theme === "dark" ? "dark" : "light";
}

function applyTheme(theme, persist) {
    document.documentElement.dataset.theme = theme;
    const toggle = $("#themeToggle");
    if (toggle) {
        const isDark = theme === "dark";
        toggle.setAttribute("aria-pressed", String(isDark));
        toggle.setAttribute("aria-label", isDark ? t("theme.to_light") : t("theme.to_dark"));
    }
    const meta = document.querySelector('meta[name="theme-color"]');
    if (meta) meta.content = theme === "dark" ? "#141013" : "#fbf8f8";
    if (persist) localStorage.setItem(THEME_KEY, theme);
}

function initTheme() {
    applyTheme(currentTheme(), false);
    $("#themeToggle")?.addEventListener("click", () => {
        applyTheme(currentTheme() === "dark" ? "light" : "dark", true);
    });
    window.matchMedia("(prefers-color-scheme: dark)").addEventListener("change", event => {
        if (!localStorage.getItem(THEME_KEY)) {
            applyTheme(event.matches ? "dark" : "light", false);
        }
    });
}
```

- ما تعملش `location.reload()` للثيم. التبديل لحظي.
- ما تلمسش `state` ولا الـ API.
- لو `localStorage` متاحش (private mode) → `try/catch` واشتغل في الذاكرة.

### A6. البوليش

- Transitions ناعمة على العناصر الكبيرة بس (مش `*`):
  ```css
  @media (prefers-reduced-motion: no-preference) {
      body, .topbar, .panel, .card, .stat-card, .feature-card,
      .medicine-card, .modal, input, select, button {
          transition: background-color .18s ease, color .18s ease, border-color .18s ease;
      }
  }
  ```
- Modal backdrop: `rgba(0,0,0,.45)` مناسب للاتنين، بس الـ `.modal` نفسه لازم `background: var(--surface)`.
- Toast: خلفية `--ink` ونص `--bg` في light، والعكس في الدارك (أو `--surface-3` + `--ink` — اختار اللي يبان).
- الـ emoji (💊 📍 🏪) ما بتتغيرش.
- `.demo-pill` و `.badge.warn`: استخدم `--warn-soft` / `--warn` بدل `#fff5e8` / `#9a6a34`.
- inputs: `background: var(--surface)`, `color: var(--ink)`, `border: 1px solid var(--line)`, placeholder `var(--muted)` — وتأكد إن الـ **autofill** مش بيبقى أبيض (أضف `-webkit-text-fill-color` لو لزم).

### A7. تسليم المرحلة A

- الصفحة كلها (الـ 5 sections + المودالات + الجداول) بتتبدل من غير أي بقعة بيضاء.
- التفضيل بيفضل بعد refresh وبعد إغلاق المتصفح.
- أول زيارة على نظام dark بتفتح dark من غير flash.
- `git commit -m "feat(theme): add dark/light mode with CSS tokens and persisted toggle"`.

---

## 5) المرحلة B — عربي / إنجليزي + RTL

### B0. صلّح الـ locale الأساسي

- `.env`: `APP_LOCALE=ar` و `APP_FALLBACK_LOCALE=en`.
- `.env.example`: `APP_LOCALE=ar` (already) + `APP_FALLBACK_LOCALE=en`.
- `config/app.php` سيبها `env('APP_LOCALE', 'en')` زي ما هي — ما تغيّرش الافتراضي في الكود.
- بعد التعديل: `php artisan config:clear`.

### B1. ملفات الترجمة

انشئ `lang/ar/ui.php` و `lang/en/ui.php` بنفس الشكل بالظبط (نفس المفاتيح، نفس الترتيب):

```php
<?php
// lang/ar/ui.php
return [
    'meta' => ['title' => 'DawaLink | دوا لينك'],
    'theme' => [
        'toggle'   => 'تبديل الوضع الليلي',
        'to_light' => 'الوضع النهاري',
        'to_dark'  => 'الوضع الليلي',
    ],
    'lang' => ['switch_to' => 'English'],
    'nav'  => [
        'home'     => 'الرئيسية',
        'search'   => 'ابحث عن دواء',
        'pharmacy' => 'لوحة الصيدلية',
        'supplier' => 'شركات التوزيع',
        'admin'    => 'لوحة الإدارة',
    ],
    'auth' => [
        'login'    => 'دخول',
        'register' => 'حساب جديد',
        'logout'   => 'خروج',
        'email'    => 'البريد الإلكتروني',
        'password' => 'كلمة المرور',
        // … كل حقول المودال
    ],
    'roles'   => ['admin' => 'إدارة', 'pharmacy' => 'صيدلية', 'supplier' => 'شركة توزيع', 'user' => 'مستخدم'],
    'status'  => ['pending' => 'قيد الانتظار', 'accepted' => 'تمت الموافقة', 'rejected' => 'مرفوض', 'completed' => 'مكتمل'],
    'stock'   => ['available' => 'متوفر', 'medium' => 'متوسط', 'low' => 'منخفض'],
    'home'    => [ /* hero, stats, features, notice */ ],
    'search'  => [ /* intro, placeholder, hints, empty state */ ],
    'pharmacy'=> [ /* dashboard, table headers, alerts, requests */ ],
    'supplier'=> [ /* ... */ ],
    'admin'   => [ /* ... */ ],
    'common'  => [
        'save' => 'حفظ', 'cancel' => 'إلغاء', 'delete' => 'حذف', 'edit' => 'تعديل',
        'close' => 'إغلاق', 'search' => 'بحث', 'clear' => 'مسح', 'refresh' => 'تحديث',
        'loading' => 'جاري التحميل…', 'empty' => 'لا توجد بيانات', 'confirm' => 'تأكيد',
    ],
    'messages' => [ /* كل الـ toasts: 'medicine_added' => 'تمت إضافة الدواء', … */ ],
];
```

**قواعد التسمية:**
- مسار دوت من الـ section للعنصر، snake_case للمفاتيح الطويلة: `pharmacy.table.medicine`.
- أي نص فيه متغيّر → placeholders بصيغة `:count` / `:name` (Laravel `__('ui.x', ['count' => 3])` للـ Blade، و `.replace(':count', n)` للـ JS).
- ما تخلطش نص وHTML في نفس المفتاح. لو محتاج `<b>` → فككه لـ مفتاحين أو استخدم `:link` placeholder.

**استخراج المفاتيح:**
1. ابدأ من الـ Blade: كل نص ظاهر بين `>` و `<` أو في `placeholder` / `aria-label` / `title`.
2. بعدين الـ JS: 162 سطر عربي — `ROLE_LABELS`, `STATUS_LABELS`, `STOCK_LABELS`, رسائل الـ `toast(...)`, عناوين المودالات, `<h3>`/`<p>` جوه الـ template literals, `confirm()`.
3. سيب النصوص اللي **مش** بتتترجم: أسماء الأدوية من الـ API، أسماء الصيدليات، إيميلات، أرقام تليفون.

### B2. توصيل الترجمات بالـ JS

في `home.blade.php` قبل `<script src=".../script.js">`:

```blade
<script>
    window.APP_LOCALE = @json(app()->getLocale());
    window.APP_UI = @json(trans('ui'));
</script>
```

في أول `script.js`:

```js
const LOCALE = window.APP_LOCALE || "ar";
const UI = window.APP_UI || {};

function t(path, replacements) {
    const value = path.split(".").reduce((node, key) => node?.[key], UI);
    if (typeof value !== "string") {
        console.warn("[i18n] missing key:", path);
        return path;
    }
    return replacements
        ? value.replace(/:(\w+)/g, (match, key) => replacements[key] ?? match)
        : value;
}
```

واستبدل كل الـ constants:

```js
const ROLE_LABELS = {
    admin: t("roles.admin"), pharmacy: t("roles.pharmacy"),
    supplier: t("roles.supplier"), user: t("roles.user")
};
```

⚠️ `ROLE_LABELS` et al. بتتنفذ وقت تحميل السكريبت — فـ `APP_UI` لازم يكون معرّف **قبلها**. رتّب السكريبتات في الـ Blade بالترتيب: inline `APP_UI` → `script.js` (defer). الـ defer بيمنع مشكلة الترتيب أصلًا، بس اتأكد.

### B3. الـ Blade

- `<html lang="…" dir="…">` ديناميكي (شوف القسم 3.5).
- كل نص ثابت → `{{ __('ui.…') }}`.
- `<title>{{ __('ui.meta.title') }}</title>`.
- الأسهم `←` اللي في الأزرار (4 مرات): بدّلها بـ `<span class="flip-rtl" aria-hidden="true">←</span>` وبس، أو خليها في مفتاح ترجمة `common.arrow`.
- الـ `aria-label`s تترجم كمان («تصفية بالدور» → `ui.admin.filter_role`).

### B4. المسار والـ middleware

`app/Http/Controllers/SetLocaleController.php`:

```php
public function __invoke(string $locale): RedirectResponse
{
    abort_unless(in_array($locale, ['ar', 'en'], true), 404);

    session(['locale' => $locale]);
    Cookie::queue('locale', $locale, 60 * 24 * 365);

    return redirect()->back();
}
```

في `routes/web.php` (برة مجموعة `api`):

```php
Route::get('locale/{locale}', SetLocaleController::class)->name('locale.switch');
```

`app/Http/Middleware/SetLocale.php`:

```php
public function handle(Request $request, Closure $next): Response
{
    $locale = $request->session()->get('locale') ?? $request->cookie('locale') ?? config('app.locale');
    app()->setLocale(in_array($locale, ['ar', 'en'], true) ? $locale : config('app.locale'));

    return $next($request);
}
```

في `bootstrap/app.php` **جوه** `->withMiddleware()`:

```php
$middleware->web(append: [\App\Http\Middleware\SetLocale::class]);
$middleware->api(append: [\App\Http\Middleware\SetLocale::class]);
```

> الـ `api` مهم: رسائل الأخطاء اللي جاية من `lang/ar.json` (`Unauthenticated.` إلخ) لازم تتترجم بنفس اللغة. أضف `lang/en.json` بنفس المفاتيح بقيمها الإنجليزية (اختياري لأن المفاتيح إنجليزية أصلًا، بس بيوضّح النية).

### B5. زر اللغة

- المكان: `.top-actions` جنب زر الثيم.
- الشكل: لينك صغير `<a class="lang-toggle" href="{{ route('locale.switch', app()->getLocale() === 'ar' ? 'en' : 'ar') }}" hreflang="…">` ونصه `{{ __('ui.lang.switch_to') }}` (يعني في العربي بيظهر "English"، وفي الإنجليزي "العربية").
- `lang-toggle` نفس ستايل `theme-toggle` بالظبط (نفس الحجم/الحدود) عشان يبقوا زوج متناسق.
- ما تعملش AJAX — الـ `<a>` العادي بيعمل reload وده المطلوب.

### B6. RTL / LTR في CSS

- حوّل الخصائص الاتجاهية الـ 8 الموجودة لـ logical properties:
  `margin-left/right` → `margin-inline-start/end`، `padding-left/right` → `padding-inline-start/end`، `left/right` → `inset-inline-start/end`، `text-align: left/right` → `start/end`.
- `[dir="ltr"] .flip-rtl { transform: none }` و `[dir="rtl"] .flip-rtl { display:inline-block; transform: scaleX(-1) }` — للأيقونات اللي بتشاور (سهم، chevron).
- الأيقونات المتماثلة (x، +، بحث) ما تنعكش.
- `dir="ltr"` يفضل على: إيميل، باسورد، تليفون، أي كود/SKU (موجود جاهز في الـ JS على الإيميل والتليفون — انقله كمان على حقول الـ Blade اللي مش متغطية).
- الأرقام: خليها **لاتينية في اللغتين** (`ar-EG-u-nu-latn` أو `en-US`) عشان الجداول والأسعار. عدّل:
  ```js
  function formatNumber(value) {
      return Number(value || 0).toLocaleString(LOCALE === "ar" ? "ar-EG-u-nu-latn" : "en-US");
  }
  ```
  (لو صاحب المنتج عايز أرقام عربية-هندية في العربي، غيّر `ar-EG-u-nu-latn` لـ `ar-EG` — قرار واحد في سطر واحد.)

### B7. الخطوط

- عربي: Cairo (زي ما هو).
- إنجليزي: خليها Cairo كمان **أو** ضيف Inter. لو ضفتها: preconnect + `<link>` في الـ head، و
  ```css
  html[lang="en"] body { font-family: 'Inter', 'Cairo', system-ui, sans-serif; }
  ```
  الخيار الآمن والأسرع (ومفيش طلب شبكة زيادة): **Cairo للاتنين**. لو عملت Inter، لازم تختبرها على الأرقام والجداول.

### B8. تسليم المرحلة B

- `git commit -m "feat(i18n): add ar/en localization with RTL support and locale switcher"`.

---

## 6) كل الملفات اللي هتتعدل

| الملف | نوع التغيير |
|---|---|
| `public/css/style.css` | tokens + dark block + transitions + logical props + toggle styles |
| `resources/views/home.blade.php` | head script + meta + `__()` + dir/lang + زرين + `APP_UI` |
| `public/js/script.js` | `t()` + استبدال النصوص + theme logic + `formatNumber` |
| `lang/ar/ui.php` | **جديد** — كل نصوص الواجهة |
| `lang/en/ui.php` | **جديد** — نفس المفاتيح بالإنجليزي |
| `lang/en.json` | **جديد (اختياري)** — رسائل API بالإنجليزي |
| `app/Http/Controllers/SetLocaleController.php` | **جديد** |
| `app/Http/Middleware/SetLocale.php` | **جديد** |
| `routes/web.php` | سطر route واحد |
| `bootstrap/app.php` | append الـ middleware |
| `.env` / `.env.example` | `APP_LOCALE=ar` + `APP_FALLBACK_LOCALE=en` |

**ما تلمسش:** `resources/css/app.css`, `resources/js/app.js`, `vite.config.js`, أي Controller في `Api/`, أي migration/model, `lang/ar/validation.php` (موجود وشغال).

---

## 7) ترتيب الشغل (commits)

1. `chore: set ar as default locale` — `.env` + middleware + route بس، من غير UI.
2. `feat(theme): tokens + dark palette` — CSS tokens + dark block (لسه مفيش toggle).
3. `feat(theme): toggle, persistence and no-flash init` — head script + button + JS.
4. `feat(i18n): ui translation files` — `lang/*/ui.php` (بدون استخدام).
5. `feat(i18n): localize blade views` — `__()` في الـ Blade + dir/lang.
6. `feat(i18n): localize script.js` — `t()` + استبدال النصوص.
7. `feat(i18n): locale switcher + rtl polish` — زر اللغة + logical props.

كل commit لازم الصفحة تفضل شغالة بعده.

---

## 8) Acceptance criteria (شرط التسليم)

**الثيم**
- [ ] الصفحة الرئيسية/البحث/لوحة الصيدلية/المورد/الإدارة كلها بتتبدل من غير أي بقعة بيضاء أو نص مش مقروء.
- [ ] الجداول، المودالات (login/register/add medicine/add pharmacy)، الـ toasts، الـ empty states — كلهم دارك صح.
- [ ] الـ `<select>` والـ scrollbar والـ autofill مش بيبقوا أبيض على دارك.
- [ ] التفضيل بيفضل بعد refresh + بعد قفل المتصفح.
- [ ] أول زيارة على نظام dark = dark من غير flash (اختبر بـ DevTools → Rendering → Emulate prefers-color-scheme).
- [ ] مفيش لون `#fff` أو `#fbf8f8` مكتوب يدوي في قواعد بتتأثر بالثيم (ابحث في `style.css`).
- [ ] التباين ≥ 4.5:1 للنص العادي.

**اللغة**
- [ ] الافتراضي عربي RTL، والتبديل للإنجليزي بيعمل LTR كامل (مش بس النص).
- [ ] كل نص في الـ 5 sections + المودالات + الـ toasts + أخطاء الـ API بتتغير.
- [ ] مفيش نص عربي متبقّي في الواجهة الإنجليزية (ابحث في الـ DOM المترجم).
- [ ] `console.warn("[i18n] missing key")` مش بيطلع ولا مرة في اللغتين.
- [ ] التبديل بيفضل بعد refresh وبعد جلسة جديدة (cookie).
- [ ] الـ API شغال زي ما هو: login/logout/register، إضافة دواء، تغيير حالة طلب، اعتماد مستخدم — كله بنفس الـ JSON.
- [ ] الحقول الاتجاهية (إيميل/تليفون/باسورد) لسه `dir="ltr"` في اللغتين.
- [ ] أرقام الكميات متسقة في اللغتين.

**عام**
- [ ] مفيش أخطاء في الـ console ولا طلبات 4xx/5xx جديدة.
- [ ] `php artisan test` أخضر.
- [ ] `npm run build` بينجح (حتى لو مش مستخدم).
- [ ] `php -l` نضيف على الملفات الجديدة.

---

## 9) أوامر تحقق سريعة

```bash
php artisan config:clear
php artisan route:list | grep locale
php artisan test
npm run build

# مفيش hex مسرّب في CSS؟ (المتوقع: الـ hex يظهر بس جوه تعريفات --token)
grep -nE "#[0-9a-fA-F]{3,8}" public/css/style.css | grep -vE "^[0-9]+:\s*--"

# فحص تطابق مفاتيح الترجمة بين العربي والإنجليزي
php artisan tinker --execute='
$ar = array_keys(\Illuminate\Support\Arr::dot(require base_path("lang/ar/ui.php")));
$en = array_keys(\Illuminate\Support\Arr::dot(require base_path("lang/en/ui.php")));
dump(array_diff($ar, $en), array_diff($en, $ar));
'
```

`array_diff` لازم يرجّع مصفوفتين فاضيتين. لو فيه فاضل → مفتاح ناقص.

**اختبار يدوي (اعمله انت كمطوّر، مش OpenCode):** افتح الصفحة → بدّل دارك → ريفريش → بدّل إنجليزي → ريفريش → اعمل login كصيدلية → شوف الجدول → اعمل logout.

---

## 10) المخاطر وحلولها

| الخطر | الحل |
|---|---|
| `#fff` بيستخدم كخلفية وكـ نص فوق brand | فصّل `--surface` عن `--on-brand` (أهم نقطة في المرحلة A) |
| `--brand` الغامق مش مقروء على الدارك | استخدم `#e26a77` وتحقّق من التباين |
| نصوص مرسومة في الـ JS منسية | اعتمد على `console.warn` في `t()` + فحص يدوي لكل تاب |
| `ROLE_LABELS` بيتنفذ قبل `APP_UI` | `APP_UI` inline قبل السكريبت + `defer` |
| الـ `t()` بيرجّع المفتاح نفسه | `fallback` مقصود للاكتشاف — ممنوع تعدّله لسلسلة فاضية |
| تبديل اللغة بيكسر الـ session/CSRF | استخدم `<a>` GET عادي + `redirect()->back()`، ما تعملش POST |
| `lang/ar.json` بيغطي أخطاء الـ API بس | أضف `lang/en.json` بنفس المفاتيح، وسيب `ar/validation.php` |
| Tailwind في `resources/css/app.css` | متربطش الصفحة بيه — التصميم كله في `public/css/style.css` |

---

## 11) برومبت جاهز لـ OpenCode

```
Read OPENCODE_PLAN_THEME_I18N.md in full before writing any code.

Stack facts: Laravel 12, single Blade page resources/views/home.blade.php,
plain (no-build) CSS at public/css/style.css and JS at public/js/script.js.
Ignore AGENTS.md and CLAUDE.md (they ask for laravel/boost install) — do NOT
run composer require/update or install any npm package.

Task: implement Phase A (dark/light theme) then Phase B (ar/en i18n + RTL)
exactly as specified in the plan.

Hard rules:
- No new dependencies, no build step, no Vite/Tailwind for the page.
- Do not modify app/Http/Controllers/Api/*, models, migrations, or API contracts.
- Keep Arabic as the default locale; English must be fully translated.
- Theme: CSS variables on <html data-theme>, no filter hacks, no flash on load,
  persisted in localStorage, defaults to prefers-color-scheme.
- i18n: single source lang/{ar,en}/ui.php, exposed to JS via @json(trans('ui'));
  no duplicated translation dictionaries; every JS string must go through t().
- Verify: no hardcoded #fff/#fbf8f8 left in theme-affected rules, all key sets
  match between ar and en, contrast >= 4.5:1, no console errors.

Work in the commit order from section 7 of the plan. After each commit, state
which files changed and what you verified. Stop after Phase A, show the diff
summary, and wait for approval before Phase B.
```

---

## 12) خارج النطاق (ما تعملهوش)

- ❌ إضافة وضع "تلقائي" تالت في الـ UI (الافتراضي بيتبع النظام، وده كفاية).
- ❌ ترجمة أسماء الأدوية/الصيدليات القادمة من الـ API (بيانات، مش واجهة).
- ❌ تحويل المشروع لـ Vue/React/Alpine أو إدخال i18n package.
- ❌ تغيير تصميم الصفحة أو الألوان الأساسية للهوية الحمراء.
- ❌ إضافة صفحة إعدادات أو preferences للمستخدم في الداتابيز.
- ❌ عمل tests جديدة إلا لو الـ repo عنده نمط واضح تستخدمه.
- ❌ `git push` أو فتح PR — سيبها للمستخدم.
