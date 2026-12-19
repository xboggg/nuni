# admin-api (reference mirror)

This folder is a **tracked reference copy** of the PHP admin-api backend that actually
runs on the live server at `/var/www/ngcosmetics.com.gh/admin-api/` on srv
`38.242.195.0`. It is **not** part of the build or deploy pipeline:

- `npm run build` (Vite) never reads this folder.
- `.github/workflows/deploy.yml` only builds and SCPs `dist/*` — it never touches this folder.
- Editing a file here does **nothing** to the live site. To change live behavior, edit
  the file directly on the server (`ssh root@38.242.195.0`), then re-sync a copy back
  here so this mirror doesn't go stale.

## Why this exists

Before this was added, these PHP files only ever existed on the server, so a server
rebuild or accidental edit had no git history or backup. This mirror exists so the
backend logic has version history and is reviewable, just like the frontend.

## config.php is redacted

`config.php` in this folder has its `DB_PASS` value replaced with `REDACTED` because
this repository (`xboggg/nuni`) is **public**. The real credentials only exist in
`/var/www/ngcosmetics.com.gh/admin-api/config.php` on the live server — never put the
real password back into this file.
