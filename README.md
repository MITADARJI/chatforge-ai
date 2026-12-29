# ChatForge AI

A multi-chatbot builder platform built with **Core PHP (MVC)**, **MySQL 8 (PDO)**, **AdminLTE 4**, and **Bootstrap 5**. Create, train, customize, and embed chatbots on any website using a lightweight JavaScript widget (`public/widget.js`).

## Key Modules

- **Chatbot Management & Templates** — Create and manage multiple chatbots with industry template catalogs (`IndustryTemplateCatalog`).
- **Training & Knowledge Base** — Organize Q&A categories, training entries, knowledge base records, and track unanswered questions (`ChatbotMatchingService`, `TrainingService`).
- **Live Playground & Conversations** — Test chatbot matching rules and review logged conversation histories.
- **Embeddable Public Widget API** — Domain-restricted public widget endpoint (`PublicWidgetApiController`) with standalone `public/widget.js` script.
- **Leads & Analytics** — Capture visitor leads and view dashboard reports (`LeadController`, `AnalyticsController`).
- **Appearance, Integrations & Settings** — Customize widget styling, manage auth with login-attempt tracking, and configure workspace settings.

## Tech Stack

- **Backend:** PHP 8.2+ (Custom MVC architecture, PDO, zero framework overhead)
- **Database:** MySQL 8 (`chatforge_ai`)
- **Admin UI:** AdminLTE 4, Bootstrap 5
- **Widget:** Vanilla JavaScript (`public/widget.js`)
- **Testing:** `tests/BusinessModulesTest.php`, `tests/ChatbotMatchingServiceTest.php`, `tests/PublicWidgetSecurityTest.php`

## Project Structure

```text
chatforge-ai/
├── app/
│   ├── Controllers/     # 14 MVC controllers (Auth, Chatbot, Training, Leads, Analytics, PublicWidgetApi, etc.)
│   ├── Models/          # 14 PDO models (Chatbot, Conversation, KnowledgeBase, Lead, User, etc.)
│   ├── Services/        # ChatbotMatchingService, IndustryTemplateCatalog, TrainingService
│   └── Views/           # AdminLTE 4 + Bootstrap 5 views
├── config/              # app.php, database.php
├── database/            # schema.sql, seed.sql
├── public/              # index.php, .htaccess, widget.js, assets/
├── routes/              # web.php
├── setup/               # setup.html, guidance.html, user & operations PDF guide
├── storage/             # Runtime storage
├── tests/               # Core module, matching service & widget security tests
└── .env.example         # Environment configuration template
```

## Documentation

- [Client Sales Brochure (PDF)](./ChatForge-AI-Client-Sales-Brochure.pdf)
- [Project Showcase (PDF)](./ChatForge-AI-LinkedIn-Showcase%20(2).pdf)
- [Setup Guide (`setup/setup.html`)](./setup/setup.html)
- [Operations Guidance (`setup/guidance.html`)](./setup/guidance.html)

## Local Setup

1. **Clone the repository**
   ```bash
   git clone https://github.com/MITADARJI/chatforge-ai.git
   cd chatforge-ai
   ```
2. **Create and seed the MySQL database**
   - Create a database named `chatforge_ai` (or update `DB_NAME` in `.env`).
   - Import `database/schema.sql` followed by `database/seed.sql`.
3. **Configure environment variables**
   ```bash
   cp .env.example .env
   ```
   Update database credentials and app settings in `.env` (`.env` is gitignored).
4. **Run the local server**
   ```bash
   php -S 127.0.0.1:8080 -t public
   ```
   *(Alternatively, configure Apache/Nginx with document root set to `public/` using `public/.htaccess`, or open `setup/setup.html` for full guided setup.)*

   Open in your browser:
   - **Application URL:** http://127.0.0.1:8080
   - **Admin Login:** http://127.0.0.1:8080/login

## Default Administrator Credentials *(Demo Only)*

| Field | Default Value |
| :--- | :--- |
| Email | `admin@local.com` |
| Password | `Admin@12345!` |
| Role | Super Administrator |

> **Note:** These default seeded credentials are for local demo/development purposes only. Change the password before deploying to a live server.

## Author

**Mit Darji** — [Portfolio](https://mitdarjiworkcollection.netlify.app/) · [LinkedIn](https://linkedin.com/in/mit-darji/) · [darjimit13@gmail.com](mailto:darjimit13@gmail.com)
