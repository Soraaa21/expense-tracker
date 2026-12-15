<?php

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/expense_helpers.php';

date_default_timezone_set('Asia/Manila');

$userId = $_SESSION['user_id'];
$error = "";
$categories = [];

try {

    // Retrieve the user's expense categories
    $stmt = $pdo->prepare(
        "SELECT category_id, category_name
         FROM categories
         WHERE user_id = ?
         ORDER BY category_name ASC"
    );

    $stmt->execute([$userId]);

    $categories = $stmt->fetchAll();

    if ($_SERVER["REQUEST_METHOD"] === "POST") {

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

        // Validate submitted expense
        $expense = validateExpense(
            $_POST,
            $pdo,
            $userId
        );

        // Insert expense into the database
        $stmt = $pdo->prepare(
            "INSERT INTO expenses
            (user_id, category_id, description, amount, expense_date)
            VALUES (?, ?, ?, ?, ?)"
        );

        $stmt->execute([
            $userId,
            $expense['category_id'],
            $expense['description'],
            $expense['amount'],
            $expense['expense_date']
        ]);

        // Return to the dashboard
        $month = substr($expense['expense_date'], 0, 7);

        header("Location: dashboard.php?month=" . $month);
        exit;
    }

} catch (InvalidArgumentException $e) {

    $error = $e->getMessage();

} catch (PDOException $e) {

    error_log($e->getMessage());

    $error = "Unable to save or load expense information.";
}

?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Expense</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="form-page">

    <h1>Add Expense</h1>

    <?php if ($error): ?>
        <p style="color: red;">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>

    <form method="POST">

        <input type="hidden" name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

        <label>Description</label><br>

        <input type="text"
               name="description"
               maxlength="255"
               placeholder="Enter expense description"
               required>

        <br><br>

        <label>Amount (₱)</label><br>

        <input type="number"
               name="amount"
               min="0.01"
               max="9999999999.99"
               step="0.01"
               placeholder="0.00"
               required>

        <br><br>

        <label>Category</label><br>

        <select name="category_id" required>

            <option value="">Select Category</option>

            <?php foreach ($categories as $category): ?>

                <option value="<?= (int) $category['category_id'] ?>">

                    <?= htmlspecialchars($category['category_name'], ENT_QUOTES, 'UTF-8') ?>

                </option>

            <?php endforeach; ?>

        </select>

        <br><br>

        <label>Expense Date</label><br>

        <input type="date"
               name="expense_date"
               value="<?= date('Y-m-d') ?>"
               required>

        <br><br>

        <button type="submit">Save Expense</button>

        <a href="dashboard.php">Cancel</a>

    </form>

</body>
</html>