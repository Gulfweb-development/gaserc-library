# GASERC correspondence library: legacy migration report

Status as of 2026-12-22, branch `feature/correspondence-library` (not pushed).

The legacy GASERC system (SQL Server, converted to MySQL) is rebuilt as a Laravel 13 / Filament 5 correspondence library:

- an admin panel to manage letters, attachments and lookups;
- a public and staff site (Livewire + Volt) in Arabic and English.

This report lists the decisions taken and everything that still needs a person.

## 1. What was built

| Phase | Result |
|---|---|
| 1. Data model | New Laravel-convention tables for letters, lookups, unit links and attachments. `php artisan legacy:import` fills them from the legacy tables and is safe to re-run. |
| 2. Files | 10,891 of 10,940 attachments copied into private media storage (8.4 GB). 49 flagged `missing`. `php artisan legacy:import-files <Uploads folder>` is resumable. |
| 3. Admin panel | Correspondence screens with search, filters, reply thread and attachments manager. CRUD for the 8 lookup tables. Permission-checked file downloads under the original name. |
| 4. Access control | Per-account limits by unit and general category. `php artisan legacy:import-users` creates admins from legacy users. Password reset is enabled in the panel. |
| 5. Full-text search in files | **Deferred** (see section 4). Search covers letter details only. |
| 6. Public and staff site | Public list and letter pages. Login and registration. Staff see full records and files. |

Tests: 105 passing (`php artisan test`).

## 2. Decisions

### Scope

| Decision | Detail |
|---|---|
| "Library" means the correspondence archive | Incoming and outgoing letters with their attachments. The legacy `Archive` tables (1 test row) are not used. |
| HR tables deferred | Employees, family, vacations and the rest stay as imported legacy tables. Their models are in `App\Models\Legacy`, ready for a later phase. |
| Empty legacy tables kept | `Alerts`, `AlertType`, `Grade`, `Qualification`, `PenaltyType`, `UserClaims`, `UserLogins`, `__MigrationHistory` |

### Data model

| Decision | Detail |
|---|---|
| Laravel naming | New tables with `id`, snake_case and timestamps. Legacy tables stay untouched as the import source. The legacy `programs` and `units` were renamed to `legacy_programs` and `legacy_units` because the new tables needed those names. |
| `legacy_id` on every new table | Lets the import be re-run without creating duplicates. |
| Unit comma list → `correspondence_unit` | For example `'-1,5,8'` becomes links to units 5 and 8. The single `Unit_ID` column is merged in. |
| `Has_*` flags dropped; `-1` → empty | These flags only repeated whether the ID was set. |
| `Tournament` renamed `school_years` | Values are school years such as "2023-2024". |
| Lookups copied as they are | Duplicates such as "المكتبة" (General_Category 22 and 29) and non-country rows in Countries (banks, internal mail) are kept, as agreed. |
| Reply threads | `Parent_Code` becomes `parent_id`. The original text is kept in `parent_code` when it matches no letter. |

### Files

| Decision | Detail |
|---|---|
| Spatie Media Library, private disk | Files live under `storage/app/private`. They are only served through `/files/attachments/{id}` (admins) or `/library/files/{id}` (staff), after a permission check. |
| Shared filenames → one file | The legacy system stored every file flat by name, so letters sharing a name had their files overwritten. Each such letter now gets a copy of the one surviving file (2,182 attachments share 767 names). |
| Missing and damaged files flagged | `file_status` is `ok`, `missing` or `damaged`. The admin list has a "Missing files" filter. |
| Files kept inside the database | 11 legacy attachments stored in the database were written out and attached. |
| Max upload size raised to 150 MB | The largest legacy file is about 123 MB. |

### Access

| Decision | Detail |
|---|---|
| Limits by unit **and** general category | A limited account sees only letters matching all its limits. An empty limit means no limit. This applies to lists, search, record pages, the reply-to picker, the thread view and downloads. |
| Limits enforced in `Gate::before` | Not in the policies: `shield:generate`, which runs on every deploy, rewrites the policies and would wipe the check. |
| Only super admins set admin limits and roles | And never their own. Changes are written to the activity log. |
| Legacy users → admins | Legacy password hashes are not reused. Each new admin gets a random password and must use "Forgot password". |
| Legacy pages → roles | `administrator`: legacy Administrator role or "Setting" page; full rights on letters and lookups. `employee`: "Correspondence" page; view, create and edit letters, view lookups. `viewer`: read only. A role's permissions are set only when the command first creates it, so edits made in the panel survive re-runs. |
| `@demo.com` legacy accounts skipped | `admin@demo.com` and `demo@demo.com`. demo.com is a real third-party domain, so a reset email there could hand a stranger the account. The only legacy "Administrator" was `admin@demo.com`. |

### Public and staff site

| Decision | Detail |
|---|---|
| Public fields | Number, subject, date, direction, general category, school year, units (made public 2026-12-24 so everyone can filter the list by unit). Public search covers number, subject and barcode only, so hidden fields can't be probed. |
| Staff fields | Also sender/recipient, country, program, financial and administrative category, units, thread and files. |
| Accounts | Anyone can register, but new accounts have no role and see public details only. An admin grants the `staff` role (view details + download files), and optional unit/category limits, on the admin **Users** page. |
| Login and registration | Rate-limited: 5 failed logins per email and IP; 5 registrations per IP per hour. |
| Front-end stack | Livewire 4 + Volt, Tailwind, Arabic and English with RTL. Translations are in `resources/lang/ar.json`. |

### Front-end redesign (added 2026-12-24)

| Decision | Detail |
|---|---|
| Design | Built from the "GASERC correspondence library" prototype, sample A (Institutional: navy, gold and sand, Cairo font). Samples B and C and the prototype control bar were dropped. |
| Logos | Header, footer and login panel use the 50-year emblem from dev.gaserc.org; letter sheets use the round seal. Resized copies are in `public/images/brand/`. |
| CSS | Design tokens and component rules in `resources/css/library/` (tokens, base, layout, components, pages, responsive), imported by `app.css` after Tailwind. |
| Pages | Listing (search, direction, searchable category, school year, date range, sort, grid/list, bottom-sheet filters on phones), letter page (details, attachments, PDF/image viewer for staff with download permission, thread, related letters, newer/older), login, register (organisation + terms), dashboard (overview, saved letters, search history, profile). |
| Dashboard data | `correspondence_user` (saved_at / viewed_at per user and letter), `search_histories` (terms over 2 characters, shorter prefixes dropped), `users.organization`. |
| Security headers | CSP now allows Google Fonts (Cairo). File downloads skip the CSP so the browser's PDF viewer works inside the letter page. |

### Forms, translations and exports (added 2026-12-23)

| Decision | Detail |
|---|---|
| Tabbed forms | **Letters**: Letter / Classification / Thread. **Admins**: Account / Access (Access is shown to super admins only, never on their own account). **Users**: Account / Library access. **Lookups**: no tabs; Name (ar) | Name (en) and Description (ar) | Description (en) side by side. |
| Letters and attachments in two languages | Letter subject and sender/recipient, and attachment file names, get optional English versions (`subject_en`, `side_en`, `name_en`) entered side by side with the Arabic. The public site shows the English version when the UI is English, otherwise Arabic. Public search covers both subjects. |
| Lookup names and descriptions in two languages | `name` / `notes` stay the Arabic values (all legacy data); new optional `name_en` / `notes_en`. Tables, selects, filters, the view page and the public site show the English name when the UI is English and fall back to Arabic. Letter subjects stay single-language. |
| Table filters | Lookups: "In use" and "English name" (plus school year on Programs). Admins and Users: role. Letters already had filters. |
| Excel / PDF export | Every admin table has an **Export** button. It exports exactly what the table shows: visible columns plus current filters, search and sort. Limited admins only export letters inside their limits. Excel has no limit (all 6,160 letters take about 4 s). PDF uses mPDF for Arabic shaping and right-to-left layout, and is capped at 2,000 rows because mPDF lays out about 110 rows per second. |

## 3. Needs manual handling

### Data clean-up

- [ ] **49 missing attachments on 34 letters.** No file exists in the legacy Uploads folder. Find them in the admin with the **Missing files** filter, then upload the right file or delete the attachment. Letters affected (number, missing file):
  - 1 الى 52 (52.pdf, 42.pdf)
  - 1-2021-42 (42.pdf)
  - 1-2021-504 (504.pdf)
  - 1-2022-1288, 1-2022-1289, 1-2022-1290, 1-2022-1291 (22جدول الأعمال.pdf, تعريف بموضوع الندوة وأهدافها (1).pdf)
  - 1-2022-1536, 1-2023-158, 1-2023-18, 1-2023-30, 1-2024-1343, 2-2022-428, 2-2023-33, 2-2023-556, عدة جهات (Scan.pdf)
  - 1-2024-1090 (Scan.pdf ×3, Scan2.pdf ×3)
  - 1-2024-1113 (Scan.pdf, Scan2.pdf)
  - 1-2022-996 (996.pdf)
  - 1-2023-1159, 1-2023-768, 1-2023-932, 1-2024-1510, 2-2023-424, 2-2023-451 ×2, 2-2023-469, 2-2023-520, 2-2024-935 (files named after the letter number)
  - 1-2024-1510 (05_المملكة العربية السعودية.pdf)
  - 2-2023-469 (2-2023-424 (1).pdf)
  - 2-2021-149 (149.pdf)
  - 2-2021-52 (52.pdf)
  - 459 (قطر.rar)
  - 552 (552.pdf)
  - 916 (linux-bible-9th-ed-2015-.pdf)
  - قرار رقم من 1-63 (52.pdf, 42.pdf)
- [ ] **30 files in the legacy Uploads folder that no attachment uses.** Attach the right ones through the admin, as agreed. Some look unrelated: a hepatology book, `test.rar`, `2020.rar`.
  - 174-Article Text-1125-1-10-20121226.pdf, 2020.rar, 2022_Book_ClinicalCasesInHepatology.pdf, 226718017_10215508657229440_5160162451196861456_n.jpg
  - 241-1.pdf, 241-2.pdf, 604-2.pdf, 607-2.pdf, 669-2.pdf, 682-2.pdf, 731-2.pdf, 762-2.pdf, 764-2.pdf, 7750-2.pdf, 7751-2.pdf
  - Scan1.png, Scan111.pdf, test.rar
  - اجتماع مسؤولي مراكز وإدارات البحوث التربوية للدول الاعضاء - تعريف بموضوع الاجتماع.pdf, القالب .docx, المركز العربى.xlsx, عقد_الكتاب_الصوتي_المسموع.pdf, مواسم السنة..jpg
  - **7 files with garbled names.** These are Arabic names saved in the wrong encoding, for example `ªßƒá Ø®½ƒÚ …_26-5-2021.pdf`. Open each one to identify it.
- [ ] **Letters that shared a filename.** 2,182 attachments share 767 names, for example `Scan.pdf` (13 letters) and `ورقة التعريف بالمؤتمر.pdf` (16). In the legacy system only the last upload survived, so most of these letters now show another letter's file. Review the letters you care about most and upload the correct file. The list comes from: `select name, count(*) from correspondence_attachments group by name having count(*) > 1`.
- [ ] **2 letters pointed at deleted programs.** Letter `379` (legacy program 45) and `1-2021-24` (legacy program 33). The program was left empty; set the right one if known.
- [ ] **1 reply reference matches no letter.** Letter `1-2026-1783` has `parent_code` "وزارة الخارجية ", which is a ministry name, not a letter number.
- [ ] **Add English names to lookups.** Admin → Correspondence Settings → each lookup → English tab. Use the "English name" filter to find the ones still missing.
- [ ] **Duplicate or odd lookup values** (kept as agreed). Merge them in the admin if wanted: two "المكتبة" general categories; non-country entries in Countries/parties; `DocumentType` values "pdf" and "jpg" (that table is unused).

### Accounts and access

- [ ] **Configure mail.** `.env` has `MAIL_MAILER=log`, so password-reset emails are only written to the log. Set real SMTP settings first.
- [ ] **Imported admins must reset their passwords:** `aeomzh@gmail.com`, `ahmedmeto2008@gmail.com`, `info@outboxkw.com` (all `employee`). Each uses "Forgot password" on `/admin/login`, or a super admin sends the reset. Confirm `info@outboxkw.com` (likely the legacy vendor) should still have access.
- [ ] **Decide on the skipped demo accounts** (`admin@demo.com`, `demo@demo.com`). If a real person used them, create a proper admin with their real email.
- [ ] **Review the roles** `administrator`, `employee` and `viewer` under Admin → Roles, and set unit/category limits on admins who should see only part of the archive.
- [ ] **Review what the public can see.** Every letter's number, subject, date and category is public, including letters in categories such as banks, contracts and job applications. If some categories should not be public at all, say so and the public list can exclude them.
- [ ] **Grant staff access** to registered users: Admin → Users → Library access → role `staff`, plus optional limits.

### Settings and deployment

- [ ] **Set the site name** in Admin → Settings → General. It is currently "Laravel", which shows in the browser tab.
- [ ] **Deploy steps.**
  - Run `php artisan migrate`.
  - Run `php artisan legacy:import`, `php artisan legacy:import-files <path to Uploads>` and `php artisan legacy:import-users`.
  - Run `npm ci && npm run build` (the front end needs built assets).
  - Leave room for about 8.4 GB of files in `storage/app/private`.
- [ ] **Add Arabic validation messages** (`resources/lang/ar/validation.php`). Form errors on the Arabic site show in English until then.
- [ ] **Terms of use / privacy page.** Registration asks users to accept them, but there is no page to link to yet.
- [ ] **Allow 150 MB uploads on the production server.** The app accepts attachments up to 150 MB. The web server must allow it too: nginx `client_max_body_size`, and PHP `upload_max_filesize` and `post_max_size`, at least 150M. (Local Herd allows 512M.)
- [ ] **Back up `storage/app/private`.** The files are no longer in the legacy folder structure, and the database only stores references to them.

## 4. Deferred and known limits

- **Full-text search inside files (OCR).** About 96% of the PDFs are scans with no text (77 of an 80-file sample), so search inside files needs Arabic OCR, for example Tesseract with the Arabic pack, plus a search engine such as Meilisearch. Until then, search covers letter details only.
- **HR module.** The legacy tables and models are kept for a later phase.
- **Keeping in sync with the still-running legacy system.**
  - `legacy:import` updates imported rows from legacy and adds new ones, but overwrites admin edits to imported rows and never deletes.
  - `legacy:import-files` attaches new files.
  - Plan a final cut-over: stop the legacy system, run the three imports a last time, then stop importing.
- **Small information leaks for limited admins.**
  - Lookup tables show letter counts across all letters.
  - A thread shows the number (not the subject) of a parent letter outside the admin's limits.
- **Opening `/ar` or `/en` by typing the URL** can land on the wrong page. That route goes "back" using the session, and typed URLs send no referrer. The header links work. This behaviour predates this work.

## 5. Commands

| Command | Purpose |
|---|---|
| `php artisan legacy:import` | Copy letters, lookups, unit links and attachment records from the legacy tables (re-runnable). |
| `php artisan legacy:import-files "D:\Projects\gaserc_mssql\Uploads"` | Attach legacy files to imported attachments; flag missing ones (resumable). |
| `php artisan legacy:import-users` | Create admins and roles for legacy users (re-runnable; never overwrites). |
