```php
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

    // Add category
    if (isset($_POST["add_category"])) {

        $categoryName = trim($_POST["category_name"] ?? "");
        $description = trim($_POST["description"] ?? "");

        if ($categoryName === "") {
            $message = "Please enter category name.";

        } else {
            try {

                $sql = "INSERT INTO categories
                        (category_name, description)
                        VALUES (:name, :description)";

                $stmt = $conn->prepare($sql);

                $stmt->execute([
                    ":name" => $categoryName,
                    ":description" => $description
                ]);

                $message = "Category added successfully!";

            } catch (PDOException $e) {
                $message = "Category already exists or could not be added.";
            }
        }
    }

    // Delete category
    elseif (isset($_POST["delete_category"])) {

        $categoryId = (int)($_POST["category_id"] ?? 0);

        if ($categoryId <= 0) {

            $message = "Invalid category.";

        } else {

            try {

                $stmt = $conn->prepare(
                    "DELETE FROM categories WHERE category_id = :id"
                );

                $stmt->execute([
                    ":id" => $categoryId
                ]);

                if ($stmt->rowCount() > 0) {
                    $message = "Category deleted successfully!";
                } else {
                    $message = "Category not found.";
                }

            } catch (PDOException $e) {
                $message = "Cannot delete this category because it is used in submissions.";
            }
        }
    }

    // Generate new CSRF token
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Get all categories
$stmt = $conn->query(
    "SELECT * FROM categories ORDER BY category_id DESC"
);

$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Manage Categories</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f1f3f6;
            margin: 0;
            padding: 30px;
        }

        .container {
            max-width: 1000px;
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

        input, textarea {
            width: 95%;
            padding: 12px;
            margin: 10px 0;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        button {
            padding: 11px 18px;
            background: #202c3b;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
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
        }

        a {
            color: #202c3b;
        }
    </style>

</head>

<body>

<div class="container">

    <h1>Manage Categories</h1>

    <p>
        <a href="admin.php">Back to Admin Dashboard</a>
    </p>

    <?php if ($message !== ""): ?>

        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php endif; ?>


    <div class="box">

        <h2>Add New Category</h2>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>"
            >

            <input
                type="text"
                name="category_name"
                placeholder="Category Name"
                maxlength="80"
                required
            >

            <textarea
                name="description"
                placeholder="Category Description"
                rows="4"
            ></textarea>

            <button type="submit" name="add_category">
                Add Category
            </button>

        </form>

    </div>


    <div class="box">

        <h2>All Categories</h2>

        <table>

            <tr>
                <th>ID</th>
                <th>Category Name</th>
                <th>Description</th>
                <th>Action</th>
            </tr>

            <?php foreach ($categories as $category): ?>

                <tr>

                    <td>
                        <?php echo $category["category_id"]; ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($category["category_name"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($category["description"] ?? ""); ?>
                    </td>

                    <td>

                        <form
                            method="POST"
                            onsubmit="return confirm('Are you sure?');"
                        >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>"
                            >

                            <input
                                type="hidden"
                                name="category_id"
                                value="<?php echo $category["category_id"]; ?>"
                            >

                            <button
                                type="submit"
                                name="delete_category"
                                class="delete"
                            >
                                Delete
                            </button>

                        </form>

                    </td>

                </tr>

            <?php endforeach; ?>

        </table>

    </div>

</div>

</body>
</html>
```