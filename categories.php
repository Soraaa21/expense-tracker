<?php

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/db.php';

$userId = $_SESSION['user_id'];
$error = "";
$categories = [];
$categoriesLoaded = false;

$success = $_SESSION['category_success'] ?? "";
unset($_SESSION['category_success']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        $token = $_POST['csrf_token'] ?? '';

        // Validate security token
        if (
            !is_string($token) ||
            !hash_equals($_SESSION['csrf_token'], $token)
        ) {
            throw new InvalidArgumentException(
                "Invalid request."
            );
        }

        $action = $_POST['action'] ?? '';

        if (!in_array($action, ['add', 'edit', 'delete'], true)) {
            throw new InvalidArgumentException(
                "Invalid action."
            );
        }

        // Validate category name
        if ($action === 'add' || $action === 'edit') {

            $name = $_POST['category_name'] ?? '';

            if (!is_string($name)) {
                throw new InvalidArgumentException(
                    "Invalid category name."
                );
            }

            $name = trim(strip_tags($name));

            if (
                $name === '' ||
                strlen($name) > 50 ||
                !preg_match('//u', $name) ||
                preg_match('/[\x00-\x1F\x7F]/', $name)
            ) {
                throw new InvalidArgumentException(
                    "Enter a valid category name."
                );
            }
        }

        // Validate category ownership
        if ($action === 'edit' || $action === 'delete') {

            $categoryId = filter_var(
                $_POST['category_id'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if ($categoryId === false) {
                throw new InvalidArgumentException(
                    "Invalid category ID."
                );
            }

            $stmt = $pdo->prepare(
                "SELECT category_id
                 FROM categories
                 WHERE category_id = ?
                 AND user_id = ?"
            );

            $stmt->execute([$categoryId, $userId]);

            if (!$stmt->fetch()) {
                throw new InvalidArgumentException(
                    "Category not found."
                );
            }
        }

        // CREATE CATEGORY
        if ($action === 'add') {

            $stmt = $pdo->prepare(
                "INSERT INTO categories
                 (user_id, category_name)
                 VALUES (?, ?)"
            );

            $stmt->execute([$userId, $name]);

            $_SESSION['category_success'] =
                "Category added successfully!";
        }

        // UPDATE CATEGORY
        if ($action === 'edit') {

            $stmt = $pdo->prepare(
                "UPDATE categories
                 SET category_name = ?
                 WHERE category_id = ?
                 AND user_id = ?"
            );

            $stmt->execute([
                $name,
                $categoryId,
                $userId
            ]);

            $_SESSION['category_success'] =
                "Category updated successfully!";
        }

        // DELETE CATEGORY
        if ($action === 'delete') {

            $stmt = $pdo->prepare(
                "SELECT COUNT(*) FROM expenses
                 WHERE category_id = ?
                 AND user_id = ?"
            );

            $stmt->execute([$categoryId, $userId]);

            if ($stmt->fetchColumn() > 0) {
                throw new InvalidArgumentException(
                    "Cannot delete a category with existing expenses."
                );
            }

            $stmt = $pdo->prepare(
                "DELETE FROM categories
                 WHERE category_id = ?
                 AND user_id = ?"
            );

            $stmt->execute([$categoryId, $userId]);

            if ($stmt->rowCount() === 0) {
                throw new InvalidArgumentException(
                    "Category not found."
                );
            }

            $_SESSION['category_success'] =
                "Category deleted successfully!";
        }

        header("Location: categories.php");
        exit;

    } catch (InvalidArgumentException $e) {

        $error = $e->getMessage();

    } catch (PDOException $e) {

        error_log($e->getMessage());

        if (($e->errorInfo[1] ?? 0) == 1062) {

            $error = "Category already exists.";

        } elseif (($e->errorInfo[1] ?? 0) == 1451) {

            $error = "Cannot delete a category with existing expenses.";

        } else {

            $error = "Unable to process category. Please try again.";

        }
    }
}

// READ CATEGORIES
try {

    $stmt = $pdo->prepare(
        "SELECT c.category_id,
                c.category_name,
                COUNT(e.expense_id) AS total_expenses
         FROM categories c
         LEFT JOIN expenses e
         ON c.category_id = e.category_id
         AND c.user_id = e.user_id
         WHERE c.user_id = ?
         GROUP BY c.category_id, c.category_name
         ORDER BY c.category_name ASC"
    );

    $stmt->execute([$userId]);

    $categories = $stmt->fetchAll();

    $categoriesLoaded = true;

} catch (PDOException $e) {

    error_log($e->getMessage());

    $error = "Unable to load categories.";
}

?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Categories | PocketPlan</title>

    <link rel="stylesheet" href="assets/style.css">

    <link rel="stylesheet" href="assets/layout.css">

    <link rel="stylesheet" href="assets/categories.css">

</head>

<body class="app-page">

    <div class="app-shell">

        <?php require __DIR__ . '/includes/sidebar.php'; ?>

        <main class="app-main">

            <header class="app-header">

                <div>

                    <h1>Categories</h1>

                    <p>
                        Organize and manage your expense categories.
                    </p>

                </div>

            </header>

            <!-- Alert Messages -->

            <?php if ($error): ?>

                <div class="category-alert error" role="alert">

                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>

                </div>

            <?php endif; ?>

            <?php if ($success): ?>

                <div class="category-alert success" role="status">

                    <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>

                </div>

            <?php endif; ?>

            <!-- Add Category -->

            <section class="category-panel">

                <h2>Add Category</h2>

                <p class="category-description">
                    Create a category for your expenses.
                </p>

                <form method="POST" class="add-category-form">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                    <input type="hidden"
                           name="action"
                           value="add">

                    <input type="text"
                           name="category_name"
                           placeholder="e.g. Entertainment"
                           aria-label="New category name"
                           maxlength="50"
                           required>

                    <button type="submit" class="add-category-btn">

                        + Add Category

                    </button>

                </form>

            </section>

            <!-- Existing Categories -->

            <?php if ($categoriesLoaded): ?>

                <section class="category-panel">

                    <div class="category-panel-header">

                        <div>

                            <h2>Your Categories</h2>

                            <p class="category-description">
                                Rename or remove unused categories.
                            </p>

                        </div>

                        <span class="category-count">

                            <?= count($categories) ?> categories

                        </span>

                    </div>

                    <div class="table-wrap">

                        <table class="category-table">

                            <thead>

                                <tr>
                                    <th>Category Name</th>
                                    <th>Transactions</th>
                                    <th>Actions</th>
                                </tr>

                            </thead>

                            <tbody>

                                <?php if (empty($categories)): ?>

                                    <tr>

                                        <td colspan="3" class="empty-categories">
                                            No categories found.
                                        </td>

                                    </tr>

                                <?php endif; ?>

                                <?php foreach ($categories as $category): ?>

                                    <tr>

                                        <td>

                                            <form method="POST"
                                                  class="category-edit-form"
                                                  id="edit-category-<?= (int) $category['category_id'] ?>">

                                                <input type="hidden"
                                                       name="csrf_token"
                                                       value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                                                <input type="hidden"
                                                       name="action"
                                                       value="edit">

                                                <input type="hidden"
                                                       name="category_id"
                                                       value="<?= (int) $category['category_id'] ?>">

                                                <span class="category-dot category-<?= (int) $category['category_id'] % 6 ?>"
                                                      aria-hidden="true">
                                                </span>

                                                <input type="text"
                                                       name="category_name"
                                                       aria-label="Category name"
                                                       value="<?= htmlspecialchars($category['category_name'], ENT_QUOTES, 'UTF-8') ?>"
                                                       maxlength="50"
                                                       required>

                                            </form>

                                        </td>

                                        <td>

                                            <span class="transaction-count">

                                                <?= (int) $category['total_expenses'] ?>

                                            </span>

                                        </td>

                                        <td>

                                            <div class="category-actions">

                                                <button type="submit"
                                                        class="update-category-btn"
                                                        form="edit-category-<?= (int) $category['category_id'] ?>">

                                                    Update

                                                </button>

                                                <?php if ((int) $category['total_expenses'] > 0): ?>

                                                    <span class="in-use-badge">
                                                        In use
                                                    </span>

                                                <?php else: ?>

                                                    <form method="POST"
                                                          onsubmit="return confirm('Delete this category?');">

                                                        <input type="hidden"
                                                               name="csrf_token"
                                                               value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                                                        <input type="hidden"
                                                               name="action"
                                                               value="delete">

                                                        <input type="hidden"
                                                               name="category_id"
                                                               value="<?= (int) $category['category_id'] ?>">

                                                        <button type="submit" class="delete-category-btn">

                                                            Delete

                                                        </button>

                                                    </form>

                                                <?php endif; ?>

                                            </div>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                    <p class="category-note">

                        Categories containing existing transactions
                        cannot be deleted.

                    </p>

                </section>

            <?php endif; ?>

        </main>

    </div>

</body>
</html>