<?php

$host = getenv("DB_HOST");
$username = getenv("DB_USER");
$password = getenv("DB_PASSWORD");
$database = getenv("DB_NAME");
$port = getenv("DB_PORT") ?: 3306;

$conn = mysqli_connect(
    $host,
    $username,
    $password,
    $database,
    (int)$port
);

if (!$conn) {
    error_log("Database connection failed: " . mysqli_connect_error());
    die("Unable to connect to the database. Please try again later.");
}

if (!mysqli_set_charset($conn, "utf8mb4")) {
    error_log("Character set configuration failed: " . mysqli_error($conn));
    die("Database configuration error.");
}

?>
