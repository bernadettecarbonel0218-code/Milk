<?php
require __DIR__ . '/database.php';
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email']));
    $password = $_POST['password'];
    $sql = "SELECT id, name, email, password FROM users WHERE email = ? LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_name'] = $user['name'];
        header('Location: dashboard.php');
        exit;
    } else {
        $message = 'Incorrect email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Moo Milk Tracker - Login</title>
    <link rel="stylesheet" href="style.css?v=2">
</head>
<body>
<main class="auth-screen">
    <section class="auth-brand">
        <div class="auth-brand-content">
            <img class="auth-logo" src="b.png" alt="Moo Milk Tracker logo">
            <h1>Milk records, organized.</h1>
            <p>Manage your cow records and monitor daily milk production in one simple place.</p>
        </div>
    </section>
    <section class="auth-panel">
        <div class="auth-card">
            <h2>Sign In</h2>
            <?php if ($message !== ''): ?>
                <p class="message error"><?php echo htmlspecialchars($message); ?></p>
            <?php endif; ?>
            <form method="post" action="index.php">
                <label for="email">Email Address</label>
                <input id="email" name="email" type="email" required>
                <label for="password">Password</label>
                <div class="password-field">
                    <input id="password" name="password" type="password" required>
                    <button class="password-toggle" type="button" data-password-target="password" aria-label="Show password" aria-pressed="false">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M12 5c-5.5 0-9.5 4.2-10.5 7 1 2.8 5 7 10.5 7s9.5-4.2 10.5-7C21.5 9.2 17.5 5 12 5zm0 11.5A4.5 4.5 0 1 1 12 7.5a4.5 4.5 0 0 1 0 9zm0-2.5a2 2 0 1 0 0-4 2 2 0 0 0 0 4z"/>
                        </svg>
                    </button>
                </div>
                <button class="button primary" type="submit" name="login">Sign In</button>
            </form>
            <p>Need an account? <a href="register.php">Register</a></p>
        </div>
    </section>
</main>
<script src="script.js?v=2"></script>
</body>
</html>