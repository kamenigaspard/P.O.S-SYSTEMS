<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $status = trim((string) ($_POST['status'] ?? 'cashier'));
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if ($username === '' || $password === '' || $confirmPassword === '') {
        $message = 'Please fill in all fields.';
    } elseif ($password !== $confirmPassword) {
        $message = 'Passwords do not match.';
    } else {
        $user = register_user($username, $status, $password);

        if ($user) {
            $_SESSION['user'] = $user;
            header('Location: ../index.php');
            exit;
        }

        $message = 'Username already exists.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Sign Up</title>
    <link rel="stylesheet" href="../styles.css" />
  </head>
  <body>
    <div class="layout" style="justify-content:center; align-items:center;">
      <div class="cashier-panel" style="max-width:480px; width:100%;">
        <h2>Create Account</h2>
        <?php if ($message !== ''): ?>
          <div class="alert"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <form method="post" class="cashier-form">
          <input type="text" name="username" placeholder="Name" required />
          <select name="status" required>
            <option value="admin">Admin</option>
            <option value="cashier">Cashier</option>
          </select>
          <input type="password" name="password" placeholder="Password" required />
          <input type="password" name="confirm_password" placeholder="Confirm Password" required />
          <button type="submit">Sign Up</button>
        </form>
        <p style="margin-top:12px;">Already have an account? <a href="login.php">Login</a></p>
      </div>
    </div>
  </body>
</html>
