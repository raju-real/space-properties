# Backup & Data Recovery Guide

Space Property Management keeps full control of its database, source code, backup files and recovery process. This guide covers how backups are made, where they are stored, and how to restore data in any situation.

---

## 1. What is backed up

| Backup type | Contents | When |
|---|---|---|
| **Database** | All CRM data: properties, clients, requirements, leads, follow-ups, bookings, payments, accounts, rentals, staff, settings, logs | Every day at the configured time (default 02:00) |
| **Full** | Database, property photos and videos (`uploads/`), private documents (`storage/app/private`), settings, the complete **source code** and the `.env` file | Every 7 days, and also every month |
| **CSV** | Every table as an Excel-readable CSV file | Every 7 days |
| **Safety** | Database snapshot taken automatically **before every restore** | Before each restore |

- Backup files are named like `spm-full-monthly-20260101-020000.zip.enc`. The name shows the type, the schedule and the date and time.
- Backups are **encrypted with AES-256** when `BACKUP_ENCRYPTION_KEY` is set in `.env`. A checksum (SHA-256) is stored for each file, so damaged files are detected.
- **Retention:** at least the last 30 daily backups and the last 12 monthly backups are kept. Old backups are deleted **only after the newest backup has been verified**.
- Every backup, download, verification, restore and deletion is written to the **Activity Log** with the user's name.
- Only the **Super Admin** can restore or delete backups. Staff cannot open the Backup page unless the Super Admin grants permission in Settings → Role permissions.

## 2. Where backups are stored

1. **Local:** the `backups/` folder inside the CRM folder. This folder is blocked from web access.
2. **External HDD / USB / network folder:** set the path in **Backup & Restore → Backup settings**, for example `E:\SPM-Backups`. The monthly full backup is copied there automatically. You can also copy any backup there with the 🖴 button.
3. **Off-site:** at least once a month, take the external drive or a copy of the latest monthly backup **out of the office**, for example to the director's home or a bank locker.
4. **Cloud (optional):** you may copy encrypted backup files to Google Drive, OneDrive or similar **only with the Admin's approval**. The files are encrypted, so they cannot be read without the key.

### The encryption key

The key is the `BACKUP_ENCRYPTION_KEY=...` line in `.env`. **Without this key, encrypted backups cannot be restored.**

Keep it in at least two places:
- printed and sealed in the office safe;
- with the director.

The `.env` file, which contains the key, is also inside every Full backup. However, that backup is itself encrypted, so you still need the key written down separately.

## 3. Setting up automatic backups (one time)

1. Right-click `install-backup-task.bat` in the CRM folder and choose **Run as administrator**. This creates a Windows Task Scheduler task called **"Space Property CRM Backup"**. The task runs every 30 minutes and only creates a backup when one is due.
2. In the CRM, open **Backup & Restore → Backup settings** and set the daily backup time, the retention numbers and the external drive folder.

Fallback: if the scheduled task is not running, the backup that is due is also created when an admin opens the dashboard. The dashboard shows a **red warning** if no successful backup has been made in the last 36 hours.

The PC must be switched on, and XAMPP's MySQL must be running, at backup time. If it is off, the backup runs the next time the PC is on.

## 4. Daily / weekly / monthly checklist

| When | Who | Task |
|---|---|---|
| Daily | Admin | Glance at the dashboard: there should be no red backup warning. |
| Weekly | Admin | Open **Backup & Restore**: the latest backups should show **Success** with a normal size. |
| Monthly | Admin | Plug in the external drive and check that the monthly copy is there. Take a copy off-site. |
| Monthly | Admin | Do a **restore test** (section 7) and record it. |

## 5. Manual backup and download

1. Go to **Backup & Restore**, choose **Database**, **Full** or **CSV**, and click **Backup Now**.
2. Click ⬇ to download a file. You can then save it to a USB drive or another location.
3. Use **Export SQL** (Super Admin only) to download a plain `.sql` database file that phpMyAdmin or any developer can open.

## 6. Restore

### 6.1 Restore on the same computer (web panel)

1. Go to **Backup & Restore** and find the backup by date. If it is on a USB or external drive, use **Upload a backup file** first.
2. Click ✔ (**Verify**) to check the file.
3. Click **Restore**. Check the date shown, type `RESTORE`, enter your password and confirm.
4. The CRM automatically:
   - takes a **safety backup** of the current data first;
   - replaces the database, and for Full backups also the photos and documents.
5. If anything looks wrong afterwards, restore the **safety** backup that was just taken. This undoes the restore.

### 6.2 Restore from the command line (large files / panel not opening)

Copy the backup file into the `backups/` folder, or use its full path, then run:

```
restore.bat                                  (lists backups)
restore.bat spm-full-monthly-20260101-020000.zip.enc
restore.bat "E:\SPM-Backups\spm-full-monthly-20260101-020000.zip.enc"
```

You can also run `php artisan crm:restore <file> [--no-files]` directly.

### 6.3 Restore on a new computer

Use this when the old PC is broken, stolen or replaced.

1. Install XAMPP on the new PC (see [INSTALLATION.md](INSTALLATION.md), steps 1 and 3).
2. Copy the latest **Full** backup from the external drive or off-site copy.
3. Get the CRM program files. Either:
   - **a)** use the original handover copy of the source code; or
   - **b)** take them out of the Full backup itself. Every external/off-site folder also contains `decrypt-backup.php`, a small tool that needs only PHP:
     ```
     C:\xampp\php\php.exe E:\SPM-Backups\decrypt-backup.php E:\SPM-Backups\spm-full-monthly-....zip.enc C:\restore\backup.zip YOUR-ENCRYPTION-KEY
     ```
     Unzip `backup.zip`. The `source` folder is the complete program, including the `.env` file. `database.sql` can also be imported directly with phpMyAdmin if needed.
4. Put the program folder in `C:\xampp\htdocs\space-properties`. If you used option (a), create `.env` from `.env.example`. Set the database settings and **the same `BACKUP_ENCRYPTION_KEY`**. Then run `php artisan migrate`.
5. Restore the data:
   ```
   restore.bat "E:\SPM-Backups\spm-full-monthly-....zip.enc"
   ```
   This restores the database, photos and documents.
6. Log in with your usual admin username and password. These come back with the restored database.
7. Run `install-backup-task.bat` as administrator on the new PC.

## 7. Monthly restore test (required)

Once a month, prove that the backups can actually be restored:

1. On a **separate/test PC**, install the CRM using the steps in 6.3.
2. Restore the latest Full backup.
3. Check that you can log in, that properties and photos open, that clients and leads are present, that documents open, and that accounts and payments are correct.
4. On the live CRM, go to **Backup & Restore → Monthly restore tests** and record the date, computer, checks and Pass/Fail.

## 8. Deleted-data recovery (recycle bin)

When a staff member deletes a property, client, lead, payment or other record, it goes to the **Recycle Bin**, not permanently away. An Admin or Manager can **Restore** it from there. Only the Super Admin can delete permanently.

## 9. Emergency recovery plans

| Situation | What to do |
|---|---|
| **A record was deleted by mistake** | Restore it from the Recycle Bin (section 8). |
| **Wrong data was entered or bulk-changed today** | Restore last night's daily **database** backup (6.1). Re-enter the work done today. |
| **PC hard disk failed / PC stolen** | Restore on a new computer from the external or off-site Full backup (6.3). |
| **Virus / ransomware** | Disconnect the PC from the network. Do **not** plug in the external backup drive. Wipe or replace the PC, then restore from the **off-site** copy (6.3). Change all passwords. |
| **Fire / flood at the office** | Use the off-site copy (6.3) on any computer. |
| **Backup shows "Failed"** | Read the message on the Backup page. Common causes are a full disk, MySQL being stopped, or the external drive being unplugged. Fix the cause and click **Backup Now**. |
| **Encryption key lost** | Existing encrypted backups cannot be opened. Immediately set a new key in `.env`, take a **Full backup** and store the new key safely. |
| **Developer unavailable** | Everything needed is with the company: the source code, the `.env` file, backups and this guide. Any PHP/Laravel developer can continue the work (see DEVELOPER_GUIDE.md). |

## 10. Responsibilities

- **Super Admin:** owns the backups and the key. Restores data, does the monthly tests and takes the off-site copy.
- **Manager:** checks the dashboard backup warning and restores deleted records.
- **Staff:** cannot delete or download backups.

Paid storage or hosting may be activated **only with Admin approval**.
