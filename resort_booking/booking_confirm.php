<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin(SITE_URL . '/login.php');

$ref = trim($_GET['ref'] ?? '');
if (!$ref) { header('Location: '.SITE_URL.'/index.php'); exit; }

$db = getDB();
$stmt = $db->prepare('SELECT b.*,r.name AS resort_name,r.emoji,r.color,r.location AS resort_loc,rm.room_type,u.full_name
    FROM bookings b JOIN resorts r ON r.id=b.resort_id JOIN rooms rm ON rm.id=b.room_id JOIN users u ON u.id=b.user_id
    WHERE b.booking_ref=? AND b.user_id=?');
$stmt->execute([$ref, currentUser()['id']]);
$booking = $stmt->fetch();
if (!$booking) { flash('error','Booking not found.'); header('Location: '.SITE_URL.'/index.php'); exit; }

$nights = max(1,(strtotime($booking['check_out'])-strtotime($booking['check_in']))/86400);
$pageTitle = 'Booking Confirmed';
include __DIR__ . '/includes/header.php';
?>

<section class="page-pad">
  <div class="container" style="max-width:600px">
    <div class="card" style="overflow:hidden">
      <!-- Header band -->
      <div style="background:linear-gradient(135deg,var(--teal),#00695c);padding:40px 32px;text-align:center">
        <div style="font-size:64px;animation:popIn .6s cubic-bezier(.34,1.56,.64,1)">🎉</div>
        <h2 style="font-family:var(--font-head);font-size:30px;color:#fff;margin:12px 0 6px">Booking Submitted!</h2>
        <p style="color:rgba(255,255,255,.7);font-size:14px">Your reference number</p>
        <div style="background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.25);border-radius:12px;padding:14px 28px;font-size:26px;font-weight:900;font-family:var(--font-head);color:#fff;display:inline-block;margin-top:12px;letter-spacing:.06em">
          <?= htmlspecialchars($booking['booking_ref']) ?>
        </div>
      </div>

      <div class="card-pad">
        <!-- Details -->
        <div style="background:var(--surface-2);border-radius:var(--radius);padding:20px;margin-bottom:20px;border:1px solid var(--border)">
          <?php foreach([
            ['🏨','Resort',    $booking['resort_name']],
            ['📍','Location',  $booking['resort_loc']],
            ['🛏','Room',      $booking['room_type']],
            ['📅','Check-in',  $booking['check_in']],
            ['📅','Check-out', $booking['check_out'].' ('.$nights.' night'.($nights>1?'s':'').')'],
            ['👥','Guests',    $booking['guests']],
            ['💳','Payment',   strtoupper($booking['payment_method'])],
          ] as [$ic,$k,$v]): ?>
          <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border);font-size:14px">
            <span style="color:var(--muted);font-family:var(--font-ui)"><?= $ic ?> <?= $k ?></span>
            <span style="font-weight:600;color:var(--ink)"><?= htmlspecialchars($v) ?></span>
          </div>
          <?php endforeach; ?>
          <div style="display:flex;justify-content:space-between;padding:12px 0 0;font-size:16px">
            <span style="font-family:var(--font-ui);font-weight:700;color:var(--ink)">Total Amount</span>
            <span style="font-family:var(--font-head);font-size:22px;font-weight:700;color:var(--teal)"><?= fmtMoney($booking['total_amount']) ?></span>
          </div>
        </div>

        <!-- Status badges -->
        <div style="display:flex;gap:10px;margin-bottom:20px;flex-wrap:wrap">
          <span class="badge badge-pending badge-dot">Booking: <?= $booking['status'] ?></span>
          <?php $ps=$booking['payment_status']??'Unpaid'; $pb=match($ps){'Verified'=>'badge-confirmed','Uploaded'=>'badge-pending','Rejected'=>'badge-cancelled',default=>'badge-pending'}; ?>
          <span class="badge <?= $pb ?> badge-dot">Payment: <?= $ps ?></span>
        </div>

        <?php if (($booking['payment_status']??'Unpaid')==='Unpaid'): ?>
        <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:var(--radius);padding:18px;margin-bottom:20px">
          <div style="font-weight:700;color:#92400e;margin-bottom:6px">📤 Upload Proof of Payment</div>
          <p style="font-size:13px;color:#78350f;margin-bottom:12px">Upload your GCash/Maya screenshot or receipt to speed up confirmation.</p>
          <a href="<?= SITE_URL ?>/my_bookings.php" class="btn btn-gold btn-sm">Go to My Bookings →</a>
        </div>
        <?php endif; ?>

        <div style="display:flex;gap:12px;flex-wrap:wrap">
          <a href="<?= SITE_URL ?>/my_bookings.php" class="btn btn-primary" style="flex:1">My Bookings</a>
          <a href="<?= SITE_URL ?>/resorts.php" class="btn btn-secondary">Browse More</a>
          <a href="<?= SITE_URL ?>/index.php" class="btn btn-secondary">Home</a>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
