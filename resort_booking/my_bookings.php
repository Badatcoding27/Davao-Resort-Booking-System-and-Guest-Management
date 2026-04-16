<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin(SITE_URL . '/login.php');
if (!isGuest()) { header('Location: '.SITE_URL.'/index.php'); exit; }

$pageTitle = 'My Bookings';
$db = getDB(); $user = currentUser();

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['upload_proof'],$_POST['booking_id'])) {
    $bid = (int)$_POST['booking_id'];
    $chk = $db->prepare('SELECT id,booking_ref FROM bookings WHERE id=? AND user_id=?');
    $chk->execute([$bid,$user['id']]); $bk = $chk->fetch();
    if ($bk && isset($_FILES['payment_proof']) && $_FILES['payment_proof']['error']===UPLOAD_ERR_OK) {
        $uploadDir = __DIR__.'/uploads/proofs/';
        if (!is_dir($uploadDir)) mkdir($uploadDir,0755,true);
        $ext = strtolower(pathinfo($_FILES['payment_proof']['name'],PATHINFO_EXTENSION));
        if (in_array($ext,['jpg','jpeg','png','gif','pdf']) && $_FILES['payment_proof']['size']<=5*1024*1024) {
            $pf = "proof_{$bk['booking_ref']}.{$ext}";
            move_uploaded_file($_FILES['payment_proof']['tmp_name'],$uploadDir.$pf);
            $db->prepare('UPDATE bookings SET payment_proof=?,payment_status=\'Uploaded\' WHERE id=?')->execute([$pf,$bid]);
            foreach($db->query("SELECT id FROM users WHERE role='admin'")->fetchAll(PDO::FETCH_COLUMN) as $aid)
                sendNotification($db,(int)$aid,"Payment proof uploaded for booking {$bk['booking_ref']}. Please verify.");
            flash('success','Payment proof uploaded successfully.');
        } else flash('error','Invalid file. Use JPG, PNG, or PDF under 5MB.');
    }
    header('Location: '.SITE_URL.'/my_bookings.php'); exit;
}

$stmt = $db->prepare('SELECT b.*,r.name AS resort_name,r.emoji,r.color,r.location AS resort_loc,rm.room_type
    FROM bookings b JOIN resorts r ON r.id=b.resort_id JOIN rooms rm ON rm.id=b.room_id
    WHERE b.user_id=? ORDER BY b.created_at DESC');
$stmt->execute([$user['id']]); $bookings = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<section class="page-pad">
  <div class="container">
    <div class="flex-between mb-32">
      <div>
        <div class="section-eyebrow">Your Account</div>
        <h2 class="section-title">My Bookings</h2>
        <p class="section-sub"><?= count($bookings) ?> booking<?= count($bookings)!==1?'s':'' ?> found</p>
      </div>
      <a href="<?= SITE_URL ?>/resorts.php" class="btn btn-primary">+ New Booking</a>
    </div>

    <?php if (empty($bookings)): ?>
    <div class="card empty-state">
      <div class="empty-state-icon">🏝️</div>
      <h3>No bookings yet</h3>
      <p>Start planning your Davao getaway!</p>
      <a href="<?= SITE_URL ?>/resorts.php" class="btn btn-primary">Browse Resorts</a>
    </div>
    <?php else: ?>
    <?php foreach ($bookings as $b):
      $nights = max(1,(strtotime($b['check_out'])-strtotime($b['check_in']))/86400);
      $badgeClass = 'badge-'.strtolower(str_replace([' ','-'],'-',$b['status']));
      $payBadge = match($b['payment_status']??'Unpaid'){'Verified'=>'badge-confirmed','Uploaded'=>'badge-pending','Rejected'=>'badge-cancelled',default=>'badge-pending'};
    ?>
    <div class="card card-pad mb-16 booking-item">
      <div class="booking-emoji" style="background:<?= $b['color'] ?>22">
        <?= $b['emoji'] ?>
      </div>
      <div style="flex:1">
        <div class="booking-name"><?= htmlspecialchars($b['resort_name']) ?></div>
        <div class="booking-meta"><?= htmlspecialchars($b['room_type']) ?> · <?= $b['guests'] ?> guest<?= $b['guests']>1?'s':'' ?></div>
        <div class="booking-dates">📅 <?= $b['check_in'] ?> → <?= $b['check_out'] ?> · <?= $nights ?> night<?= $nights>1?'s':'' ?></div>
        <div class="booking-ref">Ref: <strong style="color:var(--teal)"><?= htmlspecialchars($b['booking_ref']) ?></strong> · <?= date('M d, Y',strtotime($b['created_at'])) ?></div>
        <?php if (!empty($b['owner_notes'])): ?>
        <div style="margin-top:8px;font-size:12px;color:#92400e;background:#fef3c7;padding:8px 12px;border-radius:8px;border:1px solid #fde68a">
          📝 <?= htmlspecialchars($b['owner_notes']) ?>
        </div>
        <?php endif; ?>
        <?php if (in_array($b['status'],['Pending','Confirmed'])): ?>
        <div style="margin-top:10px">
          <?php if (empty($b['payment_proof'])): ?>
          <form method="POST" enctype="multipart/form-data" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
            <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
            <input type="hidden" name="upload_proof" value="1">
            <input type="file" name="payment_proof" accept=".jpg,.jpeg,.png,.gif,.pdf" class="form-control" style="font-size:12px;padding:6px 10px;width:auto;flex:1;min-width:180px">
            <button type="submit" class="btn btn-primary btn-sm">📤 Upload Proof</button>
          </form>
          <?php else: ?>
          <span class="badge <?= $payBadge ?>">💳 Payment: <?= $b['payment_status'] ?></span>
          <?php if ($b['payment_status']==='Rejected'): ?>
          <form method="POST" enctype="multipart/form-data" style="display:inline-flex;gap:8px;align-items:center;margin-left:10px">
            <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
            <input type="hidden" name="upload_proof" value="1">
            <input type="file" name="payment_proof" accept=".jpg,.jpeg,.png,.gif,.pdf" class="form-control" style="font-size:12px;padding:6px 10px;width:auto">
            <button type="submit" class="btn btn-danger btn-sm">🔄 Re-upload</button>
          </form>
          <?php endif; ?>
          <?php endif; ?>
        </div>
        <?php endif; ?>
      </div>
      <div class="booking-right">
        <span class="badge <?= $badgeClass ?>"><?= $b['status'] ?></span>
        <div class="booking-total"><?= fmtMoney($b['total_amount']) ?></div>
        <div style="font-size:11px;color:var(--muted-2);margin-top:4px;font-family:var(--font-ui)"><?= strtoupper($b['payment_method']) ?></div>
      </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
