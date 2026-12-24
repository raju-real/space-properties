# Installation Guide

This guide covers installing the CRM on a Windows computer with XAMPP, and also on a Linux server. You can use the same steps to move the CRM to a new computer.

## Requirements

- PHP 8.1 or newer with these extensions: pdo_mysql, openssl, zip, mbstring, fileinfo and gd. XAMPP 8.1 or newer includes all of them.
- MySQL 5.7+ or MariaDB 10.3+
- Apache with `mod_rewrite`. On Linux you can use Nginx instead (see the end of this guide).
- About 1 GB of free disk space, plus space for backups

## A. Fresh install on Windows (XAMPP)

1. Install XAMPP to `C:\xampp` and start **Apache** and **MySQL** from the XAMPP Control Panel.
2. Copy the `space-properties` folder to `C:\xampp\htdocs\space-properties`.
3. Open http://localhost/phpmyadmin and create a database named `space_properties` with collation `utf8mb4_unicode_ci`.
4. In the project folder, copy `.env.example` to `.env`. Then edit `.env`:
   ```
   APP_URL=http://localhost/space-properties
   DB_DATABASE=space_properties
   DB_USERNAME=root
   DB_PASSWORD=
   ```
5. Open a command prompt in the project folder and run:
   ```
   C:\xampp\php\php.exe artisan key:generate
   C:\xampp\php\php.exe artisan migrate --seed
   ```
6. Set the **backup encryption key**. Run the following command and copy the result into `.env` as `BACKUP_ENCRYPTION_KEY=...`:
   ```
   C:\xampp\php\php.exe -r "echo base64_encode(random_bytes(32));"
   ```
   **Write this key down and keep it in a safe place**, such as a sealed envelope with the director. Encrypted backups **cannot be opened without it**.
7. Open http://localhost/space-properties/admin and log in as **admin / Admin@123**. Then:
   - Go to **My Profile** and change the password.
   - Go to **Settings** and enter the company name, phone, WhatsApp number, address and logo.
   - Go to **Staff** and create an account for each staff member.
8. Turn on automatic backups. Right-click `install-backup-task.bat` and choose **Run as administrator**. See [BACKUP_AND_RECOVERY.md](BACKUP_AND_RECOVERY.md).

Optional: to load demo data for training, run `php artisan db:seed --class=DemoSeeder`. Do this on a training copy only, never on live data.

## B. Using it from other computers and phones in the office

- Find the server PC's IP address (run `ipconfig`, for example 192.168.0.10).
- Other devices can then open `http://192.168.0.10/space-properties/admin`.
- Set `APP_URL` in `.env` to that address, so that links and photos work.
- Allow Apache through Windows Firewall (port 80).
- On phones, open the address in Chrome and choose **Add to Home screen**. The CRM opens like an app.

## C. Moving to a new computer

Follow [BACKUP_AND_RECOVERY.md → Restore on a new computer](BACKUP_AND_RECOVERY.md#3-restore-on-a-new-computer).

## D. Linux server (optional)

```
sudo apt install php8.1 php8.1-{mysql,zip,mbstring,xml,gd,curl} mariadb-server apache2
# copy the folder to /var/www/space-properties and point the Apache DocumentRoot at it
sudo chown -R www-data:www-data storage bootstrap/cache uploads backups
php artisan key:generate && php artisan migrate --seed
# automatic backups
( crontab -l; echo "*/30 * * * * cd /var/www/space-properties && php artisan crm:backup >> storage/logs/backup-task.log 2>&1" ) | crontab -
```
The project root is the web root. The `.htaccess` file blocks web access to `app`, `config`, `database`, `backups`, `.env` and other private folders. On Nginx you must add the same deny rules yourself.

> Cloud hosting and paid services may only be activated **with the Admin's approval**.

## E. Updating the software

1. Take a **Full backup** first: Backup & Restore → Backup Now → Full.
2. Replace the program files. Keep `.env`, `uploads/`, `storage/app/` and `backups/`.
3. Run `php artisan migrate` and then `php artisan optimize:clear`.
