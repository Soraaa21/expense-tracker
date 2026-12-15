<?php

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/db.php';

$userId = $_SESSION['user_id'];
$error = "";
$monthlyBudget = "0.00";
$budgetLoaded = false;

try {

    // Retrieve current monthly budget
    $stmt = $pdo->prepare(
        "SELECT monthly_budget
         FROM users
         WHERE user_id = ?"
    );

    $stmt->execute([$userId]);

    $monthlyBudget = $stmt->fetchColumn();

    if ($monthlyBudget === false) {
        http_response_code(404);
        exit("User not found.");
    }

    $budgetLoaded = true;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $budget = $_POST['monthly_budget'] ?? '';
        $token = $_POST['csrf_token'] ?? '';

        // Validate CSRF token
        if (
            !is_string($token) ||
            !hash_equals($_SESSION['csrf_token'], $token)
        ) {

            throw new InvalidArgumentException(
                "Invalid request. Please refresh the page."
            );
        }

        // Validate budget amount
        if (
            !is_string($budget) ||
            !preg_match('/^\d{1,10}(\.\d{1,2})?$/D', $budget)
        ) {

            throw new InvalidArgumentException(
                "Enter a valid budget amount."
            );
        }

        // Update monthly budget
        $stmt = $pdo->prepare(
            "UPDATE users
             SET monthly_budget = ?
             WHERE user_id = ?"
        );

        $stmt->execute([$budget, $userId]);

        $_SESSION['budget_success'] =
            "Monthly budget updated successfully!";

        header("Location: dashboard.php");
        exit;
    }

} catch (InvalidArgumentException $e) {

    $error = $e->getMessage();

} catch (PDOException $e) {

    error_log($e->getMessage());

    $error = "Unable to load or update your budget.";
}

?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Budget Management | PocketPlan</title>

    <link rel="stylesheet" href="assets/style.css">

    <link rel="stylesheet" href="assets/layout.css">

    <link rel="stylesheet" href="assets/budget.css">

</head>

<body class="app-page">

    <div class="app-shell">

        <?php require __DIR__ . '/includes/sidebar.php'; ?>

        <main class="app-main">

            <header class="app-header">

                <div>

                    <h1>Budget Management</h1>

                    <p>Manage your monthly spending limit.</p>

                </div>

            </header>

            <?php if ($error): ?>

                <div class="budget-error" role="alert">

                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>

                </div>

            <?php endif; ?>

            <?php if ($budgetLoaded): ?>

                <div class="budget-management-grid">

                    <!-- Current Budget Card -->

                    <section class="current-budget-card">

                        <div class="current-budget-header">

                            <span>Current Monthly Budget</span>

                            <div class="budget-symbol">₱</div>

                        </div>

                        <h2>

                            ₱<?= number_format((float) $monthlyBudget, 2) ?>

                        </h2>

                        <div class="budget-card-divider"></div>

                        <p>
                            Your budget applies to each calendar month.
                        </p>

                    </section>

                    <!-- Update Budget Form -->

                    <section class="update-budget-card">

                        <h2>Update Budget</h2>

                        <p class="budget-description">
                            Set a spending limit that works for you.
                        </p>

                        <form method="POST" class="budget-form">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                            <label for="monthly_budget">
                                Monthly Spending Limit
                            </label>

                            <div class="currency-input">

                                <span>₱</span>

                                <input type="number"
                                       id="monthly_budget"
                                       name="monthly_budget"
                                       min="0"
                                       max="9999999999.99"
                                       step="0.01"
                                       value="<?= htmlspecialchars((string) $monthlyBudget, ENT_QUOTES, 'UTF-8') ?>"
                                       required>

                            </div>

                            <p class="input-help">
                                Enter the maximum amount you plan
                                to spend each month.
                            </p>

                            <div class="budget-form-actions">

                                <button type="submit" class="save-budget-btn">

                                    Save Budget

                                </button>

                                <a href="dashboard.php" class="cancel-budget-btn">

                                    Cancel

                                </a>

                            </div>

                        </form>

                    </section>

                </div>

                <!-- Budget Explanation -->

                <section class="budget-information">

                    <div class="information-icon">i</div>

                    <div>

                        <h3>How your budget works</h3>

                        <p>
                            Your recorded expenses are automatically
                            deducted from your monthly budget to
                            calculate your remaining balance.
                        </p>

                    </div>

                </section>

            <?php endif; ?>

        </main>

    </div>

</body>
</html>