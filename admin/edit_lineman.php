<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include("../config/database.php");

$message = "";
$lineman = null;

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Update lineman
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Verify CSRF token
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid request. Please try again.");
    }

    $id = filter_var($_POST['id'], FILTER_VALIDATE_INT);
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $employee_code = trim($_POST['employee_code']);

    if (!$id || $id <= 0) {
        die("Invalid Lineman ID!");
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Enter a valid email address.";
        $lineman = [
            'id' => $id,
            'full_name' => $full_name,
            'email' => $email,
            'phone' => $phone,
            'employee_code' => $employee_code
        ];
    } else {

        $sql = "UPDATE linemen
                SET full_name = ?, email = ?, phone = ?, employee_code = ?
                WHERE id = ?";

        $stmt = mysqli_prepare($conn, $sql);

        if (!$stmt) {
            $message = "Database error. Please try again.";
        } else {

            mysqli_stmt_bind_param(
                $stmt,
                "ssssi",
                $full_name,
                $email,
                $phone,
                $employee_code,
                $id
            );

            if (mysqli_stmt_execute($stmt)) {
                header("Location: manage_lineman.php");
                exit();
            } else {
                $message = "Unable to update lineman. Email or employee code may already exist.";
            }

            mysqli_stmt_close($stmt);

            $lineman = [
                'id' => $id,
                'full_name' => $full_name,
                'email' => $email,
                'phone' => $phone,
                'employee_code' => $employee_code
            ];
        }
    }

// Load lineman details
} elseif (isset($_GET['id'])) {

    $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);

    if (!$id || $id <= 0) {
        die("Invalid Lineman ID!");
    }

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, full_name, email, phone, employee_code
         FROM linemen WHERE id = ?"
    );

    if (!$stmt) {
        die("Database error. Please try again.");
    }

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $lineman = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$lineman) {
        die("Lineman not found!");
    }

} else {
    die("Invalid request!");
}
?>

<!DOCTYPE html>
<html>
<head>

    <title>Edit Lineman</title>

    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .form-box {
            background: white;
            width: 380px;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        h2 {
            text-align: center;
            color: #075985;
        }

        input {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            box-sizing: border-box;
            border: 1px solid #ccc;
            border-radius: 6px;
        }

        button {
            width: 100%;
            padding: 12px;
            background: #075985;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        .message {
            color: red;
            text-align: center;
        }

        a {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #075985;
            text-decoration: none;
        }
    </style>

</head>

<body>

<div class="form-box">

    <h2>Edit Lineman</h2>

    <p class="message">
        <?php echo htmlspecialchars($message); ?>
    </p>

    <form method="POST">

        <input type="hidden" name="csrf_token"
               value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

        <input type="hidden" name="id"
               value="<?php echo htmlspecialchars($lineman['id']); ?>">

        <input type="text" name="full_name"
               value="<?php echo htmlspecialchars($lineman['full_name']); ?>"
               placeholder="Full Name" required>

        <input type="email" name="email"
               value="<?php echo htmlspecialchars($lineman['email']); ?>"
               placeholder="Email" required>

        <input type="text" name="phone"
               value="<?php echo htmlspecialchars($lineman['phone']); ?>"
               placeholder="Phone Number" required>

        <input type="text" name="employee_code"
               value="<?php echo htmlspecialchars($lineman['employee_code']); ?>"
               placeholder="Employee Code" required>

        <button type="submit">Update Lineman</button>

    </form>

    <a href="manage_lineman.php">Back to Manage Linemen</a>

</div>

</body>
</html>
