# Sehat — AJAX / Select2 / Datepicker / Validation Upgrade Plan

**Goal:** Make the entire Sehat app (tenant + superadmin) consistent, AJAX-driven, dual-validated, and integrated with Select2 + theme-compatible datepicker — without breaking business logic or the existing Sehat theme.

**Current baseline (verified):**
- Bootstrap **5.3.3** + Bootstrap Icons via CDN
- Theme: `public/assets/css/sehat-theme.css` (navy / orange / teal, Plus Jakarta Sans)
- App JS: `public/assets/js/sehat-app.js` (confirm delete via `window.confirm`, loading buttons, OTP, sidebar) — **vanilla JS, no jQuery**
- Layouts: `resources/views/layouts/{tenant,superadmin,auth}.blade.php`
- CRUD today: full-page GET/POST + `redirect()->with('success')` + `$model->paginate()->withQueryString()` + `$collection->links()`
- Selects: native `<select class="form-select">`; dates: native `<input type="date">`
- Backend validation: inline `$request->validate()` in controllers (no Form Requests yet)
- **No** Select2 / Flatpickr / SweetAlert / jQuery currently installed for the theme
- Vite 7 + Tailwind 4 exist in `package.json` but **`@vite` is unused** in portal layouts — keep CDN + `public/assets` for this upgrade
- Shared status UI: `resources/views/partials/sehat-status-badge.blade.php`
- Discovery agents: [UI assets](ac6e3cb3-f6f8-4313-9922-6a7d074468a9), [CRUD map](b9e27799-7ea1-47ed-bf52-0035e0c5de3a)

### Known functional gaps (fix during AJAX rollout — do not ignore)

| Gap | Where | Action during upgrade |
|-----|--------|------------------------|
| Missing `superadmin/customers/show.blade.php` | `CustomerController::show` | **Phase 4:** restore show view before AJAX polish (index already links to it) |
| Renew / reset-password routes have **no UI** | `customers/{id}/renew`, `reset-password` | **Phase 4:** add AJAX actions on show/index |
| Index filters in controller but **no UI** | Doctors `q`; medical histories `q`; prescriptions `q`; appointments `status` | **Phase 3:** add filter controls when wiring list AJAX |
| Plans paginate but **no** `{{ $plans->links() }}` | `superadmin/plans/index` | **Phase 4:** add links inside `_table` fragment |
| Validation fields without form UI | Patient `date_of_birth`, `parent_patient_id`, `family_relation`; doctor `schedules[]` | **Keep backend rules**; add form fields only if product requires (optional Phase 3 polish — do not silently drop rules) |
| Patient / medical-history **destroy** exist without delete buttons | Tenant index/show | **Phase 3:** expose delete via SweetAlert + AJAX where destroy is intentional |
| Prescriptions: no edit/delete routes | By design today | Do not invent edit/delete in this upgrade |
| Appointment destroy = soft cancel | `AppointmentController` | Keep cancel semantics; label UI as Cancel, not Delete |

---

## Allowed APIs / plugin choices (Phase 0)

| Concern | Choice | Why |
|--------|--------|-----|
| DOM / AJAX | **jQuery 3.7.x** (CDN) | Required by Select2; one stack for helpers |
| Dropdowns | **Select2 4.1.x** + **select2-bootstrap-5-theme** | Matches Bootstrap 5 + searchable selects |
| Datepicker | **Flatpickr 4.6.x** | Modern, BS5-friendly, range support, modal-safe |
| Notifications / confirms | **SweetAlert2 11.x** | Replaces `window.confirm`; toast + modal confirms |
| Asset delivery | Keep **CDN in Blade layouts** + theme CSS/JS under `public/assets/` | Matches existing pattern; Vite stays unused for portal UI |
| Backend AJAX contract | `Accept: application/json` / `X-Requested-With: XMLHttpRequest` + Blade **partials** for table HTML | Avoid rewriting every response as pure JSON rows |

**Anti-patterns to avoid:**
- Do not invent Vite-only plugin wiring for portal pages while layouts still load CDN Bootstrap
- Do not remove existing controller validation rules — extend them
- Do not convert auth login/logout or PDF download to AJAX page shells (see Exceptions)
- Do not duplicate init logic per page — use shared `SehatUI` helpers
- Do not call `.select2()` twice without destroy
- Do not rely on frontend-only validation

---

## AJAX pagination behavior (canonical contract)

This is the **single** pagination model for every index listing (tenant + superadmin).

### Shell vs fragment

1. **Full page (first load / hard refresh):** Controller returns the normal index Blade view.
2. **AJAX list refresh:** Same `index` action detects AJAX and returns **only** the list fragment Blade (table + empty state + pagination links), **or** JSON `{ html, meta }` wrapping that fragment.
3. Index Blade wraps the list in a stable container:

```html
<div id="sehat-list"
     data-sehat-list
     data-url="{{ route('tenant.patients.index') }}"
     data-page="{{ $patients->currentPage() }}">
  @include('tenant.patients._table', ['patients' => $patients])
</div>
```

### Request rules

| Trigger | Method | Params | Page behavior |
|--------|--------|--------|---------------|
| Pagination link click | `GET` AJAX | Current filters + `page=N` | Load page N; **do not** reset filters |
| Search submit | `GET` AJAX | Filter fields | **Force `page=1`** |
| Filter change (select/date) | `GET` AJAX (debounced where needed) | Filter fields | **Force `page=1`** |
| Filter reset | `GET` AJAX | No filters (or defaults) | **Force `page=1`** |
| After **create** success | `GET` AJAX | Current filters | Prefer **page=1** (new records are `latest()`) |
| After **update** success | `GET` AJAX | Current filters + current page | Stay on current page |
| After **delete** success | `GET` AJAX | Current filters + current page | If fragment returns empty and `page > 1`, auto-request **page-1** once |
| Browser back/forward | `popstate` | URL query string | Re-fetch list from URL; no duplicate history entries for identical queries |

### URL / history

- Every successful list AJAX updates the address bar with `history.pushState` (or `replaceState` for pagination-only if preferred — **default: `pushState` for search/filter, `replaceState` for pagination**).
- Bookmarks and shareable filtered URLs keep working.
- Server continues to use `paginate(N)->withQueryString()` so fragment pagination links already include filters.

### Response contract

**AJAX index (fragment mode — preferred):**

- HTTP 200
- Body: HTML partial `_table.blade.php`
- Optional header: `X-Sehat-Page`, `X-Sehat-Total` for debugging

**AJAX index (JSON mode — optional for complex modules):**

```json
{
  "success": true,
  "html": "<table>...</table>...",
  "meta": { "current_page": 2, "last_page": 5, "total": 68, "per_page": 15 }
}
```

**AJAX mutate (store/update/destroy):**

```json
{
  "success": true,
  "message": "Patient registered.",
  "redirect": null,
  "data": { "id": 12 }
}
```

**Validation failure (422):**

```json
{
  "message": "The given data was invalid.",
  "errors": { "email": ["The email field is required."] }
}
```

Controllers must keep redirect+flash behavior for non-AJAX requests so progressive enhancement / direct POSTs still work.

### Loading / empty / error UX

- Show overlay/spinner on `#sehat-list` during list requests.
- Empty results: fragment contains the existing “No … ” row/message (no JS-only empty handling required).
- Network / 500: SweetAlert error; leave previous table visible.
- 401/403/419: SweetAlert + reload login if session expired (419 CSRF → refresh token / reload).
- Disable pagination/search controls while a list request is in flight (single-flight / abort previous `jqXHR`).

### Pagination markup

- Keep Laravel default `{{ $items->links() }}` inside the fragment.
- Intercept clicks on `#sehat-list .pagination a` via delegated jQuery handler.
- Do **not** invent a separate JSON-only pager UI unless a module cannot render Blade links.

---

## Shared frontend architecture

### New / extended files

| File | Role |
|------|------|
| `public/assets/js/sehat-app.js` | Extend into `window.SehatUI` namespace (keep existing OTP/sidebar) |
| `public/assets/css/sehat-theme.css` | Select2 + Flatpickr theme overrides using CSS variables |
| Layouts `tenant` / `superadmin` / `auth` | Add jQuery, Select2, Flatpickr, SweetAlert2 CDNs after Bootstrap |

### `SehatUI` API (implement once, reuse everywhere)

- `SehatUI.init(root = document)` — init plugins inside a root (page or AJAX HTML)
- `SehatUI.select2($root)` — `.js-select2` / `[data-sehat-select2]`; destroy-before-init; `dropdownParent` for modals
- `SehatUI.datepicker($root)` — `[data-sehat-datepicker]`, `[data-sehat-daterange]`
- `SehatUI.validateForm($form)` — required, email, number, min/max length, pattern from `data-*` / HTML5
- `SehatUI.clearErrors($form)` / `SehatUI.showErrors($form, errors)`
- `SehatUI.ajax(options)` — CSRF header, loading, single-flight, 422 mapping, global error handler
- `SehatUI.submitForm($form)` — prevent duplicate submit; AJAX FormData; then toast + list refresh or redirect
- `SehatUI.refreshList($list)` — GET fragment with current query
- `SehatUI.bindList($list)` — search, filter, reset, pagination delegation, popstate
- `SehatUI.confirmDelete({url, method, list})` — SweetAlert2 confirm then AJAX DELETE
- `SehatUI.toast(type, message)` / `SehatUI.alert(...)`

### Markup conventions

- All enhanced selects: `class="form-select js-select2"` + optional `data-placeholder`, `data-allow-clear`, `multiple`
- Dates: `class="form-control js-datepicker"` + `data-date-format="Y-m-d"` (server still receives `Y-m-d`)
- Ranges: `data-sehat-daterange` with paired `from`/`to` inputs (reports)
- Forms: `data-sehat-ajax` + `data-sehat-validate` + `data-loading-text`
- Required labels: append `<span class="text-danger">*</span>`
- Lists: `data-sehat-list` as above
- Delete: `data-sehat-delete` with `data-url` (replace native confirm forms)

---

## Shared backend architecture

### Trait: `App\Http\Controllers\Concerns\HandlesAjax`

- `ajaxSuccess(string $message, array $extra = [], int $status = 200)`
- `ajaxValidation` already provided by Laravel for JSON requests
- `wantsSehatAjax(Request $request): bool`
- `indexResponse(Request $request, $view, $partial, array $data)` — full view vs `_table` fragment

### Form Requests (phased)

Move each module’s `validated()` rules into `App\Http\Requests\Tenant\*` / `SuperAdmin\*` without changing rule semantics; tighten only where gaps exist (max lengths, numeric, unique).

### Exceptions (not forced into list-AJAX)

| Flow | Behavior |
|------|----------|
| Tenant / SuperAdmin **login / logout / OTP** | Keep full-page; optional client validation only |
| Prescription **PDF** download | Keep full navigation / file response |
| Customer **provisioning** create | AJAX submit OK, but long-running: show blocking SweetAlert loader; on success redirect to show page |
| Reports export (if added later) | File download stays non-AJAX |

---

## Module inventory

### Tenant

| Module | Select2 | Datepicker | List AJAX | Form AJAX | Notes |
|--------|---------|------------|-----------|-----------|-------|
| Companies | status | — | Yes | Yes | Pilot candidate |
| Contractors | status, companies[] (multi) | — | Yes | Yes | Dependent companies filter on index |
| Patients | gender, contractor, status, relation | DOB, registration_date | Yes | Yes | Show page stays full; family links OK |
| Doctors | specialization, status | — | Yes | Yes | |
| Appointments | patient, doctor, status | appointment_date; index date filter | Yes | Yes | |
| Medicines | category, status | — | Yes | Yes | |
| Prescriptions | patient, doctor, medicine rows | prescribed_date | Yes (index) | Yes (create) | Dynamic rows must re-init Select2 |
| Medical histories | patient, doctor | visit_date | Yes | Yes | File upload via FormData |
| Reports | — | from/to range | Filter AJAX refresh summary | GET form AJAX | Not classic CRUD |
| Profile / password | — | — | — | Yes | |

### Superadmin

| Module | Select2 | Datepicker | List AJAX | Form AJAX | Notes |
|--------|---------|------------|-----------|-----------|-------|
| Customers | status, plan, billing_cycle | subscription_start_date | Yes | Yes | Renew / reset-password AJAX |
| Plans | status | — | Yes | Yes | |
| Auth | — | — | — | — | Exception |

---

## Phased implementation

### Phase 0 — Documentation discovery (this document)

**Done when:** baseline, plugin choices, pagination contract, and module inventory are agreed.

**Status:** Complete. Confirmed by codebase inspection plus discovery reports [UI assets](ac6e3cb3-f6f8-4313-9922-6a7d074468a9) and [CRUD map](b9e27799-7ea1-47ed-bf52-0035e0c5de3a).

**Verify:** review this file with stakeholders; no code required before Phase 1.

---

### Phase 1 — Foundation assets & `SehatUI`

**Status:** Implemented.

**Delivered:**
1. CDN partials `partials/sehat-vendor-styles.blade.php` + `partials/sehat-vendor-scripts.blade.php` included from tenant/superadmin/auth layouts (Bootstrap → jQuery → Select2 → Flatpickr → SweetAlert2 → `sehat-app.js`).
2. `public/assets/js/sehat-app.js` exposes `window.SehatUI` (select2, datepicker, validate/showErrors, ajax, submitForm, bindList/refreshList, confirmDelete, toast/alert); OTP + sidebar preserved; legacy confirm/loading upgraded to SweetAlert where present.
3. Select2 / Flatpickr / SweetAlert / list-overlay styles in `sehat-theme.css` (`?v=5`).
4. `App\Http\Controllers\Concerns\HandlesAjax` with `wantsSehatAjax`, `ajaxSuccess`, `ajaxError`, `indexResponse`.

**Verify:**
- [ ] No console errors on dashboard load
- [ ] Manual smoke: add `js-select2` / `js-datepicker` on a form in Phase 2
- [ ] Theme colors match navy/orange/teal
- [ ] Mobile: Select2 full-width; Flatpickr usable

**Anti-patterns:** don’t remove Bootstrap bundle; don’t load jQuery after Select2.

---

### Phase 2 — Pilot module (Companies)

**Implement end-to-end pattern once:**
1. Extract `resources/views/tenant/companies/_table.blade.php`
2. Index uses `#sehat-list` + AJAX search/pagination/delete
3. Create/edit forms: `data-sehat-ajax` + Select2 status + jQuery + Laravel validation
4. Controller: `indexResponse`, JSON on AJAX store/update/destroy
5. Optional: `StoreCompanyRequest` / `UpdateCompanyRequest`

**Verify:**
- [ ] First load shows page 1
- [ ] Search resets to page 1 without full reload
- [ ] Pagination keeps search query; URL updates
- [ ] Create/update shows toast + returns to list (or refreshes list)
- [ ] Delete confirm (SweetAlert) + list refresh; last-item-on-page goes to previous page
- [ ] Invalid submit shows field errors (frontend + forced backend 422)
- [ ] Double-click submit only sends one request
- [ ] Non-AJAX POST still redirects with flash (curl/Postman without XHR)

---

### Phase 3 — Tenant CRUD rollout (copy pilot pattern)

Order (dependencies first):

1. Contractors (multi Select2)
2. Doctors
3. Medicines
4. Patients
5. Appointments
6. Medical histories (FormData uploads)
7. Prescriptions (dynamic medicine rows + Select2 re-init)
8. Reports (date range + AJAX refresh)
9. Profile / change password

**Per-module checklist:** same as Phase 2 verify list.

**Anti-patterns:** don’t leave one module on full-page POST while others are AJAX; don’t skip backend rules when adding frontend rules.

---

### Phase 4 — Superadmin rollout

1. **Customers show view** (missing blade) + status badge reuse
2. Plans (`_table` + pagination links)
3. Customers list AJAX (q + status) + create/edit Select2/Flatpickr
4. **Renew** and **reset-password** UI (AJAX) on show/index
5. Keep provisioning success messaging; block UI during provision

**Verify:** show page no longer 404s; renew/reset work; customer create still provisions DB; tenant code in success message; list filters AJAX-paginated; plans pagination visible.

---

### Phase 5 — Dependent / dynamic dropdowns

**Implement:**
- Shared JSON endpoints where lists are large (e.g. patients/doctors search Select2 AJAX) — only if page weight needs it; otherwise static Select2 search is enough for current volumes.
- Prescription row “add medicine”: destroy/re-init Select2 on new row.
- Contractor ↔ company filter: changing company Select2 refreshes contractor list or filters index.

**Verify:** modal (if any) Select2 opens inside modal (`dropdownParent`); no duplicate select2 containers.

---

### Phase 6 — Hardening & QA

1. CSRF meta token used on every `SehatUI.ajax`
2. Abort in-flight list requests on new filter
3. 419 handler
4. Accessibility: Select2 labels, required indicators
5. Responsive pass (sidebar + Select2 on small screens)
6. Grep guards:
   - no remaining `window.confirm` for deletes in portal views
   - no bare `<select class="form-select">` without `js-select2` on managed forms (allow rare exceptions documented)
   - no `type="date"` on managed forms without Flatpickr class (reports/appointments/patients/etc.)

**Final verification matrix:**

| Area | Desktop | Mobile |
|------|---------|--------|
| Each index search/filter/page/delete | ☐ | ☐ |
| Each create/update validation FE+BE | ☐ | ☐ |
| Select2 single/multi/clear | ☐ | ☐ |
| Date + date range | ☐ | ☐ |
| SweetAlert success/error/confirm | ☐ | ☐ |
| Login/OTP still works | ☐ | ☐ |
| PDF prescription still downloads | ☐ | ☐ |
| New customer provision + clinic login | ☐ | ☐ |

---

## Testing plan (detailed)

### Automated / semi-automated

1. Feature tests per module (Laravel):  
   - `GET index` 200  
   - `GET index` with `X-Requested-With: XMLHttpRequest` returns fragment containing `sehat-table` / pagination  
   - `POST store` invalid → 422 JSON errors  
   - `POST store` valid AJAX → 200 JSON success  
   - `DELETE` AJAX → 200 + record gone  
2. Browser smoke script (optional): reuse `tools/smoke_login.php` pattern for session + one AJAX list call.

### Manual script (every phase)

1. Login tenant (`tenant_code` + email + password)
2. Open module index → change page → confirm no full reload (Network: XHR)
3. Search → page resets to 1 → clear/reset filters
4. Create with empty required fields → inline errors
5. Create valid → toast → row appears
6. Edit → validation → save
7. Delete → cancel confirm → delete confirm → row gone
8. Repeat critical path on phone width

### Regression must-pass

- Superadmin login / customer provision / clinic login (tenant DB connect)
- Subscription grace banner still renders
- Middleware order for tenant identify remains intact

---

## Suggested execution order for implementers

1. Phase 1 foundation  
2. Phase 2 Companies pilot + tests  
3. Phase 3 remaining tenant modules (one PR/phase slice each if desired)  
4. Phase 4 superadmin  
5. Phase 5 dynamic Select2 polish  
6. Phase 6 QA sign-off  

**Do not start Phase 3 until Phase 2 checklist is fully green** — the pilot defines the copy-paste pattern for every other module.

---

## Out of scope (explicit)

- Redesigning Sehat visual identity / sidebar IA  
- Replacing Bootstrap with another CSS framework  
- Migrating portal assets fully to Vite / enabling Tailwind for portal (scaffold only today)  
- Changing tenancy / provisioning business rules  
- Adding prescription edit/delete routes that do not exist today  
- Building a SPA (Inertia/Vue/React) — this plan is progressive enhancement on Blade
