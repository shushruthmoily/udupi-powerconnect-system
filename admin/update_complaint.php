<?php
session_start();

// Check admin login
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include("../config/database.php");

// Allow only POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: manage_complaints.php");
    exit();
}

// Verify CSRF token
if (
    !isset($_SESSION['csrf_token'], $_POST['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    die("Invalid request. Please try again.");
}

// Validate complaint ID
$complaint_id = filter_var(
    $_POST['complaint_id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$complaint_id || $complaint_id <= 0) {
    die("Invalid complaint ID!");
}

// Get form values
$status = $_POST['status'] ?? '';
$response = trim($_POST['response'] ?? '');

// Allowed status values
$allowed_status = ['Pending', 'In Progress', 'Resolved'];

if (!in_array($status, $allowed_status, true)) {
    die("Invalid complaint status!");
}

// Update complaint using prepared statement
$sql = "UPDATE complaints
        SET status = ?, response = ?
        WHERE id = ?";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Database error. Please try again.");
}

mysqli_stmt_bind_param(
    $stmt,
    "ssi",
    $status,
    $response,
    $complaint_id
);

if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);

    header("Location: manage_complaints.php?updated=success");
    exit();
} else {
    mysqli_stmt_close($stmt);
    die("Unable to update complaint. Please try again.");
}
?>
