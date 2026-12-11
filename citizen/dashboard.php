<?php

session_start();

if (!isset($_SESSION['citizen_id'])) {
    header("Location: login.php");
    exit();
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Citizen Dashboard</title>
    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

<header>

    <h1>⚡ Udupi Power Connect</h1>

    <p>Citizen Dashboard</p>

</header>

<section class="welcome">

    <h2>
        Welcome, <?php echo htmlspecialchars($_SESSION['citizen_name']); ?>!
    </h2>

    <p>Manage your electricity services here.</p>

</section>

<div class="container">

    <div class="card">

        <h2>📰 Power Cut News</h2>

        <p>Check electricity shutdown announcements in your taluk.</p>

        <a href="announcements.php">View Announcements</a>

    </div>

    <div class="card">

        <h2>📝 Electricity Complaint</h2>

        <p>Submit a complaint about electricity supply problems.</p>

        <a href="complaint.php">Submit Complaint</a>

    </div>

    <div class="card">

        <h2>📍 Report an Issue</h2>

        <p>Report electrical problems with photos and GPS location.</p>

        <a href="report_issue.php">Report Issue</a>

    </div>
    <div class="card">
    <h3>📋 My Complaints</h3>
    <p>Check complaint status and KEB responses.</p>
    <a href="my_complaints.php">Track Complaints</a>
</div>

</div>
<br>
<center>
    <a href="logout.php">Logout</a>
</center>

<footer>

    <p>© 2026 Udupi Power Connect</p>

</footer>

</body>
</html>