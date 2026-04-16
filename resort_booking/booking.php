<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin(SITE_URL . '/login.php');

// Only guests can book
if (!isGuest()) {
    flash('error', 'Admin accounts cannot make bookings.');
    header('Location: ' . SITE_URL . '/index.php');
    exit;
}

$pageTitle = 'Book a Resort';
$db   = getDB();
$user = currentUser();

// Load all resorts & rooms
$resorts = $db->query('SELECT * FROM resorts WHERE is_active=1 ORDER BY name')->fetchAll();
$rooms   = $db->query('SELECT * FROM rooms WHERE is_available=1 ORDER BY resort_id, price_per_night')->fetchAll();

// Group rooms by resort
$roomsByResort = [];
foreach ($rooms as $rm) $roomsByResort[$rm['resort_id']][] = $rm;

// Selected resort (from query param or POST)
$selResortId = (int)($_GET['resort_id'] ?? $_POST['resort_id'] ?? ($resorts[0]['id'] ?? 0));
$selResort   = null;
foreach ($resorts as $r) { if ($r['id'] == $selResortId) { $selResort = $r; break; } }
if (!$selResort) $selResort = $resorts[0];

// Step logic
$step = (int)($_POST['step'] ?? 1);

// Step 1 submitted
$selRoomId = (int)($_POST['room_id'] ?? ($roomsByResort[$selResort['id']][0]['id'] ?? 0));
$checkIn   = $_POST['check_in']  ?? '';
$checkOut  = $_POST['check_out'] ?? '';
$guests    = (int)($_POST['guests'] ?? 1);

// Step 2 fields
$firstName  = trim($_POST['first_name']  ?? $user['name']);
$lastName   = trim($_POST['last_name']   ?? '');
$email      = trim($_POST['email']       ?? $user['email']);
$phone      = trim($_POST['phone']       ?? '');
$specialReq = trim($_POST['special_req'] ?? '');
$payMethod  = $_POST['pay_method'] ?? 'gcash';

// Step errors
$stepErr = '';

if ($step === 2 && $_SERVER['REQUEST_METHOD']==='POST') {
    if (!$checkIn || !$checkOut || $guests < 1) { $stepErr = 'Please fill in all fields.'; $step = 1; }
    elseif (strtotime($checkOut) <= strtotime($checkIn)) { $stepErr = 'Check-out must be after check-in.'; $step = 1; }
}
if ($step === 3 && $_SERVER['REQUEST_METHOD']==='POST') {
    if (!$firstName || !$email || !$phone) { $stepErr = 'Please fill in all required fields.'; $step = 2; }
}

// FINAL SUBMIT
if ($step === 4 && $_SERVER['REQUEST_METHOD']==='POST') {
    // Validate
    $room = null;
    foreach ($rooms as $rm) { if ($rm['id'] == $selRoomId) { $room = $rm; break; } }
    if (!$room || !$checkIn || !$checkOut || !$firstName || !$email || !$phone) {
        $stepErr = 'Incomplete booking data.'; $step = 3;
    } else {
        $nights   = max(1, (strtotime($checkOut) - strtotime($checkIn)) / 86400);
        $subtotal = $room['price_per_night'] * $nights;
        $tax      = round($subtotal * TAX_RATE, 2);
        $total    = $subtotal + $tax;
        $ref      = genBookingRef();

        // Handle proof of payment upload
        $proofFile = null;
        $payStatus = 'Unpaid';
        if (isset($_FILES['payment_proof']) && $_FILES['payment_proof']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/uploads/proofs/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $ext = strtolower(pathinfo($_FILES['payment_proof']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','gif','pdf'];
            if (in_array($ext, $allowed) && $_FILES['payment_proof']['size'] <= 5 * 1024 * 1024) {
                $proofFile = 'proof_' . $ref . '.' . $ext;
                move_uploaded_file($_FILES['payment_proof']['tmp_name'], $uploadDir . $proofFile);
                $payStatus = 'Uploaded';
            }
        }

        $stmt = $db->prepare('INSERT INTO bookings
            (booking_ref,user_id,resort_id,room_id,check_in,check_out,guests,subtotal,tax_amount,total_amount,payment_method,special_req,status,payment_proof,payment_status)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,\'Pending\',?,?)');
        $stmt->execute([$ref, $user['id'], $selResort['id'], $room['id'], $checkIn, $checkOut,
            $guests, $subtotal, $tax, $total, $payMethod, $specialReq, $proofFile, $payStatus]);

        // Notify admin
        $adminIds = $db->query("SELECT id FROM users WHERE role='admin'")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($adminIds as $aid) {
            sendNotification($db, (int)$aid, "New booking {$ref} submitted by {$firstName} {$lastName} for {$selResort['name']}.");
        }
        // Notify resort owners
        $ownerStmt = $db->prepare("SELECT user_id FROM resort_owners WHERE resort_id=?");
        $ownerStmt->execute([$selResort['id']]);
        foreach ($ownerStmt->fetchAll(PDO::FETCH_COLUMN) as $oid) {
            sendNotification($db, (int)$oid, "New booking {$ref} received for {$selResort['name']}.");
        }

        header('Location: ' . SITE_URL . '/booking_confirm.php?ref=' . urlencode($ref));
        exit;
    }
}

// Get selected room object for sidebar
$selRoom = null;
foreach ($rooms as $rm) { if ($rm['id'] == $selRoomId) { $selRoom = $rm; break; } }
if (!$selRoom && isset($roomsByResort[$selResort['id']][0])) $selRoom = $roomsByResort[$selResort['id']][0];

$nights  = ($checkIn && $checkOut) ? max(1,(strtotime($checkOut)-strtotime($checkIn))/86400) : 1;
$subtotal = $selRoom ? $selRoom['price_per_night'] * $nights : 0;
$tax      = round($subtotal * TAX_RATE, 2);
$total    = $subtotal + $tax;

include __DIR__ . '/includes/header.php';
?>

<section class="page-pad">
  <div class="container">
    <div class="mb-28">
      <div class="section-eyebrow">RESERVATION</div>
      <h2 class="section-title">Book Your Stay</h2>
    </div>

    <!-- STEPS INDICATOR -->
    <div class="steps mb-32">
      <?php
      $stepLabels = ['Select Room','Guest Details','Review & Confirm'];
      foreach ($stepLabels as $i => $lbl):
        $num    = $i + 1;
        $isDone = $step > $num;
        $isAct  = $step === $num;
        $circleClass = $isDone ? 'done' : ($isAct ? 'active' : 'pending');
        $lblClass    = $isAct ? 'active' : '';
        $lineClass   = $isDone ? 'done' : 'pending';
      ?>
        <div class="step-item">
          <div class="step-circle <?= $circleClass ?>"><?= $isDone ? '✓' : $num ?></div>
          <span class="step-label <?= $lblClass ?>"><?= $lbl ?></span>
          <?php if ($i < 2): ?><div class="step-line <?= $step > $num+1 ? 'done' : 'pending' ?>"></div><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>

    <?php if ($stepErr): ?>
    <div class="alert alert-error mb-16">⚠ <?= htmlspecialchars($stepErr) ?></div>
    <?php endif; ?>

    <div class="booking-layout">
      <!-- MAIN FORM -->
      <div class="card card-pad">
        <form method="POST" action="" enctype="multipart/form-data">

          <!-- ══ STEP 1 ══ -->
          <?php if ($step === 1): ?>
          <h3 style="font-weight:700;margin-bottom:18px;color:var(--night)">Select Resort & Room</h3>
          <input type="hidden" name="step" value="2">

          <div class="form-group">
            <label class="form-label">Resort</label>
            <select class="form-control" name="resort_id" id="resortSel" onchange="this.form.submit()">
              <?php foreach ($resorts as $r): ?>
              <option value="<?= $r['id'] ?>" <?= $r['id']==$selResort['id']?'selected':'' ?>><?= htmlspecialchars($r['name']) ?> — <?= htmlspecialchars($r['location']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label">Room Type</label>
            <?php if (!empty($roomsByResort[$selResort['id']])): ?>
              <?php foreach ($roomsByResort[$selResort['id']] as $rm): ?>
              <label class="room-option <?= $rm['id']==$selRoomId?'selected':'' ?>" onclick="this.querySelector('input').checked=true;document.querySelectorAll('.room-option').forEach(x=>x.classList.remove('selected'));this.classList.add('selected')">
                <input type="radio" name="room_id" value="<?= $rm['id'] ?>" style="display:none" <?= $rm['id']==$selRoomId?'checked':'' ?>>
                <div>
                  <div class="room-opt-name"><?= htmlspecialchars($rm['room_type']) ?></div>
                  <div class="room-opt-cap">Up to <?= $rm['capacity'] ?> guests</div>
                </div>
                <div class="room-opt-price">
                  <big style="color:<?= $selResort['color'] ?>"><?= fmtMoney($rm['price_per_night']) ?></big>
                  <small>/night</small>
                </div>
              </label>
              <?php endforeach; ?>
            <?php else: ?>
            <p style="color:var(--muted)">No rooms available for this resort.</p>
            <?php endif; ?>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Check-in Date</label>
              <input class="form-control" type="date" name="check_in" value="<?= htmlspecialchars($checkIn) ?>" min="<?= date('Y-m-d') ?>">
            </div>
            <div class="form-group">
              <label class="form-label">Check-out Date</label>
              <input class="form-control" type="date" name="check_out" value="<?= htmlspecialchars($checkOut) ?>">
            </div>
          </div>

          <div class="form-group">
            <label class="form-label">Number of Guests</label>
            <input class="form-control" type="number" name="guests" value="<?= $guests ?>" min="1" max="<?= $selRoom ? $selRoom['capacity'] : 10 ?>" style="width:130px">
          </div>

          <button type="submit" class="btn btn-primary">Continue →</button>

          <!-- ══ STEP 2 ══ -->
          <?php elseif ($step === 2): ?>
          <h3 style="font-weight:700;margin-bottom:18px;color:var(--night)">Guest Information</h3>
          <input type="hidden" name="step"      value="3">
          <input type="hidden" name="resort_id" value="<?= $selResort['id'] ?>">
          <input type="hidden" name="room_id"   value="<?= $selRoomId ?>">
          <input type="hidden" name="check_in"  value="<?= htmlspecialchars($checkIn) ?>">
          <input type="hidden" name="check_out" value="<?= htmlspecialchars($checkOut) ?>">
          <input type="hidden" name="guests"    value="<?= $guests ?>">

          <div class="form-row">
            <div class="form-group">
              <label class="form-label">First Name *</label>
              <input class="form-control" type="text" name="first_name" value="<?= htmlspecialchars($firstName) ?>" placeholder="Juan">
            </div>
            <div class="form-group">
              <label class="form-label">Last Name</label>
              <input class="form-control" type="text" name="last_name" value="<?= htmlspecialchars($lastName) ?>" placeholder="dela Cruz">
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Email Address *</label>
            <input class="form-control" type="email" name="email" value="<?= htmlspecialchars($email) ?>" placeholder="you@email.com">
          </div>
          <div class="form-group">
            <label class="form-label">Phone Number *</label>
            <input class="form-control" type="text" name="phone" value="<?= htmlspecialchars($phone) ?>" placeholder="+63 9XX XXX XXXX">
          </div>
          <div class="form-group">
            <label class="form-label">Special Requests</label>
            <textarea class="form-control" name="special_req" placeholder="Anniversary setup, early check-in, extra pillows..."><?= htmlspecialchars($specialReq) ?></textarea>
          </div>
          <div class="form-group">
            <label class="form-label">Payment Method</label>
            <div class="pay-grid">
              <?php foreach([['gcash','GCash 💚'],['maya','Maya 💜'],['card','Card 💳'],['cash','Cash 💵']] as [$v,$l]): ?>
              <label class="pay-opt <?= $payMethod===$v?'selected':'' ?>" onclick="this.querySelector('input').checked=true;document.querySelectorAll('.pay-opt').forEach(x=>x.classList.remove('selected'));this.classList.add('selected')">
                <input type="radio" name="pay_method" value="<?= $v ?>" style="display:none" <?= $payMethod===$v?'checked':'' ?>>
                <?= $l ?>
              </label>
              <?php endforeach; ?>
            </div>
          </div>

          <div style="display:flex;gap:12px">
            <a href="?resort_id=<?= $selResort['id'] ?>" class="btn btn-secondary">← Back</a>
            <button type="submit" class="btn btn-primary">Review Booking →</button>
          </div>

          <!-- ══ STEP 3 ══ -->
          <?php elseif ($step === 3): ?>
          <h3 style="font-weight:700;margin-bottom:18px;color:var(--night)">Review & Confirm</h3>
          <input type="hidden" name="step"        value="4">
          <input type="hidden" name="resort_id"   value="<?= $selResort['id'] ?>">
          <input type="hidden" name="room_id"     value="<?= $selRoomId ?>">
          <input type="hidden" name="check_in"    value="<?= htmlspecialchars($checkIn) ?>">
          <input type="hidden" name="check_out"   value="<?= htmlspecialchars($checkOut) ?>">
          <input type="hidden" name="guests"      value="<?= $guests ?>">
          <input type="hidden" name="first_name"  value="<?= htmlspecialchars($firstName) ?>">
          <input type="hidden" name="last_name"   value="<?= htmlspecialchars($lastName) ?>">
          <input type="hidden" name="email"       value="<?= htmlspecialchars($email) ?>">
          <input type="hidden" name="phone"       value="<?= htmlspecialchars($phone) ?>">
          <input type="hidden" name="special_req" value="<?= htmlspecialchars($specialReq) ?>">
          <input type="hidden" name="pay_method"  value="<?= htmlspecialchars($payMethod) ?>">

          <div class="review-table">
            <?php
            $payLabels = ['gcash'=>'GCash','maya'=>'Maya','card'=>'Credit Card','cash'=>'Cash'];
            $rows = [
              ['Resort',    htmlspecialchars($selResort['name'])],
              ['Room',      $selRoom ? htmlspecialchars($selRoom['room_type']) : '—'],
              ['Check-in',  $checkIn],
              ['Check-out', $checkOut],
              ['Duration',  $nights . ' night' . ($nights>1?'s':'')],
              ['Guests',    $guests],
              ['Guest Name','<strong>'.htmlspecialchars("$firstName $lastName").'</strong>'],
              ['Email',     htmlspecialchars($email)],
              ['Phone',     htmlspecialchars($phone)],
              ['Payment',   $payLabels[$payMethod] ?? $payMethod],
            ];
            foreach ($rows as [$k,$v]):
            ?>
            <div class="review-row">
              <span class="review-key"><?= $k ?></span>
              <span class="review-val"><?= $v ?></span>
            </div>
            <?php endforeach; ?>
            <?php if ($specialReq): ?>
            <div style="margin-top:10px;padding:10px;background:#fff;border-radius:8px;font-size:13px;color:#475569"><strong>Special Requests:</strong> <?= htmlspecialchars($specialReq) ?></div>
            <?php endif; ?>
          </div>

          <div class="price-box" style="background:<?= $selResort['color'] ?>0d;border:1px solid <?= $selResort['color'] ?>28">
            <?php foreach([[fmtMoney($selRoom ? $selRoom['price_per_night'] : 0).' × '.$nights.' nights', fmtMoney($subtotal)],['VAT (12%)', fmtMoney($tax)]] as [$k,$v]): ?>
            <div class="price-row"><span style="color:var(--muted)"><?= $k ?></span><span style="font-weight:600"><?= $v ?></span></div>
            <?php endforeach; ?>
            <div class="price-total" style="color:<?= $selResort['color'] ?>">
              <span>Total</span><span><?= fmtMoney($total) ?></span>
            </div>
          </div>

          <div class="form-group mt-16">
            <label class="form-label">Upload Proof of Payment <span class="form-hint">(optional — JPG, PNG, PDF, max 5MB)</span></label>
            <input class="form-control" type="file" name="payment_proof" accept=".jpg,.jpeg,.png,.gif,.pdf">
            <small style="color:var(--muted);font-size:12px">You can also upload later from My Bookings.</small>
          </div>

          <div style="display:flex;gap:12px">
            <button type="button" onclick="history.back()" class="btn btn-secondary">← Back</button>
            <button type="submit" class="btn btn-primary" style="flex:1">✓ Confirm &amp; Submit <?= fmtMoney($total) ?></button>
          </div>
          <?php endif; ?>

        </form>
      </div>

      <!-- SIDEBAR -->
      <div class="booking-sidebar">
        <div class="sidebar-emoji"><?= $selResort['emoji'] ?></div>
        <div class="sidebar-name"><?= htmlspecialchars($selResort['name']) ?></div>
        <div class="sidebar-loc">📍 <?= htmlspecialchars($selResort['location']) ?></div>
        <hr class="sidebar-hr">
        <div class="sidebar-row"><span>Room</span><span><?= $selRoom ? htmlspecialchars($selRoom['room_type']) : '—' ?></span></div>
        <div class="sidebar-row"><span>Guests</span><span><?= $guests ?: '—' ?></span></div>
        <div class="sidebar-row"><span>Check-in</span><span><?= $checkIn ?: '—' ?></span></div>
        <div class="sidebar-row"><span>Check-out</span><span><?= $checkOut ?: '—' ?></span></div>
        <div class="sidebar-row"><span>Nights</span><span><?= $nights ?></span></div>
        <hr class="sidebar-hr">
        <div class="sidebar-total">
          <span class="sidebar-total-lbl">Total</span>
          <span class="sidebar-total-val"><?= fmtMoney($total) ?></span>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
