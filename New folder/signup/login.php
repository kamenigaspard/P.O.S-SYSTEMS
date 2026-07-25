<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $user = authenticate_user($username, $password);
    if ($user) {
        $_SESSION['user'] = $user;
        header('Location: ../index.php');
        exit;
    }

    $message = 'Invalid username or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Login</title>
    <link rel="stylesheet" href="../styles.css" />
  </head>
  <body>
    <div class="layout" style="justify-content:center; align-items:center;">
      <div class="cashier-panel" style="max-width:480px; width:100%;">
        <h2>Login</h2>
        <?php if ($message !== ''): ?>
          <div class="alert"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <form method="post" class="cashier-form">
          <input type="text" name="username" placeholder="Username" required />
          <input type="password" name="password" placeholder="Password" required />
          <button type="submit">Login</button>
        </form>
        <p style="margin-top:12px;">Don’t have an account? <a href="signup.php">Sign Up</a></p>
      </div>
    </div>
  </body>
</html>
