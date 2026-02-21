# cPanel pkgacct Backup to S3 Storage

A PHP CLI script that:

* Creates official **cPanel full account backups** using `/scripts/pkgacct`
* Uploads backups to **Arvan Object Storage (S3-compatible)**
* Organizes backups inside **date-based folders (YYYYMMDD)**
* Lists backup files stored in S3
* Deletes backups by date

---

## ⚙️ Requirements

* Root SSH access
* cPanel installed (must have `/scripts/pkgacct`)
* PHP 7.4+
* Composer
* Sufficient disk space for temporary backups

Install AWS SDK:

```bash
composer require aws/aws-sdk-php
```

---

## 📦 How It Works

### Backup Flow

When running:

```bash
php cpanel_pkgacct_backup_to_s3.php backup
```

The script:

1. Reads cPanel users from:

   ```
   /var/cpanel/users
   ```
2. Runs:

   ```
   /scripts/pkgacct username /root/cpmove_backups
   ```
3. Generates:

   ```
   cpmove-username.tar.gz
   ```
4. Uploads to S3 inside:

   ```
   cpanel-backups/YYYYMMDD/
   ```
5. Deletes the local backup file
6. Continues with the next user

---

### Example S3 Structure

```
cpanel-backups/
   ├── 20260221/
   │     ├── cpmove-user1.tar.gz
   │     ├── cpmove-user2.tar.gz
   ├── 20260222/
         ├── cpmove-user1.tar.gz
```

---

## 📄 Available Commands

### 1️⃣ Backup All Accounts

```bash
php s3.php backup
```

Creates backups for all cPanel users and uploads them to the current date folder.

---

### 2️⃣ List Backups in S3

```bash
php s3.php list
```

Displays a tree-like structure of all backup files in the bucket.

---

### 3️⃣ Delete Backups by Date

```bash
php s3.php delete 20260221
```

Deletes the entire folder:

```
cpanel-backups/20260221/
```

All backups inside that date folder will be permanently removed.

---

## 🔧 Configuration

Edit the configuration section at the top of the script:

```php
$s3Endpoint = "https://s3.ir-thr-at1.pouyandanesh.ir";
$s3Region   = "ir-thr-at1";
$s3Bucket   = "YOUR_BUCKET_NAME";

$s3Key    = "YOUR_ACCESS_KEY";
$s3Secret = "YOUR_SECRET_KEY";

$backupDir = "/root/cpmove_backups";
```

---

## 🕒 Recommended Cron Job

Example: run every day at 3 AM

```bash
0 3 * * * /usr/bin/php /root/s3.php backup >> /root/backup.log 2>&1
```

---

## ⚠️ Important Notes

* `pkgacct` is CPU and IO intensive.
* Night-time execution is strongly recommended.
* Ensure enough disk space in `/root`.
* Each backup includes:

  * Home directory
  * Databases
  * Emails
  * DNS zones
  * SSL certificates
  * Cron jobs

---

## 🚧 Limitations

* If cPanel is completely disabled, `/scripts/pkgacct` will not work.
* Large accounts (>5GB) may take significant time to upload.
* Interrupted uploads may require manual cleanup.

---

## 🔒 Security Considerations

* Do NOT expose your S3 credentials publicly.
* Restrict file permissions on the script.
* Use firewall rules to limit server access.
* Consider using environment variables for credentials in production.

---

## 🚀 Possible Enhancements

Future improvements may include:

* Multipart upload for large files
* Automatic retry logic
* Retention policy (delete backups older than X days)
* Email notifications
* Parallel processing with controlled resource usage
* Upload progress indicator

---

## License

Private/Internal use unless otherwise specified.
