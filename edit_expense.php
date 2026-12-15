<?php

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/expense_helpers.php';

$userId = $_SESSION['user_id'];
$error = "";
$expense = null;
$categories = [];

// Validate expense ID
$expenseId = filter_var(
    $_GET['id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($expenseId === false) {
    http_response_code(400);
    exit("Invalid expense ID.");
}

try {

    // Retrieve the expense belonging to the logged-in user
    $stmt = $pdo->prepare(
        "SELECT * FROM expenses
         WHERE expense_id = ? AND user_id = ?"
    );

    $stmt->execute([$expenseId, $userId]);

    $expense = $stmt->fetch();

    if (!$expense) {
        http_response_code(404);
        exit("Expense not found.");
    }

    // Retrieve available categories
    $stmt = $pdo->prepare(
        "SELECT category_id, category_name
         FROM categories
         WHERE user_id = ?
         ORDER BY category_name ASC"
    );

    $stmt->execute([$userId]);

    $categories = $stmt->fetchAll();

    // Handle form submission
    if ($_SERVER["REQUEST_METHOD"] === "POST") {

        $token = $_POST['csrf_token'] ?? '';

        if (
            !is_string($token) ||
            !hash_equals($_SESSION['csrf_token'], $token)
        ) {
            throw new InvalidArgumentException(
                "Invalid request."
            );
        }

        // Validate updated information
        $updatedExpense = validateExpense(
            $_POST,
            $pdo,
            $userId
        );

        // Update the expense record
        $stmt = $pdo->prepare(
            "UPDATE expenses
             SET description = ?,
                 amount = ?,
                 category_id = ?,
                 expense_date = ?
             WHERE expense_id = ?
             AND user_id = ?"
        );

        $stmt->execute([
            $updatedExpense['description'],
            $updatedExpense['amount'],
            $updatedExpense['category_id'],
            $updatedExpense['expense_date'],
            $expenseId,
            $userId
        ]);

        $month = substr(
            $updatedExpense['expense_date'],
            0,
            7
        );

        header("Location: dashboard.php?month=" . $month);
        exit;
    }

} catch (InvalidArgumentException $e) {

    $error = $e->getMessage();

} catch (PDOException $e) {

    error_log($e->getMessage());

    $error = "Unable to update or load expense information.";
}

?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Expense</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="form-page">

    <h1>Edit Expense</h1>

    <?php if ($error): ?>

        <p style="color: red;">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </p>

    <?php endif; ?>

    <?php if ($expense): ?>

        <form method="POST">

            <input type="hidden" name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

            <label>Description</label><br>

            <input type="text"
                   name="description"
                   maxlength="255"
                   value="<?= htmlspecialchars($expense['description'], ENT_QUOTES, 'UTF-8') ?>"
                   required>

            <br><br>

            <label>Amount (₱)</label><br>

            <input type="number"
                   name="amount"
                   min="0.01"
                   max="9999999999.99"
                   step="0.01"
                   value="<?= htmlspecialchars($expense['amount'], ENT_QUOTES, 'UTF-8') ?>"
                   required>

            <br><br>

            <label>Category</label><br>

            <select name="category_id" required>

                <?php foreach ($categories as $category): ?>

                    <option
                        value="<?= (int) $category['category_id'] ?>"
                        <?= $category['category_id'] == $expense['category_id'] ? 'selected' : '' ?>>

                        <?= htmlspecialchars($category['category_name'], ENT_QUOTES, 'UTF-8') ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <br><br>

            <label>Expense Date</label><br>

            <input type="date"
                   name="expense_date"
                   value="<?= htmlspecialchars($expense['expense_date'], ENT_QUOTES, 'UTF-8') ?>"
                   required>

            <br><br>

            <button type="submit">Update Expense</button>

            <a href="dashboard.php">Cancel</a>

        </form>

    <?php endif; ?>

</body>
</html>