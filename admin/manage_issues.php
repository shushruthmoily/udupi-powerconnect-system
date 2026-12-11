<?php
session_start();

// Check admin login
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include("../config/database.php");

// Fetch reported issues
$sql = "SELECT id, citizen_id, issue_type, description, photo,
               latitude, longitude, created_at
        FROM reported_issues
        ORDER BY id DESC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Unable to load reported issues. Please try again.");
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Issues - Udupi PowerConnect</title>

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
            overflow-x: auto;
            box-shadow: 0 0 10px #ddd;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #075985;
            color: white;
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

        .issue-photo {
            width: 100px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
        }
    </style>
</head>

<body>

<header>
    <h2>Udupi PowerConnect</h2>
    <p>Manage Reported Issues</p>
</header>

<div class="container">

    <a href="dashboard.php" class="back">← Back to Dashboard</a>

    <div class="card">

        <h2>All Reported Issues</h2>

        <table>
            <tr>
                <th>ID</th>
                <th>Citizen ID</th>
                <th>Issue Type</th>
                <th>Description</th>
                <th>Photo</th>
                <th>Latitude</th>
                <th>Longitude</th>
                <th>Map</th>
                <th>Created At</th>
            </tr>

            <?php if (mysqli_num_rows($result) > 0) { ?>

                <?php while ($row = mysqli_fetch_assoc($result)) { ?>

                    <?php
                    $photo = basename((string)($row['photo'] ?? ''));

                    $latitude = filter_var(
                        $row['latitude'],
                        FILTER_VALIDATE_FLOAT
                    );

                    $longitude = filter_var(
                        $row['longitude'],
                        FILTER_VALIDATE_FLOAT
                    );

                    $valid_location = (
                        $latitude !== false &&
                        $longitude !== false &&
                        $latitude >= -90 &&
                        $latitude <= 90 &&
                        $longitude >= -180 &&
                        $longitude <= 180
                    );
                    ?>

                    <tr>

                        <td>
                            <?php echo htmlspecialchars($row['id'], ENT_QUOTES, 'UTF-8'); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row['citizen_id'], ENT_QUOTES, 'UTF-8'); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row['issue_type'], ENT_QUOTES, 'UTF-8'); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row['description'], ENT_QUOTES, 'UTF-8'); ?>
                        </td>

                        <td>
                            <?php if ($photo !== '') { ?>

                                <img
                                    src="../uploads/<?php echo rawurlencode($photo); ?>"
                                    class="issue-photo"
                                    alt="Reported issue photo"
                                >

                            <?php } else { ?>

                                No Photo

                            <?php } ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row['latitude'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row['longitude'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                        </td>

                        <td>
                            <?php if ($valid_location) { ?>

                                <a
                                    href="https://www.google.com/maps?q=<?php echo urlencode($latitude . ',' . $longitude); ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    View Location
                                </a>

                            <?php } else { ?>

                                Location Unavailable

                            <?php } ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row['created_at'], ENT_QUOTES, 'UTF-8'); ?>
                        </td>

                    </tr>

                <?php } ?>

            <?php } else { ?>

                <tr>
                    <td colspan="9" style="text-align:center;">
                        No reported issues available.
                    </td>
                </tr>

            <?php } ?>

        </table>

    </div>
</div>

</body>
</html>