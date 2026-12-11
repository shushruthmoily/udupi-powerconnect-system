<?php
session_start();

include '../config/database.php';

$message = "";
$message_type = "";

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Allowed taluks
$allowed_taluks = [
    "Udupi",
    "Kundapura",
    "Karkala",
    "Byndoor",
    "Brahmavara",
    "Kapu",
    "Hebri"
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $message_type = "error";

    $name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $taluk = $_POST['taluk'] ?? '';

    $latitude = trim($_POST['latitude'] ?? '');
    $longitude = trim($_POST['longitude'] ?? '');

    $csrf_token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($csrf_token) ||
        !hash_equals($_SESSION['csrf_token'], $csrf_token)
    ) {

        $message = "Invalid request. Please refresh the page.";

    } elseif ($name === '' || strlen($name) > 100) {

        $message = "Please enter a valid full name.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Enter a valid email address.";

    } elseif (strlen($email) > 150) {

        $message = "Email address is too long.";

    } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {

        $message = "Enter a valid 10-digit mobile number.";

    } elseif (
        !is_string($password) ||
        strlen($password) < 8 ||
        strlen($password) > 72
    ) {

        $message = "Password must contain 8 to 72 characters.";

    } elseif (!in_array($taluk, $allowed_taluks, true)) {

        $message = "Please select a valid taluk.";

    } elseif (
        ($latitude !== '' || $longitude !== '') &&
        (
            $latitude === '' ||
            $longitude === '' ||
            !is_numeric($latitude) ||
            !is_numeric($longitude) ||
            (float)$latitude < -90 ||
            (float)$latitude > 90 ||
            (float)$longitude < -180 ||
            (float)$longitude > 180
        )
    ) {

        $message = "Invalid GPS coordinates.";

    } else {

        $latitude_value = ($latitude === '') ? null : (float)$latitude;
        $longitude_value = ($longitude === '') ? null : (float)$longitude;

        // Check duplicate email
        $check = mysqli_prepare(
            $conn,
            "SELECT id FROM citizens WHERE email = ?"
        );

        if (!$check) {

            $message = "Unable to process registration. Please try again.";

        } else {

            mysqli_stmt_bind_param($check, "s", $email);

            if (!mysqli_stmt_execute($check)) {

                $message = "Unable to check email. Please try again.";

                mysqli_stmt_close($check);

            } else {

                mysqli_stmt_store_result($check);

                if (mysqli_stmt_num_rows($check) > 0) {

                    $message = "Email already registered!";

                    mysqli_stmt_close($check);

                } else {

                    mysqli_stmt_close($check);

                    // Hash password
                    $hashed_password = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    // Insert citizen
                    $sql = "INSERT INTO citizens
                            (full_name, email, phone, password, taluk, latitude, longitude)
                            VALUES (?, ?, ?, ?, ?, ?, ?)";

                    $stmt = mysqli_prepare($conn, $sql);

                    if (!$stmt) {

                        $message = "Unable to register. Please try again.";

                    } else {

                        mysqli_stmt_bind_param(
                            $stmt,
                            "sssssss",
                            $name,
                            $email,
                            $phone,
                            $hashed_password,
                            $taluk,
                            $latitude_value,
                            $longitude_value
                        );

                        if (mysqli_stmt_execute($stmt)) {

                            $message = "Registration successful! You can now login.";

                            $message_type = "success";

                            // Rotate CSRF token
                            $_SESSION['csrf_token'] =
                                bin2hex(random_bytes(32));

                        } else {

                            $message = "Registration failed. Please try again.";

                        }

                        mysqli_stmt_close($stmt);
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>

    <title>Citizen Registration</title>

    <link rel="stylesheet" href="../css/style.css">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

</head>

<body>

<div class="register-box">

    <h2>Citizen Registration</h2>

    <p>Create your Udupi Power Connect account</p>

    <!-- SUCCESS AND ERROR MESSAGE -->

    <?php if ($message !== "") { ?>

        <div
            class="message"
            style="
                color: <?php echo ($message_type === 'success') ? '#15803d' : '#dc2626'; ?> !important;
                background-color: <?php echo ($message_type === 'success') ? '#dcfce7' : '#fee2e2'; ?> !important;
                border: 1px solid <?php echo ($message_type === 'success') ? '#86efac' : '#fca5a5'; ?>;
                padding: 12px;
                margin: 15px 0;
                border-radius: 6px;
                font-weight: bold;
            "
        >

            <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>

        </div>

    <?php } ?>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>"
        >
        <label>Name:</label>
        <input
            type="text"
            name="full_name"
            placeholder="Full Name"
            maxlength="100"
            required
        >
        <label>Email:</label>

        <input
            type="email"
            name="email"
            placeholder="Email Address"
            maxlength="150"
            required
        >
    <label>Mobile Number:</label>
        <input
            type="tel"
            name="phone"
            placeholder="Mobile Number"
            pattern="[0-9]{10}"
            maxlength="10"
            required
        >
        <label>Password:</label>

        <input
            type="password"
            name="password"
            placeholder="Create Password"
            minlength="8"
            maxlength="72"
            required
        >

        <label>Select Your Taluk</label>

        <select name="taluk" required>

            <option value="">Choose Taluk</option>

            <option value="Udupi">Udupi</option>
            <option value="Kundapura">Kundapura</option>
            <option value="Karkala">Karkala</option>
            <option value="Byndoor">Byndoor</option>
            <option value="Brahmavara">Brahmavara</option>
            <option value="Kapu">Kapu</option>
            <option value="Hebri">Hebri</option>

        </select>

        <input type="hidden" name="latitude" id="latitude">

        <input type="hidden" name="longitude" id="longitude">

        <button type="button" onclick="getLocation()">
            Get My GPS Location
        </button>

        <p id="location_status"></p>

        <button type="submit" name="register">
            Register Now
        </button>

    </form>

    <p>
        Already have an account?
        <a href="login.php">Login Here</a>
    </p>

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
                "GPS Location Captured Successfully!";

        },

        function() {

            status.textContent =
                "Unable to get location. Please allow GPS permission.";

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