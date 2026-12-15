<?php

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/db.php';

date_default_timezone_set('Asia/Manila');

$userId = $_SESSION['user_id'];
$error = "";

// Get selected month
$month = $_GET['month'] ?? date('Y-m');

if (
    !is_string($month) ||
    !preg_match('/^(19[0-9]{2}|20[0-9]{2})-(0[1-9]|1[0-2])$/D', $month)
) {
    $month = date('Y-m');
}

$startDate = $month . '-01';

$endDate = (new DateTimeImmutable($startDate))
    ->modify('+1 month')
    ->format('Y-m-d');

try {

    // Retrieve monthly budget
    $stmt = $pdo->prepare(
        "SELECT monthly_budget FROM users WHERE user_id = ?"
    );

    $stmt->execute([$userId]);

    $monthlyBudget = (float) $stmt->fetchColumn();

    // Calculate total expenses
    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(amount), 0)
         FROM expenses
         WHERE user_id = ?
         AND expense_date >= ?
         AND expense_date < ?"
    );

    $stmt->execute([$userId, $startDate, $endDate]);

    $totalExpenses = (float) $stmt->fetchColumn();

    // Calculate remaining budget
    $remainingBudget = round(
        $monthlyBudget - $totalExpenses,
        2
    );

    // Retrieve transactions and categories
    $stmt = $pdo->prepare(
        "SELECT expenses.*, categories.category_name
         FROM expenses
         INNER JOIN categories
         ON expenses.category_id = categories.category_id
         AND expenses.user_id = categories.user_id
         WHERE expenses.user_id = ?
         AND expenses.expense_date >= ?
         AND expenses.expense_date < ?
         ORDER BY expenses.expense_date DESC,
                  expenses.expense_id DESC"
    );

    $stmt->execute([$userId, $startDate, $endDate]);

    $expenses = $stmt->fetchAll();

} catch (PDOException $e) {

    error_log($e->getMessage());

    $error = "Unable to load dashboard information.";

}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | Expense Tracker</title>

    <link rel="stylesheet" href="assets/style.css">
    <script src="assets/script.js" defer></script>
    <link rel="stylesheet" href="assets/layout.css">

    
</head>

<body class="app-page">

    <div class="app-shell">

        <?php require __DIR__ . '/includes/sidebar.php'; ?>

        <main class="app-main">

            <header class="app-header">

                <div>

                    <h1>Overview</h1>

                    <p>
                        Welcome back,
                        <?= htmlspecialchars($_SESSION['name'], ENT_QUOTES, 'UTF-8') ?>.
                        Manage your personal finances.
                    </p>

                </div>

              

            </header>

    <?php if ($error): ?>

        <p class="negative">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </p>

    <?php else: ?>

        <!-- Monthly Filter -->

        <form method="GET">

            <label for="month">Select Month:</label>

            <input type="month"
                   id="month"
                   name="month"
                   min="1900-01"
                   max="2099-12"
                   value="<?= htmlspecialchars($month, ENT_QUOTES, 'UTF-8') ?>"
                   required>

            <button type="submit">Filter</button>

        </form>

        <br>

        

        <!-- Budget Overview -->

        <h2>Budget Overview</h2>

        <div class="budget-grid">

            <div class="budget-card primary">

                <h3>Monthly Budget</h3>

                <p>₱<?= number_format($monthlyBudget, 2) ?></p>

                <a href="budget.php">Edit Budget</a>

            </div>

            <div class="budget-card">

                <h3>Total Expenses</h3>

                <p>₱<?= number_format($totalExpenses, 2) ?></p>

            </div>

            <div class="budget-card">

                <h3>Remaining Budget</h3>

                <p class="<?= $remainingBudget < 0 ? 'negative' : 'positive' ?>">

                    <?= $remainingBudget < 0 ? '-' : '' ?>₱<?= number_format(abs($remainingBudget), 2) ?>

                </p>

            </div>

        </div>

        <!-- Budget Success Message -->

        <?php if (!empty($_SESSION['budget_success'])): ?>

            <p class="positive">

                <?= htmlspecialchars($_SESSION['budget_success'], ENT_QUOTES, 'UTF-8') ?>

            </p>

            <?php unset($_SESSION['budget_success']); ?>

        <?php endif; ?>

        <!-- Budget Progress Bar -->

        <div class="budget-usage"
             id="budgetUsage"
             data-budget="<?= number_format($monthlyBudget, 2, '.', '') ?>"
             data-expenses="<?= number_format($totalExpenses, 2, '.', '') ?>">

            <h3>Budget Usage</h3>

            <p id="budgetPercentage">0%</p>

            <progress id="budgetProgress"
                      max="100"
                      value="0"
                      aria-label="Budget usage">
            </progress>

            <p id="budgetMessage"></p>

        </div>

        <!-- Transaction History -->

        <h2 id="transactions">Transaction History</h2>

        <?php if (!empty($_SESSION['expense_success'])): ?>

            <p class="positive">

                <?= htmlspecialchars($_SESSION['expense_success'], ENT_QUOTES, 'UTF-8') ?>

            </p>

            <?php unset($_SESSION['expense_success']); ?>

        <?php endif; ?>

        <a href="add_expense.php" class="btn">
            + Add New Expense
        </a>

        <!-- Search and Category Filter -->

        <div class="expense-filters">

            <input type="search"
                   id="searchExpense"
                   placeholder="Search expenses..."
                   aria-label="Search expenses">

            <select id="categoryFilter"
                    aria-label="Filter by category">

                <option value="">All Categories</option>

            </select>

        </div>

        <!-- Expense Table -->

        <div class="table-wrap">

            <table id="expenseTable">

                <thead>

                    <tr>

                       
                        <th>Description</th>
                        <th>Category</th>
                        <th>Amount</th>
                        <th>Date</th>
                        <th>Actions</th>

                    </tr>

                </thead>

                <tbody>

                    <?php if (empty($expenses)): ?>

                        <tr>

                            <td colspan="5">
                            
                                No expenses recorded.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($expenses as $expense): ?>

                            <tr>

                               

                                <td>
                                    <?= htmlspecialchars($expense['description'], ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($expense['category_name'], ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td>
                                    ₱<?= number_format($expense['amount'], 2) ?>
                                </td>

                                <td>
                                    <span class="category-badge category-<?=(int) $expense['category_id'] %6 ?>">
                                        <?= htmlspecialchars($expense['category_name'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                        </td>

                                <td>

                                   

                                    <form action="delete_expense.php"
                                          method="POST"
                                          style="display: inline; margin-left: 8px;"
                                          onsubmit="return confirm('Are you sure you want to delete this expense?');">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                                        <input type="hidden"
                                               name="expense_id"
                                               value="<?= (int) $expense['expense_id'] ?>">

                                        <input type="hidden"
                                               name="month"
                                               value="<?= htmlspecialchars($month, ENT_QUOTES, 'UTF-8') ?>">

                                        <button type="submit">
                                            Delete
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

    </main>

    </div>


</body>
</html>