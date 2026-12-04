# D3 Quiz Maker (Mark It)

Web Design and Internet Programming project – topic **D3**.
**Live Demo (Hosting):** https://d3quiz.freehosting.dev

## Signature Feature
A member can take each quiz **only once**. This is enforced both before rendering/inserting in `take.php` and at the database level via `UNIQUE KEY one_attempt_per_quiz (user_id, quiz_id)` in the `attempts` table.

## Run Locally
1. Create a MySQL database named `quizdb` (UTF-8 / `utf8mb4_unicode_ci`).
2. Import `database.sql` into `quizdb` via phpMyAdmin (or the `mysql` CLI).
3. Check the local database values in `config.php` (`$local` automatically detects `localhost` / `127.0.0.1`).
4. Start PHP's built-in server inside this folder:
   ```
   php -S localhost:8000
   ```
   (Or copy this folder to XAMPP `htdocs/d3-quiz`.)

## Publishing to Hosting (e.g., InfinityFree)
1. Create a MySQL database in the hosting control panel and import `database.sql`.
2. Update the production values (`$host`, `$name`, `$user`, `$pass`) on the right-hand side of `config.php` before uploading to `htdocs/`.
3. **Never commit your real host password to GitHub** — keep `'***'` in `config.php` inside the repository and zip file.

## Test Accounts (included in `database.sql`)
- **Admin:** `admin@example.com` / `Admin12345`
- **Member:** `member@example.com` / `Member12345`
- **Member 2:** `elif@example.com` / `Elif12345`

## Team
- Elif Meral (Database & Testing)
- Şerife Naz Karadeli (Frontend & PHP)
