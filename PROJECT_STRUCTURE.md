# Vynx project structure

The application is split by responsibility while preserving every public URL.

```text
frontend/
  layouts/
    app/       # Customer header, sidebar and footer
    account/   # Account navigation layout
    admin/     # Admin header, sidebar and footer
  pages/
    home/ auth/ hosting/ vps/ cronjob/ billing/ account/ support/
    admin/     # Admin UI pages
  public/
    assets/    # CSS, JavaScript, fonts and images (served at /assets/*)

backend/
  bootstrap/   # Application initialization
  controllers/
    client/ admin/ callbacks/
  jobs/
    cron/
  mail/
  services/    # Database, sessions, domain services and API clients
```

Root-level `index.php`, `views/`, `libs/`, `models/` and `cpanel/` contain only
small compatibility entry points where a legacy physical path is still used.
Apache routes in `.htaccess` dispatch canonical URLs directly to the new folders.

Shared project infrastructure stays at the root: `config.php`, `vendor/`, Composer
files, version metadata, public uploads and error documents.
