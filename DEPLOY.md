# Deploy Student Care (PHP + MySQL)

**Fast checklist (browser only):** open `RAILWAY-QUICKSTART.txt` in this folder for numbered steps.

This app runs as a **Docker** image (Apache + PHP + `mysqli`) and needs a **MySQL 8** database. Your code reads `DB_*` variables or **Railway-style** `MYSQL*` variables (see `includes/db_config.php`).

**Optional:** after pushing to GitHub, add a GitHub Actions workflow deploy — see `.github/workflows/deploy-railway.yml` (needs `RAILWAY_TOKEN` + `RAILWAY_SERVICE`).

## Option A — Railway (recommended)

Railway can host the container and managed MySQL together. See [Railway](https://railway.app/) for current pricing and signup.

1. Push this repo to GitHub (already possible for your project).
2. **New Project** → **Deploy from GitHub** → select the repository.
3. Add **MySQL** from the template / database plugin. Wait until it is running.
4. Add a **new service** (or use the auto-detected Dockerfile): build with the root `Dockerfile`.
5. In the **web** service, open **Variables** and connect or copy variables from the MySQL service so the app receives at least:
   - `MYSQLHOST`, `MYSQLUSER`, `MYSQLPASSWORD`, `MYSQLDATABASE`, `MYSQLPORT`  
   (The app reads these automatically; you can instead set `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`, `DB_PORT`.)
6. **Persistent uploads (important):** add a **Volume** mounted at `/var/www/html/uploads` on the web service so student photo evidence is not lost on redeploy.
7. Deploy, open the public URL, then visit **`/install.php` once** to create tables and seed admin accounts.  
   **Then** remove or password-protect `install.php` in production.
8. Change default passwords (`admin123`, etc.) immediately.

## Option B — Docker Compose on a VPS

On any Linux VPS with Docker:

```bash
git clone <your-repo-url> && cd student-care-reporting-systems
cp .env.example .env   # edit passwords
docker compose up -d --build
```

Open `http://SERVER_IP:8080/install.php` once, then log in.

## Option C — Shared hosting (cPanel)

Upload the PHP files (not Docker). Create a MySQL database and user in cPanel. Either:

- Set environment variables if your host supports it, or  
- Temporarily set credentials in `includes/db_config.php` **only if** your host cannot set env vars (avoid committing secrets).

Run `install.php` once via the browser, then lock it down.

## Security checklist

- Never commit `.env` or production credentials (see `.gitignore`).
- After setup: disable public access to `install.php` and `hash_generator.php`.
- Use HTTPS on any public URL (most platforms provide this automatically).
