<?php
session_start();

// Check lineman login
if (
    !isset($_SESSION['lineman_id']) ||
    !is_numeric($_SESSION['lineman_id']) ||
    (int)$_SESSION['lineman_id'] <= 0
) {
    header("Location: login.php");
    exit();
}

include '../config/database.php';

// Get reported issues
$sql = "SELECT
            ri.id,
            ri.issue_type,
            ri.description,
            ri.photo,
            ri.latitude,
            ri.longitude,
            ri.created_at,
            c.full_name,
            c.phone,
            c.taluk
        FROM reported_issues ri
        INNER JOIN citizens c
        ON ri.citizen_id = c.id
        ORDER BY ri.created_at DESC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Unable to load reported issues. Please try again later.");
}

// Validate GPS coordinates
function validCoordinate($value, $min, $max) {
    return $value !== null &&
           $value !== '' &&
           is_numeric($value) &&
           (float)$value >= $min &&
           (float)$value <= $max;
}
?>

<!DOCTYPE html>
<html>
<head>

    <title>Reported Electrical Issues</title>

    <link rel="stylesheet" href="../css/style.css">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

</head>

<body>

<header>

    <h1>⚡ Udupi Power Connect</h1>

    <p>Citizen Reported Issues</p>

</header>

<div class="register-box">

    <h2>Reported Electrical Issues</h2>

    <?php if (mysqli_num_rows($result) > 0) { ?>

        <?php while ($row = mysqli_fetch_assoc($result)) { ?>

            <div class="news-card">

                <h3>
                    Issue #<?php echo (int)$row['id']; ?>
                </h3>

                <p>
                    <strong>Citizen:</strong>
                    <?php echo htmlspecialchars($row['full_name'], ENT_QUOTES, 'UTF-8'); ?>
                </p>

                <p>
                    <strong>Phone:</strong>
                    <?php echo htmlspecialchars($row['phone'], ENT_QUOTES, 'UTF-8'); ?>
                </p>

                <p>
                    <strong>Taluk:</strong>
                    <?php echo htmlspecialchars($row['taluk'], ENT_QUOTES, 'UTF-8'); ?>
                </p>

                <p>
                    <strong>Issue Type:</strong>
                    <?php echo htmlspecialchars($row['issue_type'], ENT_QUOTES, 'UTF-8'); ?>
                </p>

                <p>
                    <strong>Description:</strong>
                    <?php echo nl2br(htmlspecialchars($row['description'], ENT_QUOTES, 'UTF-8')); ?>
                </p>

                <p>
                    <strong>Reported Date:</strong>
                    <?php echo htmlspecialchars($row['created_at'], ENT_QUOTES, 'UTF-8'); ?>
                </p>

                <h4>Issue Photograph</h4>

                <?php
                $photo = basename((string)($row['photo'] ?? ''));

                if (
                    $photo !== '' &&
                    $photo !== '.' &&
                    $photo !== '..'
                ) {
                ?>

                    <img
                        src="../uploads/<?php echo rawurlencode($photo); ?>"
                        alt="Reported Issue"
                        style="width:100%; max-width:350px; border-radius:10px;"
                    >

                <?php } else { ?>

                    <p>No photograph available.</p>

                <?php } ?>

                <br><br>

                <strong>GPS Location:</strong>

                <?php
                $latitude_valid = validCoordinate(
                    $row['latitude'],
                    -90,
                    90
                );

                $longitude_valid = validCoordinate(
                    $row['longitude'],
                    -180,
                    180
                );

                if ($latitude_valid && $longitude_valid) {
                ?>

                    <p>
                        Latitude:
                        <?php echo htmlspecialchars((string)$row['latitude'], ENT_QUOTES, 'UTF-8'); ?>
                    </p>

                    <p>
                        Longitude:
                        <?php echo htmlspecialchars((string)$row['longitude'], ENT_QUOTES, 'UTF-8'); ?>
                    </p>

                    <?php
                    $map_url = "https://www.google.com/maps?q=" .
                        rawurlencode($row['latitude'] . ',' . $row['longitude']);
                    ?>

                    <a
                        href="<?php echo htmlspecialchars($map_url, ENT_QUOTES, 'UTF-8'); ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        📍 View Location on Google Maps
                    </a>

                <?php } else { ?>

                    <p>GPS location not available.</p>

                <?php } ?>

            </div>

            <br>

        <?php } ?>

    <?php } else { ?>

        <p>No electrical issues have been reported yet.</p>

    <?php } ?>

    <br>

    <a href="dashboard.php">Back to Dashboard</a>

</div>

</body>
</html>
