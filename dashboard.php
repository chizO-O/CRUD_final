<?php
require 'config.php';
guard();

// Logout
if (isset($_POST['logout'])) {
    setcookie('fastlane_remember','',time()-3600,'/');
    setcookie('fastlane_last_login','',time()-3600,'/');
    setcookie('fastlane_last_registered','',time()-3600,'/');
    session_destroy(); header('Location: login.php'); exit;
}

$name  = htmlspecialchars($_SESSION['user']['username']);
$email = htmlspecialchars($_SESSION['user']['email']);

$totalCars     = $pdo->query("SELECT COUNT(*) FROM cars")->fetchColumn();
$availableCars = $pdo->query("SELECT COUNT(*) FROM cars WHERE status='available'")->fetchColumn();
$activeRentals = $pdo->query("SELECT COUNT(*) FROM rentals WHERE status='active'")->fetchColumn();
$revenue       = $pdo->query("SELECT COALESCE(SUM(total_cost),0) FROM rentals WHERE status IN ('active','completed')")->fetchColumn();

$recent = $pdo->query("SELECT r.*,u.username,c.brand,c.model FROM rentals r
                        JOIN users u ON r.user_id=u.id JOIN cars c ON r.car_id=c.id
                        ORDER BY r.created_at DESC LIMIT 5")->fetchAll();
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard — fastLANE</title>
<?= baseCSS() ?>
</head><body>
<?= navbar() ?>
<div class="wrap">
    <?= showFlash() ?>

    <!-- Welcome -->
    <div class="box" style="padding:32px;text-align:center;margin-bottom:20px">
        <h2 style="font-size:1.7rem;color:#c0392b;margin-bottom:8px">Welcome, <?= $name ?>! 🚗</h2>
        <p style="color:#666">You're logged in to <strong>fastLANE</strong> — your go-to car rental service.</p>
    </div>

    <!-- Stats -->
    <div class="stats">
        <div class="stat b"><div class="lbl">Total Cars</div><div class="val"><?= $totalCars ?></div></div>
        <div class="stat g"><div class="lbl">Available</div><div class="val"><?= $availableCars ?></div></div>
        <div class="stat o"><div class="lbl">Active Rentals</div><div class="val"><?= $activeRentals ?></div></div>
        <div class="stat"><div class="lbl">Revenue</div><div class="val">₱<?= number_format($revenue,0) ?></div></div>
    </div>

    <!-- Session Data -->
    <div class="box" style="margin-bottom:20px">
        <div class="info-head blue">Session Data</div>
        <div class="info-row"><span class="k">Username</span><span class="v"><?= $name ?></span></div>
        <div class="info-row"><span class="k">Email</span><span class="v"><?= $email ?></span></div>
        <div class="info-row"><span class="k">Role</span><span class="v"><?= htmlspecialchars($_SESSION['user']['role']) ?></span></div>
        <div class="info-row"><span class="k">Session ID</span><span class="v" style="font-size:.78rem"><?= session_id() ?></span></div>
    </div>

    <!-- Cookie Data -->
    <div class="box" style="margin-bottom:20px">
        <div class="info-head orange">Cookie Data</div>
        <?php
        $cookies = ['fastlane_remember'=>'Remember Me','fastlane_last_login'=>'Last Login','fastlane_last_registered'=>'Last Registered'];
        $found = false;
        foreach ($cookies as $key => $label):
            if (!empty($_COOKIE[$key])): $found = true; ?>
            <div class="info-row"><span class="k"><?= $label ?></span><span class="v"><?= htmlspecialchars($_COOKIE[$key]) ?></span></div>
        <?php endif; endforeach;
        if (!$found): ?><div class="no-data">No cookies yet. Log in with "Remember me" checked.</div><?php endif; ?>
    </div>

    <!-- Recent Rentals -->
    <div class="box">
        <div class="box-head">Recent Rentals <a href="rentals.php" style="font-size:.82rem;color:#c0392b;font-weight:400">View all →</a></div>
        <?php if (!$recent): ?>
            <div class="empty">No rentals yet.</div>
        <?php else: ?>
        <table>
            <tr><th>Customer</th><th>Car</th><th>Start</th><th>End</th><th>Total</th><th>Status</th></tr>
            <?php foreach ($recent as $r): ?>
            <tr>
                <td><?= htmlspecialchars($r['username']) ?></td>
                <td><?= htmlspecialchars($r['brand'].' '.$r['model']) ?></td>
                <td><?= $r['start_date'] ?></td><td><?= $r['end_date'] ?></td>
                <td>₱<?= number_format($r['total_cost'],2) ?></td>
                <td><span class="badge b-<?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span></td>
            </tr>
            <?php endforeach; ?>
        </table>
        <?php endif; ?>
    </div>
</div>
</body></html>
