<?php

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/db.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit("Invalid request method.");
}

$userId = $_SESSION['user_id'];
$token = $_POST['csrf_token'] ?? '';

// Validate CSRF token
if (
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    http_response_code(403);
    exit("Invalid security token.");
}

// Validate expense ID
$expenseId = filter_var(
    $_POST['expense_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($expenseId === false) {
    http_response_code(400);
    exit("Invalid expense ID.");
}

try {

    // Delete the expense belonging to the logged-in user
    $stmt = $pdo->prepare(
        "DELETE FROM expenses
         WHERE expense_id = ?
         AND user_id = ?"
    );

    $stmt->execute([$expenseId, $userId]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        exit("Expense not found.");
    }

    $_SESSION['expense_success'] =
        "Expense deleted successfully!";

    // Return to the selected month
    $month = $_POST['month'] ?? '';

    if (
        is_string($month) &&
        preg_match('/^(19[0-9]{2}|20[0-9]{2})-(0[1-9]|1[0-2])$/D', $month)
    ) {
        header("Location: dashboard.php?month=" . $month);
    } else {
        header("Location: dashboard.php");
    }

    exit;

} catch (PDOException $e) {

    error_log($e->getMessage());

    http_response_code(500);
    exit("Unable to delete expense. Please try again.");
}