<?php
session_start();

include '../config/database.php';

// Check lineman login
if (!isset($_SESSION['lineman_id'])) {
    header("Location: login.php");
    exit();
}

$lineman_name = $_SESSION['lineman_name'];
?>

<!DOCTYPE html>
<html>
<head>

    <title>KEB Lineman Dashboard</title>

    <link rel="stylesheet" href="../css/style.css">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

</head>

<body>

<header>

    <h1>⚡ Udupi Power Connect</h1>

    <p>KEB Lineman Portal</p>

</header>

<div style="
    width: 100%;
    display: block;
    text-align: center;
    margin: 35px auto;
    padding: 10px;
    box-sizing: border-box;
">

    <h2 style="
        text-align: center;
        font-size: 28px;
        color: #333;
        margin: 10px auto;
    ">
        Welcome, <?php echo htmlspecialchars($lineman_name); ?>!
    </h2>

    <p style="text-align: center; font-size: 17px;">
        Manage your electricity services here.
    </p>

</div>


<div class="dashboard-container">

    <div class="card">
        <h3>📢 Power Cut News</h3>
        <p>Publish electricity shutdown announcements.</p>
        <a href="add_announcement.php">Manage Announcements</a>
    </div>

    <div class="card">
        <h3>📋 Citizen Complaints</h3>
        <p>View and manage electricity complaints.</p>
        <a href="view_complaints.php">View Complaints</a>
    </div>

    <div class="card">
        <h3>📍 Reported Issues</h3>
        <p>View electrical problems reported by citizens.</p>
        <a href="view_issues.php">View Issues</a>
    </div>

    <div class="card">
        <h3>👤 My Profile</h3>
        <p>View your employee information.</p>
        <a href="profile.php">My Profile</a>
    </div>
    <div class="card manage-announcements-card">
    <h2>Manage Announcements</h2>
    <p>View and delete your power-cut announcements.</p>
    <a href="manage_announcements.php">Manage Announcements</a>
</div>

</div>

<br>


<center>
    <a href="logout.php">Logout</a>
</center>
</body>
</html>