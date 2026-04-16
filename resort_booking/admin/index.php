<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pageTitle = 'Admin Dashboard';
$db  = getDB();
$tab = $_GET['tab'] ?? 'overview';

// ── SAFE INLINE MIGRATIONS (idempotent) ──────────────────
$migrations = [
    "ALTER TABLE users    ADD COLUMN phone          VARCHAR(20)  DEFAULT NULL"                                                                => true,
    "ALTER TABLE bookings ADD COLUMN payment_proof  VARCHAR(255) DEFAULT NULL"                                                                => true,
    "ALTER TABLE bookings ADD COLUMN payment_status ENUM('Unpaid','Uploaded','Verified','Rejected') NOT NULL DEFAULT 'Unpaid'"                => true,
    "ALTER TABLE bookings ADD COLUMN owner_notes    TEXT         DEFAULT NULL"                                                                 => true,
    "ALTER TABLE users    MODIFY COLUMN role        ENUM('admin','guest','owner') NOT NULL DEFAULT 'guest'"                                   => true,
    "ALTER TABLE bookings MODIFY COLUMN status      ENUM('Pending','Confirmed','Checked-in','Cancelled','Declined') NOT NULL DEFAULT 'Pending'" => true,
    "CREATE TABLE IF NOT EXISTS notifications (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, message TEXT NOT NULL, is_read TINYINT(1) NOT NULL DEFAULT 0, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB" => true,
    "CREATE TABLE IF NOT EXISTS resort_owners (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, resort_id INT NOT NULL, UNIQUE KEY uq_owner_resort (user_id, resort_id), FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY (resort_id) REFERENCES resorts(id) ON DELETE CASCADE) ENGINE=InnoDB" => true,
    "ALTER TABLE resorts  ADD COLUMN is_popular     TINYINT(1)   NOT NULL DEFAULT 0"                                                           => true,
    "ALTER TABLE resorts  ADD COLUMN image          VARCHAR(500)  DEFAULT NULL"                                                                => true,
];
foreach ($migrations as $sql => $_) {
    try { $db->exec($sql); } catch (PDOException $e) { /* already applied */ }
}

// ── POST ACTIONS ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Update booking status (accept/decline/confirm)
    if ($action === 'update_booking' && isset($_POST['booking_id'], $_POST['new_status'])) {
        $allowed = ['Pending','Confirmed','Cancelled','Checked-in','Declined'];
        $bid     = (int)$_POST['booking_id'];
        $ns      = $_POST['new_status'];
        if (in_array($ns, $allowed)) {
            $db->prepare('UPDATE bookings SET status=? WHERE id=?')->execute([$ns, $bid]);
            // Notify guest
            $bk = $db->prepare('SELECT b.user_id, b.booking_ref, r.name AS rname FROM bookings b JOIN resorts r ON r.id=b.resort_id WHERE b.id=?');
            $bk->execute([$bid]);
            $bk = $bk->fetch();
            if ($bk) {
                $msg = match($ns) {
                    'Confirmed'  => "Your booking {$bk['booking_ref']} at {$bk['rname']} has been CONFIRMED.",
                    'Declined'   => "Your booking {$bk['booking_ref']} at {$bk['rname']} has been declined.",
                    'Cancelled'  => "Your booking {$bk['booking_ref']} at {$bk['rname']} has been cancelled.",
                    'Checked-in' => "You are now checked in for booking {$bk['booking_ref']} at {$bk['rname']}.",
                    default      => "Your booking {$bk['booking_ref']} status updated to {$ns}.",
                };
                sendNotification($db, $bk['user_id'], $msg);
            }
        }
        flash('success', 'Booking status updated.');
        header('Location: ' . SITE_URL . '/admin/index.php?tab=bookings'); exit;
    }

    // Verify / reject payment
    if ($action === 'verify_payment' && isset($_POST['booking_id'], $_POST['pay_status'])) {
        $bid = (int)$_POST['booking_id'];
        $ps  = $_POST['pay_status'];
        if (in_array($ps, ['Verified','Rejected'])) {
            $db->prepare('UPDATE bookings SET payment_status=? WHERE id=?')->execute([$ps, $bid]);
            $bk = $db->prepare('SELECT b.user_id, b.booking_ref, r.name AS rname FROM bookings b JOIN resorts r ON r.id=b.resort_id WHERE b.id=?');
            $bk->execute([$bid]);
            $bk = $bk->fetch();
            if ($bk) {
                $msg = $ps === 'Verified'
                    ? "Payment for booking {$bk['booking_ref']} at {$bk['rname']} has been VERIFIED."
                    : "Payment for booking {$bk['booking_ref']} was rejected. Please re-upload your proof.";
                sendNotification($db, $bk['user_id'], $msg);
            }
        }
        flash('success', 'Payment status updated.');
        header('Location: ' . SITE_URL . '/admin/index.php?tab=bookings'); exit;
    }

    // Add resort
    if ($action === 'add_resort') {
        $name  = trim($_POST['name'] ?? '');
        $loc   = trim($_POST['location'] ?? '');
        $cat   = trim($_POST['category'] ?? '');
        $desc  = trim($_POST['description'] ?? '');
        $emoji = trim($_POST['emoji'] ?? '🏖️');
        $color = trim($_POST['color'] ?? '#006d77');
        $image = trim($_POST['image'] ?? '');
        $popular = isset($_POST['is_popular']) ? 1 : 0;
        if ($name && $loc && $cat && $desc) {
            $db->prepare('INSERT INTO resorts (name,location,category,description,emoji,color,image,is_popular) VALUES (?,?,?,?,?,?,?,?)')
               ->execute([$name,$loc,$cat,$desc,$emoji,$color,$image,$popular]);
            flash('success', "Resort '{$name}' added.");
        }
        header('Location: ' . SITE_URL . '/admin/index.php?tab=resorts'); exit;
    }

    // Edit resort
    if ($action === 'edit_resort' && isset($_POST['resort_id'])) {
        $rid   = (int)$_POST['resort_id'];
        $name  = trim($_POST['name'] ?? '');
        $loc   = trim($_POST['location'] ?? '');
        $cat   = trim($_POST['category'] ?? '');
        $desc  = trim($_POST['description'] ?? '');
        $emoji = trim($_POST['emoji'] ?? '🏖️');
        $color = trim($_POST['color'] ?? '#006d77');
        $image = trim($_POST['image'] ?? '');
        $active= isset($_POST['is_active']) ? 1 : 0;
        $popular= isset($_POST['is_popular']) ? 1 : 0;
        if ($name && $loc) {
            $db->prepare('UPDATE resorts SET name=?,location=?,category=?,description=?,emoji=?,color=?,image=?,is_active=?,is_popular=? WHERE id=?')
               ->execute([$name,$loc,$cat,$desc,$emoji,$color,$image,$active,$popular,$rid]);
            flash('success', 'Resort updated.');
        }
        header('Location: ' . SITE_URL . '/admin/index.php?tab=resorts'); exit;
    }

    // Toggle resort active
    if ($action === 'toggle_resort' && isset($_POST['resort_id'])) {
        $rid = (int)$_POST['resort_id'];
        $db->prepare('UPDATE resorts SET is_active = 1 - is_active WHERE id=?')->execute([$rid]);
        flash('success', 'Resort status toggled.');
        header('Location: ' . SITE_URL . '/admin/index.php?tab=resorts'); exit;
    }

    // Toggle resort popular
    if ($action === 'toggle_popular' && isset($_POST['resort_id'])) {
        $rid = (int)$_POST['resort_id'];
        $db->prepare('UPDATE resorts SET is_popular = 1 - is_popular WHERE id=?')->execute([$rid]);
        flash('success', 'Popular status toggled.');
        header('Location: ' . SITE_URL . '/admin/index.php?tab=resorts'); exit;
    }

    // Add room
    if ($action === 'add_room' && isset($_POST['resort_id'])) {
        $rid   = (int)$_POST['resort_id'];
        $rtype = trim($_POST['room_type'] ?? '');
        $price = (float)($_POST['price_per_night'] ?? 0);
        $cap   = (int)($_POST['capacity'] ?? 2);
        if ($rtype && $price > 0) {
            $db->prepare('INSERT INTO rooms (resort_id,room_type,price_per_night,capacity) VALUES (?,?,?,?)')
               ->execute([$rid,$rtype,$price,$cap]);
            flash('success', 'Room added.');
        }
        header('Location: ' . SITE_URL . '/admin/index.php?tab=resorts&rid=' . $rid); exit;
    }

    // Toggle room availability
    if ($action === 'toggle_room' && isset($_POST['room_id'])) {
        $rmid = (int)$_POST['room_id'];
        $db->prepare('UPDATE rooms SET is_available = 1 - is_available WHERE id=?')->execute([$rmid]);
        flash('success', 'Room availability updated.');
        header('Location: ' . SITE_URL . '/admin/index.php?tab=resorts'); exit;
    }

    // Add user
    if ($action === 'add_user') {
        $name  = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $pass  = $_POST['password'] ?? '';
        $role  = $_POST['role'] ?? 'guest';
        $phone = trim($_POST['phone'] ?? '');
        if ($name && $email && strlen($pass) >= 6 && in_array($role, ['admin','guest','owner'])) {
            $chk = $db->prepare('SELECT id FROM users WHERE email=?');
            $chk->execute([$email]);
            if ($chk->fetch()) {
                flash('error', 'Email already exists.');
            } else {
                $db->prepare('INSERT INTO users (full_name,email,password,role,phone) VALUES (?,?,?,?,?)')
                   ->execute([$name,$email,password_hash($pass,PASSWORD_BCRYPT),$role,$phone]);
                flash('success', "User '{$name}' created.");
            }
        } else {
            flash('error', 'Please fill all fields. Password min 6 chars.');
        }
        header('Location: ' . SITE_URL . '/admin/index.php?tab=users'); exit;
    }

    // Edit user role
    if ($action === 'edit_user' && isset($_POST['user_id'])) {
        $uid  = (int)$_POST['user_id'];
        $role = $_POST['role'] ?? 'guest';
        $name = trim($_POST['full_name'] ?? '');
        $phone= trim($_POST['phone'] ?? '');
        if (in_array($role, ['admin','guest','owner'])) {
            $db->prepare('UPDATE users SET role=?,full_name=?,phone=? WHERE id=?')->execute([$role,$name,$phone,$uid]);
            flash('success', 'User updated.');
        }
        header('Location: ' . SITE_URL . '/admin/index.php?tab=users'); exit;
    }

    // Delete user
    if ($action === 'delete_user' && isset($_POST['user_id'])) {
        $uid = (int)$_POST['user_id'];
        $me  = currentUser();
        if ($uid !== $me['id']) {
            $db->prepare('DELETE FROM users WHERE id=?')->execute([$uid]);
            flash('success', 'User deleted.');
        }
        header('Location: ' . SITE_URL . '/admin/index.php?tab=users'); exit;
    }

    // Assign resort owner
    if ($action === 'assign_owner' && isset($_POST['user_id'], $_POST['resort_id'])) {
        $uid = (int)$_POST['user_id'];
        $rid = (int)$_POST['resort_id'];
        $db->prepare('INSERT IGNORE INTO resort_owners (user_id,resort_id) VALUES (?,?)')->execute([$uid,$rid]);
        flash('success', 'Owner assigned.');
        header('Location: ' . SITE_URL . '/admin/index.php?tab=users'); exit;
    }
}

// Stats
$totalRev = $db->query("SELECT COALESCE(SUM(total_amount),0) FROM bookings WHERE status NOT IN ('Cancelled','Declined')")->fetchColumn();
$totalBk  = $db->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
$confirmed= $db->query("SELECT COUNT(*) FROM bookings WHERE status='Confirmed'")->fetchColumn();
$pending  = $db->query("SELECT COUNT(*) FROM bookings WHERE status='Pending'")->fetchColumn();
$cancelled= $db->query("SELECT COUNT(*) FROM bookings WHERE status IN ('Cancelled','Declined')")->fetchColumn();
$checkedIn= $db->query("SELECT COUNT(*) FROM bookings WHERE status='Checked-in'")->fetchColumn();
$resortCnt= $db->query("SELECT COUNT(*) FROM resorts WHERE is_active=1")->fetchColumn();
$userCnt  = $db->query("SELECT COUNT(*) FROM users WHERE role='guest'")->fetchColumn();
$pendingPay = $db->query("SELECT COUNT(*) FROM bookings WHERE payment_status='Uploaded'")->fetchColumn();

// Recent bookings
$recent = $db->query('SELECT b.booking_ref, b.status, b.total_amount, b.created_at, u.full_name, r.name AS resort
    FROM bookings b JOIN users u ON u.id=b.user_id JOIN resorts r ON r.id=b.resort_id
    ORDER BY b.created_at DESC LIMIT 6')->fetchAll();

// Resort stats
$resortStats = $db->query('SELECT r.id, r.name, r.location, r.category, r.description, r.emoji, r.color, r.rating, r.image, r.is_active, r.is_popular, r.created_at,
    COUNT(b.id) AS booking_count,
    COALESCE(SUM(CASE WHEN b.status NOT IN (\'Cancelled\',\'Declined\') THEN b.total_amount ELSE 0 END),0) AS revenue
    FROM resorts r LEFT JOIN bookings b ON b.resort_id=r.id
    GROUP BY r.id, r.name, r.location, r.category, r.description, r.emoji, r.color, r.rating, r.image, r.is_active, r.is_popular, r.created_at
    ORDER BY revenue DESC')->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<section class="page-pad">
  <div class="container">
    <div class="flex-between mb-28">
      <div>
        <div class="section-eyebrow">MANAGEMENT</div>
        <h2 class="section-title">Admin Dashboard</h2>
        <p class="section-sub">DavaoResorts · <?= date('F j, Y') ?></p>
      </div>
      <div style="display:flex;gap:10px;align-items:center">
        <?php if ($pendingPay > 0): ?>
        <a href="?tab=bookings&sf=payment" class="badge" style="background:#fef3c7;color:#92400e;padding:8px 14px;font-size:12px;text-decoration:none">⚠ <?= $pendingPay ?> payment<?= $pendingPay>1?'s':'' ?> to verify</a>
        <?php endif; ?>
        <a href="?tab=backup" class="btn btn-secondary btn-sm">💾 Backup DB</a>
        <span class="badge badge-admin" style="padding:8px 16px;font-size:12px">🟢 Online</span>
      </div>
    </div>

    <!-- TABS -->
    <div class="admin-tabs">
      <?php foreach(['overview'=>'Overview','bookings'=>'Bookings','resorts'=>'Resorts','users'=>'Users','analytics'=>'Analytics','backup'=>'Backup'] as $t=>$lbl): ?>
      <a href="?tab=<?= $t ?>" class="admin-tab <?= $tab===$t?'active':'' ?>"><?= $lbl ?></a>
      <?php endforeach; ?>
    </div>

    <!-- ══ OVERVIEW ══ -->
    <?php if ($tab === 'overview'): ?>
    <div class="stat-cards">
      <?php foreach([
        ['&#128176;','Total Revenue', '&#8369;'.number_format($totalRev,2), '#00e5cc','rgba(0,229,204,.12)'],
        ['&#128203;','Total Bookings', $totalBk,                            '#a0a0b8','rgba(255,255,255,.06)'],
        ['&#10003;', 'Confirmed',      $confirmed,                          '#00e676','rgba(0,230,118,.12)'],
        ['&#9203;',  'Pending',        $pending,                            '#f0c040','rgba(240,192,64,.12)'],
        ['&#10007;', 'Cancelled',      $cancelled,                          '#ff6b6b','rgba(255,77,77,.12)'],
        ['&#127958;','Active Resorts', $resortCnt,                          '#00e5cc','rgba(0,229,204,.08)'],
        ['&#128101;','Guests',         $userCnt,                            '#b388ff','rgba(179,136,255,.12)'],
        ['&#128718;','Checked-in',     $checkedIn,                          '#448aff','rgba(68,138,255,.12)'],
      ] as [$ic,$nm,$vl,$c,$bg]): ?>
      <div class="stat-card" style="background:<?= $bg ?>;border:1px solid <?= $c ?>33">
        <div class="stat-icon"><?= $ic ?></div>
        <div class="stat-num" style="color:<?= $c ?>"><?= $vl ?></div>
        <div class="stat-name" style="color:rgba(255,255,255,.5)"><?= $nm ?></div>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="grid-2">
      <!-- Recent bookings -->
      <div class="card card-pad">
        <h3 style="font-weight:700;margin-bottom:16px;color:var(--night);font-size:15px">Recent Bookings</h3>
        <?php foreach($recent as $b): ?>
        <div class="flex-between" style="padding:9px 0;border-bottom:1px solid var(--sand)">
          <div>
            <div style="font-weight:600;font-size:13px"><?= htmlspecialchars($b['full_name']) ?></div>
            <div style="color:var(--muted);font-size:11px"><?= htmlspecialchars($b['resort']) ?></div>
          </div>
          <div style="text-align:right">
            <span class="badge badge-<?= strtolower(str_replace(' ','-',$b['status'])) ?>"><?= $b['status'] ?></span>
            <div style="font-weight:700;font-size:12px;margin-top:3px"><?= fmtMoney($b['total_amount']) ?></div>
          </div>
        </div>
        <?php endforeach; ?>
        <a href="?tab=bookings" class="btn btn-secondary btn-sm mt-16">View all bookings →</a>
      </div>

      <!-- Status breakdown -->
      <div class="card card-pad">
        <h3 style="font-weight:700;margin-bottom:16px;color:var(--night);font-size:15px">Booking Status</h3>
        <?php foreach([['Confirmed',$confirmed,'#10b981'],['Pending',$pending,'#f59e0b'],['Cancelled',$cancelled,'#ef4444'],['Checked-in',$checkedIn,'#3b82f6']] as [$s,$n,$c]): ?>
        <div style="margin-bottom:14px">
          <div class="flex-between mb-8" style="font-size:13px">
            <span style="font-weight:600"><?= $s ?></span>
            <span style="color:var(--muted)"><?= $n ?> / <?= $totalBk ?></span>
          </div>
          <div style="background:var(--sand-dark);border-radius:6px;height:8px;overflow:hidden">
            <div style="background:<?= $c ?>;height:8px;border-radius:6px;width:<?= $totalBk?round($n/$totalBk*100):0 ?>%;transition:width .6s"></div>
          </div>
        </div>
        <?php endforeach; ?>
        <hr style="border:none;border-top:1px solid var(--border);margin:16px 0">
        <div style="font-size:12px;color:var(--muted);margin-bottom:4px">Total Revenue (excl. cancelled)</div>
        <div class="serif" style="font-size:22px;font-weight:700;color:var(--ocean)"><?= fmtMoney($totalRev) ?></div>
      </div>
    </div>

    <!-- ══ BOOKINGS ══ -->
    <?php elseif ($tab === 'bookings'):
      $sfStatus = $_GET['sf'] ?? 'All';
      $qBook    = trim($_GET['q'] ?? '');
      $where = [];
      $params = [];
      if ($sfStatus === 'payment') { $where[]="b.payment_status='Uploaded'"; }
      elseif ($sfStatus !== 'All') { $where[]='b.status=?'; $params[]=$sfStatus; }
      if ($qBook) { $where[]='(b.booking_ref LIKE ? OR u.full_name LIKE ? OR r.name LIKE ?)'; $params=array_merge($params,["%$qBook%","%$qBook%","%$qBook%"]); }
      $whereSQL = $where ? 'WHERE '.implode(' AND ',$where) : '';
      $stmt = $db->prepare("SELECT b.*, u.full_name, u.email, r.name AS resort_name, rm.room_type
          FROM bookings b JOIN users u ON u.id=b.user_id JOIN resorts r ON r.id=b.resort_id JOIN rooms rm ON rm.id=b.room_id
          $whereSQL ORDER BY b.created_at DESC");
      $stmt->execute($params);
      $allBookings = $stmt->fetchAll();
    ?>
    <form method="GET" action="" class="filter-bar mb-24">
      <input type="hidden" name="tab" value="bookings">
      <input class="form-control search-inp" type="text" name="q" placeholder="🔍 Search ref, guest, resort..." value="<?= htmlspecialchars($qBook) ?>">
      <select class="form-control" name="sf">
        <?php foreach(['All','Confirmed','Pending','Cancelled','Checked-in','Declined','payment'] as $s): ?>
        <option value="<?= $s ?>" <?= $sfStatus===$s?'selected':'' ?>><?= $s === 'payment' ? '💳 Pending Payment Verify' : $s ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-primary btn-sm">Filter</button>
      <a href="?tab=bookings" class="btn btn-secondary btn-sm">Reset</a>
    </form>

    <div class="card">
      <div class="data-table-wrap">
        <table class="data-table">
          <thead><tr>
            <th>Ref #</th><th>Guest</th><th>Resort / Room</th>
            <th>Dates</th><th>Total</th><th>Payment</th><th>Status</th><th>Actions</th>
          </tr></thead>
          <tbody>
          <?php if (empty($allBookings)): ?>
          <tr><td colspan="8" style="padding:48px;text-align:center;color:var(--muted)">No bookings found</td></tr>
          <?php else: foreach ($allBookings as $b): ?>
          <tr>
            <td style="font-weight:700;color:var(--ocean);font-size:12px"><?= htmlspecialchars($b['booking_ref']) ?></td>
            <td>
              <div style="font-weight:600"><?= htmlspecialchars($b['full_name']) ?></div>
              <div style="color:var(--muted);font-size:11px"><?= htmlspecialchars($b['email']) ?></div>
            </td>
            <td>
              <div style="font-size:12px;font-weight:600"><?= htmlspecialchars($b['resort_name']) ?></div>
              <div style="color:var(--muted);font-size:11px"><?= htmlspecialchars($b['room_type']) ?></div>
            </td>
            <td style="font-size:12px"><?= $b['check_in'] ?><br><span style="color:var(--muted)">→ <?= $b['check_out'] ?></span></td>
            <td style="font-weight:700"><?= fmtMoney($b['total_amount']) ?></td>
            <td>
              <?php
              $ps = $b['payment_status'] ?? 'Unpaid';
              $psBadge = match($ps) { 'Verified'=>'badge-confirmed','Uploaded'=>'badge-pending','Rejected'=>'badge-cancelled',default=>'badge-pending' };
              ?>
              <span class="badge <?= $psBadge ?>" style="font-size:10px"><?= $ps ?></span>
              <?php if (!empty($b['payment_proof'])): ?>
              <br><a href="<?= SITE_URL ?>/uploads/proofs/<?= htmlspecialchars($b['payment_proof']) ?>" target="_blank" style="font-size:10px;color:var(--ocean)">View proof</a>
              <?php endif; ?>
              <?php if ($ps === 'Uploaded'): ?>
              <div style="display:flex;gap:4px;margin-top:4px">
                <form method="POST"><input type="hidden" name="action" value="verify_payment"><input type="hidden" name="booking_id" value="<?= $b['id'] ?>"><input type="hidden" name="pay_status" value="Verified"><button class="btn btn-sm" style="background:#10b981;color:#fff;padding:2px 8px;font-size:10px">✓ Verify</button></form>
                <form method="POST"><input type="hidden" name="action" value="verify_payment"><input type="hidden" name="booking_id" value="<?= $b['id'] ?>"><input type="hidden" name="pay_status" value="Rejected"><button class="btn btn-sm" style="background:#ef4444;color:#fff;padding:2px 8px;font-size:10px">✗ Reject</button></form>
              </div>
              <?php endif; ?>
            </td>
            <td><span class="badge badge-<?= strtolower(str_replace([' ','-'],'-',$b['status'])) ?>"><?= $b['status'] ?></span></td>
            <td>
              <form method="POST" style="display:flex;gap:4px;flex-wrap:wrap">
                <input type="hidden" name="action" value="update_booking">
                <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                <?php if ($b['status'] === 'Pending'): ?>
                <button name="new_status" value="Confirmed" class="btn btn-sm" style="background:#10b981;color:#fff;font-size:10px">✓ Accept</button>
                <button name="new_status" value="Declined" class="btn btn-sm" style="background:#ef4444;color:#fff;font-size:10px">✗ Decline</button>
                <?php else: ?>
                <select name="new_status" class="status-sel" onchange="this.form.submit()" style="font-size:11px">
                  <?php foreach(['Pending','Confirmed','Checked-in','Cancelled','Declined'] as $s): ?>
                  <option value="<?= $s ?>" <?= $b['status']===$s?'selected':'' ?>><?= $s ?></option>
                  <?php endforeach; ?>
                </select>
                <?php endif; ?>
              </form>
            </td>
          </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
    <p style="color:var(--muted);font-size:12px;margin-top:9px">Showing <?= count($allBookings) ?> booking<?= count($allBookings)!==1?'s':'' ?></p>

    <!-- ══ RESORTS ══ -->
    <?php elseif ($tab === 'resorts'):
      $allRooms = $db->query('SELECT * FROM rooms ORDER BY resort_id, price_per_night')->fetchAll();
      $roomsByResort = [];
      foreach ($allRooms as $rm) $roomsByResort[$rm['resort_id']][] = $rm;
      $showPopular = $_GET['filter'] ?? 'popular';
      $filteredResorts = $showPopular === 'all' ? $resortStats : array_filter($resortStats, fn($r) => $r['is_popular']);
    ?>
    <!-- Add Resort Form -->
    <div class="card card-pad mb-24">
      <h3 style="font-weight:700;margin-bottom:16px;font-size:15px;color:var(--night)">➕ Add New Resort</h3>
      <form method="POST">
        <input type="hidden" name="action" value="add_resort">
        <div class="form-row">
          <div class="form-group"><label class="form-label">Name *</label><input class="form-control" name="name" required placeholder="Resort name"></div>
          <div class="form-group"><label class="form-label">Location *</label><input class="form-control" name="location" required placeholder="City, Province"></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Category *</label><input class="form-control" name="category" required placeholder="Beach Resort, Nature Resort..."></div>
          <div class="form-group"><label class="form-label">Emoji</label><input class="form-control" name="emoji" value="🏖️" style="width:80px"></div>
          <div class="form-group"><label class="form-label">Color</label><input class="form-control" type="color" name="color" value="#006d77" style="width:80px;padding:4px"></div>
        </div>
        <div class="form-group"><label class="form-label">Image URL</label><input class="form-control" name="image" placeholder="https://images.unsplash.com/..."></div>
        <div class="form-group"><label class="form-label">Description *</label><textarea class="form-control" name="description" required rows="2" placeholder="Describe the resort..."></textarea></div>
        <label style="font-size:13px;display:flex;align-items:center;gap:6px;margin-bottom:12px">
          <input type="checkbox" name="is_popular"> &#11088; Mark as Popular
        </label>
        <button type="submit" class="btn btn-primary btn-sm">Add Resort</button>
      </form>
    </div>

    <!-- Resort List -->
    <div class="filter-bar mb-24">
      <span style="font-size:13px;color:var(--muted)">Show:</span>
      <a href="?tab=resorts&filter=popular" class="btn btn-sm <?= $showPopular==='popular'?'btn-primary':'btn-secondary' ?>">&#11088; Popular Only</a>
      <a href="?tab=resorts&filter=all" class="btn btn-sm <?= $showPopular==='all'?'btn-primary':'btn-secondary' ?>">All Resorts</a>
    </div>
    <?php foreach($filteredResorts as $r):
      $rRooms = $roomsByResort[$r['id']] ?? [];
    ?>
    <div class="card card-pad mb-16" style="border-left:4px solid <?= $r['color'] ?>">
      <div style="display:flex;gap:14px;align-items:flex-start;flex-wrap:wrap">
        <?php if (!empty($r['image'])): ?>
        <img src="<?= htmlspecialchars($r['image']) ?>" alt="<?= htmlspecialchars($r['name']) ?>" style="width:80px;height:80px;object-fit:cover;border-radius:12px;flex-shrink:0">
        <?php else: ?>
        <div style="font-size:36px"><?= $r['emoji'] ?></div>
        <?php endif; ?>
        <div style="flex:1;min-width:200px">
          <div style="font-weight:700;font-size:15px;color:var(--night)"><?= htmlspecialchars($r['name']) ?></div>
          <div style="color:var(--muted);font-size:12px">📍 <?= htmlspecialchars($r['location']) ?> · <?= htmlspecialchars($r['category']) ?></div>
          <div style="margin-top:6px;display:flex;gap:8px;flex-wrap:wrap">
            <?php if($r['is_popular']): ?><span class="badge" style="background:#f59e0b;color:#fff">&#11088; Popular</span><?php endif; ?>
            <span class="badge <?= $r['is_active']?'badge-confirmed':'badge-cancelled' ?>"><?= $r['is_active']?'Active':'Inactive' ?></span>
            <span style="font-size:12px;color:var(--muted)"><?= $r['booking_count'] ?> bookings · <?= fmtMoney($r['revenue']) ?> revenue</span>
          </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
          <!-- Toggle popular -->
          <form method="POST" style="display:inline">
            <input type="hidden" name="action" value="toggle_popular">
            <input type="hidden" name="resort_id" value="<?= $r['id'] ?>">
            <button class="btn btn-sm" style="background:<?= $r['is_popular']?'#f59e0b':'#6b7280' ?>;color:#fff"><?= $r['is_popular']?'★ Unmark Popular':'☆ Mark Popular' ?></button>
          </form>
          <!-- Toggle active -->
          <form method="POST" style="display:inline">
            <input type="hidden" name="action" value="toggle_resort">
            <input type="hidden" name="resort_id" value="<?= $r['id'] ?>">
            <button class="btn btn-sm btn-secondary"><?= $r['is_active']?'Deactivate':'Activate' ?></button>
          </form>
          <!-- Edit toggle -->
          <button class="btn btn-sm btn-secondary" onclick="document.getElementById('edit-<?= $r['id'] ?>').style.display=document.getElementById('edit-<?= $r['id'] ?>').style.display==='none'?'block':'none'">✏ Edit</button>
        </div>
      </div>

      <!-- Edit form (hidden) -->
      <div id="edit-<?= $r['id'] ?>" style="display:none;margin-top:16px;padding-top:16px;border-top:1px solid var(--border)">
        <form method="POST">
          <input type="hidden" name="action" value="edit_resort">
          <input type="hidden" name="resort_id" value="<?= $r['id'] ?>">
          <div class="form-row">
            <div class="form-group"><label class="form-label">Name</label><input class="form-control" name="name" value="<?= htmlspecialchars($r['name']) ?>"></div>
            <div class="form-group"><label class="form-label">Location</label><input class="form-control" name="location" value="<?= htmlspecialchars($r['location']) ?>"></div>
          </div>
          <div class="form-row">
            <div class="form-group"><label class="form-label">Category</label><input class="form-control" name="category" value="<?= htmlspecialchars($r['category']) ?>"></div>
            <div class="form-group"><label class="form-label">Emoji</label><input class="form-control" name="emoji" value="<?= htmlspecialchars($r['emoji']) ?>" style="width:80px"></div>
            <div class="form-group"><label class="form-label">Color</label><input class="form-control" type="color" name="color" value="<?= htmlspecialchars($r['color']) ?>" style="width:80px;padding:4px"></div>
          </div>
          <div class="form-group"><label class="form-label">Image URL</label><input class="form-control" name="image" value="<?= htmlspecialchars($r['image'] ?? '') ?>" placeholder="https://images.unsplash.com/..."></div>
          <div class="form-group"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="2"><?= htmlspecialchars($r['description']) ?></textarea></div>
          <label style="font-size:13px;display:flex;align-items:center;gap:6px;margin-bottom:12px">
            <input type="checkbox" name="is_active" <?= $r['is_active']?'checked':'' ?>> Active
          </label>
          <label style="font-size:13px;display:flex;align-items:center;gap:6px;margin-bottom:12px">
            <input type="checkbox" name="is_popular" <?= $r['is_popular']?'checked':'' ?>> &#11088; Popular
          </label>
          <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
        </form>
      </div>

      <!-- Rooms -->
      <div style="margin-top:14px;padding-top:14px;border-top:1px solid var(--border)">
        <div style="font-weight:600;font-size:13px;margin-bottom:10px;color:var(--night)">🛏 Rooms (<?= count($rRooms) ?>)</div>
        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px">
          <?php foreach($rRooms as $rm): ?>
          <div style="background:var(--sand);border-radius:8px;padding:8px 12px;font-size:12px;display:flex;gap:10px;align-items:center">
            <span><?= htmlspecialchars($rm['room_type']) ?> · <?= fmtMoney($rm['price_per_night']) ?>/night · <?= $rm['capacity'] ?> pax</span>
            <form method="POST" style="display:inline">
              <input type="hidden" name="action" value="toggle_room">
              <input type="hidden" name="room_id" value="<?= $rm['id'] ?>">
              <button class="btn btn-sm" style="padding:2px 8px;font-size:10px;background:<?= $rm['is_available']?'#10b981':'#ef4444' ?>;color:#fff"><?= $rm['is_available']?'Available':'Unavailable' ?></button>
            </form>
          </div>
          <?php endforeach; ?>
        </div>
        <!-- Add room -->
        <details style="font-size:13px">
          <summary style="cursor:pointer;color:var(--ocean);font-weight:600">+ Add Room</summary>
          <form method="POST" style="margin-top:10px;display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end">
            <input type="hidden" name="action" value="add_room">
            <input type="hidden" name="resort_id" value="<?= $r['id'] ?>">
            <div class="form-group" style="margin:0"><label class="form-label" style="font-size:11px">Room Type</label><input class="form-control" name="room_type" placeholder="Deluxe Room" style="font-size:12px"></div>
            <div class="form-group" style="margin:0"><label class="form-label" style="font-size:11px">Price/Night</label><input class="form-control" type="number" name="price_per_night" placeholder="5000" style="font-size:12px;width:110px"></div>
            <div class="form-group" style="margin:0"><label class="form-label" style="font-size:11px">Capacity</label><input class="form-control" type="number" name="capacity" value="2" style="font-size:12px;width:70px"></div>
            <button type="submit" class="btn btn-primary btn-sm">Add</button>
          </form>
        </details>
      </div>
    </div>
    <?php endforeach; ?>

    <!-- ══ USERS ══ -->
    <?php elseif ($tab === 'users'):
      // Add phone column if missing (safe migration)
      try { $db->exec("ALTER TABLE users ADD COLUMN phone VARCHAR(20) DEFAULT NULL"); } catch(PDOException $e) {}

      $allUsers = $db->query("SELECT u.id, u.full_name, u.email, u.phone, u.role, u.created_at,
          COUNT(b.id) AS booking_count,
          COALESCE(SUM(CASE WHEN b.status NOT IN ('Cancelled','Declined') THEN b.total_amount ELSE 0 END),0) AS total_spent
          FROM users u LEFT JOIN bookings b ON b.user_id=u.id
          GROUP BY u.id, u.full_name, u.email, u.phone, u.role, u.created_at
          ORDER BY u.created_at DESC")->fetchAll();
      $owners     = $db->query("SELECT id, full_name FROM users WHERE role='owner' ORDER BY full_name")->fetchAll();
      $allResorts = $db->query("SELECT id, name FROM resorts ORDER BY name")->fetchAll();
    ?>
    <!-- Add User -->
    <div class="card card-pad mb-24">
      <h3 style="font-weight:700;margin-bottom:16px;font-size:15px;color:var(--night)">➕ Add New User</h3>
      <form method="POST">
        <input type="hidden" name="action" value="add_user">
        <div class="form-row">
          <div class="form-group"><label class="form-label">Full Name *</label><input class="form-control" name="full_name" required></div>
          <div class="form-group"><label class="form-label">Email *</label><input class="form-control" type="email" name="email" required></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Password * (min 6)</label><input class="form-control" type="password" name="password" required></div>
          <div class="form-group"><label class="form-label">Phone</label><input class="form-control" name="phone"></div>
          <div class="form-group"><label class="form-label">Role</label>
            <select class="form-control" name="role">
              <option value="guest">Guest</option>
              <option value="owner">Resort Owner</option>
              <option value="admin">Admin</option>
            </select>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Create User</button>
      </form>
    </div>

    <!-- Assign Owner -->
    <?php if (!empty($owners) && !empty($allResorts)): ?>
    <div class="card card-pad mb-24">
      <h3 style="font-weight:700;margin-bottom:16px;font-size:15px;color:var(--night)">🏨 Assign Resort to Owner</h3>
      <form method="POST" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
        <input type="hidden" name="action" value="assign_owner">
        <div class="form-group" style="margin:0"><label class="form-label" style="font-size:12px">Owner</label>
          <select class="form-control" name="user_id">
            <?php foreach($owners as $o): ?><option value="<?= $o['id'] ?>"><?= htmlspecialchars($o['full_name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group" style="margin:0"><label class="form-label" style="font-size:12px">Resort</label>
          <select class="form-control" name="resort_id">
            <?php foreach($allResorts as $r): ?><option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Assign</button>
      </form>
    </div>
    <?php endif; ?>

    <div class="card">
      <div class="data-table-wrap">
        <table class="data-table">
          <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Role</th><th>Bookings</th><th>Spent</th><th>Joined</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach($allUsers as $i => $u): ?>
          <tr>
            <td style="color:var(--muted);font-size:12px"><?= $i+1 ?></td>
            <td>
              <div style="display:flex;align-items:center;gap:9px">
                <div style="width:30px;height:30px;border-radius:50%;background:var(--ocean);color:#fff;font-weight:700;font-size:13px;display:flex;align-items:center;justify-content:center"><?= strtoupper(substr($u['full_name'],0,1)) ?></div>
                <span style="font-weight:600"><?= htmlspecialchars($u['full_name']) ?></span>
              </div>
            </td>
            <td style="color:var(--muted);font-size:12px"><?= htmlspecialchars($u['email']) ?></td>
            <td><span class="badge badge-<?= $u['role']==='admin'?'admin':($u['role']==='owner'?'confirmed':'pending') ?>"><?= $u['role'] ?></span></td>
            <td style="text-align:center;font-weight:700;color:var(--ocean)"><?= $u['booking_count'] ?></td>
            <td style="font-weight:700"><?= fmtMoney($u['total_spent']) ?></td>
            <td style="font-size:12px;color:var(--muted)"><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
            <td>
              <div style="display:flex;gap:4px;flex-wrap:wrap">
                <button class="btn btn-sm btn-secondary" onclick="document.getElementById('eu-<?= $u['id'] ?>').style.display=document.getElementById('eu-<?= $u['id'] ?>').style.display==='none'?'block':'none'" style="font-size:10px">✏ Edit</button>
                <?php $me = currentUser(); if ($u['id'] !== $me['id']): ?>
                <form method="POST" onsubmit="return confirm('Delete this user?')">
                  <input type="hidden" name="action" value="delete_user">
                  <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                  <button class="btn btn-sm" style="background:#ef4444;color:#fff;font-size:10px">🗑</button>
                </form>
                <?php endif; ?>
              </div>
              <div id="eu-<?= $u['id'] ?>" style="display:none;margin-top:8px">
                <form method="POST" style="display:flex;gap:6px;flex-wrap:wrap;align-items:flex-end">
                  <input type="hidden" name="action" value="edit_user">
                  <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                  <input class="form-control" name="full_name" value="<?= htmlspecialchars($u['full_name']) ?>" style="font-size:11px;width:130px">
                  <input class="form-control" name="phone" value="<?= htmlspecialchars($u['phone']??'') ?>" placeholder="Phone" style="font-size:11px;width:110px">
                  <select class="form-control" name="role" style="font-size:11px;width:90px">
                    <?php foreach(['guest','owner','admin'] as $r): ?>
                    <option value="<?= $r ?>" <?= $u['role']===$r?'selected':'' ?>><?= $r ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit" class="btn btn-primary btn-sm" style="font-size:10px">Save</button>
                </form>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- ══ ANALYTICS ══ -->
    <?php elseif ($tab === 'analytics'):
      $monthly = $db->query("SELECT DATE_FORMAT(created_at,'%Y-%m') AS month,
          COUNT(*) AS bookings,
          COALESCE(SUM(CASE WHEN status NOT IN ('Cancelled','Declined') THEN total_amount ELSE 0 END),0) AS revenue
          FROM bookings GROUP BY month ORDER BY month DESC LIMIT 12")->fetchAll();
      $topResorts = $db->query("SELECT r.name, r.emoji, r.color,
          COUNT(b.id) AS bookings,
          COALESCE(SUM(CASE WHEN b.status NOT IN ('Cancelled','Declined') THEN b.total_amount ELSE 0 END),0) AS revenue
          FROM resorts r LEFT JOIN bookings b ON b.resort_id=r.id
          GROUP BY r.id, r.name, r.emoji, r.color ORDER BY revenue DESC")->fetchAll();
      $payMethods = $db->query("SELECT payment_method, COUNT(*) AS cnt FROM bookings GROUP BY payment_method")->fetchAll();
      $statusDist = $db->query("SELECT status, COUNT(*) AS cnt FROM bookings GROUP BY status")->fetchAll();
      $guestStats = $db->query("SELECT u.id, u.full_name, COUNT(b.id) AS bookings,
          COALESCE(SUM(b.total_amount),0) AS spent
          FROM users u JOIN bookings b ON b.user_id=u.id
          WHERE u.role='guest' GROUP BY u.id, u.full_name ORDER BY spent DESC LIMIT 10")->fetchAll();
    ?>
    <div class="grid-2 mb-24">
      <div class="card card-pad">
        <h3 style="font-weight:700;margin-bottom:16px;font-size:15px">📅 Monthly Revenue</h3>
        <table class="data-table">
          <thead><tr><th>Month</th><th>Bookings</th><th>Revenue</th></tr></thead>
          <tbody>
          <?php foreach($monthly as $m): ?>
          <tr>
            <td style="font-weight:600"><?= $m['month'] ?></td>
            <td style="text-align:center"><?= $m['bookings'] ?></td>
            <td style="font-weight:700;color:#065f46"><?= fmtMoney($m['revenue']) ?></td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="card card-pad">
        <h3 style="font-weight:700;margin-bottom:16px;font-size:15px">🏆 Resort Performance</h3>
        <?php foreach($topResorts as $i => $r): ?>
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px">
          <span style="font-size:20px"><?= $r['emoji'] ?></span>
          <div style="flex:1">
            <div style="font-size:13px;font-weight:600"><?= htmlspecialchars($r['name']) ?></div>
            <div style="background:var(--sand-dark);border-radius:4px;height:6px;margin-top:4px;overflow:hidden">
              <?php $maxRev = $topResorts[0]['revenue'] ?: 1; ?>
              <div style="background:<?= $r['color'] ?>;height:6px;width:<?= round($r['revenue']/$maxRev*100) ?>%"></div>
            </div>
          </div>
          <div style="text-align:right;font-size:12px">
            <div style="font-weight:700"><?= fmtMoney($r['revenue']) ?></div>
            <div style="color:var(--muted)"><?= $r['bookings'] ?> bk</div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="grid-2 mb-24">
      <div class="card card-pad">
        <h3 style="font-weight:700;margin-bottom:16px;font-size:15px">💳 Payment Methods</h3>
        <?php foreach($payMethods as $pm): ?>
        <div class="flex-between mb-12" style="font-size:13px">
          <span style="font-weight:600;text-transform:uppercase"><?= $pm['payment_method'] ?></span>
          <span class="badge badge-confirmed"><?= $pm['cnt'] ?> bookings</span>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="card card-pad">
        <h3 style="font-weight:700;margin-bottom:16px;font-size:15px">📊 Booking Status Distribution</h3>
        <?php foreach($statusDist as $sd): ?>
        <div class="flex-between mb-12" style="font-size:13px">
          <span class="badge badge-<?= strtolower(str_replace([' ','-'],'-',$sd['status'])) ?>"><?= $sd['status'] ?></span>
          <span style="font-weight:700"><?= $sd['cnt'] ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="card card-pad">
      <h3 style="font-weight:700;margin-bottom:16px;font-size:15px">👥 Top Guests by Spending</h3>
      <table class="data-table">
        <thead><tr><th>#</th><th>Guest</th><th>Bookings</th><th>Total Spent</th></tr></thead>
        <tbody>
        <?php foreach($guestStats as $i => $g): ?>
        <tr>
          <td style="color:var(--muted)"><?= $i+1 ?></td>
          <td style="font-weight:600"><?= htmlspecialchars($g['full_name']) ?></td>
          <td style="text-align:center"><?= $g['bookings'] ?></td>
          <td style="font-weight:700;color:#065f46"><?= fmtMoney($g['spent']) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- ══ BACKUP ══ -->
    <?php elseif ($tab === 'backup'): ?>
    <div class="card card-pad" style="max-width:600px">
      <h3 style="font-weight:700;margin-bottom:8px;font-size:16px;color:var(--night)">💾 Database Backup</h3>
      <p style="color:var(--muted);font-size:13px;margin-bottom:20px">Export the full resort_booking database as a SQL dump file.</p>
      <a href="<?= SITE_URL ?>/admin/backup.php" class="btn btn-primary">⬇ Download SQL Backup</a>
      <hr style="border:none;border-top:1px solid var(--border);margin:24px 0">
      <h4 style="font-weight:700;margin-bottom:8px;font-size:14px">📋 Guest E-Records Export</h4>
      <p style="color:var(--muted);font-size:13px;margin-bottom:12px">Download all guest booking records as CSV.</p>
      <a href="<?= SITE_URL ?>/admin/export_guests.php" class="btn btn-secondary">⬇ Export Guest Records (CSV)</a>
    </div>
    <?php endif; ?>

  </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
