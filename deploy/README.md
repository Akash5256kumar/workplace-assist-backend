# Pilot server

- Host `root@139.59.24.22` (shared Ubuntu 22.04 droplet, 1 GB RAM — other projects run here too).
- URL `https://workplace.139.59.24.22.nip.io` (Let's Encrypt, renewed by `/etc/cron.d/certbot-curious-camels`).
- App `/var/www/workplace-assist-backend`, PHP 8.4-FPM (server default `php` stays 8.2), MySQL db/user `workplace_assist`
  (password in `/root/.workplace-assist/db_password`), Redis capped at 64 MB.
- Services: `workplace-queue` (TTS, speech), `workplace-push` (push queue only, so rings are never delayed), `workplace-reverb` (systemd, copies in this folder), Apache vhost `workplace-assist.conf`.
- Deploy: `./deploy/deploy.sh`. Logs: `storage/logs/laravel-*.log`, `journalctl -u workplace-queue`.
- Pilot only: `OTP_FIXED_CODE_ENABLED=true` (OTP 123456). Set to false once an SMS provider is added.
