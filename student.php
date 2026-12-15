<?php
session_start();

require_once "database.php";

// التأكد من أن المستخدم طالب
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "Student") {
    header("Location: login.php");
    exit;
}

// إنشاء رمز حماية للنموذج
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";

// إرسال شكوى أو اقتراح
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["submit_request"])) {

    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        die("Invalid request.");
    }

    $title = trim($_POST["title"] ?? "");
    $type = $_POST["type"] ?? "";
    $description = trim($_POST["description"] ?? "");
    $categoryId = (int)($_POST["category_id"] ?? 0);

    if ($title === "" || $description === "" || $categoryId <= 0) {
        $message = "Please fill in all fields.";
    } elseif (!in_array($type, ["Complaint", "Suggestion"], true)) {
        $message = "Please select a valid request type.";
    } else {

        $check = $conn->prepare(
            "SELECT category_id FROM categories WHERE category_id = :id"
        );

        $check->execute([":id" => $categoryId]);

        if (!$check->fetch()) {
            $message = "Please select a valid category.";
        } else {

            $sql = "INSERT INTO submissions
                    (user_id, category_id, title, type, description, status)
                    VALUES
                    (:user_id, :category_id, :title, :type, :description, 'New')";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ":user_id" => $_SESSION["user_id"],
                ":category_id" => $categoryId,
                ":title" => $title,
                ":type" => $type,
                ":description" => $description
            ]);

            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
            $_SESSION["success_message"] = "Your request was submitted successfully!";

            header("Location: student.php");
            exit;
        }
    }
}

// رسالة النجاح
if (isset($_SESSION["success_message"])) {
    $message = $_SESSION["success_message"];
    unset($_SESSION["success_message"]);
}

// جلب التصنيفات
$stmt = $conn->query(
    "SELECT category_id, category_name FROM categories ORDER BY category_name"
);

$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب طلبات الطالب فقط
$stmt = $conn->prepare(
    "SELECT submissions.*, categories.category_name
     FROM submissions
     INNER JOIN categories
     ON submissions.category_id = categories.category_id
     WHERE submissions.user_id = :user_id
     ORDER BY submissions.created_at DESC"
);

$stmt->execute([
    ":user_id" => $_SESSION["user_id"]
]);

$submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Student Dashboard</title>

    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f1f3f6;
        }

        header {
            background: #17365d;
            color: white;
            padding: 22px;
            text-align: center;
        }

        .container {
            width: 90%;
            max-width: 1100px;
            margin: 30px auto;
        }

        .box {
            background: white;
            padding: 25px;
            margin-bottom: 25px;
            border-radius: 10px;
            box-shadow: 0 3px 10px #ddd;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            border: 1px solid #ccc;
            border-radius: 5px;
            box-sizing: border-box;
        }

        button {
            background: #17365d;
            color: white;
            padding: 12px 22px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 13px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #17365d;
            color: white;
        }

        .message {
            background: #e8f5e9;
            padding: 15px;
            margin-bottom: 20px;
            color: #256029;
            border-radius: 5px;
        }

        .status {
            font-weight: bold;
        }

        .logout {
            color: white;
            text-decoration: none;
        }

        @media (max-width: 700px) {
            .container {
                width: 95%;
            }

            .box {
                overflow-x: auto;
            }
        }
    </style>
</head>

<body>

<header>
    <h1>Student Dashboard</h1>

    <p>
        Welcome,
        <?php echo htmlspecialchars($_SESSION["full_name"]); ?>
    </p>

    <a class="logout" href="logout.php">Logout</a>
</header>

<div class="container">

    <?php if ($message !== ""): ?>
        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="box">

        <h2>Submit a Complaint or Suggestion</h2>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>"
            >

            <label>Request Title</label>

            <input
                type="text"
                name="title"
                placeholder="Enter request title"
                maxlength="150"
                required
            >

            <label>Request Type</label>

            <select name="type" required>
                <option value="">Select Type</option>
                <option value="Complaint">Complaint</option>
                <option value="Suggestion">Suggestion</option>
            </select>

            <label>Category</label>

            <select name="category_id" required>

                <option value="">Select Category</option>

                <?php foreach ($categories as $category): ?>

                    <option value="<?php echo $category["category_id"]; ?>">
                        <?php echo htmlspecialchars($category["category_name"]); ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <label>Description</label>

            <textarea
                name="description"
                rows="5"
                placeholder="Write your complaint or suggestion..."
                required
            ></textarea>

            <button type="submit" name="submit_request">
                Submit Request
            </button>

        </form>

    </div>

    <div class="box">

        <h2>My Complaints and Suggestions</h2>

        <table>

            <tr>
                <th>ID</th>
                <th>Title</th>
                <th>Type</th>
                <th>Category</th>
                <th>Status</th>
<th>Staff Response</th>
<th>Date</th>
            </tr>

            <?php if (count($submissions) > 0): ?>

                <?php foreach ($submissions as $item): ?>

                    <tr>

                        <td><?php echo $item["submission_id"]; ?></td>

                        <td>
                            <?php echo htmlspecialchars($item["title"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($item["type"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($item["category_name"]); ?>
                        </td>

                        <td class="status">
    <?php echo htmlspecialchars($item["status"]); ?>
</td>

<td>
    <?php
    $responseStmt = $conn->prepare(
        "SELECT response_text, created_at
         FROM responses
         WHERE submission_id = :id
         ORDER BY created_at DESC"
    );

    $responseStmt->execute([
        ":id" => $item["submission_id"]
    ]);

    $responses = $responseStmt->fetchAll(PDO::FETCH_ASSOC);
    ?>

    <?php if (count($responses) > 0): ?>

        <?php foreach ($responses as $response): ?>

            <p>
                <?php echo nl2br(htmlspecialchars($response["response_text"])); ?>
            </p>

            <small>
                <?php echo htmlspecialchars($response["created_at"]); ?>
            </small>

        <?php endforeach; ?>

    <?php else: ?>

        <span>Waiting for staff response</span>

    <?php endif; ?>
</td>

                        <td>
                            <?php echo htmlspecialchars($item["created_at"]); ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="7">You have not submitted any requests yet.</td>
                </tr>

            <?php endif; ?>

        </table>

    </div>

</div>

</body>
</html>