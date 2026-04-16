<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
requireOwner();

$pageTitle = 'Resort Owner Dashboard';
$db   = getDB();
$user = currentUser();
$tab  = $_GET['tab'] ?? 'overview';

// Get resorts owned by this user
$ownedStmt = $db->prepare('SELECT r.* FROM resorts r JOIN resort_owners ro ON ro.resort_id=r.id WHERE ro.user_id=?');
$ownedStmt->execute([$user['id']]);
$ownedResorts = $ownedStmt->fetchAll();
$ownedIds = array_column($ownedResorts, 'id');

// ── POST ACTIONS ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($ownedIds)) {
    $action = $_POST['action'] ?? '';

    // Update resort profile
    if ($action === 'update_profile' && isset($_POST['resort_id'])) {
        $rid = (int)$_POST['resort_id'];
        if (in_array($rid, $ownedIds)) {
            $db->prepare('UPDATE resorts SET name=?,location=?,category=?,description=?,emoji=?,color=? WHERE id=?')
               ->execute([
                   trim($_POST['name'] ?? ''),
                   trim($_POST['location'] ?? ''),
                   trim($_POST['category'] ?? ''),
                   trim($_POST['description'] ?? ''),
                   trim($_POST['emoji'] ?? '🏖️'),
                   trim($_POST['color'] ?? '#006d77'),
                   $rid
               ]);
            flash('success', 'Resort profile updated.');
        }
        header('Location: ' . SITE_URL . '/owner/index.php?tab=profile'); exit;
    }

    // Toggle room availability (flag real-time availability)
    if ($action === 'toggle_room' && isset($_POST['room_id'])) {
        $rmid = (int)$_POST['room_id'];
        // Verify room belongs to owned resort
        $chk = $db->prepare('SELECT id FROM rooms WHERE id=? AND resort_id IN (' . implode(',', array_fill(0, count($ownedIds), '?')) . ')');
        $chk->execute(array_merge([$rmid], $ownedIds));
        if ($chk->fetch()) {
            $db->prepare('UPDATE rooms SET is_available = 1 - is_available WHERE id=?')->execute([$rmid]);
            flash('success', 'Room availability updated.');
        }
        header('Location: ' . SITE_URL . '/owner/index.php?tab=availability'); exit;
    }

    // Accept or decline booking
    if ($action === 'update_booking' && isset($_POST['booking_id'], $_POST['new_status'])) {
        $bid = (int)$_POST['booking_id'];
        $ns  = $_POST['new_status'];
        $notes = trim($_POST['owner_notes'] ?? '');
        $allowed = ['Confirmed','Declined','Checked-in','Cancelled'];
        // Verify booking is for owned resort
        $chk = $db->prepare('SELECT b.user_id, b.booking_ref, r.name AS rname FROM bookings b JOIN resorts r ON r.id=b.resort_id WHERE b.id=? AND b.resort_id IN (' . implode(',', array_fill(0, count($ownedIds), '?')) . ')');
        $chk->execute(array_merge([$bid], $ownedIds));
        $bk = $chk->fetch();
        if ($bk && in_array($ns, $allowed)) {
            $db->prepare('UPDATE bookings SET status=?, owner_notes=? WHERE id=?')->execute([$ns, $notes, $bid]);
            $msg = match($ns) {
                'Confirmed'  => "Your booking {$bk['booking_ref']} at {$bk['rname']} has been CONFIRMED by the resort.",
                'Declined'   => "Your booking {$bk['booking_ref']} at {$bk['rname']} was declined by the resort." . ($notes ? " Note: {$notes}" : ''),
                'Checked-in' => "You are now checked in at {$bk['rname']} (Ref: {$bk['booking_ref']}).",
                default      => "Your booking {$bk['booking_ref']} status updated to {$ns}.",
            };
            sendNotification($db, $bk['user_id'], $msg);
            flash('success', 'Booking updated and guest notified.');
        }
        header('Location: ' . SITE_URL . '/owner/index.php?tab=bookings'); exit;
    }
}

// Load data for owned resorts
$placeholders = $ownedIds ? implode(',', array_fill(0, count($ownedIds), '?')) : '0';

$bookings = [];
$rooms    = [];
if ($ownedIds) {
    $bStmt = $db->prepare("SELECT b.*, u.full_name, u.email, u.phone, r.name AS resort_name, r.emoji, r.color, rm.room_type
        FROM bookings b JOIN users u ON u.id=b.user_id JOIN resorts r ON r.id=b.resort_id JOIN rooms rm ON rm.id=b.room_id
        WHERE b.resort_id IN ({$placeholders}) ORDER BY b.created_at DESC");
    $bStmt->execute($ownedIds);
    $bookings = $bStmt->fetchAll();

    $rStmt = $db->prepare("SELECT rm.*, r.name AS resort_name FROM rooms rm JOIN resorts r ON r.id=rm.resort_id WHERE rm.resort_id IN ({$placeholders}) ORDER BY rm.resort_id, rm.price_per_night");
    $rStmt->execute($ownedIds);
    $rooms = $rStmt->fetchAll();
}

$totalRev  = array_sum(array_column(array_filter($bookings, fn($b) => !in_array($b['status'],['Cancelled','Declined'])), 'total_amount'));
$pendingBk = count(array_filter($bookings, fn($b) => $b['status'] === 'Pending'));
$confirmedBk = count(array_filter($bookings, fn($b) => $b['status'] === 'Confirmed'));

include __DIR__ . '/../includes/header.php';
?>

<section class="page-pad">
  <div class="container">
    <div class="flex-between mb-28">
      <div>
        <div class="section-eyebrow">RESORT OWNER</div>
        <h2 class="section-title">Owner Dashboard</h2>
        <p class="section-sub">Welcome, <?= htmlspecialchars($user['name']) ?> · <?= date('F j, Y') ?></p>
      </div>
      <?php if ($pendingBk > 0): ?>
      <a href="?tab=bookings" class="badge" style="background:#fef3c7;color:#92400e;padding:8px 14px;font-size:12px;text-decoration:none">⏳ <?= $pendingBk ?> pending booking<?= $pendingBk>1?'s':'' ?></a>
      <?php endif; ?>
    </div>

    <?php if (empty($ownedResorts)): ?>
    <div class="card card-pad text-center" style="padding:80px">
      <div style="font-size:52px">🏨</div>
      <h3 class="serif mt-16" style="color:var(--night)">No resorts assigned</h3>
      <p style="color:var(--muted)">Contact the admin to assign your resort to this account.</p>
    </div>
    <?php else: ?>

    <!-- TABS -->
    <div class="admin-tabs">
      <?php foreach(['overview'=>'Overview','bookings'=>'Bookings','availability'=>'Availability','profile'=>'Resort Profile'] as $t=>$lbl): ?>
      <a href="?tab=<?= $t ?>" class="admin-tab <?= $tab===$t?'active':'' ?>"><?= $lbl ?></a>
      <?php endforeach; ?>
    </div>

    <!-- ══ OVERVIEW ══ -->
    <?php if ($tab === 'overview'): ?>
    <div class="stat-cards">
      <?php foreach([
        ['&#127968;','My Resorts',    count($ownedResorts), '#00e5cc','rgba(0,229,204,.12)'],
        ['&#128176;','Total Revenue', fmtMoney($totalRev),  '#00e676','rgba(0,230,118,.12)'],
        ['&#128203;','Total Bookings',count($bookings),     '#a0a0b8','rgba(255,255,255,.06)'],
        ['&#9203;',  'Pending',       $pendingBk,           '#f0c040','rgba(240,192,64,.12)'],
        ['&#10003;', 'Confirmed',     $confirmedBk,         '#00e676','rgba(0,230,118,.12)'],
      ] as [$ic,$nm,$vl,$c,$bg]): ?>
      <div class="stat-card" style="background:<?= $bg ?>;border:1px solid <?= $c ?>33">
        <div class="stat-icon"><?= $ic ?></div>
        <div class="stat-num" style="color:<?= $c ?>"><?= $vl ?></div>
        <div class="stat-name" style="color:rgba(255,255,255,.5)"><?= $nm ?></div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Recent incoming bookings -->
    <div class="card card-pad mt-24">
      <h3 style="font-weight:700;margin-bottom:16px;font-size:15px;color:var(--night)">📥 Incoming Bookings</h3>
      <?php $recent = array_slice($bookings, 0, 6); ?>
      <?php if (empty($recent)): ?>
      <p style="color:var(--muted)">No bookings yet.</p>
      <?php else: foreach($recent as $b): ?>
      <div class="flex-between" style="padding:9px 0;border-bottom:1px solid var(--sand)">
        <div>
          <div style="font-weight:600;font-size:13px"><?= htmlspecialchars($b['full_name']) ?></div>
          <div style="color:var(--muted);font-size:11px"><?= htmlspecialchars($b['resort_name']) ?> · <?= $b['check_in'] ?> → <?= $b['check_out'] ?></div>
        </div>
        <div style="text-align:right">
          <span class="badge badge-<?= strtolower(str_replace([' ','-'],'-',$b['status'])) ?>"><?= $b['status'] ?></span>
          <div style="font-weight:700;font-size:12px;margin-top:3px"><?= fmtMoney($b['total_amount']) ?></div>
        </div>
      </div>
      <?php endforeach; endif; ?>
      <a href="?tab=bookings" class="btn btn-secondary btn-sm mt-16">View all →</a>
    </div>

    <!-- ══ BOOKINGS ══ -->
    <?php elseif ($tab === 'bookings'): ?>
    <div class="card">
      <div class="data-table-wrap">
        <table class="data-table">
          <thead><tr><th>Ref</th><th>Guest</th><th>Resort</th><th>Dates</th><th>Total</th><th>Payment</th><th>Status</th><th>Actions</th></tr></thead>
          <tbody>
          <?php if (empty($bookings)): ?>
          <tr><td colspan="8" style="padding:48px;text-align:center;color:var(--muted)">No bookings yet</td></tr>
          <?php else: foreach($bookings as $b): ?>
          <tr>
            <td style="font-weight:700;color:var(--ocean);font-size:12px"><?= htmlspecialchars($b['booking_ref']) ?></td>
            <td>
              <div style="font-weight:600"><?= htmlspecialchars($b['full_name']) ?></div>
              <div style="color:var(--muted);font-size:11px"><?= htmlspecialchars($b['email']) ?></div>
              <?php if ($b['phone']): ?><div style="color:var(--muted);font-size:11px"><?= htmlspecialchars($b['phone']) ?></div><?php endif; ?>
            </td>
            <td style="font-size:12px"><?= htmlspecialchars($b['resort_name']) ?><br><span style="color:var(--muted)"><?= htmlspecialchars($b['room_type']) ?></span></td>
            <td style="font-size:12px"><?= $b['check_in'] ?><br><span style="color:var(--muted)">→ <?= $b['check_out'] ?></span></td>
            <td style="font-weight:700"><?= fmtMoney($b['total_amount']) ?></td>
            <td>
              <?php $ps = $b['payment_status'] ?? 'Unpaid'; $psBadge = match($ps){'Verified'=>'badge-confirmed','Uploaded'=>'badge-pending','Rejected'=>'badge-cancelled',default=>'badge-pending'}; ?>
              <span class="badge <?= $psBadge ?>" style="font-size:10px"><?= $ps ?></span>
              <?php if (!empty($b['payment_proof'])): ?>
              <br><a href="<?= SITE_URL ?>/uploads/proofs/<?= htmlspecialchars($b['payment_proof']) ?>" target="_blank" style="font-size:10px;color:var(--ocean)">View proof</a>
              <?php endif; ?>
            </td>
            <td><span class="badge badge-<?= strtolower(str_replace([' ','-'],'-',$b['status'])) ?>"><?= $b['status'] ?></span></td>
            <td>
              <?php if ($b['status'] === 'Pending'): ?>
              <form method="POST" style="display:flex;flex-direction:column;gap:4px">
                <input type="hidden" name="action" value="update_booking">
                <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                <input class="form-control" name="owner_notes" placeholder="Optional note to guest" style="font-size:11px;padding:4px 8px;margin-bottom:4px">
                <div style="display:flex;gap:4px">
                  <button name="new_status" value="Confirmed" class="btn btn-sm" style="background:#10b981;color:#fff;font-size:10px">✓ Accept</button>
                  <button name="new_status" value="Declined" class="btn btn-sm" style="background:#ef4444;color:#fff;font-size:10px">✗ Decline</button>
                </div>
              </form>
              <?php else: ?>
              <form method="POST">
                <input type="hidden" name="action" value="update_booking">
                <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                <input type="hidden" name="owner_notes" value="">
                <select name="new_status" class="status-sel" onchange="this.form.submit()" style="font-size:11px">
                  <?php foreach(['Confirmed','Checked-in','Cancelled'] as $s): ?>
                  <option value="<?= $s ?>" <?= $b['status']===$s?'selected':'' ?>><?= $s ?></option>
                  <?php endforeach; ?>
                </select>
              </form>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- ══ AVAILABILITY ══ -->
    <?php elseif ($tab === 'availability'): ?>
    <p style="color:var(--muted);font-size:13px;margin-bottom:20px">Toggle room availability to flag real-time status for guests.</p>
    <?php foreach($ownedResorts as $resort):
      $resortRooms = array_filter($rooms, fn($rm) => $rm['resort_id'] == $resort['id']);
    ?>
    <div class="card card-pad mb-20">
      <div style="font-size:24px;display:inline"><?= $resort['emoji'] ?></div>
      <strong style="font-size:15px;margin-left:8px"><?= htmlspecialchars($resort['name']) ?></strong>
      <div style="margin-top:14px;display:flex;flex-wrap:wrap;gap:10px">
        <?php foreach($resortRooms as $rm): ?>
        <div style="background:var(--sand);border-radius:10px;padding:12px 16px;min-width:200px">
          <div style="font-weight:600;font-size:13px"><?= htmlspecialchars($rm['room_type']) ?></div>
          <div style="color:var(--muted);font-size:12px"><?= fmtMoney($rm['price_per_night']) ?>/night · <?= $rm['capacity'] ?> pax</div>
          <form method="POST" style="margin-top:8px">
            <input type="hidden" name="action" value="toggle_room">
            <input type="hidden" name="room_id" value="<?= $rm['id'] ?>">
            <button class="btn btn-sm" style="background:<?= $rm['is_available']?'#10b981':'#ef4444' ?>;color:#fff;font-size:11px;width:100%">
              <?= $rm['is_available'] ? '✅ Available — Click to mark Unavailable' : '❌ Unavailable — Click to mark Available' ?>
            </button>
          </form>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endforeach; ?>

    <!-- ══ PROFILE ══ -->
    <?php elseif ($tab === 'profile'): ?>
    <?php foreach($ownedResorts as $resort): ?>
    <div class="card card-pad mb-24">
      <h3 style="font-weight:700;margin-bottom:16px;font-size:15px;color:var(--night)"><?= $resort['emoji'] ?> <?= htmlspecialchars($resort['name']) ?></h3>
      <form method="POST">
        <input type="hidden" name="action" value="update_profile">
        <input type="hidden" name="resort_id" value="<?= $resort['id'] ?>">
        <div class="form-row">
          <div class="form-group"><label class="form-label">Resort Name</label><input class="form-control" name="name" value="<?= htmlspecialchars($resort['name']) ?>"></div>
          <div class="form-group"><label class="form-label">Location</label><input class="form-control" name="location" value="<?= htmlspecialchars($resort['location']) ?>"></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Category</label><input class="form-control" name="category" value="<?= htmlspecialchars($resort['category']) ?>"></div>
          <div class="form-group"><label class="form-label">Emoji</label><input class="form-control" name="emoji" value="<?= htmlspecialchars($resort['emoji']) ?>" style="width:80px"></div>
          <div class="form-group"><label class="form-label">Color</label><input class="form-control" type="color" name="color" value="<?= htmlspecialchars($resort['color']) ?>" style="width:80px;padding:4px"></div>
        </div>
        <div class="form-group"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="3"><?= htmlspecialchars($resort['description']) ?></textarea></div>
        <button type="submit" class="btn btn-primary">💾 Save Profile</button>
      </form>
    </div>
    <?php endforeach; ?>

    <?php endif; ?>
    <?php endif; // end if ownedResorts ?>
  </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
