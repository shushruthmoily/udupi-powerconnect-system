<?php
session_start();

// Check admin login
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include("../config/database.php");

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Display session message
$message = $_SESSION['lineman_message'] ?? "";
$message_type = $_SESSION['lineman_message_type'] ?? "";

unset($_SESSION['lineman_message']);
unset($_SESSION['lineman_message_type']);

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_lineman'])) {

    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $employee_code = trim($_POST['employee_code'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($csrf_token) ||
        !hash_equals($_SESSION['csrf_token'], $csrf_token)
    ) {

        $message = "Invalid request. Please refresh the page and try again.";
        $message_type = "error";

    } elseif (
        $full_name === '' ||
        $email === '' ||
        $phone === '' ||
        $employee_code === '' ||
        $password === ''
    ) {

        $message = "Please fill in all fields.";
        $message_type = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";
        $message_type = "error";

    } elseif (strlen($password) < 8) {

        $message = "Password must contain at least 8 characters.";
        $message_type = "error";

    } else {

        // Hash password
        $hashed_password = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $sql = "INSERT INTO linemen
                (full_name, email, phone, password, employee_code)
                VALUES (?, ?, ?, ?, ?)";

        $stmt = mysqli_prepare($conn, $sql);

        if (!$stmt) {

            $message = "Database error. Please try again.";
            $message_type = "error";

        } else {

            mysqli_stmt_bind_param(
                $stmt,
                "sssss",
                $full_name,
                $email,
                $phone,
                $hashed_password,
                $employee_code
            );

            if (mysqli_stmt_execute($stmt)) {

                $_SESSION['lineman_message'] = "Lineman added successfully!";
                $_SESSION['lineman_message_type'] = "success";

                // Regenerate CSRF token
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                mysqli_stmt_close($stmt);

                // Prevent duplicate form submission
                header("Location: add_lineman.php");
                exit();

            } else {

                if (mysqli_errno($conn) == 1062) {
                    $message = "Email or employee code already exists.";
                } else {
                    $message = "Unable to add lineman. Please try again.";
                }

                $message_type = "error";
            }

            mysqli_stmt_close($stmt);
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>

    <title>Add New Lineman</title>

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 15px;
        }

        .form-box {
            background: white;
            width: 100%;
            max-width: 380px;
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
            font-size: 15px;
        }

        button:hover {
            background: #0369a1;
        }

        .message {
            text-align: center;
            padding: 12px;
            border-radius: 6px;
            margin: 15px 0;
            font-size: 14px;
        }

        .message.success {
            color: #15803d !important;
            background: #dcfce7;
        }

        .message.error {
            color: #dc2626 !important;
            background: #fee2e2;
        }

        a {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #075985;
            text-decoration: none;
        }

        a:hover {
            text-decoration: underline;
        }

    </style>

</head>

<body>

<div class="form-box">

    <h2>Add New Lineman</h2>

    <?php if ($message !== "") { ?>

        <p class="message <?php echo htmlspecialchars($message_type, ENT_QUOTES, 'UTF-8'); ?>">
            <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
        </p>

    <?php } ?>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>"
        >

        <input
            type="text"
            name="full_name"
            placeholder="Full Name"
            maxlength="150"
            required
        >

        <input
            type="email"
            name="email"
            placeholder="Email Address"
            maxlength="255"
            required
        >

        <input
            type="text"
            name="phone"
            placeholder="Phone Number"
            maxlength="20"
            required
        >

        <input
            type="text"
            name="employee_code"
            placeholder="Employee Code"
            maxlength="50"
            required
        >

        <input
            type="password"
            name="password"
            placeholder="Password"
            minlength="8"
            required
        >

        <button type="submit" name="add_lineman">
            Add Lineman
        </button>

    </form>

    <a href="manage_lineman.php">
        Back to Manage Linemen
    </a>

</div>

</body>
</html>
