<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin(SITE_URL . '/login.php');

$pageTitle = 'All Resorts';
$db   = getDB();
$user = currentUser();
$q    = trim($_GET['q'] ?? '');
$cat  = trim($_GET['cat'] ?? '');
$sort = $_GET['sort'] ?? 'rating';
$maxP = (int)($_GET['maxP'] ?? 30000);

$cats = $db->query('SELECT DISTINCT category FROM resorts WHERE is_active=1 ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);

$where = ['r.is_active=1']; $params = [];
if ($q)   { $where[] = '(r.name LIKE ? OR r.location LIKE ? OR r.category LIKE ?)'; $params = array_merge($params,["%$q%","%$q%","%$q%"]); }
if ($cat) { $where[] = 'r.category=?'; $params[] = $cat; }
$orderBy = $sort==='price_asc'?'min_price ASC':($sort==='price_desc'?'min_price DESC':'r.rating DESC');

$sql = "SELECT r.id,r.name,r.location,r.category,r.description,r.emoji,r.color,r.rating,r.image,r.is_active,r.is_popular,r.created_at,
    GROUP_CONCAT(DISTINCT a.name ORDER BY a.id SEPARATOR '|') AS amenities,
    MIN(rm.price_per_night) AS min_price
  FROM resorts r
  LEFT JOIN amenities a ON a.resort_id=r.id
  LEFT JOIN rooms rm ON rm.resort_id=r.id
  WHERE ".implode(' AND ',$where)."
  GROUP BY r.id,r.name,r.location,r.category,r.description,r.emoji,r.color,r.rating,r.image,r.is_active,r.is_popular,r.created_at
  HAVING (min_price<=? OR min_price IS NULL)
  ORDER BY $orderBy";
$params[] = $maxP;
$stmt = $db->prepare($sql); $stmt->execute($params);
$resorts = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<section class="page-pad">
  <div class="container">
    <div class="mb-28">
      <div class="section-eyebrow">Explore</div>
      <h2 class="section-title">Luxury Resorts</h2>
      <p class="section-sub"><?= count($resorts) ?> premium resort<?= count($resorts)!==1?'s':'' ?> available</p>
    </div>

    <form class="filter-bar" method="GET">
      <input class="form-control search-inp" type="text" name="q" placeholder="Search resorts..." value="<?= htmlspecialchars($q) ?>">
      <select class="form-control" name="cat" style="width:auto">
        <option value="">All Categories</option>
        <?php foreach($cats as $c): ?>
        <option value="<?= htmlspecialchars($c) ?>" <?= $cat===$c?'selected':'' ?>><?= htmlspecialchars($c) ?></option>
        <?php endforeach; ?>
      </select>
      <select class="form-control" name="sort" style="width:auto">
        <option value="rating"     <?= $sort==='rating'?'selected':'' ?>>★ Top Rated</option>
        <option value="price_asc"  <?= $sort==='price_asc'?'selected':'' ?>>Price: Low–High</option>
        <option value="price_desc" <?= $sort==='price_desc'?'selected':'' ?>>Price: High–Low</option>
      </select>
      <div class="range-wrap">
        <span>Max: ₱<span id="maxLbl"><?= number_format($maxP) ?></span></span>
        <input type="range" name="maxP" min="3000" max="30000" step="500" value="<?= $maxP ?>" oninput="document.getElementById('maxLbl').textContent=parseInt(this.value).toLocaleString()">
      </div>
      <button type="submit" class="btn btn-primary btn-sm">Filter</button>
      <a href="resorts.php" class="btn btn-secondary btn-sm">Reset</a>
    </form>

    <?php if (empty($resorts)): ?>
    <div class="card empty-state">
      <div class="empty-state-icon">✨</div>
      <h3>No resorts found</h3>
      <p>Try adjusting your filters or search terms</p>
      <a href="resorts.php" class="btn btn-primary">Clear Filters</a>
    </div>
    <?php else: ?>
    <div class="grid-auto">
      <?php foreach ($resorts as $r):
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
            <span class="badge" style="background:rgba(0,0,0,.45);color:#fff;backdrop-filter:blur(8px)"><?= htmlspecialchars($r['category']) ?></span>
          </div>
          <div class="resort-rating">★ <?= $r['rating'] ?></div>
        </div>
        <div class="resort-body">
          <div class="resort-name"><?= htmlspecialchars($r['name']) ?></div>
          <div class="resort-loc">📍 <?= htmlspecialchars($r['location']) ?></div>
          <p class="resort-desc"><?= htmlspecialchars(substr($r['description'],0,95)) ?>…</p>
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
            <?php if ($user['role']==='guest'): ?>
            <a href="<?= SITE_URL ?>/booking.php?resort_id=<?= $r['id'] ?>" class="btn btn-primary btn-sm">Book Now</a>
            <?php else: ?>
            <span class="badge badge-admin">View</span>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
