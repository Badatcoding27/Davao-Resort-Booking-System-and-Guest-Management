<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin(SITE_URL . '/login.php');

$pageTitle = 'Notifications';
$db = getDB(); $user = currentUser();
$db->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?')->execute([$user['id']]);
$notifs = $db->prepare('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 50');
$notifs->execute([$user['id']]); $notifs = $notifs->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<section class="page-pad">
  <div class="container" style="max-width:680px">
    <div class="mb-28">
      <div class="section-eyebrow">Inbox</div>
      <h2 class="section-title">Notifications</h2>
    </div>
    <?php if (empty($notifs)): ?>
    <div class="card empty-state">
      <div class="empty-state-icon">🔔</div>
      <h3>All caught up!</h3>
      <p>No notifications yet.</p>
    </div>
    <?php else: ?>
    <?php foreach ($notifs as $n): ?>
    <div class="card card-pad mb-12" style="display:flex;gap:16px;align-items:flex-start">
      <div style="width:40px;height:40px;border-radius:50%;background:var(--teal-pale);display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0">🔔</div>
      <div style="flex:1">
        <div style="font-size:14px;color:var(--ink);line-height:1.6"><?= htmlspecialchars($n['message']) ?></div>
        <div style="font-size:11px;color:var(--muted-2);margin-top:5px;font-family:var(--font-ui)"><?= date('M d, Y · H:i',strtotime($n['created_at'])) ?></div>
      </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
