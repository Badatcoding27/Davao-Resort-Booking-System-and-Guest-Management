<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$db  = getDB();
$log = [];

function run(PDO $db, string $sql, string $label, array &$log): void {
    try {
        $db->exec($sql);
        $log[] = ['ok', $label];
    } catch (PDOException $e) {
        // Already applied or harmless — log as info
        $log[] = ['skip', $label . ' — ' . $e->getMessage()];
    }
}

// 1. Add 'owner' to users.role ENUM
run($db,
    "ALTER TABLE users MODIFY COLUMN role ENUM('admin','guest','owner') NOT NULL DEFAULT 'guest'",
    "users.role — add 'owner' value", $log);

// 2. Add 'Declined' to bookings.status ENUM
run($db,
    "ALTER TABLE bookings MODIFY COLUMN status ENUM('Pending','Confirmed','Checked-in','Cancelled','Declined') NOT NULL DEFAULT 'Pending'",
    "bookings.status — add 'Declined' value", $log);

// 3. Add payment_proof column
run($db,
    "ALTER TABLE bookings ADD COLUMN payment_proof VARCHAR(255) DEFAULT NULL AFTER status",
    "bookings.payment_proof — new column", $log);

// 4. Add payment_status column
run($db,
    "ALTER TABLE bookings ADD COLUMN payment_status ENUM('Unpaid','Uploaded','Verified','Rejected') NOT NULL DEFAULT 'Unpaid' AFTER payment_proof",
    "bookings.payment_status — new column", $log);

// 5. Add owner_notes column
run($db,
    "ALTER TABLE bookings ADD COLUMN owner_notes TEXT DEFAULT NULL AFTER payment_status",
    "bookings.owner_notes — new column", $log);

// 6. Create notifications table
run($db,
    "CREATE TABLE IF NOT EXISTS notifications (
        id         INT AUTO_INCREMENT PRIMARY KEY,
        user_id    INT          NOT NULL,
        message    TEXT         NOT NULL,
        is_read    TINYINT(1)   NOT NULL DEFAULT 0,
        created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB",
    "notifications — create table", $log);

// 7. Create resort_owners table
run($db,
    "CREATE TABLE IF NOT EXISTS resort_owners (
        id         INT AUTO_INCREMENT PRIMARY KEY,
        user_id    INT NOT NULL,
        resort_id  INT NOT NULL,
        UNIQUE KEY uq_owner_resort (user_id, resort_id),
        FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE,
        FOREIGN KEY (resort_id) REFERENCES resorts(id) ON DELETE CASCADE
    ) ENGINE=InnoDB",
    "resort_owners — create table", $log);

// 8. Seed demo owner account (password: password)
run($db,
    "INSERT IGNORE INTO users (full_name, email, password, role, phone) VALUES
     ('Resort Owner', 'owner@davaoresorts.ph',
      '\$2y\$10\$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
      'owner', '+63 82 987 6543')",
    "users — seed demo owner account", $log);

// 9. Assign demo owner to resort 1 & 2
run($db,
    "INSERT IGNORE INTO resort_owners (user_id, resort_id)
     SELECT u.id, r.id FROM users u, resorts r
     WHERE u.email='owner@davaoresorts.ph' AND r.id IN (1,2)",
    "resort_owners — assign demo owner to resorts 1 & 2", $log);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>DB Migration — DavaoResorts</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600;700&display=swap" rel="stylesheet">
<style>
  body { font-family:'DM Sans',sans-serif; background:#f5f3ef; padding:40px 20px; }
  .wrap { max-width:680px; margin:0 auto; }
  h1 { font-size:22px; margin-bottom:24px; color:#1a1a2e; }
  .row { display:flex; gap:12px; align-items:flex-start; padding:10px 14px; border-radius:8px; margin-bottom:8px; font-size:14px; }
  .ok   { background:#d1fae5; color:#065f46; }
  .skip { background:#fef3c7; color:#78350f; }
  .icon { font-size:16px; flex-shrink:0; margin-top:1px; }
  .done { margin-top:28px; background:#006d77; color:#fff; padding:16px 24px; border-radius:10px; font-weight:700; }
  a.btn { display:inline-block; margin-top:20px; background:#006d77; color:#fff; padding:10px 22px; border-radius:8px; text-decoration:none; font-weight:600; font-size:14px; }
</style>
</head>
<body>
<div class="wrap">
  <h1>🛠 Database Migration</h1>
  <?php foreach ($log as [$status, $msg]): ?>
  <div class="row <?= $status ?>">
    <span class="icon"><?= $status === 'ok' ? '✅' : '⏭' ?></span>
    <span><?= htmlspecialchars($msg) ?></span>
  </div>
  <?php endforeach; ?>
  <div class="done">✅ Migration complete — all steps processed.</div>
  <a class="btn" href="<?= SITE_URL ?>/admin/index.php">← Back to Admin Dashboard</a>
</div>
</body>
</html>
