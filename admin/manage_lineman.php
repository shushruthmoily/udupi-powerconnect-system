<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include("../config/database.php");

$sql = "SELECT id, full_name, email, phone, employee_code FROM linemen ORDER BY id DESC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Database Error: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Linemen - Udupi Power Connect</title>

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
            padding: 14px;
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
    <p>Manage Linemen</p>
    <a href="add_lineman.php" class="add-btn">
    + Add New Lineman
</a>
</header>

<div class="container">

    <a href="dashboard.php" class="back">← Back to Dashboard</a>

    <div class="card">

        <h2>Registered Linemen</h2>

        <table>
            <tr>
                <th>ID</th>
                <th>Full Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Employee Code</th>
                <th>Action</th>
                <th>Delete</th>
            </tr>

            <?php while ($row = mysqli_fetch_assoc($result)) { ?>

            <tr>
                <td><?php echo htmlspecialchars($row['id']); ?></td>
                <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                <td><?php echo htmlspecialchars($row['email']); ?></td>
                <td><?php echo htmlspecialchars($row['phone']); ?></td>
                <td><?php echo htmlspecialchars($row['employee_code']); ?></td>
                <td style="white-space: nowrap;">

                        <a href="edit_lineman.php?id=<?php echo $row['id']; ?>"
                         style="background:#075985; color:white; padding:8px 15px;
                        text-decoration:none; border-radius:5px;">
                        Edit
                    </a>
                    </td>
                    <td>

                        <form method="POST" action="delete_lineman.php"
                         style="display:inline;"
                        onsubmit="return confirm('Are you sure you want to delete this lineman?');">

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

        </table>

    </div>

</div>

</body>
</html>
