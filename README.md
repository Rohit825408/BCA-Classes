# BCA Classes in Ranchi — Static Website

Built with **HTML5, CSS3, vanilla JavaScript, and an optional PHP/MySQL backend**
for enquiries and the admin dashboard. No framework or build step is required.

## File structure

```
index.html
css/style.css
css/admin.css
js/main.js
admin/index.php
api/enquiry.php
api/csrf.php
config/database.example.php
sql/enquiries.sql
sql/admin_users.sql
robots.txt
sitemap.xml
favicon/favicon.svg
assets/images/classroom.svg
```

## Before you go live — REQUIRED edits

### 1. `js/main.js` → `CONFIG` object (top of file)
Fill in real values. Do not leave placeholders.

| Key | What to put |
|---|---|
| `INSTITUTE_NAME` | Your centre's name |
| `EMAIL` | Real enquiry inbox |
| `PHONE` | `+91XXXXXXXXXX` (used for display + click-to-call) |
| `WHATSAPP_NUMBER` | `91XXXXXXXXXX` — country code + number, digits only, **no +** |
| `ADDRESS` | Full address, ending `Ranchi, Jharkhand <PIN>` |
| `LANDMARK` | Nearest landmark |
| `OPENING_HOURS` | e.g. `Mon–Sat, 9:00 AM – 7:00 PM` |
| `GOOGLE_MAPS_URL` | Pre-filled with the link you gave: `https://share.google/l2eDeqHTaP2cYrNRu` |
| `WEBSITE_URL` | Your final domain, with trailing slash |
| `AREAS_SERVED` | Only localities genuinely near the centre |

The JS writes these into the page on load, so most contact details only need to be
changed in this one place.

### 2. `index.html`
- `<link rel="canonical">` and every `https://www.example.com/` → your domain
  (Open Graph URLs, Twitter, JSON-LD `url`/`@id`).
- The three **JSON-LD blocks** in `<head>`: replace `INSTITUTE_NAME`,
  `ADDRESS_LINE_1`, `8340XX`, phone, email, and opening hours.
  - Add `geo` coordinates **only if you verify them**.
  - Add `sameAs` **only** for real official profiles (Google Business, Facebook…).
  - Do **not** add `aggregateRating` / `review` unless the reviews are genuine.
- `<title>` / meta description are already set and non-spammy — keep them natural.

### 3. `robots.txt` and `sitemap.xml`
- Replace `https://www.example.com/` with your domain.
- Uncomment sitemap URLs only after those real pages exist.

### 4. Images
- `assets/images/classroom.svg` is a lightweight placeholder illustration.
  Replace with a **real photo** of your classroom / students (compressed,
  ~1200px wide, WebP or JPG). Keep the descriptive `alt` text.
- Add `assets/images/og-cover.jpg` — a 1200×630 image for social sharing
  (referenced by the Open Graph / Twitter tags).
- Optional: `favicon/apple-touch-icon.png` (180×180).

### 5. Testimonials
`#testimonials` shows a placeholder line. Add real student quotes by copying the
commented `<blockquote class="testimonial">` template in `index.html`. Never invent
names, photos, or reviews.

## How the enquiry form works

The homepage counselling form collects a name, email and phone number, then
pre-fills those details in the full enquiry form. Students complete their college
and course details there before anything is sent.

The full form validates all fields, including an Indian mobile number (`[6-9]` +
9 digits; tolerates `0` / `+91` prefixes), then submits through the PHP endpoint
when available. If PHP is unavailable, the configured optional form service is
tried; otherwise the visitor's email app opens with the enquiry and a WhatsApp
follow-up link is offered.

To use the external service fallback, set `CONFIG.USE_FORM_SERVICE = true` and configure
`CONFIG.FORM_SERVICE` for [FormSubmit](https://formsubmit.co) (no secrets needed) or
EmailJS (public key only — **never** put a private key in client JS).

## Admin dashboard setup

The **Dashboard** button in the site navigation opens `/admin/index.php`. The
dashboard provides a protected view of student enquiries, summary counts,
search/filter, direct contact links and CSV export.

The dashboard also manages the homepage banner slider. Upload JPG, PNG or WebP
images up to 8 MB from **Homepage banners**. Slides rotate automatically, and
can also be changed with the arrows or slide dots. Uploaded images and their
descriptions are stored in `assets/images/banners/`; the directory must be
writable by PHP. The homepage reads this list from `api/banners.php`, so serve
the site through PHP (such as XAMPP) for uploaded banners to appear. Until the
first banner is uploaded, the slider uses the included sample image.

**Blog management** supports creating, editing, publishing, saving drafts and
deleting posts, plus URL slugs, categories, author details, SEO fields, content
metrics, search previews, and featured thumbnail uploads. Published posts appear
on `blog.php`; drafts stay hidden. Post data is stored in `storage/blog-posts.json`
and featured images in `assets/images/blog/`; both directories must be writable
by PHP. Direct HTTP access to the storage directory is blocked by its `.htaccess`
file.

The dashboard requires PHP and the configured MySQL database containing the
`bca_enquiries` table from `sql/enquiries.sql`. Configure the database with
`BCA_DB_HOST`, `BCA_DB_NAME`, `BCA_DB_USER` and `BCA_DB_PASS`, or copy
`config/database.example.php` to `config/database.local.php` and add the local
database details. Run `sql/enquiries.sql` and `sql/admin_users.sql` against
that database.

Dashboard login reads accounts from the `adminUser` table using its `name`,
`email`, `password`, `role` and `status` columns. The
`sql/admin_users.sql` script creates this table if it does not exist. Add an
admin account in phpMyAdmin with a unique name and email, a PHP password hash,
`role` set to `admin`, and `status` set to `active`. Sign in with the account
name or email.

After generating the password hash below, insert the account in phpMyAdmin's
SQL tab (replace the sample name, email and hash):

```sql
INSERT INTO `adminUser` (`name`, `email`, `password`, `role`, `status`)
VALUES ('Admin Name', 'admin@example.com', 'PASTE_PASSWORD_HASH_HERE', 'admin', 'active');
```

The `password` column must contain a PHP `password_hash()` value, never a
plaintext password. Verify the hash format with PHP, for example:

```
php -r "echo password_hash('your-strong-password', PASSWORD_DEFAULT), PHP_EOL;"
```

Store the generated hash in the admin account's `password` column, then sign in
at `/admin/index.php`. The dashboard uses a secure session, CSRF
protection, escaped output, prepared database queries and a five-attempt-per-
session sign-in limit. Never store plaintext passwords or commit local database
credentials.

The `config` directory is blocked from direct web access, and
`config/*local.php` is excluded from version control.

PHP warnings, notices, and fatal errors are logged to
`storage/php-error.log`. This file is inside the protected `storage` directory
and should not be downloadable over HTTP. Make sure the PHP process has write
permission for `storage`; the log file is created automatically when the first
PHP error occurs. Check this file in your hosting file manager or through SSH
after reproducing a problem. Errors remain hidden from visitors.

## Local preview

To test the Blog and Dashboard, run a PHP server from the project root in
PowerShell:

```
C:\xampp\php\php.exe -S 127.0.0.1:8000 -t .
```

Then open `http://127.0.0.1:8000`. Do not open `index.html` directly with
`file://` or use the Python server for PHP pages; PHP will not execute in those
modes, and the browser may display or download the PHP source. The Dashboard
also requires the configured MySQL database described above.

For a static-only homepage preview, you can still use Python:

```
python -m http.server 8000
```

Then open `http://localhost:8000`.

## SEO notes

- Exactly one `<h1>`: "BCA Classes in Ranchi". Logical H2/H3 hierarchy throughout.
- Primary keyword appears in title, H1, intro paragraph and an H2 — naturally, not stuffed.
- `EducationalOrganization` + `LocalBusiness` + `FAQPage` JSON-LD. The FAQ schema
  mirrors the visible FAQ accordion exactly.
- Semantic HTML, lazy/priority image hints, minimal JS (one deferred file, no libs),
  accessible accordions and mobile menu, visible focus states, skip link.
- Single page today; section anchors double as internal links, and the footer lists
  planned expansion pages (`/c-programming-for-bca/` etc.) for when you build them.

## Not included on purpose

No fake stats, counters, awards, placement percentages, university affiliations,
ratings, or testimonials. Add only what you can verify.
