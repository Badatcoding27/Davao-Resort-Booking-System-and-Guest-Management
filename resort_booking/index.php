<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin(SITE_URL . '/login.php');
if (isAdmin()) { header('Location: '.SITE_URL.'/admin/index.php'); exit; }
if (isOwner()) { header('Location: '.SITE_URL.'/owner/index.php'); exit; }

$pageTitle = 'Home';
$db   = getDB();
$user = currentUser();

$featured = $db->query('SELECT r.id,r.name,r.location,r.category,r.description,r.emoji,r.color,r.rating,r.image,r.is_active,r.is_popular,r.created_at,
    GROUP_CONCAT(a.name ORDER BY a.id SEPARATOR "|") AS amenities,
    MIN(rm.price_per_night) AS min_price
    FROM resorts r
    LEFT JOIN amenities a ON a.resort_id=r.id
    LEFT JOIN rooms rm ON rm.resort_id=r.id
    WHERE r.is_active=1 AND r.is_popular=1
    GROUP BY r.id,r.name,r.location,r.category,r.description,r.emoji,r.color,r.rating,r.image,r.is_active,r.is_popular,r.created_at
    ORDER BY r.rating DESC LIMIT 3')->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<section class="hero">
  <div class="hero-bg"></div>
  <div class="hero-grid"></div>
  <div class="hero-particles" id="particles"></div>
  <div class="hero-inner">
    <div class="hero-eyebrow">Welcome to DavaoLux</div>
    <h1>Find Your Perfect<br><em>Davao Escape</em></h1>
    <p class="hero-sub">Premium resort escapes in Davao City. Curated luxury experiences crafted for the discerning traveler.</p>
    <form class="hero-search" action="<?= SITE_URL ?>/resorts.php" method="GET">
      <input type="text" name="q" placeholder="Search for luxury resorts...">
      <button type="submit">Search</button>
    </form>
    <div class="hero-stats">
      <div class="hero-stat-item"><div class="hero-stat-num">5</div><div class="hero-stat-lbl">Luxury Resorts</div></div>
      <div class="hero-stat-divider"></div>
      <div class="hero-stat-item"><div class="hero-stat-num">500+</div><div class="hero-stat-lbl">Happy Guests</div></div>
      <div class="hero-stat-divider"></div>
      <div class="hero-stat-item"><div class="hero-stat-num">4.7</div><div class="hero-stat-lbl">Avg Rating</div></div>
      <div class="hero-stat-divider"></div>
      <div class="hero-stat-item"><div class="hero-stat-num">5+</div><div class="hero-stat-lbl">Years</div></div>
    </div>
  </div>
</section>

<section class="page-pad">
  <div class="container">
    <div class="flex-between mb-32">
      <div>
        <div class="section-eyebrow">Curated For You</div>
        <h2 class="section-title">Featured Resorts</h2>
        <p class="section-sub">Top-rated luxury escapes in Davao City</p>
      </div>
      <a href="<?= SITE_URL ?>/resorts.php" class="btn btn-secondary">View all →</a>
    </div>
    <div class="grid-auto">
      <?php foreach ($featured as $r):
        $amenities = array_slice(explode('|', $r['amenities'] ?? ''), 0, 4);
        $minPrice  = $r['min_price'] ?? 0;
      ?>
      <div class="resort-card">
        <div class="resort-thumb" style="background:linear-gradient(135deg,<?= $r['color'] ?>22,<?= $r['color'] ?>44)">
          <?php if (!empty($r['image'])): ?>
          <img src="<?= htmlspecialchars($r['image']) ?>" alt="<?= htmlspecialchars($r['name']) ?>" class="resort-thumb-img" loading="lazy">
          <?php else: ?>
          <span class="resort-thumb-emoji"><?= $r['emoji'] ?></span>
          <?php endif; ?>
          <div class="resort-badge">
            <span class="badge" style="background:rgba(0,0,0,.55);color:#fff;backdrop-filter:blur(8px)"><?= htmlspecialchars($r['category']) ?></span>
          </div>
          <div class="resort-rating">★ <?= $r['rating'] ?></div>
        </div>
        <div class="resort-body">
          <div class="resort-name"><?= htmlspecialchars($r['name']) ?></div>
          <div class="resort-loc">📍 <?= htmlspecialchars($r['location']) ?></div>
          <p class="resort-desc"><?= htmlspecialchars(substr($r['description'],0,100)) ?>...</p>
          <div class="resort-tags">
            <?php foreach ($amenities as $a): ?>
            <span class="resort-tag"><?= htmlspecialchars(trim($a)) ?></span>
            <?php endforeach; ?>
          </div>
          <div class="resort-footer">
            <div class="resort-price">
              <big><?= fmtMoney($minPrice) ?></big>
              <small>/night</small>
            </div>
            <a href="<?= SITE_URL ?>/booking.php?resort_id=<?= $r['id'] ?>" class="btn btn-primary btn-sm">Book Now</a>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="why-section">
  <div class="container text-center">
    <div class="section-eyebrow">The DavaoLux Difference</div>
    <h2 class="section-title" style="margin-bottom:12px">Why Choose Us</h2>
    <p class="section-sub" style="margin-bottom:48px">Experience the pinnacle of resort booking</p>
    <div class="why-grid">
      <?php foreach([
        ['✨','Premium Selection','Handpicked luxury properties meeting strict standards'],
        ['⚡','Instant Booking','Confirmed in seconds, not days'],
        ['🔐','Secure Payments','Bank-grade encryption on all transactions'],
        ['💎','VIP Experience','Dedicated concierge for every guest'],
        ['🌟','Best Rates','Guaranteed lowest prices available'],
        ['📞','24/7 Support','Real humans ready to assist anytime'],
      ] as [$ic,$ti,$de]): ?>
      <div class="why-card">
        <div class="why-icon"><?= $ic ?></div>
        <div class="why-title"><?= $ti ?></div>
        <div class="why-desc"><?= $de ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
