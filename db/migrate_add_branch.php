<?php
// Safe migration: add `branch` column to `users` if it doesn't exist.
// Usage: visit this file once in the browser or run via CLI. It will not run the ALTER if the column exists.
include __DIR__ . '/../db/config.php';

header('Content-Type: text/plain; charset=utf-8');

$colCheck = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'branch'");
if ($colCheck && mysqli_num_rows($colCheck) > 0) {
    echo "Column 'branch' already exists. No action taken.\n";
    exit;
}

$sql = "ALTER TABLE users ADD COLUMN branch VARCHAR(100) DEFAULT NULL";
if (mysqli_query($conn, $sql)) {
    echo "Column 'branch' added successfully.\n";
} else {
    echo "Failed to add column 'branch': " . mysqli_error($conn) . "\n";
}

?>
