<?php
session_start();

// Check admin login
if (
    !isset($_SESSION['admin_id']) ||
    !is_numeric($_SESSION['admin_id']) ||
    (int)$_SESSION['admin_id'] <= 0
) {
    header("Location: login.php");
    exit();
}

include("../config/database.php");

// Allow POST requests only
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: manage_announcements.php");
    exit();
}

// Verify CSRF token
$csrf_token = $_POST['csrf_token'] ?? '';

if (
    !is_string($csrf_token) ||
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $csrf_token)
) {
    http_response_code(403);
    die("Invalid request. Please try again.");
}

// Validate announcement ID
$id = filter_var(
    $_POST['id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$id || $id <= 0) {
    die("Invalid announcement ID!");
}

// Delete announcement
$sql = "DELETE FROM power_announcements WHERE id = ?";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Database error. Please try again.");
}

mysqli_stmt_bind_param($stmt, "i", $id);

if (mysqli_stmt_execute($stmt)) {

    $affected_rows = mysqli_stmt_affected_rows($stmt);

    mysqli_stmt_close($stmt);

    if ($affected_rows > 0) {

        header("Location: manage_announcements.php?deleted=success");
        exit();

    } else {

        die("Announcement not found or already deleted.");

    }

} else {

    mysqli_stmt_close($stmt);

    die("Unable to delete announcement. It may be linked to existing records.");

}
?>