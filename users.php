<?php
require 'config.php';
adminOnly();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['action'] ?? '';

    if ($a === 'edit') {
        $id=$_POST['id']; $u=trim($_POST['username']); $e=trim($_POST['email']); $r=$_POST['role'];
        if (!$u||!$e) { flash('Name and email are required.','danger'); }
        elseif (!filter_var($e,FILTER_VALIDATE_EMAIL)) { flash('Invalid email.','danger'); }
        else {
            if (!empty($_POST['new_password']))
                $pdo->prepare("UPDATE users SET username=?,email=?,password=?,role=? WHERE id=?")
                    ->execute([$u,$e,password_hash($_POST['new_password'],PASSWORD_DEFAULT),$r,$id]);
            else
                $pdo->prepare("UPDATE users SET username=?,email=?,role=? WHERE id=?")
                    ->execute([$u,$e,$r,$id]);
            flash('User updated!');
        }
    }

    if ($a === 'delete') {
        $id=(int)$_POST['id'];
        if ($id==$_SESSION['user']['id']) flash('Cannot delete your own account.','danger');
        else { $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$id]); flash('User deleted.','danger'); }
    }

    header('Location: users.php'); exit;
}

$users = $pdo->query("SELECT id,username,email,role,created_at FROM users ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Users — fastLANE</title>
<?= baseCSS() ?>
</head><body>
<?= navbar() ?>
<div class="wrap">
    <?= showFlash() ?>

    <div class="box">
        <div class="box-head">User Accounts</div>
        <table>
            <tr><th>#</th><th>Username</th><th>Email</th><th>Role</th><th>Registered</th><th>Actions</th></tr>
            <?php foreach ($users as $u): ?>
            <tr>
                <td><?= $u['id'] ?></td>
                <td><strong><?= htmlspecialchars($u['username']) ?></strong></td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td><span class="badge b-<?= $u['role'] ?>"><?= $u['role'] ?></span></td>
                <td><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
                <td>
                    <button class="btn btn-sm btn-outline" onclick="openEdit(<?= htmlspecialchars(json_encode($u)) ?>)">Edit</button>
                    <?php if($u['id']!=$_SESSION['user']['id']): ?>
                    <button class="btn btn-sm btn-gray" onclick="openDel(<?= $u['id'] ?>,'<?= htmlspecialchars($u['username']) ?>')">Delete</button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal-bg" id="editModal">
 <div class="modal">
  <div class="modal-head">Edit User <button class="close" onclick="hideModal('editModal')">×</button></div>
  <form method="POST"><input type="hidden" name="action" value="edit"><input type="hidden" name="id" id="eId">
  <div class="modal-body">
   <label>Username</label><input type="text" name="username" id="eUser" required>
   <label>Email</label><input type="email" name="email" id="eEmail" required>
   <label>Role</label>
   <select name="role" id="eRole"><option value="user">User</option><option value="admin">Admin</option></select>
   <label>New Password <span style="color:#bbb;font-size:.8rem">(leave blank to keep)</span></label>
   <input type="password" name="new_password" placeholder="New password">
  </div>
  <div class="modal-foot">
   <button type="button" class="btn btn-gray" onclick="hideModal('editModal')">Cancel</button>
   <button type="submit" class="btn">Save</button>
  </div></form>
 </div>
</div>

<!-- Delete Modal -->
<div class="modal-bg" id="delModal">
 <div class="modal" style="max-width:320px">
  <div class="modal-head">Delete User <button class="close" onclick="hideModal('delModal')">×</button></div>
  <div class="modal-body">Delete <strong id="dName"></strong>?</div>
  <div class="modal-foot"><form method="POST"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" id="dId">
   <button type="button" class="btn btn-gray" onclick="hideModal('delModal')">Cancel</button>
   <button type="submit" class="btn">Delete</button>
  </form></div>
 </div>
</div>

<script>
function showModal(id)  { document.getElementById(id).classList.add('open'); }
function hideModal(id) { document.getElementById(id).classList.remove('open'); }
function openEdit(u) {
    document.getElementById('eId').value    = u.id;
    document.getElementById('eUser').value  = u.username;
    document.getElementById('eEmail').value = u.email;
    document.getElementById('eRole').value  = u.role;
    showModal('editModal');
}
function openDel(id,name) { document.getElementById('dId').value=id; document.getElementById('dName').textContent=name; showModal('delModal'); }
document.querySelectorAll('.modal-bg').forEach(bg=>bg.addEventListener('click',e=>{if(e.target===bg)bg.classList.remove('open')}));
</script>
</body></html>
