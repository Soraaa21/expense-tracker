<?php

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    exit;
}

$currentPage = basename($_SERVER['SCRIPT_NAME']);

?>

<aside class="sidebar">

    <a href="dashboard.php" class="sidebar-brand">

        <div class="brand-icon">P</div>

        <div>
            <div class="brand-name">PocketPlan</div>
            <div class="brand-subtitle">Personal Finance</div>
        </div>

    </a>

    <nav class="sidebar-nav" aria-label="Main navigation">

        <a href="dashboard.php"
           class="nav-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
            Overview
        </a>

        <a href="dashboard.php#transactions"
           class="nav-link">
            Transactions
        </a>

        <a href="budget.php"
           class="nav-link <?= $currentPage === 'budget.php' ? 'active' : '' ?>">
            Budget
        </a>

        <a href="categories.php"
           class="nav-link <?= $currentPage === 'categories.php' ? 'active' : '' ?>">
            Categories
        </a>

    </nav>

    <div class="sidebar-footer">

        <div class="user-profile">

            <div class="user-avatar">U</div>

            <div class="user-details">

                <strong>
                    <?= htmlspecialchars($_SESSION['name'], ENT_QUOTES, 'UTF-8') ?>
                </strong>

                <span>Personal Account</span>

            </div>

        </div>

        <form action="logout.php" method="POST">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

            <button type="submit" class="logout-btn">
                Logout
            </button>

        </form>

    </div>

</aside>