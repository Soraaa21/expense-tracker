<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/db.php';

// Redirect authenticated users
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";
$name = "";
$email = "";

$success = $_SESSION['success'] ?? "";
unset($_SESSION['success']);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {

        $error = "Invalid request. Please refresh the page.";

    } elseif (
        !is_string($name) ||
        !is_string($email) ||
        !is_string($password) ||
        !is_string($confirm)
    ) {

        $error = "Invalid input.";

    } else {

        // Sanitize input
        $name = trim(strip_tags($name));
        $email = strtolower(trim($email));

        // Validate input
        if (
            empty($name) ||
            empty($email) ||
            empty($password) ||
            empty($confirm)
        ) {

            $error = "All fields are required.";

        } elseif (
            strlen($name) > 100 ||
            !preg_match('//u', $name) ||
            preg_match('/[\x00-\x1F\x7F]/', $name)
        ) {

            $error = "Enter a valid name.";

        } elseif (
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($email) > 100
        ) {

            $error = "Invalid email address.";

        } elseif (
            strlen($password) > 72 ||
            !preg_match('//u', $password) ||
            preg_match_all('/./us', $password) < 8 ||
            strpos($password, "\0") !== false
        ) {

            $error = "Use at least 8 characters and a maximum of 72 bytes.";

        } elseif ($password !== $confirm) {

            $error = "Passwords do not match.";

        } else {

            try {

                // Check if email already exists
                $stmt = $pdo->prepare(
                    "SELECT user_id
                     FROM users
                     WHERE email = ?"
                );

                $stmt->execute([$email]);

                if ($stmt->fetch()) {

                    $error = "Email is already registered.";

                } else {

                    // Secure password hashing
                    $hashedPassword = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    if ($hashedPassword === false) {
                        throw new RuntimeException(
                            "Unable to hash password."
                        );
                    }

                    // Begin database transaction
                    $pdo->beginTransaction();

                    // Insert new user
                    $stmt = $pdo->prepare(
                        "INSERT INTO users
                         (name, email, password)
                         VALUES (?, ?, ?)"
                    );

                    $stmt->execute([
                        $name,
                        $email,
                        $hashedPassword
                    ]);

                    $userId = $pdo->lastInsertId();

                    // Create default categories
                    $categories = [
                        "Food",
                        "Transportation",
                        "Education",
                        "Shopping",
                        "Bills",
                        "Other"
                    ];

                    $stmt = $pdo->prepare(
                        "INSERT INTO categories
                        (user_id, category_name)
                        VALUES (?, ?)"
                    );

                    foreach ($categories as $category) {

                        $stmt->execute([
                            $userId,
                            $category
                        ]);

                    }

                    $pdo->commit();

                    $_SESSION['success'] =
                        "Account created successfully! You can now sign in.";

                    header("Location: register.php");
                    exit;
                }

            } catch (Throwable $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log($e->getMessage());

                if (
                    $e instanceof PDOException &&
                    ($e->errorInfo[1] ?? 0) == 1062
                ) {

                    $error = "Email is already registered.";

                } else {

                    $error = "Registration failed. Please try again.";

                }
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Register | PocketPlan</title>

    <link rel="stylesheet" href="assets/auth.css">

    <script src="assets/auth.js" defer></script>

</head>

<body class="login-page register-page">

    <main class="auth-container">

        <!-- Left Panel -->

        <section class="auth-hero">

            <div class="auth-brand">

                <div class="auth-logo">P</div>

                <span>PocketPlan</span>

            </div>

            <div class="hero-content">

                <h1>Start your financial journey.</h1>

                <p>
                    Build better spending habits and manage your
                    monthly budget in one place.
                </p>

            </div>

            <!-- Application Features -->

            <div class="register-features">

                <div class="feature-item">

                    <div class="feature-icon">✓</div>

                    <span>Track your daily expenses</span>

                </div>

                <div class="feature-item">

                    <div class="feature-icon">✓</div>

                    <span>Manage your monthly budget</span>

                </div>

                <div class="feature-item">

                    <div class="feature-icon">✓</div>

                    <span>Understand your spending habits</span>

                </div>

            </div>

        </section>

        <!-- Registration Form -->

        <section class="auth-panel">

            <div class="auth-heading">

                <h2>Create your account</h2>

                <p>Start managing your personal finances.</p>

            </div>

            <?php if ($error): ?>

                <div class="auth-error" role="alert">

                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>

                </div>

            <?php endif; ?>

            <?php if ($success): ?>

                <div class="auth-success" role="status">

                    <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>

                </div>

            <?php endif; ?>

            <form method="POST" class="auth-form">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                <!-- Full Name -->

                <div class="form-group">

                    <label for="name">Full Name</label>

                    <input type="text"
                           id="name"
                           name="name"
                           placeholder="Enter your full name"
                           autocomplete="name"
                           maxlength="100"
                           value="<?= htmlspecialchars(is_string($name) ? $name : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                           required>

                </div>

                <!-- Email Address -->

                <div class="form-group">

                    <label for="email">Email Address</label>

                    <input type="email"
                           id="email"
                           name="email"
                           placeholder="you@example.com"
                           autocomplete="email"
                           maxlength="100"
                           value="<?= htmlspecialchars(is_string($email) ? $email : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                           required>

                </div>

                <!-- Password -->

                <div class="form-group">

                    <label for="password">Password</label>

                    <div class="password-wrapper">

                        <input type="password"
                               id="password"
                               name="password"
                               placeholder="Create a password"
                               autocomplete="new-password"
                               minlength="8"
                               maxlength="72"
                               aria-describedby="passwordHint"
                               required>

                        <button type="button"
                                id="togglePassword"
                                class="toggle-password"
                                aria-pressed="false">

                            Show

                        </button>

                    </div>

                    <small class="password-hint" id="passwordHint">

                        Use at least 8 characters.

                    </small>

                </div>

                <!-- Confirm Password -->

                <div class="form-group">

                    <label for="confirm_password">
                        Confirm Password
                    </label>

                    <div class="password-wrapper">

                        <input type="password"
                               id="confirm_password"
                               name="confirm_password"
                               placeholder="Confirm your password"
                               autocomplete="new-password"
                               minlength="8"
                               maxlength="72"
                               required>

                        <button type="button"
                                id="toggleConfirmPassword"
                                class="toggle-password"
                                aria-pressed="false">

                            Show

                        </button>

                    </div>

                </div>

                <!-- Register Button -->

                <button type="submit" class="login-button">

                    Create Account

                </button>

            </form>

            <p class="signup-text">

                Already have an account?

                <a href="login.php">Sign in</a>

            </p>

        </section>

    </main>

</body>
</html>