<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {

        $error = "Invalid request. Please refresh the page.";

    } elseif (!is_string($email) || !is_string($password)) {

        $error = "Invalid input.";

    } else {

        $email = strtolower(trim($email));

        if (
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($email) > 100 ||
            empty($password) ||
            strlen($password) > 72 ||
            strpos($password, "\0") !== false
        ) {

            $error = "Please enter a valid email and password.";

        } else {

            try {

                $stmt = $pdo->prepare(
                    "SELECT user_id, name, email, password
                     FROM users
                     WHERE email = ?"
                );

                $stmt->execute([$email]);

                $user = $stmt->fetch();

                if ($user && password_verify(
                    $password,
                    $user['password']
                )) {

                    session_regenerate_id(true);

                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['name'] = $user['name'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['last_activity'] = time();

                    $_SESSION['csrf_token'] =
                        bin2hex(random_bytes(32));

                    header("Location: dashboard.php");
                    exit;

                } else {

                    $error = "Invalid email or password.";

                }

            } catch (PDOException $e) {

                error_log($e->getMessage());

                $error = "Unable to sign in. Please try again.";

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

    <title>Login | PocketPlan</title>

    <link rel="stylesheet" href="assets/auth.css">

    <script src="assets/auth.js" defer></script>

</head>

<body class="login-page">

    <main class="auth-container">

        <!-- Left Panel -->

        <section class="auth-hero">

            <div class="auth-brand">
                <div class="auth-logo">P</div>
                <span>PocketPlan</span>
            </div>

            <div class="hero-content">

                <h1>Make every peso count.</h1>

                <p>
                    Track your daily expenses, organize your spending,
                    and take control of your monthly budget.
                </p>

            </div>

            <div class="finance-preview">

                <span>Sample monthly balance</span>

                <h2>₱3,250.00</h2>

                <div class="finance-chart">

                    <div style="height: 28%"></div>
                    <div style="height: 42%"></div>
                    <div style="height: 34%"></div>
                    <div style="height: 65%"></div>
                    <div style="height: 48%"></div>
                    <div style="height: 72%"></div>
                    <div style="height: 58%"></div>
                    <div style="height: 90%"></div>
                    <div style="height: 76%"></div>
                    <div style="height: 100%"></div>

                </div>

            </div>

        </section>

        <!-- Right Panel -->

        <section class="auth-panel">

            <div class="auth-heading">

                <h2>Welcome back</h2>

                <p>Sign in to manage your personal finances.</p>

            </div>

            <?php if ($error): ?>

                <div class="auth-error" role="alert">

                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>

                </div>

            <?php endif; ?>

            <form method="POST" class="auth-form">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                <div class="form-group">

                    <label for="email">Email address</label>

                    <input type="email"
                           id="email"
                           name="email"
                           placeholder="you@example.com"
                           autocomplete="email"
                           maxlength="100"
                           value="<?= htmlspecialchars(is_string($email) ? $email : '', ENT_QUOTES, 'UTF-8') ?>"
                           required>

                </div>

                <div class="form-group">

                    <label for="password">Password</label>

                    <div class="password-wrapper">

                        <input type="password"
                               id="password"
                               name="password"
                               placeholder="Enter your password"
                               autocomplete="current-password"
                               required>

                        <button type="button"
                                id="togglePassword"
                                class="toggle-password"
                                aria-pressed="false">
                            Show
                        </button>

                    </div>

                </div>

                <button type="submit" class="login-button">

                    Sign in

                </button>

            </form>

            <p class="signup-text">

                Don't have an account?

                <a href="register.php">Sign up</a>

            </p>

        </section>

    </main>

</body>
</html>