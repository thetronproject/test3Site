# DOCS.md — test3 site Reference Guide

> This file is the authoritative reference for debugging, maintenance, and deployment of test3 site.

---

## Project Purpose

test3 site is a starter scaffold for a full-stack web application built with:
- **Vue 3 (CDN)** — reactive frontend with no build tooling required
- **PHP** — lightweight backend API in a single file (`api.php`)
- **SQLite** — embedded database, no separate database server needed
- **Apache** — production-ready web server with URL rewriting

The project is intentionally simple: no npm, no Node.js, no Python. All frontend code is plain HTML/CSS/JavaScript loaded via a CDN script tag.

---

## Full File Structure

```
test3Site/
│
├── frontend/                    # Static frontend — served directly by Apache / Netlify
│   ├── index.html               # App shell: mounts Vue, links CSS and JS
│   ├── css/
│   │   └── style.css            # Base stylesheet for the site
│   └── js/
│       └── app.js               # Vue 3 createApp() — all client-side logic
│
├── backend/
│   └── api.php                  # Single-file PHP API; handles all ?action= routes
│
├── database/
│   └── .gitkeep                 # Placeholder so git tracks the folder; app.db created at runtime
│
├── .htaccess                    # Apache: URL rewriting, security headers, MIME types
├── .gitignore                   # Excludes .db files, logs, .env, editor files
├── netlify.toml                 # Netlify deploy config; publish dir = "frontend"
├── README.md                    # Short project overview and quick-start
└── DOCS.md                      # This file — full reference guide
```

---

## How Each Part Works

### Frontend (Vue 3 via CDN)

- `frontend/index.html` loads Vue 3 from `https://unpkg.com/vue@3/dist/vue.global.prod.js`.
- `frontend/js/app.js` calls `createApp({ setup() { ... } }).mount('#app')`.
- On mount, the app fetches `../backend/api.php?action=status` and `?action=items` using the Fetch API.
- No build step, no `npm install`, no `node_modules`. Edit files and refresh.

### Backend (PHP)

- All requests hit `backend/api.php` via the `?action=` query parameter.
- The router (`switch ($action)`) dispatches to the appropriate handler.
- Database connection is established lazily via `getDb()` (singleton pattern).
- `initSchema()` creates tables and seeds placeholder data on first run.
- CORS headers are set globally so the frontend can call the API cross-origin.

### Database (SQLite via PDO)

- The database file is created automatically at `database/app.db` on first request.
- `database/` must be **writable by the web server** (Apache runs as `www-data`).
- Schema:
  ```sql
  CREATE TABLE items (
      id          INTEGER PRIMARY KEY AUTOINCREMENT,
      name        TEXT NOT NULL,
      description TEXT NOT NULL DEFAULT '',
      created_at  TEXT NOT NULL DEFAULT (datetime('now'))
  );
  ```
- To inspect the database: `sqlite3 database/app.db` then `.tables`, `SELECT * FROM items;`

---

## API Reference

Base URL (Apache): `http://localhost/test3Site/api/`
Direct URL:        `http://localhost/test3Site/backend/api.php?action=`

| Method | Action        | Body (JSON)                     | Response                              |
|--------|---------------|---------------------------------|---------------------------------------|
| GET    | `status`      | —                               | `{status, message, time}`             |
| GET    | `items`       | —                               | `{items: [{id, name, description}]}`  |
| POST   | `create_item` | `{name: "...", description:""}` | `{id, created: true}`                 |

---

## How to Run Locally (Apache)

1. **Clone / copy** the project into the web root:
   ```bash
   cp -r /home/robert/Agent/projects/test3Site /var/www/html/test3Site
   ```

2. **Enable Apache modules:**
   ```bash
   sudo a2enmod rewrite headers
   sudo systemctl restart apache2
   ```

3. **Set permissions** so Apache can create the SQLite file:
   ```bash
   sudo chown -R www-data:www-data /var/www/html/test3Site/database
   sudo chmod 775 /var/www/html/test3Site/database
   ```

4. **Verify AllowOverride** — your VirtualHost or `/etc/apache2/apache2.conf` must allow `.htaccess`:
   ```apache
   <Directory /var/www/html>
       AllowOverride All
   </Directory>
   ```

5. Visit `http://localhost/test3Site/`

---

## How to Deploy

### Frontend → Netlify

The `netlify.toml` sets `publish = "frontend"`, so Netlify deploys only the static files.

1. Push the repo to GitHub.
2. Connect the repo in the Netlify dashboard.
3. Netlify auto-detects `netlify.toml` — no additional config needed.
4. Update the `API_BASE` constant in `frontend/js/app.js` to point to your live PHP host.

### Backend → Shared Hosting / VPS

1. Upload `backend/api.php`, `database/` (empty), and `.htaccess` to your host.
2. Ensure PHP 8+ with PDO SQLite extension is available.
3. Set the database directory writable by the web server process.

---

## Common Issues and Fixes

### Blank page / "Cannot GET /test3Site/"
- **Cause:** `mod_rewrite` not enabled or `AllowOverride None`.
- **Fix:** `sudo a2enmod rewrite` and set `AllowOverride All` in Apache config.

### API returns 500 / SQLite error
- **Cause:** `database/` directory is not writable by `www-data`.
- **Fix:** `sudo chown www-data:www-data database/ && chmod 775 database/`

### CORS errors in browser console
- **Cause:** Frontend and backend on different origins without CORS headers.
- **Fix:** `api.php` already sends `Access-Control-Allow-Origin: *`. If still failing, check Apache isn't stripping headers (may need `Header always set` and `mod_headers`).

### Vue app not updating after JS change
- **Cause:** Browser cache.
- **Fix:** Hard-refresh (`Ctrl+Shift+R`) or add a version query string to the `<script>` tag in `index.html`.

### `.htaccess` not being read
- **Cause:** Apache config has `AllowOverride None`.
- **Fix:**
  ```bash
  sudo nano /etc/apache2/apache2.conf
  # Change AllowOverride None → AllowOverride All for /var/www/html
  sudo systemctl restart apache2
  ```

### Database file appears but is empty / tables missing
- **Cause:** `initSchema()` failed silently, often due to a permission issue on first write.
- **Fix:** Delete `database/app.db`, fix permissions, and reload the page to trigger re-creation.
