<?php
require 'config.php';
if (loggedIn()) { header('Location: dashboard.php'); exit; }

$errors = []; $success = false;

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['username'])) {
    $u = trim($_GET['username']); $e = trim($_GET['email']);
    $p = $_GET['password'];       $c = $_GET['confirm'];

    if (!$u || !$e || !$p || !$c)          $errors[] = 'All fields are required.';
    if ($u && (strlen($u)<3||strlen($u)>20)) $errors[] = 'Username must be 3–20 characters.';
    if ($e && !filter_var($e, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email.';
    if ($p && strlen($p) < 6)              $errors[] = 'Password must be at least 6 characters.';
    if ($p && $p !== $c)                   $errors[] = 'Passwords do not match.';

    if (!$errors) {
        $row = $pdo->prepare("SELECT id FROM users WHERE username=? OR email=?");
        $row->execute([$u, $e]);
        if ($row->fetch()) {
            $errors[] = 'Username or email already taken.';
        } else {
            $pdo->prepare("INSERT INTO users (username,email,password) VALUES (?,?,?)")
                ->execute([$u, $e, password_hash($p, PASSWORD_DEFAULT)]);
            setcookie('fastlane_last_registered', $u, time()+604800, '/');
            $success = true;
        }
    }
}
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Sign Up — fastLANE</title>
<?= baseCSS('body{display:flex;align-items:center;justify-content:center}') ?>
</head><body>
<div class="auth-card">
    <h1>fastLANE</h1>
    <p class="sub">Create your account</p>

    <?php if ($success): ?>
        <p style="color:#27ae60;text-align:center;margin-bottom:14px">✓ Account created! <a href="login.php" class="txt-link">Log in</a></p>
    <?php endif; ?>
    <?php if ($errors): ?>
        <ul style="color:#c0392b;font-size:.85rem;padding-left:18px;margin-bottom:14px">
            <?php foreach ($errors as $err): ?><li><?= htmlspecialchars($err) ?></li><?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <!-- GET method: data goes in the URL query string -->
    <form method="GET" action="signup.php">
        <label>Username</label>
        <input type="text" name="username" value="<?= htmlspecialchars($_GET['username'] ?? '') ?>" placeholder="Your username">
        <label>Email</label>
        <input type="email" name="email" value="<?= htmlspecialchars($_GET['email'] ?? '') ?>" placeholder="you@email.com">
        <label>Password</label>
        <input type="password" name="password" placeholder="Min. 6 characters">
        <label>Confirm Password</label>
        <input type="password" name="confirm" placeholder="Repeat password">
        <button type="submit" class="btn btn-w">Sign Up</button>
    </form>
    <div class="link">Already have an account? <a href="login.php" class="txt-link">Log in</a></div>
</div>
</body></html>
