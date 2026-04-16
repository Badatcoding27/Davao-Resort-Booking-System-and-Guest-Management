<?php
if (!isset($pageTitle)) $pageTitle = SITE_NAME;
$user = isLoggedIn() ? currentUser() : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($pageTitle) ?> — DavaoLux</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Manrope:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= SITE_URL ?>/css/style.css">
<link rel="icon" type="image/svg+xml" href="<?= SITE_URL ?>/uploads/logo.svg">
</head>
<body>
<div class="accent-line"></div>
<nav class="navbar">
  <div class="nav-inner">
    <a class="nav-brand" href="<?= SITE_URL ?>/index.php">
      <div class="nav-brand-icon">
        <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
      </div>
      <div class="nav-brand-text">
        <strong>DavaoLux</strong>
        <small>Curated Escapes</small>
      </div>
    </a>
    <div class="nav-links">
      <?php if ($user): ?>
        <a href="<?= SITE_URL ?>/index.php" class="<?= basename($_SERVER['PHP_SELF'])==='index.php'?'active':'' ?>">Home</a>
        <a href="<?= SITE_URL ?>/resorts.php" class="<?= basename($_SERVER['PHP_SELF'])==='resorts.php'?'active':'' ?>">Resorts</a>
        <?php if ($user['role']==='guest'): ?>
          <a href="<?= SITE_URL ?>/booking.php" class="<?= basename($_SERVER['PHP_SELF'])==='booking.php'?'active':'' ?>">Book Now</a>
          <a href="<?= SITE_URL ?>/my_bookings.php" class="<?= basename($_SERVER['PHP_SELF'])==='my_bookings.php'?'active':'' ?>">My Bookings</a>
          <a href="<?= SITE_URL ?>/support.php" class="<?= basename($_SERVER['PHP_SELF'])==='support.php'?'active':'' ?>">Support</a>
        <?php endif; ?>
        <?php if ($user['role']==='admin'): ?>
          <a href="<?= SITE_URL ?>/admin/index.php" class="<?= strpos($_SERVER['PHP_SELF'],'admin')!==false?'active':'' ?>">Admin</a>
        <?php endif; ?>
        <?php if ($user['role']==='owner'): ?>
          <a href="<?= SITE_URL ?>/owner/index.php" class="<?= strpos($_SERVER['PHP_SELF'],'owner')!==false?'active':'' ?>">My Resort</a>
        <?php endif; ?>
        <div class="nav-divider"></div>
        <?php
        $notifCount = 0;
        try {
            $db2 = getDB();
            $ns = $db2->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0');
            $ns->execute([$user['id']]);
            $notifCount = (int)$ns->fetchColumn();
        } catch(Exception $e) {}
        ?>
        <a href="<?= SITE_URL ?>/notifications.php" class="nav-notif" title="Notifications">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
          <?php if ($notifCount > 0): ?><span class="notif-badge"><?= $notifCount ?></span><?php endif; ?>
        </a>
        <div class="nav-user">
          <div class="nav-avatar"><?= strtoupper(substr($user['name'],0,1)) ?></div>
          <div>
            <div class="nav-uname"><?= htmlspecialchars($user['name']) ?></div>
            <div class="nav-role"><?= $user['role'] ?></div>
          </div>
          <a href="<?= SITE_URL ?>/logout.php" class="btn-logout">Logout</a>
        </div>
      <?php else: ?>
        <a href="<?= SITE_URL ?>/login.php" class="btn btn-ghost btn-sm">Sign In</a>
      <?php endif; ?>
    </div>
  </div>
</nav>
<?php
$success = getFlash('success');
$error   = getFlash('error');
if ($success): ?><div class="flash flash-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="flash flash-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<div id="toast-container"></div>

<?php if ($user): ?>
<?php endif; ?>
