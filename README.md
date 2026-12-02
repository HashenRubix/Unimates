# UniMates

A community web platform for **verified university students**. Students post and find things in three categories (**Lost & Found**, **Skill Swap** and **Find Boarding Place**), see how trustworthy each post is, and every post expires automatically.

UniMates was built as the practical part of a research thesis. It is a single-developer project: a Laravel REST API, a React single-page app and a MySQL database, with security as a design principle.

## Why it exists

General social networks and messaging groups are used to find lost items, swap skills and look for boarding, but they do not check that posters are students, they give no signal about whether a post is accurate, and old posts stay online forever. UniMates addresses these three gaps:

- **Verified students only.** A university email domain gets approved straight away; anyone else uploads a proof document that an administrator reviews.
- **A trust signal on every post.** Approved users rate how accurate a post is (1 to 5 stars). Posts rated unreliable are removed sooner, and each author gets a trust score.
- **Data is not kept forever.** Posts are deleted automatically after two months, with a warning email two days before.

## Features

- Registration with domain matching, a proof-document path for other students, email verification and admin approval
- Posts with up to 4 images, a category, and an optional map location (Leaflet and OpenStreetMap)
- Category feed, search, and a post page with comments
- Comments with up to 3 attachments (images shown inline, documents as forced downloads)
- Profile photo (re-encoded to a 512 x 512 WebP, metadata removed)
- Automatic expiry (2 months) with a warning email, run by a scheduled command
- Validity ratings: anonymous, one vote per person per post, a minimum of 3 ratings, and unreliable posts deleted after 14 days
- Administrator tools: approve or reject students, delete any post or comment

## Tech stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.3, Laravel 13, Laravel Sanctum (cookie-based SPA authentication) |
| Database | MySQL 8.4 |
| Frontend | React, Vite, Tailwind CSS 4, react-router, axios, Leaflet |
| Local tools | Laragon (Windows), Mailpit (local email), Postman, HeidiSQL |
| Quality | Laravel feature tests, Oxlint, `composer audit`, `npm audit` |

## Repository layout

```
unimates/
├── backend/     Laravel REST API, database, scheduler, tests   (see backend/README.md)
├── frontend/    React single-page app                           (see frontend/README.md)
└── README.md    this file
```

## How the parts connect

```
Browser (React SPA, http://localhost:5173)
        │  /api/*  and  /sanctum/*   (Vite dev server proxies these)
        ▼
Laravel API (http://127.0.0.1:8000)  ──►  MySQL   (data, sessions)
        │                            ──►  private file storage (images, documents)
        └──►  Mail (Mailpit locally)   and   Scheduler (hourly expiry job)
```

The browser talks to one origin. Login is a Sanctum session cookie (HttpOnly) with CSRF protection, so no tokens are kept in browser storage. Uploaded files live on a private disk and are served only through authenticated routes.

## Quick start (local, Windows with Laragon)

**Prerequisites:** PHP 8.3, Composer, Node.js 22 with npm, MySQL 8, Git, and [Mailpit](https://github.com/axllent/mailpit/releases) for local email.

1. Clone the repository.

```
git clone https://github.com/HashenRubix/Unimates.git
```

2. Set up and start the backend (details in [backend/README.md](backend/README.md)).

```
cd Unimates/backend
```

```
composer install
```

```
copy .env.example .env
```

```
php artisan key:generate
```

Edit `backend/.env` (database name, user and password, and the admin account), create the database, then:

```
php artisan migrate --seed
```

```
php artisan serve
```

3. Set up and start the frontend (details in [frontend/README.md](frontend/README.md)). Use a second terminal.

```
cd Unimates/frontend
```

```
npm install
```

```
npm run dev
```

4. Start Mailpit in a third terminal (SMTP on port 1025, web interface at http://localhost:8025), then open **http://localhost:5173**.

5. Optional: for automatic expiry, run the scheduler in a fourth terminal from `backend`, or run the command once by hand.

```
php artisan schedule:work
```

```
php artisan posts:expire
```

> **Use `127.0.0.1` for the API URL and `localhost:5173` in the browser.** The signed email-verification links only validate when `APP_URL` is `http://127.0.0.1:8000`.

## First use

1. Log in as the administrator whose details you put in `ADMIN_EMAIL` and `ADMIN_PASSWORD` in `backend/.env`. The seeder creates this account; there is no public admin registration.
2. Register a student with an email at an allowed domain (the seeder adds a demo domain, `student.test`, for local use). Open the verification email in Mailpit and click the link.
3. To try the proof-document path, register with a different domain, upload a sample file, and approve it from the administrator's **Approvals** screen.

## Running the tests

The backend has automated feature tests that run against a **separate** database (`unimates_test`), because the tests wipe the tables they use. A guard in the test base class refuses to run on any other database. Setup steps are in [backend/README.md](backend/README.md#testing).

```
cd backend
```

```
php artisan test
```

## Security highlights

- Authorization is enforced on the server by policies and middleware; the interface only reflects it. The owner of a post, comment or rating always comes from the session.
- Models list their fillable fields explicitly, so clients cannot set roles, status, owners, expiry dates or rating fields.
- Uploads are checked by real content type, stored privately under random names, and served only to logged-in users. Images are re-encoded (metadata removed); documents are never opened by the site.
- Rate limits protect login, registration, resend, posting, commenting and rating.
- Search escapes SQL wildcards and uses bound parameters.
- Secrets are kept in environment files that are excluded from Git.

## Project status and limitations

All planned features are built and tested. The application runs in a local development environment and has not been deployed.

Known limitations:

- No password reset, post reporting or admin audit log (designed, not built)
- Coordinated voting by several accounts could distort ratings
- No antivirus scanning of uploads
- Emails go to Mailpit locally; the scheduler must be running for automatic expiry
- No automated tests for the React interface
- The layout follows a written style description rather than the original wireframes

## Documentation

- [backend/README.md](backend/README.md): API setup, configuration, endpoints, testing
- [frontend/README.md](frontend/README.md): app setup, structure, scripts
- The entity-relationship and use case diagrams are kept as PlantUML sources in the `docs/` folder.

## Contributing

This is a thesis project and is not currently open for contributions. If you find a security problem, please report it privately to the repository owner instead of opening a public issue.

## Licence

No licence has been chosen yet. Until one is added, all rights are reserved by the author.