<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "Admin") {
    header("Location: login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f1f3f6;
        }

        .sidebar {
            width: 230px;
            height: 100vh;
            background: #202c3b;
            color: white;
            position: fixed;
            padding: 25px 15px;
        }

        .sidebar h2 {
            text-align: center;
            margin-bottom: 40px;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 15px;
            margin-bottom: 10px;
            border-radius: 6px;
        }

        .sidebar a:hover {
            background: #34495e;
        }

        .main {
            margin-left: 230px;
            padding: 30px;
        }

        .header {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 25px;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 3px 10px #ddd;
        }

        .card h3 {
            color: #34495e;
        }

        @media (max-width: 700px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }

            .main {
                margin-left: 0;
            }

            .cards {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

    <div class="sidebar">
        <h2>ADMIN PANEL</h2>

        <a href="admin.php">Dashboard</a>

<a href="manage_users.php">Manage Users</a>

<a href="manage_categories.php">Manage Categories</a>

<a href="manage_submissions.php?type=Complaint">
    View Complaints
</a>

<a href="manage_submissions.php?type=Suggestion">
    View Suggestions
</a>

<a href="logout.php">Logout</a>
    </div>

    <div class="main">

        <div class="header">
            <h1>
                Welcome,
                <?php echo htmlspecialchars($_SESSION["full_name"]); ?>
            </h1>

            <p>Administrator Dashboard</p>
        </div>

        <div class="cards">

            <div class="card">
                <h3>Manage Users</h3>
                <p>Add, edit and manage system users.</p>
            </div>

            <div class="card">
                <h3>Manage Categories</h3>
                <p>Create and organize complaint categories.</p>
            </div>

            <div class="card">
                <h3>System Monitoring</h3>
                <p>Monitor complaints and suggestions.</p>
            </div>

        </div>

    </div>

</body>
</html>