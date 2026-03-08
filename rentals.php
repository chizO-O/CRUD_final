<?php
require 'config.php';
guard();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['action'] ?? '';

    if ($a === 'add') {
        $car_id = (int)$_POST['car_id'];
        $uid    = isAdmin() && !empty($_POST['user_id']) ? (int)$_POST['user_id'] : $_SESSION['user']['id'];
        $start  = $_POST['start_date']; $end = $_POST['end_date'];
        $notes  = trim($_POST['notes'] ?? '');

        if (!$car_id || !$start || !$end) {
            flash('Fill in all required fields.','danger');
        } elseif ($end <= $start) {
            flash('End date must be after start date.','danger');
        } else {
            $car = $pdo->prepare("SELECT * FROM cars WHERE id=? AND status='available'");
            $car->execute([$car_id]); $cd = $car->fetch();
            if (!$cd) {
                flash('Car is not available.','danger');
            } else {
                $days  = (strtotime($end)-strtotime($start))/86400;
                $total = $days * $cd['daily_rate'];
                $pdo->prepare("INSERT INTO rentals (user_id,car_id,start_date,end_date,total_days,total_cost,notes) VALUES (?,?,?,?,?,?,?)")
                    ->execute([$uid,$car_id,$start,$end,$days,$total,$notes]);
                $pdo->prepare("UPDATE cars SET status='rented' WHERE id=?")->execute([$car_id]);
                flash('Rental created!');
            }
        }
    }

    if ($a === 'status' && isAdmin()) {
        $id = (int)$_POST['id']; $s = $_POST['status'];
        if (in_array($s,['pending','active','completed','cancelled'])) {
            $row = $pdo->prepare("SELECT car_id FROM rentals WHERE id=?");
            $row->execute([$id]); $r = $row->fetch();
            $pdo->prepare("UPDATE rentals SET status=? WHERE id=?")->execute([$s,$id]);
            if (in_array($s,['completed','cancelled']) && $r)
                $pdo->prepare("UPDATE cars SET status='available' WHERE id=?")->execute([$r['car_id']]);
            flash('Status updated!');
        }
    }

    if ($a === 'delete') {
        $id=(int)$_POST['id'];
        $row=$pdo->prepare("SELECT car_id,status FROM rentals WHERE id=?");
        $row->execute([$id]); $r=$row->fetch();
        if ($r && $r['status']==='active')
            $pdo->prepare("UPDATE cars SET status='available' WHERE id=?")->execute([$r['car_id']]);
        $pdo->prepare("DELETE FROM rentals WHERE id=?")->execute([$id]);
        flash('Rental deleted.','danger');
    }

    header('Location: rentals.php'); exit;
}

// Read
$sql    = "SELECT r.*,u.username,c.brand,c.model,c.plate_number FROM rentals r JOIN users u ON r.user_id=u.id JOIN cars c ON r.car_id=c.id";
$params = [];
if (!isAdmin()) { $sql .= " WHERE r.user_id=?"; $params[] = $_SESSION['user']['id']; }
$sql .= " ORDER BY r.created_at DESC";
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$rentals = $stmt->fetchAll();

$avail    = $pdo->query("SELECT * FROM cars WHERE status='available'")->fetchAll();
$allUsers = isAdmin() ? $pdo->query("SELECT id,username FROM users ORDER BY username")->fetchAll() : [];
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Rentals — fastLANE</title>
<?= baseCSS() ?>
</head><body>
<?= navbar() ?>
<div class="wrap">
    <?= showFlash() ?>

    <div class="box">
        <div class="box-head">Rentals
            <button class="btn btn-sm" onclick="showModal('addModal')">+ New Rental</button>
        </div>
        <?php if (!$rentals): ?>
            <div class="empty">No rentals found.</div>
        <?php else: ?>
        <div style="overflow-x:auto">
        <table>
            <tr><th>#</th><th>Customer</th><th>Car</th><th>Plate</th><th>Start</th><th>End</th><th>Days</th><th>Total</th><th>Status</th><th>Actions</th></tr>
            <?php foreach ($rentals as $r): ?>
            <tr>
                <td><?= $r['id'] ?></td>
                <td><?= htmlspecialchars($r['username']) ?></td>
                <td><?= htmlspecialchars($r['brand'].' '.$r['model']) ?></td>
                <td><code><?= htmlspecialchars($r['plate_number']) ?></code></td>
                <td><?= $r['start_date'] ?></td><td><?= $r['end_date'] ?></td>
                <td><?= $r['total_days'] ?></td>
                <td>₱<?= number_format($r['total_cost'],2) ?></td>
                <td><span class="badge b-<?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span></td>
                <td>
                    <?php if(isAdmin()): ?>
                    <button class="btn btn-sm btn-outline" onclick="openStatus(<?= $r['id'] ?>,'<?= $r['status'] ?>')">Status</button>
                    <?php endif; ?>
                    <button class="btn btn-sm btn-gray" onclick="openDel(<?= $r['id'] ?>)">Delete</button>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Rental Modal -->
<div class="modal-bg" id="addModal">
 <div class="modal">
  <div class="modal-head">New Rental <button class="close" onclick="hideModal('addModal')">×</button></div>
  <form method="POST"><input type="hidden" name="action" value="add">
  <div class="modal-body">
   <?php if(isAdmin()): ?>
   <label>Customer</label>
   <select name="user_id">
    <?php foreach($allUsers as $u): ?><option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['username']) ?></option><?php endforeach; ?>
   </select>
   <?php endif; ?>
   <label>Car</label>
   <select name="car_id" id="carSel" required>
    <option value="">-- Select Available Car --</option>
    <?php foreach($avail as $c): ?>
    <option value="<?= $c['id'] ?>" data-rate="<?= $c['daily_rate'] ?>">
        <?= htmlspecialchars($c['brand'].' '.$c['model']) ?> — ₱<?= number_format($c['daily_rate'],2) ?>/day
    </option>
    <?php endforeach; ?>
   </select>
   <div class="row2">
    <div><label>Start Date</label><input type="date" name="start_date" id="sDate" min="<?= date('Y-m-d') ?>" required></div>
    <div><label>End Date</label><input type="date" name="end_date" id="eDate" required></div>
   </div>
   <div class="preview" id="preview">Estimated: <strong id="cost"></strong></div>
   <label>Notes (optional)</label>
   <textarea name="notes" rows="2"></textarea>
  </div>
  <div class="modal-foot">
   <button type="button" class="btn btn-gray" onclick="hideModal('addModal')">Cancel</button>
   <button type="submit" class="btn">Create</button>
  </div></form>
 </div>
</div>

<!-- Status Modal -->
<div class="modal-bg" id="statusModal">
 <div class="modal" style="max-width:300px">
  <div class="modal-head">Update Status <button class="close" onclick="hideModal('statusModal')">×</button></div>
  <form method="POST"><input type="hidden" name="action" value="status"><input type="hidden" name="id" id="sId">
  <div class="modal-body">
   <label>Status</label>
   <select name="status" id="sSel">
    <option value="pending">Pending</option><option value="active">Active</option>
    <option value="completed">Completed</option><option value="cancelled">Cancelled</option>
   </select>
  </div>
  <div class="modal-foot">
   <button type="button" class="btn btn-gray" onclick="hideModal('statusModal')">Cancel</button>
   <button type="submit" class="btn">Update</button>
  </div></form>
 </div>
</div>

<!-- Delete Modal -->
<div class="modal-bg" id="delModal">
 <div class="modal" style="max-width:320px">
  <div class="modal-head">Delete Rental <button class="close" onclick="hideModal('delModal')">×</button></div>
  <div class="modal-body">Delete this rental? This cannot be undone.</div>
  <div class="modal-foot"><form method="POST"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" id="dId">
   <button type="button" class="btn btn-gray" onclick="hideModal('delModal')">Cancel</button>
   <button type="submit" class="btn">Delete</button>
  </form></div>
 </div>
</div>

<script>
function showModal(id)  { document.getElementById(id).classList.add('open'); }
function hideModal(id) { document.getElementById(id).classList.remove('open'); }
function openStatus(id,s) { document.getElementById('sId').value=id; document.getElementById('sSel').value=s; showModal('statusModal'); }
function openDel(id) { document.getElementById('dId').value=id; showModal('delModal'); }
document.querySelectorAll('.modal-bg').forEach(bg=>bg.addEventListener('click',e=>{if(e.target===bg)bg.classList.remove('open')}));

function calcCost() {
    const sel  = document.getElementById('carSel');
    const rate = parseFloat(sel.options[sel.selectedIndex]?.dataset?.rate||0);
    const s    = document.getElementById('sDate').value;
    const e    = document.getElementById('eDate').value;
    const prev = document.getElementById('preview');
    if (rate&&s&&e&&e>s) {
        const days=(new Date(e)-new Date(s))/86400000;
        document.getElementById('cost').textContent='₱'+(days*rate).toLocaleString('en-PH',{minimumFractionDigits:2});
        prev.style.display='block';
    } else prev.style.display='none';
}
['carSel','sDate','eDate'].forEach(id=>document.getElementById(id).addEventListener('change',calcCost));
</script>
</body></html>
