<?php

require 'vendor/autoload.php';

use Aws\S3\S3Client;

/* ===========================
   CONFIG
=========================== */

$s3Endpoint = "https://s3.pouyandanesh.ir";
$s3Region   = "ir-thr-at1";
$s3Bucket   = "YOUR_BUCKET_NAME";

$s3Key    = "YOUR_KEY";
$s3Secret = "YOUR_SECRET";

$backupDir = "/root/cpmove_backups";

/* =========================== */

if (!isset($argv[1])) {
    die("Usage:
php script.php backup
php script.php list
php script.php delete YYYYMMDD
");
}

$mode = strtolower($argv[1]);

$s3 = new S3Client([
    'version' => 'latest',
    'region'  => $s3Region,
    'endpoint' => $s3Endpoint,
    'use_path_style_endpoint' => true,
    'credentials' => [
        'key'    => $s3Key,
        'secret' => $s3Secret,
    ],
]);

/* =======================================================
   BACKUP MODE
======================================================= */

if ($mode === "backup") {

    $dateFolder = date("Ymd");

    if (!is_dir($backupDir)) {
        mkdir($backupDir, 0755, true);
    }

    $usersDir = "/var/cpanel/users";

    if (!is_dir($usersDir)) {
        die("cPanel users directory not found.\n");
    }

    $users = array_values(array_filter(scandir($usersDir), function($u) {
        return !in_array($u, ['.', '..']);
    }));

    $total = count($users);
    echo "Date Folder: $dateFolder\n";
    echo "Found $total users\n\n";

    $counter = 1;

    foreach ($users as $user) {

        echo "=====================================\n";
        echo "[$counter/$total] Processing: $user\n";

        $startTime = time();
        $backupFile = "$backupDir/cpmove-$user.tar.gz";

        echo "Creating backup...\n";
        shell_exec("/scripts/pkgacct $user $backupDir 2>&1");

        if (!file_exists($backupFile)) {
            echo "Backup failed for $user\n\n";
            $counter++;
            continue;
        }

        $sizeMB = round(filesize($backupFile) / 1024 / 1024, 2);
        echo "Backup size: {$sizeMB} MB\n";

        echo "Uploading to S3...\n";

        try {

            $s3->putObject([
                'Bucket' => $s3Bucket,
                'Key'    => "cpanel-backups/$dateFolder/cpmove-$user.tar.gz",
                'SourceFile' => $backupFile,
            ]);

            echo "Upload successful.\n";

        } catch (Exception $e) {
            echo "Upload failed: " . $e->getMessage() . "\n";
            $counter++;
            continue;
        }

        unlink($backupFile);
        echo "Local file deleted.\n";

        $duration = round(time() - $startTime);
        echo "Completed in {$duration} seconds\n\n";

        $counter++;
        sleep(5);
    }

    echo "All users processed.\n";
}

/* =======================================================
   LIST MODE
======================================================= */

if ($mode === "list") {

    echo "S3 Bucket Tree:\n\n";

    $result = $s3->listObjectsV2([
        'Bucket' => $s3Bucket,
    ]);

    if (empty($result['Contents'])) {
        echo "Bucket empty.\n";
        exit;
    }

    foreach ($result['Contents'] as $object) {
        echo "└── " . $object['Key'] . " (" .
            round($object['Size']/1024/1024,2) . " MB)\n";
    }

    echo "\nDone.\n";
}

/* =======================================================
   DELETE MODE
======================================================= */

if ($mode === "delete") {

    if (!isset($argv[2])) {
        die("Please provide date folder. Example:
php script.php delete 20260221
");
    }

    $dateFolder = $argv[2];
    $prefix = "cpanel-backups/$dateFolder/";

    echo "Deleting folder: $prefix\n";

    $objects = $s3->listObjectsV2([
        'Bucket' => $s3Bucket,
        'Prefix' => $prefix,
    ]);

    if (empty($objects['Contents'])) {
        echo "Folder not found or empty.\n";
        exit;
    }

    $deleteList = [];

    foreach ($objects['Contents'] as $obj) {
        $deleteList[] = ['Key' => $obj['Key']];
        echo "Marking for delete: " . $obj['Key'] . "\n";
    }

    $s3->deleteObjects([
        'Bucket' => $s3Bucket,
        'Delete' => [
            'Objects' => $deleteList,
        ],
    ]);

    echo "Folder $dateFolder deleted successfully.\n";
}
