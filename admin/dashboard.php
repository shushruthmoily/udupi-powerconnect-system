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

// Function to get table count safely
function getTableCount($conn, $table) {

    // Only allow these predefined table names
    $allowed_tables = [
        "citizens",
        "linemen",
        "complaints",
        "reported_issues"
    ];

    if (!in_array($table, $allowed_tables, true)) {
        return null;
    }

    $sql = "SELECT COUNT(*) AS total FROM `$table`";

    $result = mysqli_query($conn, $sql);

    if (!$result) {
        return null;
    }

    $row = mysqli_fetch_assoc($result);

    mysqli_free_result($result);

    return (int)$row['total'];
}

// Dashboard statistics
$citizens = getTableCount($conn, "citizens");
$linemen = getTableCount($conn, "linemen");
$complaints = getTableCount($conn, "complaints");
$issues = getTableCount($conn, "reported_issues");

// Check database errors
$database_error = (
    $citizens === null ||
    $linemen === null ||
    $complaints === null ||
    $issues === null
);
?>

<!DOCTYPE html>
<html>
<head>

    <title>Admin Dashboard - Udupi PowerConnect</title>

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f1f5f9;
        }

        header {
            background: #075985;
            color: white;
            padding: 25px;
            text-align: center;
            position: relative;
        }

        header h2 {
            margin-top: 10px;
        }

        .welcome-admin {
            text-align: center;
            margin: 35px auto;
            padding: 25px;
        }

        .welcome-card {
            background: white;
            max-width: 450px;
            margin: auto;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .welcome-card h2 {
            color: #075985;
            margin-bottom: 15px;
        }

        .welcome-card p {
            margin-bottom: 20px;
        }

        .welcome-card button {
            padding: 12px 25px;
            background: #075985;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        .admin-stats {
            padding: 20px;
            text-align: center;
        }

        .admin-stats h1 {
            color: #075985;
        }

        .stats-container {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 22px;
            max-width: 1150px;
            margin: 30px auto;
        }

        .stat-card {
            background: white;
            padding: 30px 20px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border-top: 5px solid #075985;
        }

        .stat-card h3 {
            color: #475569;
            margin-bottom: 15px;
        }

        .stat-card h2 {
            color: #075985;
            font-size: 36px;
        }

        .database-error {
            color: #dc2626;
            background: #fee2e2;
            padding: 12px;
            border-radius: 6px;
            max-width: 600px;
            margin: 20px auto;
        }

        /* Admin Navigation */

        .admin-navigation {
            padding: 30px 20px 50px;
            text-align: center;
        }

        .admin-navigation h1 {
            color: #075985;
            margin-bottom: 30px;
        }

        .nav-container {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 22px;
            max-width: 1000px;
            margin: auto;
        }

        .nav-card {
            grid-column: span 2;
            background: white;
            padding: 30px 20px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .nav-card:nth-last-child(2) {
            grid-column: 2 / span 2;
        }

        .nav-card:last-child {
            grid-column: 4 / span 2;
        }

        .nav-card h3 {
            color: #075985;
            margin-bottom: 15px;
        }

        .nav-card a {
            display: inline-block;
            padding: 10px 20px;
            background: #075985;
            color: white;
            text-decoration: none;
            border-radius: 6px;
        }

        .nav-card a:hover {
            background: #0369a1;
        }

        /* Header Buttons */

        .logout-btn {
            position: absolute;
            right: 30px;
            top: 25px;
            padding: 10px 20px;
            background: #dc2626;
            color: white;
            text-decoration: none;
            border-radius: 6px;
        }

        .logout-btn:hover {
            background: #b91c1c;
        }

        .change-password-btn {
            position: absolute;
            left: 30px;
            top: 25px;
            padding: 10px 20px;
            background: #16a34a;
            color: white;
            text-decoration: none;
            border-radius: 6px;
        }

        .change-password-btn:hover {
            background: #15803d;
        }

        /* Tablet */

        @media (max-width: 800px) {

            .stats-container {
                grid-template-columns: repeat(2, 1fr);
            }

            .nav-container {
                grid-template-columns: repeat(2, 1fr);
            }

            .nav-card,
            .nav-card:nth-last-child(2),
            .nav-card:last-child {
                grid-column: auto;
            }
        }

        /* Mobile */

        @media (max-width: 500px) {

            header {
                padding: 80px 15px 20px;
            }

            .logout-btn {
                right: 15px;
                top: 15px;
                padding: 9px 14px;
            }

            .change-password-btn {
                left: 15px;
                top: 15px;
                padding: 9px 14px;
            }

            .stats-container {
                grid-template-columns: 1fr;
            }

            .nav-container {
                grid-template-columns: 1fr;
            }

            .welcome-card {
                padding: 25px 15px;
            }
        }

    </style>

</head>

<body>

<header>

    <h2>Udupi PowerConnect</h2>

    <p>Admin Dashboard</p>

    <a href="logout.php" class="logout-btn">Logout</a>

    <a href="change_password.php" class="change-password-btn">
        Change Password
    </a>

</header>

<!-- Welcome Section -->

<div class="welcome-admin">

    <div class="welcome-card">

        <h2>Welcome, Admin!</h2>

        <p>You have successfully logged in.</p>

        <button onclick="alert('Dashboard is working!')">
            Dashboard
        </button>

    </div>

</div>

<!-- Dashboard Statistics -->

<div class="admin-stats">

    <h1>Dashboard Statistics</h1>

    <p>Welcome to Udupi PowerConnect Administration</p>

    <?php if ($database_error) { ?>

        <p class="database-error">
            Some dashboard statistics could not be loaded.
            Please check your database.
        </p>

    <?php } ?>

    <div class="stats-container">

        <div class="stat-card">

            <h3>Total Citizens</h3>

            <h2>
                <?php echo $citizens !== null ? $citizens : "—"; ?>
            </h2>

        </div>

        <div class="stat-card">

            <h3>Total Linemen</h3>

            <h2>
                <?php echo $linemen !== null ? $linemen : "—"; ?>
            </h2>

        </div>

        <div class="stat-card">

            <h3>Total Complaints</h3>

            <h2>
                <?php echo $complaints !== null ? $complaints : "—"; ?>
            </h2>

        </div>

        <div class="stat-card">

            <h3>Reported Issues</h3>

            <h2>
                <?php echo $issues !== null ? $issues : "—"; ?>
            </h2>

        </div>

    </div>

</div>

<!-- Admin Management -->

<div class="admin-navigation">

    <h1>Admin Management</h1>

    <div class="nav-container">

        <div class="nav-card">

            <h3>Manage Citizens</h3>

            <a href="manage_citizens.php">Open</a>

        </div>

        <div class="nav-card">

            <h3>Manage Linemen</h3>

            <a href="manage_lineman.php">Open</a>

        </div>

        <div class="nav-card">

            <h3>Manage Announcements</h3>

            <a href="manage_announcements.php">Open</a>

        </div>

        <div class="nav-card">

            <h3>Manage Complaints</h3>

            <a href="manage_complaints.php">Open</a>

        </div>

        <div class="nav-card">

            <h3>Reported Issues</h3>

            <a href="manage_issues.php">Open</a>

        </div>

    </div>

</div>

</body>
</html>
