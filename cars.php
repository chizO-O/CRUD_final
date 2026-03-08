<?php
require 'config.php';
guard();

// Handle form actions (admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isAdmin()) {
    $a = $_POST['action'] ?? '';

    if ($a === 'add') {
        ['brand'=>$brand,'model'=>$model,'plate_number'=>$plate,'fuel_type'=>$fuel,'status'=>$status] = $_POST;
        $year=$_POST['year']; $rate=$_POST['daily_rate']; $seats=$_POST['seats'];
        if (!$brand||!$model||!$plate||$rate<=0||$year<1990||$seats<1) {
            flash('Please fill in all fields correctly.','danger');
        } else {
            $pdo->prepare("INSERT INTO cars (brand,model,year,plate_number,daily_rate,seats,fuel_type,status) VALUES (?,?,?,?,?,?,?,?)")
                ->execute([$brand,$model,$year,$plate,$rate,$seats,$fuel,$status]);
            flash('Car added!');
        }
    }

    if ($a === 'edit') {
        ['id'=>$id,'brand'=>$brand,'model'=>$model,'plate_number'=>$plate,'fuel_type'=>$fuel,'status'=>$status] = $_POST;
        $year=$_POST['year']; $rate=$_POST['daily_rate']; $seats=$_POST['seats'];
        $pdo->prepare("UPDATE cars SET brand=?,model=?,year=?,plate_number=?,daily_rate=?,seats=?,fuel_type=?,status=? WHERE id=?")
            ->execute([$brand,$model,$year,$plate,$rate,$seats,$fuel,$status,$id]);
        flash('Car updated!');
    }

    if ($a === 'delete') {
        $pdo->prepare("DELETE FROM cars WHERE id=?")->execute([$_POST['id']]);
        flash('Car deleted.','danger');
    }

    header('Location: cars.php'); exit;
}

// Search
$search = trim($_GET['search'] ?? '');
$sql = "SELECT * FROM cars" . ($search ? " WHERE brand LIKE ? OR model LIKE ? OR plate_number LIKE ?" : "") . " ORDER BY id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($search ? ["%$search%","%$search%","%$search%"] : []);
$cars = $stmt->fetchAll();
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Cars — fastLANE</title>
<?= baseCSS() ?>
</head><body>
<?= navbar() ?>
<div class="wrap">
    <?= showFlash() ?>

    <div class="box">
        <div class="box-head">
            Car Fleet
            <div style="display:flex;gap:8px;align-items:center">
                <form method="GET" style="display:flex;gap:6px;margin:0">
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search…" style="width:180px;margin:0;padding:6px 10px">
                    <button class="btn btn-sm">Go</button>
                    <?php if ($search): ?><a href="cars.php" class="btn btn-sm btn-gray">✕</a><?php endif; ?>
                </form>
                <?php if (isAdmin()): ?>
                <button class="btn btn-sm" onclick="showModal('addModal')">+ Add Car</button>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!$cars): ?>
            <div class="empty">No cars found.</div>
        <?php else: ?>
        <div style="overflow-x:auto">
        <table>
            <tr><th>#</th><th>Brand</th><th>Model</th><th>Year</th><th>Plate</th><th>Rate/Day</th><th>Seats</th><th>Fuel</th><th>Status</th>
            <?php if(isAdmin()): ?><th>Actions</th><?php endif; ?></tr>
            <?php foreach ($cars as $c): ?>
            <tr>
                <td><?= $c['id'] ?></td>
                <td><strong><?= htmlspecialchars($c['brand']) ?></strong></td>
                <td><?= htmlspecialchars($c['model']) ?></td>
                <td><?= $c['year'] ?></td>
                <td><code><?= htmlspecialchars($c['plate_number']) ?></code></td>
                <td>₱<?= number_format($c['daily_rate'],2) ?></td>
                <td><?= $c['seats'] ?></td>
                <td><?= $c['fuel_type'] ?></td>
                <td><span class="badge b-<?= $c['status'] ?>"><?= ucfirst($c['status']) ?></span></td>
                <?php if(isAdmin()): ?>
                <td>
                    <button class="btn btn-sm btn-outline" onclick="openEdit(<?= htmlspecialchars(json_encode($c)) ?>)">Edit</button>
                    <button class="btn btn-sm btn-gray" onclick="openDel(<?= $c['id'] ?>,'<?= htmlspecialchars($c['brand'].' '.$c['model']) ?>')">Delete</button>
                </td>
                <?php endif; ?>
            </tr>
            <?php endforeach; ?>
        </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php if (isAdmin()): ?>
<!-- Add Modal -->
<div class="modal-bg" id="addModal">
 <div class="modal">
  <div class="modal-head">Add New Car <button class="close" onclick="hideModal('addModal')">×</button></div>
  <form method="POST"><input type="hidden" name="action" value="add">
  <div class="modal-body">
   <div class="row2">
    <div><label>Brand</label><input type="text" name="brand" placeholder="Toyota" required></div>
    <div><label>Model</label><input type="text" name="model" placeholder="Camry" required></div>
    <div><label>Year</label><input type="number" name="year" value="<?= date('Y') ?>" min="1990" max="<?= date('Y')+1 ?>" required></div>
    <div><label>Plate Number</label><input type="text" name="plate_number" placeholder="ABC-1234" required></div>
    <div><label>Daily Rate (₱)</label><input type="number" name="daily_rate" min="1" step="0.01" required></div>
    <div><label>Seats</label><input type="number" name="seats" value="5" min="1" max="20" required></div>
    <div><label>Fuel Type</label>
     <select name="fuel_type"><option>Gasoline</option><option>Diesel</option><option>Electric</option><option>Hybrid</option></select>
    </div>
    <div><label>Status</label>
     <select name="status"><option value="available">Available</option><option value="maintenance">Maintenance</option></select>
    </div>
   </div>
  </div>
  <div class="modal-foot">
   <button type="button" class="btn btn-gray" onclick="hideModal('addModal')">Cancel</button>
   <button type="submit" class="btn">Add Car</button>
  </div></form>
 </div>
</div>

<!-- Edit Modal -->
<div class="modal-bg" id="editModal">
 <div class="modal">
  <div class="modal-head">Edit Car <button class="close" onclick="hideModal('editModal')">×</button></div>
  <form method="POST"><input type="hidden" name="action" value="edit"><input type="hidden" name="id" id="eId">
  <div class="modal-body">
   <div class="row2">
    <div><label>Brand</label><input type="text" name="brand" id="eBrand" required></div>
    <div><label>Model</label><input type="text" name="model" id="eModel" required></div>
    <div><label>Year</label><input type="number" name="year" id="eYear" min="1990" max="<?= date('Y')+1 ?>" required></div>
    <div><label>Plate Number</label><input type="text" name="plate_number" id="ePlate" required></div>
    <div><label>Daily Rate (₱)</label><input type="number" name="daily_rate" id="eRate" step="0.01" required></div>
    <div><label>Seats</label><input type="number" name="seats" id="eSeats" min="1" max="20" required></div>
    <div><label>Fuel Type</label>
     <select name="fuel_type" id="eFuel"><option>Gasoline</option><option>Diesel</option><option>Electric</option><option>Hybrid</option></select>
    </div>
    <div><label>Status</label>
     <select name="status" id="eStatus"><option value="available">Available</option><option value="rented">Rented</option><option value="maintenance">Maintenance</option></select>
    </div>
   </div>
  </div>
  <div class="modal-foot">
   <button type="button" class="btn btn-gray" onclick="hideModal('editModal')">Cancel</button>
   <button type="submit" class="btn">Save Changes</button>
  </div></form>
 </div>
</div>

<!-- Delete Modal -->
<div class="modal-bg" id="delModal">
 <div class="modal">
  <div class="modal-head">Delete Car <button class="close" onclick="hideModal('delModal')">×</button></div>
  <div class="modal-body">Delete <strong id="dName"></strong>? This cannot be undone.</div>
  <div class="modal-foot"><form method="POST"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" id="dId">
   <button type="button" class="btn btn-gray" onclick="hideModal('delModal')">Cancel</button>
   <button type="submit" class="btn">Delete</button>
  </form></div>
 </div>
</div>
<?php endif; ?>

<script>
function showModal(id)  { document.getElementById(id).classList.add('open'); }
function hideModal(id) { document.getElementById(id).classList.remove('open'); }
function openEdit(c) {
    document.getElementById('eId').value    = c.id;
    document.getElementById('eBrand').value = c.brand;
    document.getElementById('eModel').value = c.model;
    document.getElementById('eYear').value  = c.year;
    document.getElementById('ePlate').value = c.plate_number;
    document.getElementById('eRate').value  = c.daily_rate;
    document.getElementById('eSeats').value = c.seats;
    document.getElementById('eFuel').value  = c.fuel_type;
    document.getElementById('eStatus').value = c.status;
    showModal('editModal');
}
function openDel(id, name) {
    document.getElementById('dId').value = id;
    document.getElementById('dName').textContent = name;
    showModal('delModal');
}
// Close modal on backdrop click
document.querySelectorAll('.modal-bg').forEach(bg => bg.addEventListener('click', e => { if(e.target===bg) bg.classList.remove('open'); }));
</script>
</body></html>
