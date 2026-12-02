# UniMates Frontend

The React single-page app for UniMates: login and registration, the post feed, post pages with comments, ratings, search, profile and the administrator's approvals screen.

- **Framework:** React (JavaScript), built and served with Vite
- **Styling:** Tailwind CSS 4 (through `@tailwindcss/vite`)
- **Routing:** react-router
- **API client:** axios (session cookie and CSRF header)
- **Maps:** Leaflet with OpenStreetMap tiles
- **Linting:** Oxlint

For the project overview, see the [root README](../README.md). The API this app talks to is described in the [backend README](../backend/README.md).

## Requirements

- Node.js 22 and npm
- The backend running at `http://127.0.0.1:8000` (the app cannot log in or show data without it)
- Mailpit running, if you want to test email verification

## Quick start

From the `frontend` folder:

```
npm install
```

```
npm run dev
```

Open **http://localhost:5173**. If you see a login page, the app is working; to log in you need the backend running and an account (see the root README, "First use").

> Use `localhost:5173` in the browser and `127.0.0.1:8000` for the API. Mixing `localhost` and `127.0.0.1` for the app can cause cookie problems.

## Scripts

| Command | What it does |
|---|---|
| `npm run dev` | Starts the Vite development server on port 5173 |
| `npm run build` | Creates a production build in `dist/` (also catches missing imported files) |
| `npm run lint` | Checks the code with Oxlint |

The last verified build produced a single JavaScript file of about 157 kB compressed. Vite warns that the chunk is larger than 500 kB before compression; this is expected and is listed as future work.

## How it talks to the API

The Vite development server **proxies** every request that starts with `/api` or `/sanctum` to `http://127.0.0.1:8000`. The browser therefore sees one origin, which keeps the session cookie and CSRF protection simple. The proxy is set in `vite.config.js`.

The axios client in `src/lib/api.js`:

- sends the session cookie and the CSRF header (`withCredentials` and `withXSRFToken`)
- exposes a `csrf()` helper that requests `/sanctum/csrf-cookie`; it must run before any `POST` or `DELETE`
- turns API errors into a simple object (status, code, message and field errors) with `parseError`

The login lives in an HttpOnly session cookie, so JavaScript cannot read it, and nothing sensitive is stored in `localStorage`.

## Project structure

```
frontend/src/
├── App.jsx                   routes
├── main.jsx                  entry point (router and auth provider)
├── index.css                 Tailwind import and brand colours
├── lib/
│   ├── api.js                axios client, csrf(), parseError()
│   └── time.js               timeAgo(), daysLeft()
├── context/
│   └── AuthContext.jsx       current user, login, logout, refresh
├── components/
│   ├── Layout.jsx            top bar and page frame
│   ├── RouteGuards.jsx       RequireAuth, RequireAdmin, GuestOnly
│   ├── Avatar.jsx            profile photo or letter circle
│   ├── Logo.jsx              the UniMates wordmark
│   ├── PostCard.jsx          post summary: author, trust chip, rating, actions
│   ├── PostForm.jsx          shared create and edit form with map picker
│   ├── MapPreview.jsx        Leaflet map (view or pick a point)
│   ├── RatingBox.jsx         accuracy stars, trust label and countdown
│   └── Comments.jsx          comment list, form and attachments
└── pages/
    ├── Login.jsx, Register.jsx
    ├── Home.jsx              feed, category tabs, search, Load more
    ├── NewPost.jsx, EditPost.jsx, PostDetail.jsx
    ├── Profile.jsx           profile photo
    └── AdminApprovals.jsx    student approvals (admin only)
```

## Routes

| Path | Who | Page |
|---|---|---|
| `/login`, `/register` | Guests only | Login and registration |
| `/` | Logged-in users | Feed. Query parameters: `category` (slug) and `search` |
| `/posts/new` | Logged-in users | Add a post |
| `/posts/:id` | Logged-in users | Post with comments and rating |
| `/posts/:id/edit` | Post owner | Edit a post |
| `/profile` | Logged-in users | Profile photo |
| `/admin/approvals` | Administrators | Review student proof documents |

Route guards only improve usability. The server checks every protected action again, so hiding a page or button is never the protection.

## Key behaviours

- **Registration form:** asks `/api/domain-check` whether the email's domain is allowed. If it is, the university fills in and locks; if not, a proof-document upload appears. The server repeats the check.
- **Login messages:** the 403 codes `email_unverified`, `pending` and `rejected` each get their own message, and a resend-verification link appears for unverified accounts.
- **Posts:** up to 4 images (JPG, PNG or WebP, 2 MB each), with previews, and an optional location chosen by clicking the map. A red notice states that the post is deleted automatically after two months.
- **Ratings:** the server decides the label (not enough ratings, accurate, mixed, unreliable). The app only shows it, with a red outline and a countdown on unreliable posts.
- **Comments:** text and up to 3 attachments. Images show inline; documents are links that the server forces to download.
- **Search:** kept in the page address (`?search=`), so reload and the Back button restore the results.
- **Maps:** load only when the user presses **Show map**, which limits requests to the OpenStreetMap tile servers. The marker is a circle marker, because Leaflet's default marker images do not load correctly under Vite.
- **Plain text only:** user-supplied text is rendered through React's default escaping, never as raw HTML.

## Styling

Light grey rounded cards on white, a serif logo ("Uni" navy `#0a1f44`, "Mates" blue `#2979ff`), dark pill buttons and circular avatars. The brand colours are also defined as Tailwind theme colours (`navy` and `brand`) in `src/index.css`.

## Code quality

```
npm run lint
```

The linter reports no errors. Six warnings are accepted: five `set-state-in-effect` warnings in components that load data inside an effect, and one `only-export-components` warning because the authentication context exports both a provider and a hook.

```
npm audit
```

The last audit reported no vulnerabilities.

There are no automated tests for the interface yet; it was checked by hand against written test lists. Adding Vitest and an end-to-end tool is future work.

## Troubleshooting

| Problem | Cause and fix |
|---|---|
| Red overlay: "Failed to resolve import ./pages/Something" | The imported file does not exist or is in the wrong folder. Create or move it. The linter does not catch this, but `npm run build` does. |
| Login fails or the page keeps redirecting to `/login` | The backend is not running, or you opened the app at `127.0.0.1:5173`. Use `http://localhost:5173`. |
| 419 error on a request | The CSRF request was skipped. Use the `csrf()` helper before `POST` and `DELETE`. |
| Images do not load | You are not logged in (media routes need a session), or the backend is not running. |
| Map tiles look wrong or are blank | No internet connection to OpenStreetMap, or a browser extension is blocking the requests. |
| Verification email link goes to the wrong place | `FRONTEND_URL` in `backend/.env` must be `http://localhost:5173`. |

## Contributing

This is a thesis project and is not currently open for contributions. Please report security problems privately to the repository owner.