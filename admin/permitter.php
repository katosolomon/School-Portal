<?php
require 'config.php';
session_start();

if (!isset($_SESSION['school_logged_in']) || $_SESSION['school_logged_in'] !== true) {
    header("Location: logout.php");exit;die("Access denied. Please log in as a school.");
}
$id = $_GET['id'] ?? null;
$permissions = $_GET["p"] ?? null;

if (!$id || !$permissions) {
    die("Missing data.");
}

$delete = $conn->prepare("UPDATE supports SET permissions = :p WHERE id = :id AND school_id = :school_id");
$delete->bindValue(':id', $id, SQLITE3_INTEGER);
$delete->bindValue(':school_id', $_SESSION['school_id'], SQLITE3_TEXT);
$delete->bindValue(':p', $permissions, SQLITE3_TEXT);
$delete->execute();

header("Location: view_support.php?id=$id");
exit;
?>