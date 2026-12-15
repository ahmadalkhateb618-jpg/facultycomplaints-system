<?php
session_start();
require_once "database.php";

// Check Admin permission
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "Admin") {
    header("Location: login.php");
    exit;
}

$message = "";

// CSRF protection
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Handle POST requests
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Verify CSRF token
    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        die("Invalid request.");
    }

    // Add user
    if (isset($_POST["add_user"])) {

        $name = trim($_POST["full_name"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";
        $role = $_POST["role"] ?? "";

        if ($name === "" || $email === "" || $password === "") {
            $message = "Please fill in all fields.";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = "Please enter a valid email.";

        } elseif (!in_array($role, ["Student", "Staff", "Admin"], true)) {
            $message = "Invalid user role.";

        } else {
            try {

                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                $sql = "INSERT INTO users
                        (full_name, email, password_hash, role)
                        VALUES (:name, :email, :password, :role)";

                $stmt = $conn->prepare($sql);

                $stmt->execute([
                    ":name" => $name,
                    ":email" => $email,
                    ":password" => $hashedPassword,
                    ":role" => $role
                ]);

                $message = "User added successfully!";

            } catch (PDOException $e) {
                $message = "This email may already exist.";
            }
        }
    }

    // Delete user
    elseif (isset($_POST["delete_user"])) {

        $userId = (int)($_POST["user_id"] ?? 0);

        // Prevent deleting current admin
        if ($userId === (int)$_SESSION["user_id"]) {

            $message = "You cannot delete your own account.";

        } elseif ($userId <= 0) {

            $message = "Invalid user.";

        } else {

            try {

                $stmt = $conn->prepare(
                    "DELETE FROM users WHERE user_id = :id"
                );

                $stmt->execute([
                    ":id" => $userId
                ]);

                if ($stmt->rowCount() > 0) {
                    $message = "User deleted successfully!";
                } else {
                    $message = "User not found.";
                }

            } catch (PDOException $e) {

                $message = "Cannot delete this user because related records exist.";

            }
        }
    }

    // Generate a new CSRF token
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Get all users
$stmt = $conn->query(
    "SELECT user_id, full_name, email, role, created_at
     FROM users
     ORDER BY user_id DESC"
);

$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Manage Users</title>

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
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 3px 10px #ddd;
        }

        h1, h2 {
            color: #202c3b;
        }

        input, select {
            padding: 12px;
            margin: 7px;
            width: 200px;
        }

        button {
            padding: 11px 18px;
            background: #202c3b;
            color: white;
            border: none;
            cursor: pointer;
            border-radius: 5px;
        }

        .delete {
            background: #c0392b;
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
            background: #202c3b;
            color: white;
        }

        .message {
            background: #e8f5e9;
            padding: 12px;
            margin-bottom: 15px;
            color: #256029;
        }

        a {
            color: #202c3b;
        }
    </style>

</head>

<body>

<div class="container">

    <h1>Manage Users</h1>

    <p>
        <a href="admin.php">Back to Admin Dashboard</a>
    </p>

    <?php if ($message !== ""): ?>

        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php endif; ?>


    <div class="box">

        <h2>Add New User</h2>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>"
            >

            <input
                type="text"
                name="full_name"
                placeholder="Full Name"
                required
            >

            <input
                type="email"
                name="email"
                placeholder="Email Address"
                required
            >

            <input
                type="password"
                name="password"
                placeholder="Password"
                required
            >

            <select name="role" required>

                <option value="Student">Student</option>
                <option value="Staff">Staff</option>
                <option value="Admin">Admin</option>

            </select>

            <button type="submit" name="add_user">
                Add User
            </button>

        </form>

    </div>


    <div class="box">

        <h2>All Users</h2>

        <table>

            <tr>
                <th>ID</th>
                <th>Full Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Created At</th>
                <th>Action</th>
            </tr>

            <?php foreach ($users as $user): ?>

                <tr>

                    <td>
                        <?php echo $user["user_id"]; ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($user["full_name"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($user["email"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($user["role"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($user["created_at"]); ?>
                    </td>

                    <td>

                        <?php if ($user["user_id"] != $_SESSION["user_id"]): ?>

                            <form
                                method="POST"
                                onsubmit="return confirm('Are you sure you want to delete this user?');"
                            >

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>"
                                >

                                <input
                                    type="hidden"
                                    name="user_id"
                                    value="<?php echo $user["user_id"]; ?>"
                                >

                                <button
                                    class="delete"
                                    type="submit"
                                    name="delete_user"
                                >
                                    Delete
                                </button>

                            </form>

                        <?php else: ?>

                            Current Admin

                        <?php endif; ?>

                    </td>

                </tr>

            <?php endforeach; ?>

        </table>

    </div>

</div>

</body>
</html>