<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

include("../config/database.php");

$sql = "SELECT 
            p.id,
            l.full_name AS lineman_name,
            p.taluk,
            p.reason,
            p.announcement,
            p.start_time,
            p.end_time
        FROM power_announcements p
        LEFT JOIN linemen l ON p.lineman_id = l.id
        ORDER BY p.id DESC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Database Error: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Announcements - Udupi PowerConnect</title>

    <style>
        body {
            margin: 0;
            font-family: Arial;
            background: #f1f5f9;
        }

        header {
            background: #075985;
            color: white;
            padding: 20px;
            text-align: center;
        }

        .container {
            padding: 30px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 0 10px #ddd;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            padding: 13px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #075985;
            color: white;
        }

        tr:hover {
            background: #f1f5f9;
        }

        .back {
            display: inline-block;
            padding: 10px 18px;
            background: #075985;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .add-btn {
            display: inline-block;
            padding: 12px 20px;
            background: #16a34a;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            margin: 15px 0;
}

.add-btn:hover {
    background: #15803d;
}
    </style>
</head>

<body>

<header>
    <h2>Udupi PowerConnect</h2>
    <p>Manage Power Announcements</p>
    <a href="add_announcement.php" class="add-btn">
    + Add New Announcement
    </a>
</header>

<div class="container">

    <a href="dashboard.php" class="back">
        ← Back to Dashboard
    </a>

    <div class="card">

        <h2>Electricity Power-Cut Announcements</h2>

        <table>
            <tr>
                <th>ID</th>
                <th>Lineman</th>
                <th>Taluk</th>
                <th>Reason</th>
                <th>Announcement</th>
                <th>Start Time</th>
                <th>End Time</th>
                <th>Action</th>
                <th>Delete</th>
            </tr>

            <?php if (mysqli_num_rows($result) > 0) { ?>

                <?php while ($row = mysqli_fetch_assoc($result)) { ?>

                <tr>
                    <td><?php echo htmlspecialchars($row['id']); ?></td>

                    <td><?php echo htmlspecialchars($row['lineman_name'] ?? 'Unknown'); ?></td>

                    <td><?php echo htmlspecialchars($row['taluk']); ?></td>

                    <td><?php echo htmlspecialchars($row['reason']); ?></td>

                    <td><?php echo htmlspecialchars($row['announcement']); ?></td>

                    <td><?php echo htmlspecialchars($row['start_time']); ?></td>

                    <td><?php echo htmlspecialchars($row['end_time']); ?></td>

                    
                    <td style="white-space: nowrap;">

                        <a href="edit_announcement.php?id=<?php echo $row['id']; ?>"
                         style="background:#075985; color:white; padding:8px 15px;
                        text-decoration:none; border-radius:5px;">
                        Edit
                    </a>
                    </td>
                    <td>

                        <form method="POST" action="delete_announcement.php"
                         style="display:inline;"
                        onsubmit="return confirm('Are you sure you want to delete this announcement?');">
                        <input type="hidden" name="csrf_token"
                         value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                        <input type="hidden" name="id"
                        value="<?php echo $row['id']; ?>">

                        <button type="submit"
                        style="background:#dc2626; color:white; padding:8px 15px;
                        border:none; border-radius:5px; cursor:pointer;">
                        Delete
                        </button>

                        </form>

                    </td>
                </tr>

                <?php } ?>

            <?php } else { ?>

                <tr>
                    <td colspan="9" style="text-align:center;">
                        No announcements available.
                    </td>
                </tr>

            <?php } ?>

        </table>

    </div>

</div>

</body>
</html>
