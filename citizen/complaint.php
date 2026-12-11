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
$complaint_id = "";

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Display success message after redirect
if (isset($_SESSION['complaint_success'])) {

    $message = $_SESSION['complaint_success'];
    $message_type = "success";

    $complaint_id = $_SESSION['complaint_id'] ?? "";

    unset($_SESSION['complaint_success']);
    unset($_SESSION['complaint_id']);
}

// Allowed complaint categories
$allowed_categories = [
    "Power Failure",
    "Low Voltage",
    "Frequent Power Cuts",
    "Electric Pole Problem",
    "Transformer Problem",
    "Other"
];

// Process complaint
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $message_type = "error";

    $category = trim($_POST['category'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $csrf_token = $_POST['csrf_token'] ?? '';

    // Validate CSRF token
    if (
        !is_string($csrf_token) ||
        !hash_equals($_SESSION['csrf_token'], $csrf_token)
    ) {

        $message = "Invalid request. Please refresh the page and try again.";

    } elseif (!in_array($category, $allowed_categories, true)) {

        $message = "Please select a valid complaint category.";

    } elseif (
        $description === '' ||
        strlen($description) > 2000
    ) {

        $message = "Please enter a description (maximum 2000 characters).";

    } else {

        // Get citizen taluk
        $sql = "SELECT taluk FROM citizens WHERE id = ?";

        $stmt = mysqli_prepare($conn, $sql);

        if (!$stmt) {

            $message = "Unable to process your complaint. Please try again.";

        } else {

            mysqli_stmt_bind_param($stmt, "i", $citizen_id);

            if (!mysqli_stmt_execute($stmt)) {

                $message = "Unable to retrieve citizen details.";
                mysqli_stmt_close($stmt);

            } else {

                $result = mysqli_stmt_get_result($stmt);
                $citizen = mysqli_fetch_assoc($result);

                mysqli_stmt_close($stmt);

                if (!$citizen) {

                    $message = "Citizen account not found. Please log in again.";

                } else {

                    $taluk = $citizen['taluk'];

                    // Combine category and description
                    $complaint_text =
                        "Category: " . $category .
                        "\nDescription: " . $description;

                    // Insert complaint
                    $sql = "INSERT INTO complaints
                            (citizen_id, complaint_text, taluk, status, created_at, response)
                            VALUES (?, ?, ?, 'Pending', NOW(), NULL)";

                    $stmt = mysqli_prepare($conn, $sql);

                    if (!$stmt) {

                        $message = "Unable to submit complaint. Please try again.";

                    } else {

                        mysqli_stmt_bind_param(
                            $stmt,
                            "iss",
                            $citizen_id,
                            $complaint_text,
                            $taluk
                        );

                        if (mysqli_stmt_execute($stmt)) {

                            $new_complaint_id = mysqli_insert_id($conn);

                            mysqli_stmt_close($stmt);

                            // Store success message
                            $_SESSION['complaint_success'] =
                                "Complaint submitted successfully!";

                            $_SESSION['complaint_id'] =
                                $new_complaint_id;

                            // Rotate CSRF token
                            $_SESSION['csrf_token'] =
                                bin2hex(random_bytes(32));

                            // Redirect to prevent duplicate submission
                            header("Location: complaint.php");
                            exit();

                        } else {

                            $message = "Error submitting complaint. Please try again.";

                            mysqli_stmt_close($stmt);
                        }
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

    <title>Electricity Complaint</title>

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="../css/style.css">

    <style>

        /* Success message */
        .complaint-message.success {
            color: #15803d !important;
            background-color: #dcfce7 !important;
            border: 1px solid #86efac !important;
        }

        /* Error message */
        .complaint-message.error {
            color: #dc2626 !important;
            background-color: #fee2e2 !important;
            border: 1px solid #fca5a5 !important;
        }

        /* Common message styling */
        .complaint-message {
            padding: 12px !important;
            margin: 15px 0 !important;
            border-radius: 6px !important;
            font-weight: bold !important;
            display: block !important;
        }

    </style>

</head>

<body>

<header>

    <h1>⚡ Udupi Power Connect</h1>

    <p>Electricity Complaint Portal</p>

</header>

<div class="register-box">

    <h2>Submit Electricity Complaint</h2>

    <p>
        Report your electricity supply problems here.
    </p>

    <!-- Success and Error Messages -->

    <?php if ($message !== "") { ?>

        <div class="complaint-message <?php echo htmlspecialchars($message_type, ENT_QUOTES, 'UTF-8'); ?>">

            <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>

        </div>

    <?php } ?>

    <!-- Complaint ID -->

    <?php if ($complaint_id !== "") { ?>

        <h3>
            Your Complaint ID: #<?php echo (int)$complaint_id; ?>
        </h3>

    <?php } ?>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>"
        >

        <label>Complaint Category</label>

        <select name="category" required>

            <option value="">Select Category</option>

            <option value="Power Failure">Power Failure</option>

            <option value="Low Voltage">Low Voltage</option>

            <option value="Frequent Power Cuts">Frequent Power Cuts</option>

            <option value="Electric Pole Problem">Electric Pole Problem</option>

            <option value="Transformer Problem">Transformer Problem</option>

            <option value="Other">Other</option>

        </select>

        <label>Complaint Description</label>

        <textarea
            name="description"
            placeholder="Explain your electricity problem..."
            required
            maxlength="2000"
            rows="5"
        ></textarea>

        <button type="submit" name="submit_complaint">
            Submit Complaint
        </button>

    </form>

    <br>

    <a href="dashboard.php">Back to Dashboard</a>

</div>

</body>

</html>
