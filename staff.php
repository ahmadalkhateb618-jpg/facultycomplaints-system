<?php
session_start();
require_once "database.php";

// Staff permission
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "Staff") {
    header("Location: login.php");
    exit;
}

// CSRF protection
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";

// Handle staff actions
// Handle staff actions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        die("Invalid request.");
    }

    $submissionId = (int)($_POST["submission_id"] ?? 0);

    if ($submissionId <= 0) {
        $message = "Invalid submission.";
    }

    // Send response
    elseif (isset($_POST["send_response"])) {

        $responseText = trim($_POST["response_text"] ?? "");

        if ($responseText === "") {
            $message = "Please write a response.";
        } else {
            try {
                $conn->beginTransaction();

                // Lock the submission and check its status
                $check = $conn->prepare(
                    "SELECT status FROM submissions
                     WHERE submission_id = :id
                     FOR UPDATE"
                );

                $check->execute([":id" => $submissionId]);
                $submission = $check->fetch(PDO::FETCH_ASSOC);

                if (!$submission) {
                    throw new Exception("Submission not found.");
                }

                if ($submission["status"] === "Archived") {
                    throw new Exception("Cannot reply to an archived submission.");
                }

                // Insert response
                $stmt = $conn->prepare(
                    "INSERT INTO responses
                    (submission_id, staff_id, response_text)
                    VALUES (:submission_id, :staff_id, :response_text)"
                );

                $stmt->execute([
                    ":submission_id" => $submissionId,
                    ":staff_id" => $_SESSION["user_id"],
                    ":response_text" => $responseText
                ]);

                // Update submission status
                $stmt = $conn->prepare(
                    "UPDATE submissions
                     SET status = 'Replied', updated_at = NOW()
                     WHERE submission_id = :id
                     AND status <> 'Archived'"
                );

                $stmt->execute([":id" => $submissionId]);

                $conn->commit();

                $message = "Response sent successfully!";

            } catch (Exception $e) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }

                $message = $e->getMessage();
            }
        }
    }

    // Archive submission (Staff only)
    elseif (isset($_POST["archive"])) {

        $stmt = $conn->prepare(
            "UPDATE submissions
             SET status = 'Archived', updated_at = NOW()
             WHERE submission_id = :id
             AND status = 'Replied'"
        );

        $stmt->execute([":id" => $submissionId]);

        if ($stmt->rowCount() > 0) {
            $message = "Submission archived successfully!";
        } else {
            $message = "Only replied submissions can be archived.";
        }
    }

    // Update status
    elseif (isset($_POST["update_status"])) {

        $status = $_POST["status"] ?? "";

        if ($status !== "In Progress") {
            $message = "Invalid status.";
        } else {

            $stmt = $conn->prepare(
                "UPDATE submissions
                 SET status = :status, updated_at = NOW()
                 WHERE submission_id = :id
                 AND status IN ('New', 'In Progress')"
            );

            $stmt->execute([
                ":status" => $status,
                ":id" => $submissionId
            ]);

            if ($stmt->rowCount() > 0) {
                $message = "Status updated successfully!";
            } else {
                $message = "Cannot update this submission.";
            }
        }
    }

    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}
// Get all submissions
$stmt = $conn->query(
    "SELECT
        s.*,
        u.full_name AS student_name,
        c.category_name
     FROM submissions s
     INNER JOIN users u ON s.user_id = u.user_id
     INNER JOIN categories c ON s.category_id = c.category_id
     ORDER BY s.created_at DESC"
);

$submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Staff Dashboard</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f1f3f6;
            margin: 0;
        }

        header {
            background: #17365d;
            color: white;
            padding: 22px;
            text-align: center;
        }

        .container {
            width: 92%;
            margin: 30px auto;
        }

        .box {
            background: white;
            padding: 22px;
            margin-bottom: 20px;
            border-radius: 10px;
            box-shadow: 0 3px 10px #ddd;
        }

        input, textarea, select {
            width: 100%;
            padding: 11px;
            margin: 8px 0;
            box-sizing: border-box;
        }

        button {
            background: #17365d;
            color: white;
            border: none;
            padding: 11px 18px;
            cursor: pointer;
            border-radius: 5px;
        }

        .message {
            background: #e8f5e9;
            padding: 15px;
            margin-bottom: 20px;
        }

        .logout {
            color: white;
        }

        .status {
            font-weight: bold;
        }
    </style>
</head>

<body>

<header>

    <h1>Staff Dashboard</h1>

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

    <h2>Student Complaints and Suggestions</h2>

    <?php if (count($submissions) > 0): ?>

        <?php foreach ($submissions as $item): ?>

            <div class="box">

                <h3>
                    <?php echo htmlspecialchars($item["title"]); ?>
                </h3>

                <p>
                    <strong>Student:</strong>
                    <?php echo htmlspecialchars($item["student_name"]); ?>
                </p>

                <p>
                    <strong>Type:</strong>
                    <?php echo htmlspecialchars($item["type"]); ?>
                </p>

                <p>
                    <strong>Category:</strong>
                    <?php echo htmlspecialchars($item["category_name"]); ?>
                </p>

                <p>
                    <strong>Description:</strong>
                    <?php echo nl2br(htmlspecialchars($item["description"])); ?>
                </p>

                <p class="status">
                    Status:
                    <?php echo htmlspecialchars($item["status"]); ?>
                </p>

                <hr>

                <h4>Update Status</h4>

                <?php if ($item["status"] !== "Replied" && $item["status"] !== "Archived"): ?>

                    <form method="POST">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

                        <input type="hidden"
                               name="submission_id"
                               value="<?php echo $item["submission_id"]; ?>">

                        <select name="status">
                            <option value="In Progress">In Progress</option>
                        </select>

                        <button type="submit" name="update_status">
                            Update Status
                        </button>

                    </form>

                <?php endif; ?>

                <?php if ($item["status"] === "Replied"): ?>

                    <form method="POST"
                          onsubmit="return confirm('Archive this submission?');">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

                        <input type="hidden"
                               name="submission_id"
                               value="<?php echo $item["submission_id"]; ?>">

                        <button type="submit" name="archive">
                            Archive Submission
                        </button>

                    </form>

                <?php elseif ($item["status"] === "Archived"): ?>

                    <p><strong>This submission is archived.</strong></p>

                <?php endif; ?>

                <hr>

                <?php if ($item["status"] !== "Archived"): ?>

                    <h4>Send Response to Student</h4>

                    <form method="POST">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

                    <input type="hidden"
                           name="submission_id"
                           value="<?php echo $item["submission_id"]; ?>">

                    <textarea
                        name="response_text"
                        rows="4"
                        placeholder="Write your response..."
                        required
                    ></textarea>

                    <button type="submit" name="send_response">
                        Send Response
                    </button>

                    </form>

                <?php endif; ?>

                <hr>

                <h4>Previous Responses</h4>

                <?php
                $responseStmt = $conn->prepare(
                    "SELECT r.response_text, r.created_at, u.full_name
                     FROM responses r
                     INNER JOIN users u ON r.staff_id = u.user_id
                     WHERE r.submission_id = :id
                     ORDER BY r.created_at DESC"
                );

                $responseStmt->execute([
                    ":id" => $item["submission_id"]
                ]);

                $responses = $responseStmt->fetchAll(PDO::FETCH_ASSOC);
                ?>

                <?php if (count($responses) > 0): ?>

                    <?php foreach ($responses as $response): ?>

                        <p>
                            <strong>
                                <?php echo htmlspecialchars($response["full_name"]); ?>:
                            </strong>

                            <?php echo nl2br(htmlspecialchars($response["response_text"])); ?>

                            <br>

                            <small>
                                <?php echo htmlspecialchars($response["created_at"]); ?>
                            </small>
                        </p>

                    <?php endforeach; ?>

                <?php else: ?>

                    <p>No responses yet.</p>

                <?php endif; ?>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="box">
            <p>No complaints or suggestions have been submitted yet.</p>
        </div>

    <?php endif; ?>

</div>

</body>
</html>