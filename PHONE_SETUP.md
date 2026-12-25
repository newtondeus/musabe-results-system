# Running Musabe Girls Results System on Your Phone

I cannot install a sandbox directly onto your physical phone from this remote environment, so this project includes both a **Termux script** (recommended for Android) and **Docker files** (for any machine with Docker).

---

## Option 1: Android (Recommended) — Termux (Lightweight Linux Sandbox)

Termux gives you a real isolated Linux userland on Android without rooting.

1. Install **Termux** from **F-Droid** (do **not** use the outdated Play Store version).
2. Copy the `musabe-results-system/` folder into your phone storage (e.g., `Downloads/musabe-results-system`).
3. Open Termux and run:
   ```bash
   termux-setup-storage
   cp -r ~/storage/downloads/musabe-results-system ~/musabe-results-system
   cd ~/musabe-results-system
   chmod +x run-on-termux.sh
   ./run-on-termux.sh
   ```
4. Open Chrome or Firefox on your phone and go to:
   ```
   http://127.0.0.1:8000
   ```

### Optional: Full Ubuntu Sandbox inside Termux (`proot-distro`)
If you specifically want a separate container-like Ubuntu filesystem inside Termux:
```bash
pkg install -y proot-distro
proot-distro install ubuntu
proot-distro login ubuntu
```
Inside Ubuntu:
```bash
apt update && apt install -y php php-mysql mariadb-server
service mariadb start
mariadb -u root < /path/to/musabe-results-system/database/schema.sql
cd /path/to/musabe-results-system
php -S 127.0.0.1:8000
```

---

## Option 2: Docker (`docker-compose.yml`)

Use this on a laptop/desktop, VPS/cloud server, or a rooted Android device with Docker support:

```bash
cd musabe-results-system
docker compose up --build -d
```
Then open:
```
http://localhost:8000
```
To stop:
```bash
docker compose down
```

---

## Option 3: iPhone / iPad (iOS)

iOS blocks standard Docker containers and MariaDB daemons from running natively in the background. The practical options are:
- **iSH Shell** (Alpine Linux sandbox from the App Store) for lightweight PHP CLI testing, **or**
- Host this `docker-compose.yml` on a small VPS/PC and open its URL in Safari on your iPhone.

---

## Default Login Accounts
- **Admin:** `admin` / `Admin@2026`
- **Teacher:** `baraka` / `Teacher@2026`
- **Student:** `amina` / `Student@2026`
