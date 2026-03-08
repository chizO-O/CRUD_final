<?php
require 'config.php';
if (loggedIn()) { header('Location: dashboard.php'); exit; }

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim($_POST['username']); $p = $_POST['password']; $rem = isset($_POST['remember']);

    if (!$u) $errors[] = 'Username is required.';
    if (!$p) $errors[] = 'Password is required.';

    if (!$errors) {
        $row = $pdo->prepare("SELECT * FROM users WHERE username=?");
        $row->execute([$u]); $user = $row->fetch();

        if ($user && password_verify($p, $user['password'])) {
            $_SESSION['user'] = ['id'=>$user['id'],'username'=>$user['username'],'email'=>$user['email'],'role'=>$user['role']];
            setcookie('fastlane_remember',   $rem ? $u : '', $rem ? time()+604800 : time()-3600, '/');
            setcookie('fastlane_last_login', date('M d, Y h:i A'), time()+604800, '/');
            header('Location: dashboard.php'); exit;
        } else {
            $errors[] = 'Invalid username or password.';
        }
    }
}

$remembered = $_COOKIE['fastlane_remember'] ?? '';
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Log In — fastLANE</title>
<?= baseCSS('body{display:flex;align-items:center;justify-content:center}') ?>
</head><body>
<div class="auth-card">
    <h1>fastLANE</h1>
    <p class="sub">Sign in to your account</p>

    <?= showFlash() ?>
    <?php if ($errors): ?>
        <ul style="color:#c0392b;font-size:.85rem;padding-left:18px;margin-bottom:14px">
            <?php foreach ($errors as $err): ?><li><?= htmlspecialchars($err) ?></li><?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <!-- POST method: data sent in request body, not visible in URL -->
    <form method="POST" action="login.php">
        <label>Username</label>
        <input type="text" name="username" value="<?= htmlspecialchars($_POST['username'] ?? $remembered) ?>" placeholder="Your username">
        <label>Password</label>
        <input type="password" name="password" placeholder="Your password">
        <label class="remember">
            <input type="checkbox" name="remember" <?= $remembered ? 'checked' : '' ?>> Remember me
        </label>
        <button type="submit" class="btn btn-w">Log In</button>
    </form>
    <div class="link">No account yet? <a href="signup.php" class="txt-link">Sign up</a></div>
    <p class="hint">Demo: admin / admin123</p>
</div>
</body></html>
