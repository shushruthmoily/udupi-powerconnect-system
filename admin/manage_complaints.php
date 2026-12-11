<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

include("../config/database.php");

// Fetch complaints
$sql = "SELECT 
            c.id,
            c.citizen_id,
            ci.full_name,
            c.complaint_text,
            c.taluk,
            c.status,
            c.created_at,
            c.response
        FROM complaints c
        LEFT JOIN citizens ci ON c.citizen_id = ci.id
        ORDER BY c.id DESC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Unable to load complaints. Please try again.");
}
?>

<!DOCTYPE html>
<html>
<head>

<title>Manage Complaints - Udupi PowerConnect</title>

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

select, textarea {
    padding: 8px;
    border: 1px solid #ccc;
    border-radius: 5px;
}

button {
    background: #075985;
    color: white;
    padding: 8px 15px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
}

button:hover {
    background: #0369a1;
}

</style>

</head>

<body>

<header>
    <h2>Udupi PowerConnect</h2>
    <p>Manage Citizen Complaints</p>
</header>

<div class="container">

<a href="dashboard.php" class="back">
    ← Back to Dashboard
</a>

<div class="card">

<h2>All Citizen Complaints</h2>

<table>

<tr>
    <th>ID</th>
    <th>Citizen ID</th>
    <th>Citizen Name</th>
    <th>Complaint</th>
    <th>Taluk</th>
    <th>Status</th>
    <th>Created At</th>
    <th>Response</th>
</tr>

<?php if (mysqli_num_rows($result) > 0) { ?>

    <?php while ($row = mysqli_fetch_assoc($result)) { ?>

    <tr>

        <td>
            <?php echo htmlspecialchars($row['id'], ENT_QUOTES, 'UTF-8'); ?>
        </td>

        <td>
            <?php echo htmlspecialchars($row['citizen_id'], ENT_QUOTES, 'UTF-8'); ?>
        </td>

        <td>
            <?php echo htmlspecialchars($row['full_name'] ?? 'Unknown', ENT_QUOTES, 'UTF-8'); ?>
        </td>

        <td>
            <?php echo htmlspecialchars($row['complaint_text'], ENT_QUOTES, 'UTF-8'); ?>
        </td>

        <td>
            <?php echo htmlspecialchars($row['taluk'], ENT_QUOTES, 'UTF-8'); ?>
        </td>

        <!-- Status Column -->
        <td>

            <form id="updateForm<?php echo (int)$row['id']; ?>"
                  method="POST"
                  action="update_complaint.php">

                <input type="hidden" name="complaint_id"
                       value="<?php echo (int)$row['id']; ?>">

                <input type="hidden" name="csrf_token"
                       value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

            </form>

            <select name="status"
                    form="updateForm<?php echo (int)$row['id']; ?>">

                <option value="Pending"
                    <?php if ($row['status'] == 'Pending') echo 'selected'; ?>>
                    Pending
                </option>

                <option value="In Progress"
                    <?php if ($row['status'] == 'In Progress') echo 'selected'; ?>>
                    In Progress
                </option>

                <option value="Resolved"
                    <?php if ($row['status'] == 'Resolved') echo 'selected'; ?>>
                    Resolved
                </option>

            </select>

        </td>

        <!-- Created At Column -->
        <td>
            <?php echo htmlspecialchars($row['created_at'], ENT_QUOTES, 'UTF-8'); ?>
        </td>

        <!-- Response Column -->
        <td>

            <textarea name="response"
                      form="updateForm<?php echo (int)$row['id']; ?>"
                      placeholder="Enter response"
                      rows="2"><?php echo htmlspecialchars($row['response'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>

            <button type="submit"
                    form="updateForm<?php echo (int)$row['id']; ?>"
                    name="update">
                Update
            </button>

        </td>

    </tr>

    <?php } ?>

<?php } else { ?>

    <tr>
        <td colspan="8" style="text-align:center;">
            No complaints available.
        </td>
    </tr>

<?php } ?>

</table>

</div>

</div>

</body>
</html>
