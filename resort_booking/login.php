<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    if (isAdmin())     { header('Location: ' . SITE_URL . '/admin/index.php'); }
    elseif (isOwner()) { header('Location: ' . SITE_URL . '/owner/index.php'); }
    else               { header('Location: ' . SITE_URL . '/index.php'); }
    exit;
}

$error = ''; $tab = $_GET['tab'] ?? 'login'; $fill = $_GET['autofill'] ?? '';
$fillEmail = match($fill) { 'admin'=>'admin@davaoresorts.ph','owner'=>'owner@davaoresorts.ph','guest'=>'guest@email.com',default=>'' };

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'login';
    if ($action === 'login') {
        $email = trim($_POST['email'] ?? ''); $password = $_POST['password'] ?? '';
        if (!$email || !$password) { $error = 'Please fill in all fields.'; $tab = 'login'; }
        else {
            $db = getDB(); $stmt = $db->prepare('SELECT * FROM users WHERE email=?'); $stmt->execute([$email]); $u = $stmt->fetch();
            if ($u && password_verify($password, $u['password'])) {
                loginUser($u);
                if ($u['role']==='admin') header('Location: '.SITE_URL.'/admin/index.php');
                elseif ($u['role']==='owner') header('Location: '.SITE_URL.'/owner/index.php');
                else header('Location: '.SITE_URL.'/index.php');
                exit;
            } else { $error = 'Invalid email or password.'; $tab = 'login'; }
        }
    } elseif ($action === 'register') {
        $tab = 'register';
        $name = trim($_POST['full_name']??''); $email = trim($_POST['email']??''); $password = $_POST['password']??''; $phone = trim($_POST['phone']??'');
        if (!$name||!$email||!$password) $error = 'Please fill in all required fields.';
        elseif (strlen($password)<6) $error = 'Password must be at least 6 characters.';
        elseif (!filter_var($email,FILTER_VALIDATE_EMAIL)) $error = 'Please enter a valid email address.';
        else {
            $db = getDB(); $chk = $db->prepare('SELECT id FROM users WHERE email=?'); $chk->execute([$email]);
            if ($chk->fetch()) $error = 'That email is already registered.';
            else {
                $db->prepare('INSERT INTO users (full_name,email,password,role,phone) VALUES (?,?,?,\'guest\',?)')->execute([$name,password_hash($password,PASSWORD_BCRYPT),$email,$phone]);
                $newUser = ['id'=>$db->lastInsertId(),'full_name'=>$name,'email'=>$email,'role'=>'guest'];
                loginUser($newUser); flash('success',"Welcome to DavaoLux, {$name}!");
                header('Location: '.SITE_URL.'/index.php'); exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Sign In — DavaoLux</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Manrope:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= SITE_URL ?>/css/style.css">
<link rel="icon" type="image/svg+xml" href="<?= SITE_URL ?>/uploads/logo.svg">
<style>
.loader-wrap{position:fixed;inset:0;top:0;left:0;right:0;bottom:0;background:linear-gradient(135deg,#09090b 0%,#0f0f12 50%,#09090b 100%);z-index:99999;display:flex;align-items:center;justify-content:center;transition:opacity .8s ease,visibility .8s ease}
.loader-wrap.loaded{opacity:0;visibility:hidden;pointer-events:none}
.loader-glow{position:absolute;width:400px;height:400px;border-radius:50%;background:radial-gradient(circle,rgba(45,212,191,.15) 0%,transparent 70%);animation:pulse 3s ease-in-out infinite;left:50%;top:50%;transform:translate(-50%,-50%)}
.loader-content{position:relative;z-index:1;text-align:center}
.loader-logo{font-family:'Cinzel',serif;font-size:42px;font-weight:600;color:#fafafa;letter-spacing:.15em;margin-bottom:8px;animation:slideUp .8s ease forwards}
.loader-tagline{font-family:'Outfit',sans-serif;font-size:14px;color:rgba(255,255,255,.4);letter-spacing:.3em;text-transform:uppercase;margin-bottom:50px;animation:slideUp .8s ease .2s forwards;opacity:0}
.loader-orbs{display:flex;gap:20px;margin-bottom:50px;justify-content:center}
.loader-orb{width:12px;height:12px;border-radius:50%;background:#2dd4bf;animation:bounce 1.4s ease-in-out infinite}
.loader-orb:nth-child(1){animation-delay:0s}
.loader-orb:nth-child(2){animation-delay:.2s}
.loader-orb:nth-child(3){animation-delay:.4s}
.loader-ring{width:60px;height:60px;border-radius:50%;border:2px solid rgba(45,212,191,.2);border-top-color:#2dd4bf;animation:spin 1s linear infinite;position:relative;margin:0 auto}
.loader-ring::after{content:'';position:absolute;inset:8px;border-radius:50%;border:2px solid rgba(251,191,36,.3);border-bottom-color:#fbbf24;animation:spin .8s linear reverse infinite}
@keyframes spin{to{transform:rotate(360deg)}}
@keyframes pulse{0%,100%{transform:translate(-50%,-50%) scale(1);opacity:.8}50%{transform:translate(-50%,-50%) scale(1.2);opacity:.4}}
@keyframes bounce{0%,80%,100%{transform:scale(0);opacity:.5}40%{transform:scale(1);opacity:1}}
@keyframes slideUp{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:translateY(0)}}
</style>
</head>
<body>
<div class="loader-wrap" id="loader">
  <div class="loader-glow"></div>
  <div class="loader-content">
    <div class="loader-logo">DAVAOLUX</div>
    <div class="loader-tagline">Curated Escapes</div>
    <div class="loader-orbs">
      <div class="loader-orb"></div>
      <div class="loader-orb"></div>
      <div class="loader-orb"></div>
    </div>
    <div class="loader-ring"></div>
  </div>
</div>
<script>
window.addEventListener('load',function(){setTimeout(function(){document.getElementById('loader').classList.add('loaded');},400)});
document.querySelectorAll('.login-form').forEach(function(form){
  form.addEventListener('submit',function(){
    document.getElementById('loader').classList.remove('loaded');
    document.getElementById('loader').style.opacity='1';
    document.getElementById('loader').style.visibility='visible';
  });
});
</script>
<div class="accent-line"></div>
<div class="login-wrap">

  <!-- LEFT -->
  <div class="login-left">
    <div class="login-left-bg"></div>
    <div class="login-left-grid"></div>
    <div class="login-left-inner">
      <div class="login-logo">
        <div class="login-logo-icon">
          <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
        </div>
        <div class="login-logo-text">
          <strong>DavaoLux</strong>
          <small>Curated Escapes</small>
        </div>
      </div>
      <h1>Your Luxury<br><span>Escape Awaits</span></h1>
      <p>Discover premium resorts in Davao City. Experience curated luxury, seamless booking, and unforgettable memories.</p>
      <div class="login-features">
        <?php foreach([['✨','Premium Selection','Handpicked luxury properties'],['⚡','Instant Confirmation','Book in seconds, relax instantly'],['🔐','Secure & Private','Bank-grade encryption'],['💎','VIP Support','Dedicated concierge 24/7']] as [$ic,$ti,$de]): ?>
        <div class="login-feature">
          <div class="login-feature-icon"><?= $ic ?></div>
          <div><div style="font-weight:600;color:rgba(255,255,255,.85);font-size:14px"><?= $ti ?></div><div style="font-size:12px;color:rgba(255,255,255,.4);margin-top:2px"><?= $de ?></div></div>
        </div>
        <?php endforeach; ?>
      </div>
      <hr class="login-divider">
      <div class="login-demo-label">Quick Demo Access</div>
      <div class="login-demo-btns">
        <a href="?autofill=admin" class="demo-btn">Admin</a>
        <a href="?autofill=guest" class="demo-btn">Guest</a>
        <a href="?autofill=owner" class="demo-btn">Owner</a>
      </div>
    </div>
  </div>

  <!-- RIGHT -->
  <div class="login-right">
    <div class="login-card">
      <div class="login-card-header">
        <h2><?= $tab==='register' ? 'Create Account' : 'Welcome Back' ?></h2>
        <p><?= $tab==='register' ? 'Join the DavaoLux experience' : 'Continue your luxury journey' ?></p>
      </div>

      <div class="login-tabs">
        <button class="login-tab <?= $tab==='login'?'active':'' ?>" onclick="switchTab('login')">Sign In</button>
        <button class="login-tab <?= $tab==='register'?'active':'' ?>" onclick="switchTab('register')">Register</button>
      </div>

      <?php if ($error): ?>
      <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <!-- SIGN IN -->
      <div id="form-login" <?= $tab!=='login'?'style="display:none"':'' ?>>
        <form method="POST" class="login-form">
          <input type="hidden" name="action" value="login">
          <div class="form-group">
            <label class="form-label">Email Address</label>
            <input class="form-control" type="email" name="email" placeholder="you@email.com" value="<?= htmlspecialchars($fillEmail) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Password</label>
            <div class="pass-wrap">
              <input class="form-control" type="password" name="password" id="pass-login" placeholder="Enter your password" value="<?= $fill?'password':'' ?>">
              <button type="button" class="pass-toggle" onclick="togglePass('pass-login',this)">👁</button>
            </div>
          </div>
          <button type="submit" class="btn btn-primary btn-block mt-8" style="padding:16px">Sign In</button>
        </form>
        <p style="text-align:center;margin-top:20px;font-size:13px;color:var(--text4)">
          No account? <a href="#" onclick="switchTab('register')" style="color:var(--teal);font-weight:600">Register here</a>
        </p>
      </div>

      <!-- REGISTER -->
      <div id="form-register" <?= $tab!=='register'?'style="display:none"':'' ?>>
        <form method="POST" class="login-form">
          <input type="hidden" name="action" value="register">
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Full Name *</label>
              <input class="form-control" type="text" name="full_name" placeholder="Juan dela Cruz" value="<?= htmlspecialchars($_POST['full_name']??'') ?>">
            </div>
            <div class="form-group">
              <label class="form-label">Phone</label>
              <input class="form-control" type="text" name="phone" placeholder="+63 9XX XXX XXXX" value="<?= htmlspecialchars($_POST['phone']??'') ?>">
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Email Address *</label>
            <input class="form-control" type="email" name="email" placeholder="you@email.com" value="<?= htmlspecialchars($_POST['email']??'') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Password <span class="form-hint">(min. 6 characters)</span></label>
            <div class="pass-wrap">
              <input class="form-control" type="password" name="password" id="pass-reg" placeholder="Create a password">
              <button type="button" class="pass-toggle" onclick="togglePass('pass-reg',this)">👁</button>
            </div>
          </div>
          <button type="submit" class="btn btn-primary btn-block mt-8" style="padding:16px">Create Account</button>
        </form>
        <p style="text-align:center;margin-top:20px;font-size:13px;color:var(--text4)">
          Already have an account? <a href="#" onclick="switchTab('login')" style="color:var(--teal);font-weight:600">Sign in</a>
        </p>
      </div>

      <p class="login-hint">Demo password: <strong>password</strong></p>
    </div>
  </div>
</div>
<script>
function switchTab(t) {
  document.getElementById('form-login').style.display    = t==='login'?'':'none';
  document.getElementById('form-register').style.display = t==='register'?'':'none';
  document.querySelectorAll('.login-tab').forEach((b,i)=>b.classList.toggle('active',(i===0&&t==='login')||(i===1&&t==='register')));
  document.querySelector('.login-card-header h2').textContent = t==='register'?'Create Account':'Welcome Back';
  document.querySelector('.login-card-header p').textContent  = t==='register'?'Join the DavaoLux experience':'Continue your luxury journey';
}
function togglePass(id,btn){const el=document.getElementById(id);el.type=el.type==='password'?'text':'password';btn.textContent=el.type==='password'?'👁':'🙈';}
</script>
</body></html>
