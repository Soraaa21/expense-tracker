<?php

function validateExpense($data, $pdo, $userId) {

    $description = $data['description'] ?? '';
    $amount = $data['amount'] ?? '';
    $categoryId = $data['category_id'] ?? '';
    $expenseDate = $data['expense_date'] ?? '';

    // Check input types
    if (
        !is_string($description) ||
        !is_string($amount) ||
        !is_string($categoryId) ||
        !is_string($expenseDate)
    ) {
        throw new InvalidArgumentException("Invalid input.");
    }

    // Sanitize description
    $description = trim(strip_tags($description));

    // Validate description
    if (empty($description) || strlen($description) > 255) {
        throw new InvalidArgumentException(
            "Enter a valid description."
        );
    }

    // Validate amount
    if (
        !preg_match('/^\d{1,10}(\.\d{1,2})?$/D', $amount) ||
        (float) $amount <= 0
    ) {
        throw new InvalidArgumentException(
            "Enter a valid amount greater than zero."
        );
    }

    // Validate category ID
    $categoryId = filter_var(
        $categoryId,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($categoryId === false) {
        throw new InvalidArgumentException(
            "Please select a valid category."
        );
    }

    // Validate expense date
    if (
        !preg_match(
            '/^(19[0-9]{2}|20[0-9]{2})-(\d{2})-(\d{2})$/D',
            $expenseDate,
            $parts
        ) ||
        !checkdate(
            (int) $parts[2],
            (int) $parts[3],
            (int) $parts[1]
        )
    ) {
        throw new InvalidArgumentException(
            "Enter a valid expense date."
        );
    }

    // Verify that the category belongs to the user
    $stmt = $pdo->prepare(
        "SELECT category_id FROM categories
         WHERE category_id = ? AND user_id = ?"
    );

    $stmt->execute([$categoryId, $userId]);

    if (!$stmt->fetch()) {
        throw new InvalidArgumentException(
            "Invalid expense category."
        );
    }

    return [
        'description' => $description,
        'amount' => $amount,
        'category_id' => $categoryId,
        'expense_date' => $expenseDate
    ];
}