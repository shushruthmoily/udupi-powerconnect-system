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

include("../config/database.php");

$lineman_id = (int)$_SESSION['lineman_id'];

$message = "";

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Update complaint status and response
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $complaint_id = filter_input(INPUT_POST, 'complaint_id', FILTER_VALIDATE_INT);
    $status = $_POST['status'] ?? '';
    $response = trim($_POST['response'] ?? '');
    $csrf_token = $_POST['csrf_token'] ?? '';

    $allowed_status = ["Pending", "In Progress", "Resolved"];

    if (
        !is_string($csrf_token) ||
        !hash_equals($_SESSION['csrf_token'], $csrf_token)
    ) {
        $message = "Invalid request. Please try again.";

    } elseif (!$complaint_id || $complaint_id <= 0) {
        $message = "Invalid complaint ID.";

    } elseif (!in_array($status, $allowed_status, true)) {
        $message = "Invalid complaint status.";

    } elseif (!is_string($_POST['response'] ?? null)) {
        $message = "Invalid response.";

    } else {

        $sql = "UPDATE complaints
                SET status = ?, response = ?
                WHERE id = ?";

        $stmt = mysqli_prepare($conn, $sql);

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "ssi",
                $status,
                $response,
                $complaint_id
            );

            if (mysqli_stmt_execute($stmt)) {

                mysqli_stmt_close($stmt);

                // Rotate CSRF token
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                header("Location: view_complaints.php");
                exit();

            } else {
                $message = "Unable to update complaint. Please try again.";
                mysqli_stmt_close($stmt);
            }

        } else {
            $message = "Unable to process your request. Please try again.";
        }
    }
}

// Get citizen complaints
$sql = "SELECT
            complaints.id,
            complaints.complaint_text,
            complaints.taluk,
            complaints.status,
            complaints.response,
            complaints.created_at,
            citizens.full_name,
            citizens.phone
        FROM complaints
        INNER JOIN citizens
        ON complaints.citizen_id = citizens.id
        ORDER BY complaints.created_at DESC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Unable to load complaints. Please try again later.");
}
?>

<!DOCTYPE html>
<html>
<head>

    <title>Citizen Complaints</title>

    <link rel="stylesheet" href="../css/style.css">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <style>
        .complaint-container {
            max-width: 1000px;
            margin: 30px auto;
            padding: 20px;
        }

        .complaint-card {
            background: white;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .update-btn {
            background: green;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .back-btn {
            display: inline-block;
            background: #075aa5;
            color: white;
            padding: 10px 15px;
            text-decoration: none;
            border-radius: 5px;
        }

        input, textarea, select {
            width: 100%;
            padding: 10px;
            margin: 8px 0 15px;
            box-sizing: border-box;
        }

        .error-message {
            color: red;
            text-align: center;
            font-weight: bold;
        }
    </style>

</head>

<body>

<div class="complaint-container">

    <h1 style="text-align:center;">Citizen Complaints</h1>

    <div style="text-align:center;">
        <a href="dashboard.php" class="back-btn">
            Back to Dashboard
        </a>
    </div>

    <hr>

    <?php if ($message !== "") { ?>

        <p class="error-message">
            <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
        </p>

    <?php } ?>

    <?php if (mysqli_num_rows($result) > 0) { ?>

        <?php while ($row = mysqli_fetch_assoc($result)) { ?>

            <div class="complaint-card">

                <h2>
                    Complaint #<?php echo (int)$row['id']; ?>
                </h2>

                <p>
                    <strong>Citizen Name:</strong>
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
                    <strong>Complaint:</strong>
                    <?php echo nl2br(htmlspecialchars($row['complaint_text'], ENT_QUOTES, 'UTF-8')); ?>
                </p>

                <p>
                    <strong>Date:</strong>
                    <?php echo htmlspecialchars($row['created_at'], ENT_QUOTES, 'UTF-8'); ?>
                </p>

                <form method="POST">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>"
                    >

                    <input
                        type="hidden"
                        name="complaint_id"
                        value="<?php echo (int)$row['id']; ?>"
                    >

                    <label><strong>Status</strong></label>

                    <select name="status" required>

                        <option value="Pending"
                        <?php if ($row['status'] == "Pending") echo "selected"; ?>>
                            Pending
                        </option>

                        <option value="In Progress"
                        <?php if ($row['status'] == "In Progress") echo "selected"; ?>>
                            In Progress
                        </option>

                        <option value="Resolved"
                        <?php if ($row['status'] == "Resolved") echo "selected"; ?>>
                            Resolved
                        </option>

                    </select>

                    <label><strong>Response to Citizen</strong></label>

                    <textarea name="response" rows="3"><?php
                        echo htmlspecialchars($row['response'] ?? '', ENT_QUOTES, 'UTF-8');
                    ?></textarea>

                    <button type="submit" class="update-btn">
                        Update Complaint
                    </button>

                </form>

            </div>

        <?php } ?>

    <?php } else { ?>

        <h3 style="text-align:center;">
            No citizen complaints found.
        </h3>

    <?php } ?>

</div>

</body>
</html>
