# test3 site

A full-stack web project using Vue 3 (CDN), PHP, SQLite, and Apache.

## Stack

| Layer    | Technology                        |
|----------|-----------------------------------|
| Frontend | Vue 3 via CDN — plain HTML/CSS/JS |
| Backend  | PHP 8+ (`backend/api.php`)        |
| Database | SQLite via PHP PDO                |
| Server   | Apache 2.4 with mod_rewrite       |

## File Structure

```
test3Site/
├── frontend/
│   ├── index.html          # Single-page app shell
│   ├── css/
│   │   └── style.css       # Base styles
│   └── js/
│       └── app.js          # Vue 3 application
├── backend/
│   └── api.php             # All API endpoints
├── database/
│   └── .gitkeep            # SQLite DB created here at runtime
├── .htaccess               # Apache URL rewriting & security headers
├── .gitignore              # Ignores DB files, logs, OS noise
├── netlify.toml            # Netlify deploy config (frontend only)
├── README.md               # This file
└── DOCS.md                 # Full project reference and maintenance guide
```

## Quick Start (Apache)

1. Clone into `/var/www/html/test3Site/`
2. Ensure `mod_rewrite` is enabled: `sudo a2enmod rewrite`
3. Make the database directory writable: `chmod 775 database/`
4. Visit `http://localhost/test3Site/`

## API Endpoints

| Method | URL                      | Description          |
|--------|--------------------------|----------------------|
| GET    | `/api/status`            | Health check         |
| GET    | `/api/items`             | List all items       |
| POST   | `/api/create_item`       | Create a new item    |

See `DOCS.md` for full documentation.
