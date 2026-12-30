# Relay — AI-Powered Helpdesk & RAG Support Platform

A full-stack Laravel 12 helpdesk application combining a role-scoped REST API (Laravel Sanctum), a bilingual English/Arabic (RTL) SaaS web UI (Blade, Tailwind CSS v4, daisyUI v5), asynchronous Google Gemini AI triage and sentiment analysis, semantic ticket similarity, ticket replies with cached AI conversation summarization, a RAG knowledge-base help assistant, and dual-channel high-priority alerts (Email + Telegram).

## Features

- **Authentication (Laravel Sanctum):** Public registration (`customer`, or `admin` of a newly named company), login with expiring Bearer tokens (`SANCTUM_TOKEN_EXPIRATION`), current-user profile, and single-token logout.
- **Role-Based Access Control (`TicketPolicy`, `TicketReplyPolicy`, `KnowledgeArticlePolicy`):**
  - `customer`: Creates tickets, views/updates only their own tickets (no `status`/`priority`/`sentiment`/`suggested_reply`), reads and posts replies on their own tickets, and asks the RAG Help Assistant.
  - `agent`: Views all tickets (including `sentiment` and `suggested_reply`), updates `status` and `priority` (locking priority against AI overrides), reads/posts replies, runs AI ticket summarization, and views similar tickets.
  - `admin`: Full access to tickets, replies (including deletion), AI summarization, similar tickets, and knowledge-base article CRUD.
- **AI Triage & Sentiment Escalation (`AiTicketService` + `AnalyzeTicketJob`):**
  - Calls the Gemini Interactions API (`v1/interactions`, model `gemini-helium` by default) with a strict JSON schema and untrusted-input isolation (`<ticket_data>`).
  - Classifies `category` (in Arabic for Arabic tickets, English for English tickets), `priority` (`low`, `medium`, `high`, `urgent`), `sentiment` (`positive`, `neutral`, `negative`, `angry`), and drafts a staff-only `suggested_reply`.
  - When `sentiment` is `angry`, priority escalates by one level (`low → medium → high → urgent`), never lowers an existing higher priority, and never overrides a priority explicitly set by an agent or admin (`priority_set_by_agent`).
  - `sentiment` and `suggested_reply` are omitted from customer API responses and UI.
- **Ticket Replies & AI Summarization:**
  - Persisted conversation thread (`GET/POST /api/tickets/{ticket}/replies`, admin-only scoped `DELETE /api/tickets/{ticket}/replies/{reply}`).
  - Agent/admin **Summarize** endpoint (`POST /api/tickets/{ticket}/summarize`) returns structured `problem`, `what_was_tried`, and `next_step`.
  - Cached per locale (7 days) and automatically invalidated when a reply is created/updated/deleted or ticket title/description changes, plus verified against live `reply_count` and `last_reply_id`.
  - Enforces strict character budgets (`8000` chars total, `1000` per reply, keeping newest replies) and wraps ticket and reply content as untrusted data.
- **Semantic Similar Tickets (`GenerateTicketEmbeddingJob` + `tickets:backfill-embeddings`):**
  - Uses Gemini embeddings (`gemini-embedding-2` by default, configurable via `GEMINI_EMBEDDING_MODEL` and `GEMINI_EMBEDDING_DIMENSIONS`; supports `gemini-embedding-001` as well).
  - Recomputes embeddings automatically when a ticket is created or its `title`/`description` changes.
  - Returns up to 3 tickets above `TICKET_SIMILARITY_THRESHOLD` (default `0.70`) for agents and admins via `GET /api/tickets/{ticket}/similar`.
- **RAG Help Assistant & Knowledge Base:**
  - Admin CRUD for bilingual knowledge-base articles (`knowledge_articles`) with overlapping UTF-8 chunking and queued embedding (`EmbedKnowledgeArticleJob`, atomic transaction replacement).
  - `POST /api/assistant/ask` retrieves the top published KB chunks above `RAG_SIMILARITY_THRESHOLD` (never using other users' tickets), asks Gemini to answer strictly from those chunks, verifies cited article IDs, and offers to open a ticket if no relevant article matches.
  - Includes `KnowledgeArticleSeeder` (8 bilingual EN/AR starter articles) and `kb:backfill-embeddings`.
- **High-Priority Alerts (`SendHighPriorityTicketNotificationJob`):**
  - Triggers when final priority after triage (including angry escalation) is `high` or `urgent`.
  - Sends RTL-aware localized **Email** notifications to all `agent` and `admin` users and a PII-free plain-text **Telegram** alert (`TelegramChannel`) without leaking ticket content or bot tokens.
- **Bilingual Web UI (EN/AR, RTL, Dark Mode):**
  - Landing (`/`), Auth (`/login`, `/register`), Dashboard (`/dashboard`), Ticket Detail (`/tickets/{ticket}`), Help Assistant (`/assistant`), and Admin Knowledge Base (`/knowledge-base`).
  - Supports `?lang=en|ar`, `helpdesk_locale` cookie, `X-Locale`, and `Accept-Language`.
  - Built with Inter + IBM Plex Sans Arabic, keyboard shortcuts, skeletons, empty/error states, toasts, and safe DOM helpers (zero `innerHTML` / `{!!`).
- **Hardened HTTP & Security Layer:**
  - Rate limiters (`api`, `web`, `login`, `register`, `assistant`, `summarize`), `LimitRequestSize` (`413`), `SecurityHeaders` (CSP, HSTS on HTTPS, `X-Frame-Options: DENY`, `nosniff`), strict CORS allowlist, restricted model `$fillable`, and key-free error/log messages.

## Organizations (Multi-tenancy)

Every user, ticket and knowledge article belongs to one organization, and no role (admin included) can reach another organization's data (`404`).

- **Open a workspace:** register with `company_name`; you become its `admin`.
- **Join as a customer:** use `/register/{slug}` (admins copy the link from the sidebar), or send `organization` in `POST /api/register`.
- **Neither:** the account joins the `default` organization.
- Similar tickets, the help assistant and alert emails are filtered by organization. `TELEGRAM_CHAT_ID` serves the default organization only; others set `organizations.telegram_chat_id`.

## Support Operations

- **Teams & assignment:** `GET/POST/DELETE /api/teams` (changes are admin-only), `POST /api/teams/{team}/members`, `GET /api/staff`; assign with `PATCH /api/tickets/{ticket}` (`assignee_id`, `team_id`).
- **SLA:** per-priority targets in `config/sla.php`. `tickets:check-sla` marks breaches and escalates overdue tickets; run `php artisan schedule:work` locally (Docker has a `scheduler` service).
- **Internal notes:** staff send `is_internal: true` on a reply or attachment; customers never receive them.
- **Attachments:** `/api/tickets/{ticket}/attachments` (2 MB; images, PDF, text, CSV), stored on the private disk.
- **Audit log:** append-only; `GET /api/audit-logs` (admin), `GET /api/tickets/{ticket}/history` (staff).
- **Search:** `GET /api/tickets?search=&status=&priority=&assignee=me|none|{id}&team_id=&overdue=1&sort=newest|oldest|updated`, counts at `GET /api/tickets/stats`.
- **CSAT:** the ticket owner rates a resolved or closed ticket once, `POST /api/tickets/{ticket}/rating`; staff see the average in `/api/tickets/stats`.
- **Categories:** a fixed set (`billing`, `account`, `technical`, `security`, `feature_request`, `general`) used by the AI and validation; the UI shows translated labels.
- **Staff tools:** tags (`/api/tickets/{ticket}/tags`, filter with `?tag={id}`), canned responses (`/api/canned-responses`), merging a customer's duplicate tickets (`POST /api/tickets/{ticket}/merge` with `target_id`), and a warning when a colleague has the same ticket open (`POST /api/tickets/{ticket}/viewing`).
- **Automation rules:** admins define "when a ticket is created, updated or answered by the customer, and these conditions match, then set priority or status, assign, or add a note" (`/api/automation-rules`). Runs in the queue; rules never trigger rules.
- **Business hours and holidays:** SLA targets count working time only (`/api/business-hours`); without it the clock is 24/7.
- **Data retention:** off by default. `tickets:purge-closed` (daily) permanently deletes old closed tickets and their files (`/api/retention`).
- **Automatic answers:** off by default. A grounded, cited knowledge-base answer is posted to the customer, labelled as AI; never for urgent or angry tickets. The customer marks it solved or asks for a person.
- **Conversation quality:** optional 1-5 AI scores on resolved tickets, visible with `analytics.view`.
- **Help center:** published articles at `/help/{company}`, no login. Staff can draft a new article from a resolved ticket (saved unpublished).
- **Custom ticket fields:** text, number, list or checkbox, optionally staff-only (`/api/ticket-fields`).
- **SCIM 2.0:** `/api/scim/v2/Users` lets an identity provider create and deactivate customers, with a per-company token.
- **Invitations and roles:** `POST /api/invitations` (admin), `POST /api/invitations/accept` (public, 7-day single-use link), `GET /api/users`, `PATCH /api/users/{user}`.
- **Password reset:** `POST /api/forgot-password`, `POST /api/reset-password`; resetting signs out every device.
- **Two-factor login:** `POST /api/two-factor`, `POST /api/two-factor/confirm`, `DELETE /api/two-factor`; login then also takes `code` (authenticator or recovery code).
- **AI agent:** `POST /api/tickets/{ticket}/agent` (staff) lets Gemini search the knowledge base and similar tickets, then propose a reply, note, priority, status or team. Nothing changes until `POST .../agent/actions/{id}/approve` (or `/reject`). Set `GEMINI_AGENT_BASE_URL` to override the `v1beta` endpoint.
- **Assistant chat:** `POST /api/assistant/stream` answers as server-sent events and keeps a per-user conversation (`GET /api/assistant/conversation`). The model names its sources on the first line, which is checked before any text is sent.
- **Webhooks and Slack:** `GET/POST/DELETE /api/webhooks` (admin). Events `ticket.created`, `ticket.updated`, `ticket.replied`, signed with `X-Relay-Signature` (HMAC-SHA256 of `timestamp.body`). Public HTTPS addresses only; `WEBHOOKS_ALLOW_PRIVATE=true` for local testing.
- **Channels:** `PUT /api/channels/{email|telegram|whatsapp|widget}` (admin) returns a secret address, shown once. Providers post to `/api/inbound/{token}`; staff replies go back the same way (run the queue worker). Email accepts `{from, from_name, subject, text, message_id}` or Postmark's inbound JSON.
- **Widget:** `<script src=".../widget.js?key=..." async></script>` adds a help box (knowledge-base answers and a contact form) to any site.
- **Live updates:** set `BROADCAST_CONNECTION=reverb` and the `REVERB_*` values, then run `php artisan reverb:start`.
- **MCP server:** `POST /mcp` for AI clients (search tickets, read a ticket, search the knowledge base, add an internal note). Staff create a 30-day token on `/security`; that token cannot use the REST API.
- **AI usage:** every Gemini call is counted per company and feature (`GET /api/ai-usage`, admin). Set `GEMINI_PRICE_INPUT` / `GEMINI_PRICE_OUTPUT` (USD per million tokens) to see cost.
- **Voice:** a microphone button on the new ticket, reply and assistant fields (`POST /api/transcribe`, 60 seconds, not stored; the text is reviewed before sending), and a listen button on assistant answers using the browser's voices. Microphones need `localhost` or HTTPS.
- **AI quality:** `php artisan ai:eval` scores triage and knowledge-base answers on the examples in `evals/cases.json`. It calls the real API.
- **SSO:** OpenID Connect per company (`/settings`, then `/sso`). Existing members only; accounts with two-step verification keep using their password.
- **Custom roles:** extra rights for agents (`analytics.view`, `knowledge.manage`).
- **Analytics:** `/analytics` and `GET /api/analytics` (last 30 days).
- **Privacy:** emails, cards, IBANs and phone numbers are removed from customer text before it reaches the AI (`AI_REDACT_PII`). Names are not detected.
- **Vector database (optional):** set `QDRANT_URL` and run `php artisan vectors:sync`.
- **API reference:** [docs/openapi.json](docs/openapi.json); locally also at `/docs/api`. Refresh with `php artisan scramble:export --path=docs/openapi.json`.
- **CI:** GitHub Actions runs style, tests, audits and the Docker build.
- **Pages:** `/settings` (members, invitations, teams, audit log), `/security` (two-factor).

## Tech Stack

- **Backend:** PHP `^8.2`, Laravel `^12.0`, Laravel Sanctum `^4.0`
- **Frontend:** Blade, Vite 7, Tailwind CSS v4, daisyUI v5
- **Database & Queue:** MySQL 8.0 / MariaDB (SQLite for automated tests), database queue & cache drivers
- **AI & Messaging:** Google Gemini REST API (`v1/interactions` & `embedContent`), Telegram Bot API, Laravel Mail
- **Containerization:** Multi-stage Docker (`node:22-alpine` + `php:8.2-cli`) & Docker Compose

## Project Structure

```text
app/
├── Console/Commands/
│   ├── BackfillKnowledgeEmbeddings.php   # kb:backfill-embeddings
│   └── BackfillTicketEmbeddings.php      # tickets:backfill-embeddings
├── Http/
│   ├── Controllers/
│   │   ├── AssistantController.php       # RAG help assistant
│   │   ├── AuthController.php            # register, login, logout
│   │   ├── KnowledgeArticleController.php
│   │   ├── TicketController.php          # CRUD, similar, summarize
│   │   └── TicketReplyController.php     # index, store, destroy
│   ├── Middleware/
│   │   ├── LimitRequestSize.php
│   │   ├── SecurityHeaders.php
│   │   └── SetLocale.php
│   ├── Requests/                         # strict FormRequest validation
│   └── Resources/                        # Ticket, TicketReply, KnowledgeArticle
├── Jobs/
│   ├── AnalyzeTicketJob.php              # triage + sentiment escalation + alerts
│   ├── EmbedKnowledgeArticleJob.php      # chunk + embed KB articles
│   ├── GenerateTicketEmbeddingJob.php    # ticket embeddings
│   └── SendHighPriorityTicketNotificationJob.php
├── Models/
│   ├── KnowledgeArticle.php
│   ├── KnowledgeArticleChunk.php
│   ├── Ticket.php
│   ├── TicketReply.php
│   └── User.php
├── Notifications/
│   ├── Channels/TelegramChannel.php
│   └── HighPriorityTicketNotification.php
├── Policies/
│   ├── KnowledgeArticlePolicy.php
│   ├── TicketPolicy.php
│   └── TicketReplyPolicy.php
└── Services/
    ├── AiTicketService.php               # analyze, summarize, embed, RAG answer
    └── KnowledgeBaseService.php          # chunking & published KB retrieval
database/
├── migrations/
└── seeders/KnowledgeArticleSeeder.php
lang/
├── ar/                                   # messages.php, ui.php, validation.php
└── en/                                   # messages.php, ui.php
resources/
├── css/app.css
├── js/
│   ├── lib/                              # api, badges, dom, i18n, sidebar, theme, toast
│   └── pages/                            # auth, assistant, dashboard, kb, ticketDetail
└── views/
routes/
├── api.php
└── web.php
tests/Feature/
├── AuthTest.php
├── ExampleTest.php
├── LocalizationTest.php
├── RagAssistantTest.php
├── SecurityAuditTest.php
├── SimilarTicketsTest.php
├── TicketAiAndNotificationTest.php
├── TicketApiTest.php
├── TicketRepliesAndSummaryTest.php
└── TicketSentimentTest.php
```

## Getting Started

### Option 1: Local Setup (PHP 8.2+, Composer & Node.js 20+)

1. Install backend and frontend dependencies:
   ```bash
   composer install
   npm install
   ```
2. Create `.env` from `.env.example` and generate the app key:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
3. Configure `DB_*`, `GEMINI_API_KEY`, `TELEGRAM_BOT_TOKEN`, `TELEGRAM_CHAT_ID`, and `MAIL_*` in `.env`.
4. Run migrations, seed the bilingual knowledge base, and build assets:
   ```bash
   php artisan migrate
   php artisan db:seed --class=KnowledgeArticleSeeder
   npm run build
   ```
5. Start the web/API server and queue worker in separate terminals:
   ```bash
   php artisan serve
   php artisan queue:work
   ```

Open `http://localhost:8000` (append `?lang=ar` for Arabic RTL). The API base URL is `http://localhost:8000/api`.

### Option 2: Docker Compose

The multi-stage [Dockerfile](Dockerfile) builds assets with `node:22-alpine` and serves the app with Apache (`php:8.2-apache`) as a non-root user, without dev packages. Put it behind a TLS proxy in real use.

1. Create `.env` from `.env.example` (never commit `.env`):
   ```bash
   cp .env.example .env
   ```
2. Set `DOCKER_DB_PASSWORD` and `DOCKER_DB_ROOT_PASSWORD` in `.env`, build, and put the key printed by `key:generate --show` in `APP_KEY`. This starts `db`, `app` (port `8000`), `queue` and `scheduler`; add `--profile realtime` for Reverb or `--profile vectors` for Qdrant (then `php artisan vectors:sync`):
   ```bash
   docker compose build
   docker compose run --rm app php artisan key:generate --show
   docker compose up -d
   ```
   The `app` service waits for MySQL to become healthy and runs `php artisan migrate --force` automatically before starting.
3. Optional — seed the starter knowledge base:
   ```bash
   docker compose exec app php artisan db:seed --class=KnowledgeArticleSeeder --force
   ```
4. View logs or stop services:
   ```bash
   docker compose logs -f app queue
   docker compose down
   ```

### Assigning `agent` or `admin` Roles

Joining an existing organization always assigns `customer` (`role` is excluded from `$fillable` and rejected if sent). To promote a member locally:

```bash
php artisan tinker
```

```php
\App\Models\User::where('email', 'agent@example.com')->firstOrFail()->forceFill(['role' => 'agent'])->save();
\App\Models\User::where('email', 'admin@example.com')->firstOrFail()->forceFill(['role' => 'admin'])->save();
```

In Docker, run `docker compose exec app php artisan tinker`.

### Backfill Artisan Commands

```bash
# Queue embeddings for tickets missing or using an outdated model
php artisan tickets:backfill-embeddings
php artisan tickets:backfill-embeddings --force --chunk=100
php artisan tickets:backfill-embeddings --sync

# Queue chunking & embeddings for knowledge-base articles
php artisan kb:backfill-embeddings
php artisan kb:backfill-embeddings --force --chunk=50
php artisan kb:backfill-embeddings --sync
```

## Environment Variables

All credentials are read from `.env` via `config/` and must never be committed. `.env.example` contains safe defaults with all secrets left empty.

| Variable | Default | Description |
| --- | --- | --- |
| `APP_ENV` | `local` | Set to `production` in deployed environments. |
| `APP_DEBUG` | `false` | Keep `false` in production. |
| `APP_LOCALE` | `en` | Default locale (`en` or `ar`). |
| `DB_CONNECTION` | `mysql` | `mysql` or `sqlite`. |
| `QUEUE_CONNECTION` | `database` | Queue driver for AI, embedding, and alert jobs. |
| `CACHE_STORE` | `database` | Cache store (also holds ticket conversation summaries). |
| `GEMINI_API_KEY` | *(empty)* | Google Gemini API key (sent via `x-goog-api-key` header). |
| `GEMINI_MODEL` | `gemini-helium` | Model for triage, summarization, and RAG answers (`v1/interactions`). |
| `GEMINI_EMBEDDING_MODEL` | `gemini-embedding-2` | Model for ticket and KB embeddings (`embedContent`). |
| `GEMINI_EMBEDDING_DIMENSIONS` | `768` | Output dimensionality for embedding vectors. |
| `TICKET_SIMILARITY_THRESHOLD` | `0.70` | Minimum cosine similarity for similar-ticket results. |
| `RAG_SIMILARITY_THRESHOLD` | `0.55` | Minimum cosine similarity for retrieved KB chunks. |
| `RAG_TOP_K` | `4` | Max KB chunks passed to Gemini for each RAG question. |
| `GEMINI_BASE_URL` | `https://generativelanguage.googleapis.com/v1` | Gemini REST base URL. |
| `GEMINI_TIMEOUT` | `30` | HTTP timeout (seconds) for Gemini requests. |
| `TELEGRAM_BOT_TOKEN` | *(empty)* | Telegram bot token for high-priority alerts. |
| `TELEGRAM_CHAT_ID` | *(empty)* | Target Telegram chat/channel ID. |
| `TELEGRAM_BASE_URL` | `https://api.telegram.org` | Telegram Bot API base URL. |
| `TELEGRAM_TIMEOUT` | `15` | HTTP timeout (seconds) for Telegram requests. |
| `SANCTUM_TOKEN_EXPIRATION` | `1440` | Token lifetime in minutes (24 hours default). |
| `CORS_ALLOWED_ORIGINS` | `http://localhost:8000,http://127.0.0.1:8000` | Comma-separated allowed CORS origins. |
| `MAX_REQUEST_BYTES` | `65536` | Maximum accepted request body size (returns `413` above limit). |
| `MAIL_MAILER` | `log` | Mail transport (`log` locally, SMTP/provider in production). |

## Role & Permission Matrix

| Endpoint / Field | `customer` | `agent` | `admin` |
| --- | --- | --- | --- |
| `GET /api/tickets` | Own tickets only | All tickets | All tickets |
| `GET /api/tickets/{ticket}` | Own ticket only | Any ticket | Any ticket |
| `POST /api/tickets` | Allowed (no protected fields) | Forbidden (`403`) | Allowed (all fields) |
| `PATCH/PUT /api/tickets/{ticket}` | Own: `title`, `description`, `category` | Any: `status`, `priority` | Any (all fields) |
| `DELETE /api/tickets/{ticket}` | Forbidden (`403`) | Forbidden (`403`) | Allowed (`204`) |
| `GET /api/tickets/{ticket}/similar` | Forbidden (`403`) | Allowed | Allowed |
| `POST /api/tickets/{ticket}/summarize` | Forbidden (`403`) | Allowed | Allowed |
| `GET/POST /api/tickets/{ticket}/replies` | Own ticket only | Any ticket | Any ticket |
| `DELETE /api/tickets/{ticket}/replies/{reply}` | Forbidden (`403`) | Forbidden (`403`) | Allowed (`204`) |
| `POST /api/assistant/ask` | Allowed (10/min) | Allowed (10/min) | Allowed (10/min) |
| `/api/knowledge-articles` CRUD | Forbidden (`403`) | Forbidden (`403`) | Allowed |
| Sees `sentiment` & `suggested_reply` | No (omitted) | Yes | Yes |
| Sees `embedding` / `priority_set_by_agent` | No (hidden) | No (hidden) | No (hidden) |

## API Endpoints & Examples

Send `Accept: application/json`, `Content-Type: application/json`, and optionally `X-Locale: ar` (or `en`). Protected endpoints require `Authorization: Bearer <token>`.

### Authentication

#### Register — `POST /api/register` (public, 5 req/min)

Do not send `role` (rejected with `422`). Note: minimum password length is 8 characters (`AppServiceProvider`).

```bash
curl -X POST http://localhost:8000/api/register \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Sara Ali",
    "email": "sara@example.com",
    "password": "password123",
    "password_confirmation": "password123"
  }'
```

#### Login — `POST /api/login` (public, 5 req/min per email+IP, 20/min per IP)

```bash
curl -X POST http://localhost:8000/api/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
    "email": "sara@example.com",
    "password": "password123",
    "device_name": "postman"
  }'
```

Returns `{ "user", "token", "token_type": "Bearer" }`.

#### Current User & Logout (`auth:sanctum`)

```bash
curl http://localhost:8000/api/user \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN"

curl -X POST http://localhost:8000/api/logout \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Tickets (`auth:sanctum`)

#### Create Ticket — `POST /api/tickets`

Queues `AnalyzeTicketJob` (category, priority, sentiment, suggested reply, angry escalation, high-priority alerts) and `GenerateTicketEmbeddingJob` after commit.

```bash
curl -X POST http://localhost:8000/api/tickets \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_CUSTOMER_TOKEN" \
  -d '{
    "title": "Checkout returns 502 error",
    "description": "Every card payment fails during checkout since 10:00 AM.",
    "category": "payments"
  }'
```

#### Update Ticket — `PATCH /api/tickets/{ticket}`

Allowed `status`: `open`, `in_progress`, `resolved`, `closed`.  
Allowed `priority`: `low`, `medium`, `high`, `urgent`.

```bash
# Agent update (locks priority against AI override)
curl -X PATCH http://localhost:8000/api/tickets/1 \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_AGENT_TOKEN" \
  -d '{ "status": "in_progress", "priority": "urgent" }'
```

#### Delete Ticket — `DELETE /api/tickets/{ticket}` (`admin` only)

```bash
curl -X DELETE http://localhost:8000/api/tickets/1 \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN"
```

#### Similar Tickets — `GET /api/tickets/{ticket}/similar` (`agent` & `admin` only)

Returns up to 3 tickets above `TICKET_SIMILARITY_THRESHOLD` matching the same embedding model and dimensions:

```bash
curl http://localhost:8000/api/tickets/1/similar \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_AGENT_TOKEN"
```

Response `200 OK`:

```json
{
  "data": [
    {
      "id": 4,
      "user_id": 2,
      "title": "Payment gateway timeout",
      "description": "Stripe checkout fails with 502 during peak traffic.",
      "status": "resolved",
      "priority": "high",
      "category": "payments",
      "sentiment": "negative",
      "suggested_reply": "We identified a gateway timeout and deployed a retry fix.",
      "similarity": 0.941283
    }
  ]
}
```

#### Summarize Ticket Conversation — `POST /api/tickets/{ticket}/summarize` (`agent` & `admin`, 10 req/min)

Returns a cached summary until a new reply is added, deleted, or the ticket title/description changes:

```bash
curl -X POST http://localhost:8000/api/tickets/1/summarize \
  -H "Accept: application/json" \
  -H "X-Locale: en" \
  -H "Authorization: Bearer YOUR_AGENT_TOKEN"
```

Response `200 OK`:

```json
{
  "data": {
    "problem": "Customers hit HTTP 502 errors during card checkout.",
    "what_was_tried": "Cleared browser cache and retried with a second card.",
    "next_step": "Check payment gateway status logs and confirm recovery.",
    "cached": false,
    "reply_count": 2,
    "generated_at": "2026-12-25T20:30:00+00:00"
  }
}
```

### Ticket Replies (`auth:sanctum`, owner / agent / admin)

```bash
# List replies (chronological, paginated 50 per page)
curl http://localhost:8000/api/tickets/1/replies \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN"

# Post a reply (1..4000 chars; invalidates cached summary)
curl -X POST http://localhost:8000/api/tickets/1/replies \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{ "body": "We escalated this to our payments provider." }'

# Delete a reply (admin only, route-scoped to the ticket)
curl -X DELETE http://localhost:8000/api/tickets/1/replies/10 \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN"
```

### RAG Help Assistant & Knowledge Base (`auth:sanctum`)

#### Ask the Help Assistant — `POST /api/assistant/ask` (10 req/min)

Answers strictly from published knowledge-base articles and returns verified citations:

```bash
curl -X POST http://localhost:8000/api/assistant/ask \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "X-Locale: en" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{ "question": "How do I reset my password?" }'
```

Response `200 OK`:

```json
{
  "data": {
    "found": true,
    "answer": "Use the Forgot Password link on the sign-in page to receive a reset link.",
    "citations": [
      { "article_id": 1, "title": "Resetting your password" }
    ],
    "offer_ticket": false
  }
}
```

#### Knowledge Base CRUD — `/api/knowledge-articles` (`admin` only)

```bash
# List articles with chunk counts
curl http://localhost:8000/api/knowledge-articles \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN"

# Create article (locale: en or ar; queues chunking & embedding)
curl -X POST http://localhost:8000/api/knowledge-articles \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN" \
  -d '{
    "title": "Two-factor authentication setup",
    "body": "Open Account Settings, select Security, and scan the QR code with an authenticator app.",
    "locale": "en",
    "is_published": true
  }'

# Update or delete
curl -X PATCH http://localhost:8000/api/knowledge-articles/1 \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN" \
  -d '{ "is_published": false }'

curl -X DELETE http://localhost:8000/api/knowledge-articles/1 \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN"
```

## Web UI Pages

| Path | Description |
| --- | --- |
| `/` | Product landing page (EN/AR toggle, dark mode). |
| `/login`, `/register` | Sanctum authentication screens. |
| `/dashboard` | Sidebar workspace with status/priority stat cards, instant filtering, search, and ticket creation modal. |
| `/tickets/{ticket}` | Ticket details, conversation replies, agent/admin **Summarize** card, sentiment badge, AI draft card, and top 3 similar tickets. |
| `/assistant` | Bilingual RAG help assistant with source citations and "Open a support ticket" CTA. |
| `/knowledge-base` | Admin CRUD interface for KB articles and embedding chunk counts. |

## Running Tests

The suite runs against an in-memory SQLite database with `Http::fake()`, `Queue::fake()`, and `Mail::mailer('array')` (no live Gemini, Telegram, or SMTP credentials required):

```bash
php artisan test
```

Latest verified result: **192 passed (1414 assertions)**.

## Security Notes

- `.env` and `.env.*` (except `.env.example`) are ignored in both `.gitignore` and `.dockerignore`. Never commit real keys.
- All Gemini API keys are sent via the `x-goog-api-key` header (never in URLs); Telegram errors never leak the bot token or URL.
- Model `$fillable` arrays block sensitive columns (`role`, `user_id`, `status`, `priority`, `sentiment`, `suggested_reply`, `priority_set_by_agent`, `embedding`).
- All AI prompts isolate ticket text, replies, KB chunks, and questions as untrusted data without tools and strictly validate JSON outputs before persistence or rendering.
- Blade templates escape output with `{{ }}` (no `{!! !!}`), and client-side JS uses safe DOM helpers (no `innerHTML` / `outerHTML` / `insertAdjacentHTML`).
- Note: `.env.example` keeps `APP_DEBUG=false`. Minimum password length is `8` characters (`AppServiceProvider`); consider stronger rules before exposing publicly.

## Roadmap

- Production Docker stack with Nginx, PHP-FPM, OPcache, TLS termination, and Supervisor for queue workers.
- Dedicated vector index (`pgvector`, Qdrant, or Redis vector search) for high-volume ticket and KB similarity queries.
- Internal agent-only notes separate from customer-visible replies, plus file attachments (with MIME/size scanning).
- Ticket assignment, team queues, SLA timers, and automatic breach escalations.
- Server-side search, filtering, and sorting query parameters on `GET /api/tickets` (plus full-text indexing).
- Real-time updates via Laravel Reverb / WebSockets for new replies, AI triage completion, and live queue counters.
- Per-channel notification delivery tracking to prevent duplicate emails when retrying a failed Telegram alert.
- OpenAPI / Swagger specification, Postman collection, and GitHub Actions CI (PHPUnit, Pint, `composer audit`, `npm audit`).
