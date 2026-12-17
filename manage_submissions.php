<?php
session_start();
require_once "database.php";

// Admin permission
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "Admin") {
    header("Location: login.php");
    exit;
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";

// Get all submissions
$type = $_GET["type"] ?? "Complaint";

if (!in_array($type, ["Complaint", "Suggestion"], true)) {
    $type = "Complaint";
}

$stmt = $conn->prepare(
    "SELECT
        s.*,
        u.full_name AS student_name,
        c.category_name
     FROM submissions s
     INNER JOIN users u ON s.user_id = u.user_id
     INNER JOIN categories c ON s.category_id = c.category_id
     WHERE s.type = :type
     ORDER BY s.created_at DESC"
);

$stmt->execute([
    ":type" => $type
]);

$submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Manage Submissions</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f1f3f6;
            margin: 0;
            padding: 30px;
        }

        .container {
            max-width: 1100px;
            margin: auto;
        }

        .box {
            background: white;
            padding: 22px;
            margin-bottom: 20px;
            border-radius: 10px;
            box-shadow: 0 3px 10px #ddd;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #202c3b;
            color: white;
        }

        button {
            background: #202c3b;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 5px;
            cursor: pointer;
        }

        .message {
            background: #e8f5e9;
            padding: 15px;
            margin-bottom: 20px;
        }

        a {
            color: #202c3b;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>
    Manage <?php echo $type === "Complaint" ? "Complaints" : "Suggestions"; ?>
</h1>

    <p><a href="admin.php">Back to Admin Dashboard</a></p>

    <?php if ($message !== ""): ?>
        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="box">

        <table>

            <tr>
                <th>ID</th>
                <th>Student</th>
                <th>Title</th>
                <th>Type</th>
                <th>Category</th>
                <th>Status</th>
            </tr>

            <?php foreach ($submissions as $item): ?>

                <tr>
                    <td><?php echo $item["submission_id"]; ?></td>

                    <td>
                        <?php echo htmlspecialchars($item["student_name"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($item["title"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($item["type"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($item["category_name"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($item["status"]); ?>
                    </td>


                </tr>

            <?php endforeach; ?>

            <?php if (count($submissions) === 0): ?>
                <tr>
                    <td colspan="6">No submissions found.</td>
                </tr>
            <?php endif; ?>

        </table>

    </div>

</div>

</body>
</html>