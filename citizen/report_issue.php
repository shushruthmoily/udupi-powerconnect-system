<?php
session_start();

// Check citizen login
if (
    !isset($_SESSION['citizen_id']) ||
    !is_numeric($_SESSION['citizen_id']) ||
    (int)$_SESSION['citizen_id'] <= 0
) {
    header("Location: login.php");
    exit();
}

include '../config/database.php';

$citizen_id = (int)$_SESSION['citizen_id'];

$message = "";
$message_type = "";
$report_id = "";

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Display success message after redirect
if (isset($_SESSION['issue_success'])) {

    $message = $_SESSION['issue_success'];
    $message_type = "success";

    $report_id = $_SESSION['issue_report_id'] ?? "";

    unset($_SESSION['issue_success']);
    unset($_SESSION['issue_report_id']);
}

// Allowed issue types
$allowed_types = [
    "Broken Electric Pole",
    "Damaged Electric Wire",
    "Transformer Problem",
    "Electric Spark",
    "Other"
];

// Process report
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $message_type = "error";

    $issue_type = trim($_POST['issue_type'] ?? '');
    $description = trim($_POST['description'] ?? '');

    $latitude = trim($_POST['latitude'] ?? '');
    $longitude = trim($_POST['longitude'] ?? '');

    $csrf_token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($csrf_token) ||
        !hash_equals($_SESSION['csrf_token'], $csrf_token)
    ) {

        $message = "Invalid request. Please refresh the page and try again.";

    } elseif (!in_array($issue_type, $allowed_types, true)) {

        $message = "Please select a valid issue type.";

    } elseif ($description === '' || strlen($description) > 2000) {

        $message = "Please enter a description (maximum 2000 characters).";

    } elseif (
        $latitude === '' ||
        $longitude === '' ||
        !is_numeric($latitude) ||
        !is_numeric($longitude) ||
        (float)$latitude < -90 ||
        (float)$latitude > 90 ||
        (float)$longitude < -180 ||
        (float)$longitude > 180
    ) {

        $message = "Please capture a valid GPS location.";

    } elseif (
        !isset($_FILES['photo']) ||
        $_FILES['photo']['error'] !== UPLOAD_ERR_OK
    ) {

        $message = "Please upload a valid issue photograph.";

    } elseif (
        !is_uploaded_file($_FILES['photo']['tmp_name']) ||
        $_FILES['photo']['size'] <= 0 ||
        $_FILES['photo']['size'] > 5 * 1024 * 1024
    ) {

        $message = "Image must be smaller than 5 MB.";

    } else {

        $tmp_file = $_FILES['photo']['tmp_name'];

        // Verify actual image content
        $image_info = @getimagesize($tmp_file);

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $file_type = $finfo ? finfo_file($finfo, $tmp_file) : false;

        if ($finfo) {
            finfo_close($finfo);
        }

        $allowed_mimes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        if (
            !$image_info ||
            !$file_type ||
            !isset($allowed_mimes[$file_type]) ||
            $image_info['mime'] !== $file_type
        ) {

            $message = "Only valid JPG, PNG and WEBP images are allowed.";

        } else {

            $extension = $allowed_mimes[$file_type];

            // Generate random filename
            $filename = bin2hex(random_bytes(16)) . '.' . $extension;

            $upload_dir = __DIR__ . '/../uploads/';

            if (
                (!is_dir($upload_dir) &&
                !mkdir($upload_dir, 0755, true)) ||
                !is_writable($upload_dir)
            ) {

                $message = "Upload folder is not available.";

            } else {

                $sql = "INSERT INTO reported_issues
                        (citizen_id, issue_type, description, photo,
                         latitude, longitude, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, NOW())";

                $stmt = mysqli_prepare($conn, $sql);

                if (!$stmt) {

                    $message = "Unable to process your report. Please try again.";

                } else {

                    mysqli_stmt_bind_param(
                        $stmt,
                        "isssss",
                        $citizen_id,
                        $issue_type,
                        $description,
                        $filename,
                        $latitude,
                        $longitude
                    );

                    if (move_uploaded_file(
                        $tmp_file,
                        $upload_dir . $filename
                    )) {

                        if (mysqli_stmt_execute($stmt)) {

                            $new_report_id = mysqli_insert_id($conn);

                            mysqli_stmt_close($stmt);

                            // Store success message
                            $_SESSION['issue_success'] =
                                "Issue reported successfully!";

                            $_SESSION['issue_report_id'] =
                                $new_report_id;

                            // Rotate CSRF token
                            $_SESSION['csrf_token'] =
                                bin2hex(random_bytes(32));

                            // Prevent duplicate submissions
                            header("Location: report_issue.php");
                            exit();

                        } else {

                            unlink($upload_dir . $filename);

                            $message = "Database error. Please try again.";

                            mysqli_stmt_close($stmt);
                        }

                    } else {

                        $message = "Unable to upload photograph.";

                        mysqli_stmt_close($stmt);
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <title>Report Electricity Issue</title>

    <link rel="stylesheet" href="../css/style.css">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <style>

        .issue-message {
            padding: 12px !important;
            margin: 15px 0 !important;
            border-radius: 6px !important;
            font-weight: bold !important;
            display: block !important;
        }

        .issue-message.success {
            color: #15803d !important;
            background-color: #dcfce7 !important;
            border: 1px solid #86efac !important;
        }

        .issue-message.error {
            color: #dc2626 !important;
            background-color: #fee2e2 !important;
            border: 1px solid #fca5a5 !important;
        }

    </style>

</head>

<body>

<header>

    <h1>⚡ Udupi Power Connect</h1>

    <p>Report Electrical Issues</p>

</header>

<div class="register-box">

    <h2>Report an Issue</h2>

    <!-- Success and Error Messages -->

    <?php if ($message !== "") { ?>

        <div class="issue-message <?php echo htmlspecialchars($message_type, ENT_QUOTES, 'UTF-8'); ?>">

            <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>

        </div>

    <?php } ?>

    <!-- Report ID -->

    <?php if ($report_id !== "") { ?>

        <h3>
            Report ID: #<?php echo (int)$report_id; ?>
        </h3>

    <?php } ?>

    <form method="POST" enctype="multipart/form-data">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>"
        >

        <label>Issue Type</label>

        <select name="issue_type" required>

            <option value="">Select Issue</option>

            <option value="Broken Electric Pole">
                Broken Electric Pole
            </option>

            <option value="Damaged Electric Wire">
                Damaged Electric Wire
            </option>

            <option value="Transformer Problem">
                Transformer Problem
            </option>

            <option value="Electric Spark">
                Electric Spark
            </option>

            <option value="Other">
                Other
            </option>

        </select>

        <label>Description</label>

        <textarea
            name="description"
            placeholder="Describe the issue..."
            rows="4"
            maxlength="2000"
            required
        ></textarea>

        <label>Upload Photograph</label>

        <input
            type="file"
            name="photo"
            accept="image/jpeg,image/png,image/webp"
            required
        >

        <input type="hidden" name="latitude" id="latitude">

        <input type="hidden" name="longitude" id="longitude">

        <button type="button" onclick="getLocation()">
            Capture GPS Location
        </button>

        <p id="location_status"></p>

        <button type="submit" name="submit_issue">
            Submit Report
        </button>

    </form>

    <br>

    <a href="dashboard.php">Back to Dashboard</a>

</div>

<script>

function getLocation() {

    const status = document.getElementById("location_status");

    if (!navigator.geolocation) {

        status.textContent = "GPS is not supported by your browser.";
        return;
    }

    status.textContent = "Capturing GPS location...";

    navigator.geolocation.getCurrentPosition(

        function(position) {

            document.getElementById("latitude").value =
                position.coords.latitude;

            document.getElementById("longitude").value =
                position.coords.longitude;

            status.textContent =
                "GPS location captured successfully!";

        },

        function(error) {

            status.textContent =
                "Unable to capture GPS. Allow location permission and try again.";

        },

        {
            enableHighAccuracy: true,
            timeout: 15000,
            maximumAge: 0
        }

    );
}

</script>

</body>
</html>
