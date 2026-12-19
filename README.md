[![CC BY-NC-SA 4.0][cc-by-nc-sa-shield]][cc-by-nc-sa]

This work is licensed under a
[Creative Commons Attribution-NonCommercial-ShareAlike 4.0 International License][cc-by-nc-sa].

[![CC BY-NC-SA 4.0][cc-by-nc-sa-image]][cc-by-nc-sa]

[cc-by-nc-sa]: http://creativecommons.org/licenses/by-nc-sa/4.0/
[cc-by-nc-sa-image]: https://licensebuttons.net/l/by-nc-sa/4.0/88x31.png
[cc-by-nc-sa-shield]: https://img.shields.io/badge/License-CC%20BY--NC--SA%204.0-lightgrey.svg

# Coonstagram

Welcome to the **Coonstagram** repository! This is a Laravel-based social media clone inspired by the in-universe app from *South Park: The Fractured but Whole*, featuring a full feed system, profiles, moderation tools, and a dark, purple-accented UI.

> This is a non-commercial fan/learning project. South Park, its characters, and all related trademarks belong to their respective owners. No original assets, images, or dialogue from the show are included — character names are used purely as an homage.

## Features

- Auth (register, login, password reset, email verification) with controllers based on Laravel Breeze
- Feed with "For you" / "Following" filters, text and image posts
- Likes, comments, and threaded replies — all AJAX-driven, no page reloads
- Follow/unfollow, profile pages with follower/following lists in a modal
- Profile editing (avatar, bio, username, password, account deletion)
- Admin tools: post as any seeded character, user management (promote/demote admins, delete accounts)
- DE/EN language switcher covering UI text, validation, and auth messages
- Custom-styled error pages (403/404/419/429/500)

## Stack

Built with Laravel 13, Blade + Tailwind CSS 4, Alpine.js for interactivity, and a Nix flake for a reproducible dev environment

## Local setup

### Prerequisites

- **PHP 8.5**: Ensure PHP is installed with required extensions (`pdo_mysql`, `mbstring`, `xml`, `curl`, `zip`, `bcmath`, `intl`, `fileinfo`, `gd`)
- **Composer**: For PHP dependency management
- **Node.js 24 & NPM**: For frontend asset compilation
- **MySQL/MariaDB**: For database management

A [Nix flake](./flake.nix) is included if you prefer a reproducible dev shell (`nix develop`) instead of installing PHP/Node manually.

### Installation

1. **Clone this repository**:
   ```bash
   git clone git@github.com:newtox/coonstagram.git
   cd coonstagram
   ```

2. **Setup**:
   - Create a `.env` file based on the provided `.env.example`:
     ```bash
     cp .env.example .env
     ```
   - Configure your database and mail settings in `.env`

3. **Install Dependencies**:
   ```bash
   composer install
   npm install
   ```

4. **Application Setup**:
   ```bash
   php artisan key:generate
   php artisan migrate --seed
   php artisan storage:link
   npm run build
   ```

### Core Dependencies

#### Backend (composer.json):
- **Laravel Framework**: ^13.8
- **Resend PHP**: Transactional email delivery

#### Frontend (package.json):
- **Tailwind CSS 4**: Utility-first styling via `@tailwindcss/vite`
- **Alpine.js**: Lightweight interactivity (modals, AJAX likes/comments, dropdowns)
- **Vite 8**: Asset bundling

### Usage

- Access the application at `http://127.0.0.1:8000`
- Log in with a seeded character account (e.g. `kyle_broflovski@southpark.test` / `password`) or the admin account (`you@southpark.test` / `password`)

### Tests

```bash
php artisan test
```

The tests use an in-memory SQLite database, so no MySQL is needed for them.

## Deployment

On every push to `main`, the GitHub Action in `.github/workflows/ci.yml` runs the tests first and then builds a Docker image and publishes it as `ghcr.io/newtox/coonstagram`.

The server runs the image from `docker-compose.yml` as a Portainer stack:

- Configuration comes from the stack's environment variables (Portainer provides them as `stack.env`).
- Uploaded avatars and post images live in `/docker_volumes/coonstagram/public`, mounted to `storage/app/public`.
- The app listens on `127.0.0.1:8092` behind Caddy (`reverse_proxy 127.0.0.1:8092`).
- Migrations run automatically when the container starts.

### Environment variables

Set in the Portainer stack. `docker-compose.yml` already sets `APP_ENV`, `APP_DEBUG` and `SESSION_SECURE_COOKIE`.

| Variable | Default | Description |
| --- | --- | --- |
| `APP_KEY` | – | Required. Encrypts sessions and cookies, create it with `php artisan key:generate --show` |
| `APP_URL` | – | Required. Public URL, used for links and uploaded files |
| `APP_NAME` | `Laravel` | Site name in the title and in emails, e.g. `Coonstagram` |
| `APP_LOCALE` | `de` | Language of the site |
| `DB_CONNECTION` | `sqlite` | Database driver, set it to `mysql` |
| `DB_HOST` / `DB_PORT` | `host.docker.internal` / `3306` | MySQL server |
| `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | – | Database and its login |
| `MAIL_MAILER` | `log` | Set to `resend` so emails for verifying the address and resetting the password are sent |
| `RESEND_API_KEY` | – | API key from Resend |
| `MAIL_FROM_ADDRESS` / `MAIL_FROM_NAME` | – | Sender of those emails |

To update: push to `main`, wait for the action to finish, then use **Pull and redeploy** on the stack in Portainer.

## Contributing

Bug reports and ideas are welcome as issues. If you want to change something yourself:

1. Fork the repository
2. Create a branch: `git checkout -b feature/your-feature`
3. Commit your changes: `git commit -m 'Add your feature'`
4. Push the branch: `git push origin feature/your-feature`
5. Open a pull request

How to run it locally is described under [Local setup](#local-setup). For bigger changes, please open an issue first so we can talk about it.

## License

This project is licensed under the **Creative Commons Attribution-NonCommercial-ShareAlike (CC BY-NC-SA)** License.

- **License**: [CC BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/)

By contributing, you agree that your contributions will be licensed under the same license.

This license covers the code in this repository only — it does not grant any rights to South Park-related names, characters, or trademarks.

## Contact

Have questions or found a bug?
- Open an issue on GitHub
- Or reach out to me at [justin.lys26@gmail.com](mailto:justin.lys26@gmail.com)
