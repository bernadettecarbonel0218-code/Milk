<?php
require __DIR__ . '/database.php';
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    if ($name === '' || $email === '' || $password === '') {
        $message = 'Please complete all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $message = 'Password must have at least 8 characters.';
    } elseif ($password !== $confirm) {
        $message = 'Passwords do not match.';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $message = 'That email is already registered.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            header('Location: index.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Moo Milk Tracker</title>
    <link rel="stylesheet" href="style.css?v=2">
</head>
<body>
<main class="auth-screen">
    <section class="auth-brand">
        <div class="auth-brand-content">
            <img class="auth-logo" src="b.png" alt="Moo Milk Tracker logo">
            <h1>Create Your Account</h1>
            <p>Get started by creating your account to manage your cow records and daily milk production.</p>
        </div>
    </section>
    <section class="auth-panel">
        <div class="auth-card">
            <h2>Registration</h2>
            <?php if ($message !== ''): ?>
                <p class="message error"><?php echo htmlspecialchars($message); ?></p>
            <?php endif; ?>
            <form method="post" action="register.php">
                <label for="name">Full Name</label>
                <input id="name" name="name" type="text" required value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                <label for="email">Email Address</label>
                <input id="email" name="email" type="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                <label for="password">Password</label>
                <div class="password-field">
                    <input id="password" name="password" type="password" minlength="8" required>
                    <button class="password-toggle" type="button" data-password-target="password">Show</button>
                </div>
                <label for="confirm_password">Confirm Password</label>
                <div class="password-field">
                    <input id="confirm_password" name="confirm_password" type="password" minlength="8" required>
                    <button class="password-toggle" type="button" data-password-target="confirm_password">Show</button>
                </div>
                <button class="button primary" type="submit" name="register">Create Account</button>
            </form>
            <p>Already have an account? <a href="index.php">Sign in</a></p>
        </div>
    </section>
</main>
<script src="script.js?v=2"></script>
</body>
</html>