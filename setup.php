<?php
require 'config.php';
$pdo->prepare("DELETE FROM users WHERE username='admin'")->execute();
$pdo->prepare("INSERT INTO users (username,email,password,role) VALUES ('admin','admin@fastlane.com',?,'admin')")
    ->execute([password_hash('admin123', PASSWORD_DEFAULT)]);
echo "<div style='font-family:sans-serif;padding:40px;'>
        <h2 style='color:green'>✓ Admin account ready!</h2>
        <p style='margin-top:10px'>Username: <strong>admin</strong> &nbsp;|&nbsp; Password: <strong>admin123</strong></p>
        <a href='login.php' style='color:#c0392b;margin-top:14px;display:inline-block'>→ Go to Login</a>
        <p style='margin-top:16px;color:#aaa;font-size:.85rem'>⚠ Delete this file after logging in.</p>
      </div>";
