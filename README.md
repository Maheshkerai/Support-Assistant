![WRTeam AI Support Assistant](https://raw.githubusercontent.com/Maheshkerai/support-assistant/master/WRTeam-AI-Support-Assistant-Banner.jpg)

# mahesh-kerai/support-assistant

[![Latest Stable Version](https://poser.pugx.org/mahesh-kerai/support-assistant/v)](https://packagist.org/packages/mahesh-kerai/support-assistant) [![Total Downloads](https://poser.pugx.org/mahesh-kerai/support-assistant/downloads)](https://packagist.org/packages/mahesh-kerai/support-assistant) [![License](https://poser.pugx.org/mahesh-kerai/support-assistant/license)](https://packagist.org/packages/mahesh-kerai/support-assistant) [![PHP Version Require](https://poser.pugx.org/mahesh-kerai/support-assistant/require/php)](https://packagist.org/packages/mahesh-kerai/support-assistant)

Reusable, documentation-grounded AI customer support package for Laravel applications.

## Features
- **Sitemap-based documentation indexing:** Syncs product documentation from XML sitemaps and stores clean `<article>` / `<main>` page content per product slug.
- **Ranked documentation retrieval:** Filters stopwords and scores matches across titles, URL paths, and page content using database-agnostic queries (MySQL, MariaDB, PostgreSQL, SQLite).
- **Answer reuse:** Questions that reliably match an already answered one are served from the database, with documentation search as the fallback.
- **Like / Dislike feedback:** Visitors rate widget answers; ratings re-rank and retire stored answers.
- **Gemini-powered grounded answers:** Answers strictly from indexed documentation with automatic fallback model support (`fallback_models`), Gemini 3+ `thinkingConfig` handling, and token usage tracking.
- **Modern Admin UI (`/ai-support`):**
  - Manage **Products & Documentation** and **AI Support Settings** in one place.
  - Dynamically fetch available Gemini models via API (`Refresh models`).
  - Save the Gemini API key encrypted at rest using Laravel's `Crypt` (never displayed back in the input field).
  - Configure toggles (`Enable AI support`, `Show chat widget`, `Enable API`), view the live API endpoint + cURL modal, and customize widget appearance, fallback message, rate limit, and max output tokens.
- **Smart Blade chat widget (`<x-ai-support::widget />`):**
  - Expand/collapse size toggle in the chat header.
  - XSS-safe Markdown renderer (built with DOM nodes and `textContent`, zero `innerHTML`) supporting ```` ```bash ```` / code blocks with one-click **Copy** buttons.
  - Automatic light & dark theme support following system `prefers-color-scheme` as well as `data-theme="dark"` / `data-theme="light"`.
  - Dynamic collision-avoidance positioning that automatically adjusts around existing floating buttons or sticky bars on the page.

## Requirements
- PHP `8.2+`
- Laravel `10`, `11`, `12`, or `13`
- PHP `dom`, `libxml`, and `simplexml` extensions
- Google Gemini API key

---

## Installation

```bash
composer require mahesh-kerai/support-assistant
```
---

## Configuration

### 1. Publish Config & Views (Optional)
Package defaults load automatically. Publish the config when you need to customize middleware, paths, or retrieval settings:

```bash
php artisan vendor:publish --tag=ai-support-config
```

Optionally publish the Blade views if you want to customize templates directly:
```bash
php artisan vendor:publish --tag=ai-support-views
```

### 2. Environment Variables
Add these variables to your `.env` file (the Gemini API key can also be saved later from the Admin Settings UI):

```dotenv
AI_SUPPORT_ENABLED=true
AI_SUPPORT_API_ENABLED=true
AI_SUPPORT_DB_CONNECTION=mysql
AI_SUPPORT_PRODUCT_ID=eschool-saas
AI_SUPPORT_ADMIN_PATH=ai-support
AI_SUPPORT_API_PREFIX=api/ai-support
AI_SUPPORT_PROVIDER=gemini
AI_SUPPORT_MODEL=gemini-3.5-flash-lite
AI_SUPPORT_FALLBACK_MODELS=gemini-3.6-flash,gemini-3.5-flash
AI_SUPPORT_API_KEY=YOUR_GEMINI_API_KEY
```

| Variable | Default | Description |
| --- | --- | --- |
| `AI_SUPPORT_ENABLED` | `true` | Global fallback enable flag (overridden by Admin Settings UI). |
| `AI_SUPPORT_API_ENABLED` | `true` | Default flag for external API access (`Enable API` setting). |
| `AI_SUPPORT_DB_CONNECTION` | `mysql` | Database connection name used by all `ai_support_*` tables and migrations (keeps package tables on the central MySQL database in multi-database/tenant setups). |
| `AI_SUPPORT_PRODUCT_ID` | `your-product` | Default product slug fallback. |
| `AI_SUPPORT_ADMIN_PATH` | `ai-support` | URL prefix for the Admin Panel routes. |
| `AI_SUPPORT_API_PREFIX` | `api/ai-support` | URL prefix for the chat API endpoint. |
| `AI_SUPPORT_PROVIDER` | `gemini` | Active AI provider (`gemini`). |
| `AI_SUPPORT_MODEL` | `gemini-3.5-flash-lite` | Primary Gemini model fallback if not set in Admin Settings. |
| `AI_SUPPORT_FALLBACK_MODELS` | `gemini-3.6-flash,gemini-3.5-flash` | Comma-separated fallback models used automatically on `404`/`429`/`502`/`503`/`504` or timeouts. |
| `AI_SUPPORT_API_KEY` | `null` | Fallback Gemini API key if not saved via the Admin Settings UI. |

### 3. Run Database Migrations
Creates `ai_support_products`, `ai_support_documents`, `ai_support_conversations`, `ai_support_messages`, `ai_support_settings`, `ai_support_answers`, `ai_support_answer_terms`, and `ai_support_feedback`. Run it again after upgrading:

```bash
php artisan migrate
```

### 4. Configure Admin Authorization Middleware
By default, admin routes use `['web', 'auth']`.
**Important:** Update `admin_middleware` in your published `config/ai-support.php` to enforce administrator access (for example, `['web', 'auth', 'role:Super Admin']`):

```php
'admin_middleware' => ['web', 'auth', 'role:Super Admin'],
```

---

## Admin Panel & Settings

Visit `/ai-support` (or `/ai-support/settings` directly):

### Settings Tab (`/ai-support` or `/ai-support/settings`)
1. **General settings**
   - **Enable AI support:** Master toggle. Turning this off automatically disables the chat widget and API across websites and external/mobile apps.
   - **Show chat widget:** Shows or hides the floating launcher on frontend layouts (requires `Enable AI support`).
   - **Enable API:** Enables external `POST /api/ai-support/chat` requests (for Next.js or mobile apps), displays the endpoint URL, and provides a **View API example** modal with a copyable cURL command.
2. **AI provider**
   - **Provider:** `Google Gemini`.
   - **API key:** Enter your Gemini API key and click **Save settings**. The key is encrypted via Laravel `Crypt` before storage and the input remains empty on reload with `"Already configured. Leave it empty to keep the existing API key unchanged."` shown below it.
   - **Model:** Automatically fetches available `generateContent` Gemini models from Google's API when a key is configured. Click **Refresh models** anytime after entering or updating an API key.
3. **Widget appearance**
   - **Widget title**, **Show button text label** (switch between `Icon & label` and `Icon only`), **Welcome message**, **Widget position** (`Bottom right` / `Bottom left`), and **Widget color** (synced color picker + hex input).
4. **AI behavior**
   - **Fallback message:** Reply returned when no matching documentation is found.
   - **Maximum messages per minute:** Dynamic per-user/IP rate limit enforced on `POST /api/ai-support/chat`.
   - **Maximum response length:** Maximum `maxOutputTokens` sent to Gemini (`100`–`8192`).

### Products & Documentation Tab (`/ai-support?tab=products`)
Register each product with a unique slug, documentation base URL, and XML sitemap URL. Example:
- **Name:** `eSchool SaaS`
- **Slug:** `eschool-saas`
- **Documentation base URL:** `https://wrteam-in.github.io/eSchool-SaaS-Doc`
- **Sitemap URL:** `https://wrteam-in.github.io/eSchool-SaaS-Doc/sitemap.xml`

---

## Syncing Documentation

### From the Admin Panel (Recommended)
Open **`/ai-support?tab=products`** and click **Sync all** in **Documentation sync command** to sync all products, or click the **Sync** button on any individual product row in the documentation table to execute `php artisan ai-support:sync` directly without SSH or terminal access (you can also **Delete** any product row directly from the table). The sync command card shows live status (`Not synced` / `Pending` -> `In Progress` -> `Completed / Synced` or `Failed`), a live progress bar, and updates product document counts automatically.

### Via Artisan CLI / Scheduler
You can also run or schedule documentation syncing via Artisan:

```bash
# Sync all products
php artisan ai-support:sync

# Sync a specific product by slug
php artisan ai-support:sync eschool-saas
```

To keep documentation updated automatically, schedule the command in `routes/console.php` (Laravel 11+) or `app/Console/Kernel.php`:

```php
Schedule::command('ai-support:sync')->daily();
```

The importer accepts URLs matching the product's configured `docs_base_url` host/path, extracts `<article>` or `<main>` text, hashes URLs via `url_hash` (`sha256`), and removes stale pages no longer present in a successfully fetched sitemap.

---

## Answer Reuse & Feedback

### One shared conversation
Every question and response of a product is stored in a single conversation. It is never read back as chat history, because it mixes the questions of everyone who uses the widget. Closing the widget empties the chat on screen; stored records are not deleted. Chats are not tied to users, so the "Max messages per conversation" setting is not applied (rate limits still are).

### How a question is answered
1. The question is compared with stored answers for the same product and tenant. This is local and costs nothing.
2. If the wording differs too much for that but a stored question is closely related, Gemini is asked whether the two mean the same. Only the questions are sent. A confirmed pair is cached.
3. A reliable, still current, not disliked match is returned directly: no documentation search and no new answer.
4. Otherwise documentation is searched, an answer is generated, and it is stored for reuse.

Local matching is deliberately strict. It handles word order, plurals, small typos, and equivalent verbs (`setup` / `configure` / `create`), and refuses matches that differ in action (`create` vs `delete`), question type (`how` vs `what` vs `why`), role (`student` vs `teacher`), negation, or numbers. The Gemini check covers cases such as `install` vs `setup` or an extra word. Questions with no subject words in common are not compared; add domain vocabulary with `answer_reuse.synonyms`, or set `AI_SUPPORT_ANSWER_AI_MATCHING=false` to stay local only.

A reused answer is the stored response itself, so repeats add no copy of it. A new wording of a question is recorded once.

### Follow-up questions
Earlier turns are used only when a question cannot be understood without them ("and for teachers?", "how do I delete it?"). Then just the previous question and a shortened previous answer are sent. Other questions are sent without history.

### What is never stored for reuse
- Answers to follow-up questions.
- Fallback replies, replies cut off by **Maximum response length**, and replies that open by saying the documentation does not confirm the answer (or short ones saying so anywhere).
- Questions containing an email address, phone number or long identifier, password, or key, and very long questions. This is a pattern filter, not full personal data detection.

When a generated answer is not stored, the reason is written to the application log (`AI Support answer was not stored for reuse`).

### When stored answers expire
An answer is no longer served once a source page changes or is removed, a new page is added to the product, the product's documentation version changes, or it is older than `max_age_days`.

### Feedback
Each widget answer has **Like** and **Dislike** buttons; pressing the active one again removes the rating. A response has one rating: changing it updates the same record, and the latest action wins, whoever made it. A disliked answer is not served again (a new one is generated). A liked answer ranks higher among answers that already passed the similarity threshold.

### Multi-tenant isolation
Answers are shared only within one tenant. By default the tenant is the current default database name plus the signed-in user's `school_id`, resolved while the widget renders and sent back as a signed claim. If your tenants are identified differently (for example by domain in a shared database, for anonymous visitors), provide a resolver:

```php
use Illuminate\Http\Request;
use MaheshKerai\SupportAssistant\Contracts\ResolvesTenant;

class SchoolTenant implements ResolvesTenant
{
    public function resolve(Request $request): ?string
    {
        return $request->getHost(); // null disables reuse for the request
    }
}

// config/ai-support.php
'answer_reuse' => ['tenant_resolver' => SchoolTenant::class, /* keep the other answer_reuse keys */],
```

If you publish the config, keep the whole `answer_reuse` block. If you previously published the views, republish them so the widget sends the tenant claim; without it, reuse stays off.

The external `POST /chat` API does not reuse answers unless `AI_SUPPORT_ANSWER_REUSE_API=true`. Multi-tenant apps need a resolver that identifies the tenant on API requests before enabling it.

| Variable | Default | Description |
| --- | --- | --- |
| `AI_SUPPORT_ANSWER_REUSE` | `true` | Serve and store reusable answers. |
| `AI_SUPPORT_ANSWER_SIMILARITY` | `0.92` | Minimum match score (`0.5`-`1.0`). |
| `AI_SUPPORT_ANSWER_MAX_AGE_DAYS` | `30` | Maximum age of a stored answer (`0` = unlimited). |
| `AI_SUPPORT_ANSWER_AI_MATCHING` | `true` | Let Gemini decide close calls between differently worded questions. |
| `AI_SUPPORT_ANSWER_REUSE_API` | `false` | Also reuse answers for external API callers. |
| `AI_SUPPORT_FEEDBACK` | `true` | Show Like / Dislike buttons in the widget. |

### Index existing conversations (single-tenant only)
Per-session conversations stored before this feature carry no tenant information. On a single-tenant install you can make their opening answers reusable; answers whose documentation has changed since are skipped:

```bash
php artisan ai-support:index-answers
```

---

## Embedding & Customizing the Widget

Add the Blade component once before `</body>` in your main layout:

```blade
<x-ai-support::widget product="eschool-saas" />
```

Use a different `product` slug in each product's layout, or register multiple products in a central admin host.

### Theme Support (System, Light, and Dark)
The widget and admin UI automatically adapt to:
- **System theme:** Follows `prefers-color-scheme: dark` / `light` when no `data-theme` attribute is set.
- **Explicit theme attribute:** Honors `data-theme="dark"` or `data-theme="light"` on `<html>`, any ancestor element, or directly on the component:
  ```blade
  <x-ai-support::widget product="eschool-saas" data-theme="dark" />
  ```

### Dynamic Positioning
Starting from the configured corner (`Bottom right` or `Bottom left`), the widget automatically detects visible fixed/sticky buttons or bars (such as a `Buy Now` button, cookie banner, or another chat launcher) and shifts above, beside, or to the opposite corner to avoid overlapping. It also caps the open panel height beneath fixed top navbars.

To disable automatic relocation on a specific page and keep the configured corner strictly fixed:
```blade
<x-ai-support::widget product="eschool-saas" data-auto-position="0" />
```

---

## Chat API

`POST /api/ai-support/chat`

Request JSON:
```json
{
  "product": "eschool-saas",
  "message": "How to setup queue on server?"
}
```

Response JSON:
```json
{
  "conversation_id": "9f238ec6-02ca-40d1-afa5-7742ccb7e225",
  "message_id": 1284,
  "message_token": "6f1c…",
  "reused": false,
  "answer": "...",
  "sources": [
    {
      "title": "🔄 Laravel Queue Implementation",
      "url": "https://wrteam-in.github.io/eSchool-SaaS-Doc/installation/admin-panel-installation/queue-setup/"
    }
  ]
}
```

`conversation_id` is always the product's shared conversation; a `conversation_id` sent in a request is ignored. To ask a follow-up, send the `message_id` and `message_token` of the response it refers to:

```json
{
  "product": "eschool-saas",
  "message": "How do I restart it?",
  "previous_message_id": 1284,
  "previous_message_token": "6f1c…"
}
```

---

<!-- ## Production Checklist
Before exposing the widget publicly:
1. Replace `admin_middleware` with your application's real administrator authorization middleware/gate.
2. Add CAPTCHA or bot protection on public chat endpoints if exposed to unauthenticated traffic.
3. Add a privacy policy, conversation retention policy, and user consent where required.
4. For large or synonym-heavy knowledge bases, consider adding vector/hybrid retrieval alongside the built-in SQL + PHP ranked keyword search.
5. Queue long-running `ai-support:sync` runs if indexing very large sitemaps.
6. For multi-tenant apps that switch the default DB connection per tenant at runtime, ensure the admin routes and package models target your central database connection or are restricted to central-admin sessions.
7. Review Gemini model availability, rate limits, and pricing before production rollout. -->

## Security Notes
- API keys saved in the Admin UI are encrypted with Laravel `Crypt` and never sent to browser JavaScript or re-populated into form inputs.
- Gemini requests pass the key in the `x-goog-api-key` header rather than URL query strings.
- Retrieved documentation is marked as untrusted reference content inside the system prompt.
- All Markdown, headings, lists, links (`http:`/`https:` only), and code blocks in the widget are constructed safely via DOM nodes and `textContent` without `innerHTML`.

---

## ☕ Buy Me a Coffee

If this package saves you time, you can support its development:

👉 [buymeacoffee.com/maheshkerai](https://buymeacoffee.com/maheshkerai)

<a href="https://buymeacoffee.com/maheshkerai">
  <img src="https://cdn.buymeacoffee.com/buttons/v2/default-yellow.png" alt="Buy Me a Coffee" height="50">
</a>
