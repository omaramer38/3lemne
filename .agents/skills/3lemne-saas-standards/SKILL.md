---
name: 3lemne-saas-standards
description: Mandatory security, multi-tenant isolation, zero N+1 query, caching, and SaaS scalability standards for every feature, fix, and review in the 3lemne Laravel SaaS platform. Always apply when creating or modifying controllers, models, migrations, routes, Blade views, or PDF reports.
---

# 3lemne SaaS Engineering Standards (Security, Logic & Scale)

Always enforce every rule below when designing, writing, reviewing, or modifying any code in `3lemne`:

## 1. Security & Multi-Tenant Isolation
- **Authorization & Tenant Ownership:** Always verify resource ownership (`$this->authorize(...)` or explicit `user_id` check) on every controller action and route model binding.
- **Foreign Key / Pivot Scoping:** Never validate with bare `exists:table,id`. Always scope with `Rule::exists(...)->where(...)` to the authenticated teacher/subject (e.g., `group_id` must belong to `$subject->id`, `subject_id` must belong to `Auth::id()`).
- **Per-Teacher Student Isolation:**
  - Never overwrite global `students.full_name` or `students.parents_phone` for shared students across teachers.
  - Always prefer `student_subjects.student_name` and `student_subjects.parents_phone` pivot overrides with fallback to global `students` columns.
  - Allow `phone === parents_phone` (students may register using a parent's phone).
  - Never auto-restore soft-deleted students belonging to another teacher.
- **XSS Prevention:**
  - Never interpolate user-controlled values into `innerHTML` or JS string literals inside HTML attributes (`onclick="fn('${val}')"`).
  - Use `document.createElement` + `textContent`, `escapeHtml()`, and `data-*` attributes (`this.dataset.*`).
- **Input & Upload Safety:**
  - Bound every string (`max:255`, `max:2000`, `max:1000`), numeric field (`min`, `max`), array (`max:50` / `max:500`), and date range (e.g., max 1 year for recurring schedules).
  - Restrict URLs to `url:http,https|max:2048`.
  - Restrict image uploads with `mimes`, `max`, and `dimensions:max_width=4000,max_height=4000`.
  - Apply `throttle` middleware on every create/update/delete/upload/bulk-action route.
- **Orphan File Cleanup:** When deleting a parent model with files (templates, certificates, assignments), batch-delete all associated child files from storage (`Storage::disk(...)->delete($paths)`).

## 2. Database, Queries & Zero N+1
- **No N+1 Queries:** Eager-load only needed columns (`with('subject:id,name')`). Never call relationship queries or helper methods that run DB queries inside loops (`@foreach`, `.map()`, `.filter()`).
- **Avoid Memory Bombs:** Never eager-load unbounded raw logs (`video_views`, `quiz_attempts`, `payments`) into PHP memory. Use SQL aggregates (`COUNT`, `SUM(CASE WHEN ...)`, `AVG`, `GROUP BY`).
- **Pagination & Server-Side Search:** Every list endpoint (`index`) must use `paginate()->withQueryString()` and server-side search (`?q=...`), never unbounded `->get()` with client-side-only filtering.
- **Composite Indexes:** Add composite indexes matching real `WHERE`/`GROUP BY`/`ORDER BY` patterns (using `Schema::hasIndex()` guards so migrations stay safe on MySQL and SQLite).
- **Batch Writes:** Use `upsert()` / bulk `update()` / `Storage::delete($paths)` instead of `updateOrCreate()` or `delete()` inside loops.
- **Safe Cross-DB SQL:** Guard MySQL-only syntax with `DB::getDriverName() === 'sqlite'`. Avoid integer-division bugs by multiplying by `1.0` in SQL percentages.

## 3. Dual-Environment Caching (Hostinger Shared Hosting -> VPS Redis)
- Never use Redis-only cache features (`Cache::tags`) without driver checks.
- Avoid per-user cache explosion on `CACHE_STORE=database`: use **ONE shared cache key** for global/list resources (e.g., `announcements:active_list`, `system_tutorials:active_list`) invalidated via Eloquent `saved`/`deleted` hooks.
- Reuse middleware-cached records (e.g., `user_subscription:{$id}` eager-loaded with `plan`) instead of re-querying.
- Cache expensive aggregate benchmarks (e.g., class averages, live counts) for short TTLs (15s–5m).

## 4. Logic, Localization & Verification
- **Cohesive Logic:** Ensure all related screens/reports share the exact same eligibility rules (e.g., filter quizzes, assignments, and materials by the student's `group_id` and paid playlists) and matching score/tier thresholds.
- **Consistent Date & Timezone:** Use PHP `Carbon::now()` (not raw MySQL `NOW()`) and `subMonthNoOverflow()` for month arithmetic. Compare both `month` and `year` for monthly checks.
- **RTL & Arabic/English i18n:** Always use `translatedFormat()`, `__('...')`, proper RTL/LTR positioning (`right`/`left` + arrow direction), and `Tajawal` TTF + GD PNG charts (not inline SVG `stroke-dasharray`) in DomPDF reports. Always pass Arabic strings embedded in English PDFs through `$shape()`.
- **Verify Every Change:** Write focused Pest feature tests verifying security boundaries, query counts (N+1 prevention), edge cases, and migration `up()`/`down()` before committing and pushing.

## 5. UI/UX, Colors, Inputs & Pre-Built Tailwind Safety
- **No Uncompiled Tailwind Classes:** Never rely on new/arbitrary Tailwind layout classes (`grid-cols-12`, `md:col-span-*`, `sm:w-48`, `h-[52px]`, `ps-*`, `pe-*`) without ensuring they exist in `public/build`. Always add explicit CSS `style` fallbacks for flex ratios (`flex: 1 1 260px; min-width: 220px;`), heights (`height: 44px; min-height: 44px;`), and logical inline padding (`padding-inline-start: 2.6rem; padding-inline-end: 1rem;`).
- **One Clean Search Input Per Filter Bar:** Never render two redundant search inputs side by side. Combine search + autocomplete chips cleanly into a single input.
- **Icon Alignment in RTL/LTR Inputs:** `resources/css/app.css` sets `input[type="text"], select, textarea { padding: 0.75rem 1.25rem !important; }`, which overrides Tailwind `ps-*`/`pl-*` and inline padding **without** `!important`.
  - For search inputs: always position icons with `position: absolute; top: 50%; transform: translateY(-50%); inset-inline-start: 0.875rem; pointer-events: none;`, AND set `padding-top: 0.5rem !important; padding-bottom: 0.5rem !important; padding-inline-start: 2.75rem !important; padding-inline-end: 1rem !important;` on the input.
  - For `<select>` dropdowns: **NEVER** pair a fixed `height: 44px` with `app.css`'s `0.75rem !important` vertical padding (it clips Arabic text vertically!). Always use `min-height: 46px; line-height: 1.5 !important; padding-top: 0.45rem !important; padding-bottom: 0.45rem !important; padding-inline-start: 0.875rem !important; padding-inline-end: 2rem !important;`.
- **Consistent Theme Tokens:** Always use `premium-card`, `app-title`, `app-muted`, `app-soft`, and CSS variables (`--surface-muted`, `--border-primary`, `--text-primary`, `--brand-primary`, `--brand-secondary`, `--danger-soft`) for crisp Light & Dark mode consistency.
- **Safe Actions:** Require confirmation prompts (via `js-confirm-action` + `data-confirm-message`, never inline `onsubmit`) before destructive or live-disruptive actions (e.g., disabling an active quiz, resetting attempts, deleting records).
