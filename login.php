<?php
declare(strict_types=1);
require_once __DIR__ . '/config/auth.php';

$redirectTo   = sanitizeRedirectTarget($_POST['redirect_to'] ?? $_GET['redirect_to'] ?? 'index.php');
$errorMessage = '';

if (isCustomerLoggedIn()) { header('Location: ' . $redirectTo); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim((string)($_POST['name']  ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $city  = trim((string)($_POST['city']  ?? ''));
    if ($name === '' || $email === '')                              { $errorMessage = 'Name and email are required.'; }
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL))            { $errorMessage = 'Enter a valid email address.'; }
    else { logCustomerIn($name, $email, $phone, $city); header('Location: ' . $redirectTo); exit; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Login | DRAPE</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'DM Sans',sans-serif;min-height:100vh;display:grid;grid-template-columns:440px 1fr;background:#f0f2f8}
/* LEFT */
.lp{background:#fff;display:flex;flex-direction:column;justify-content:center;padding:52px 44px;box-shadow:4px 0 32px rgba(20,40,100,.08)}
.lp-logo{font-family:'Playfair Display',serif;font-size:1.8rem;letter-spacing:.28rem;color:#0d1526;margin-bottom:44px;text-decoration:none;display:block}
.lp h1{font-size:1.65rem;font-weight:700;color:#0d1526;margin-bottom:6px}
.lp>p{color:#6b7a99;font-size:.93rem;margin-bottom:28px;line-height:1.6}
.field{position:relative;margin-bottom:14px}
.fi{position:absolute;left:15px;top:50%;transform:translateY(-50%);font-size:.95rem;pointer-events:none}
.field input{width:100%;height:52px;border:1.5px solid #e2e6f0;border-radius:14px;padding:0 16px 0 44px;font-family:inherit;font-size:.95rem;color:#0d1526;background:#f8f9fd;outline:none;transition:.2s}
.field input:focus{border-color:#2d6be4;background:#fff;box-shadow:0 0 0 4px rgba(45,107,228,.1)}
.field input::placeholder{color:#9aa3b8}
.two{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.err{color:#e05050;font-size:.86rem;margin:8px 0;padding:10px 14px;background:rgba(224,80,80,.08);border-radius:10px}
.login-btn{width:100%;height:52px;margin-top:10px;border:none;border-radius:14px;background:linear-gradient(135deg,#2d0a1a,#5c1033);color:#fff;font-family:inherit;font-size:1rem;font-weight:700;cursor:pointer;letter-spacing:.04rem;transition:.2s}
.login-btn:hover{transform:translateY(-2px);box-shadow:0 8px 24px rgba(13,21,38,.28)}
.benefits{display:grid;gap:10px;margin-top:28px;padding-top:24px;border-top:1px solid #f0f2f8}
.bitem{display:flex;align-items:center;gap:12px;font-size:.85rem;color:#6b7a99}
.bicon{width:32px;height:32px;border-radius:10px;background:#f0f4ff;display:flex;align-items:center;justify-content:center;font-size:.85rem;flex-shrink:0}
/* RIGHT */
.rv{position:relative;overflow:hidden;background:linear-gradient(135deg,#1a2d5a 0%,#0d1526 40%,#2d1a0a 100%)}
.rv img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:.3;object-position:center top}
.rvc{position:relative;z-index:2;height:100%;display:flex;flex-direction:column;justify-content:flex-end;padding:56px}
.kicker{color:#c9a84c;text-transform:uppercase;letter-spacing:.2rem;font-size:.76rem;font-weight:700;margin-bottom:14px}
.rv h2{font-family:'Playfair Display',serif;font-size:clamp(2.4rem,4vw,3.8rem);color:#fff;line-height:1.08;margin-bottom:18px}
.rv h2 span{color:#c9a84c}
.rv p{color:rgba(255,255,255,.6);font-size:1rem;line-height:1.7;max-width:480px;margin-bottom:36px}
.stats{display:flex;gap:36px}
.sn{font-family:'Playfair Display',serif;font-size:2rem;color:#c9a84c;font-weight:700;line-height:1;display:block}
.sl{font-size:.76rem;color:rgba(255,255,255,.5);text-transform:uppercase;letter-spacing:.1rem;display:block;margin-top:4px}
@media(max-width:768px){body{grid-template-columns:1fr}.rv{display:none}.lp{padding:32px 22px}}
</style>
</head>
<body>
<div class="lp">
  <a href="index.php" class="lp-logo">DRAPE</a>
  <h1>Welcome Back 👋</h1>
  <p>Sign in to access wishlist, AI outfit studio &amp; faster checkout.</p>
  <form method="post">
    <input type="hidden" name="redirect_to" value="<?= htmlspecialchars($redirectTo) ?>">
    <div class="field"><span class="fi">👤</span><input type="text" name="name" placeholder="Full name" value="<?= htmlspecialchars((string)($_POST['name']??'')) ?>" required></div>
    <div class="field"><span class="fi">✉️</span><input type="email" name="email" placeholder="Email address" value="<?= htmlspecialchars((string)($_POST['email']??'')) ?>" required></div>
    <div class="two">
      <div class="field"><span class="fi">📱</span><input type="tel" name="phone" placeholder="Mobile (optional)" value="<?= htmlspecialchars((string)($_POST['phone']??'')) ?>"></div>
      <div class="field"><span class="fi">📍</span><input type="text" name="city" placeholder="City (optional)" value="<?= htmlspecialchars((string)($_POST['city']??'')) ?>"></div>
    </div>
    <?php if($errorMessage): ?><div class="err"><?= htmlspecialchars($errorMessage) ?></div><?php endif; ?>
    <button type="submit" class="login-btn">Continue Securely →</button>
  </form>
  <div class="benefits">
    <div class="bitem"><div class="bicon">🛍️</div>Wishlist &amp; saved styles</div>
    <div class="bitem"><div class="bicon">🤖</div>AI body scan &amp; outfit picks</div>
    <div class="bitem"><div class="bicon">⚡</div>Faster checkout</div>
    <div class="bitem"><div class="bicon">📦</div>Order history &amp; tracking</div>
  </div>
</div>
<div class="rv">
  <img src="https://images.unsplash.com/photo-1610030469983-98e550d6193c?auto=format&fit=crop&w=1200&q=85" alt="Saree fashion">
  <div class="rvc">
    <p class="kicker">DRAPE Fashion Store</p>
    <h2>Style that<br>fits <span>you</span></h2>
    <p>Sarees, western wear, ethnic fusion &amp; more — curated by AI that understands your style.</p>
    <div class="stats">
      <div><span class="sn">500+</span><span class="sl">Products</span></div>
      <div><span class="sn">20%</span><span class="sl">Sale On</span></div>
      <div><span class="sn">AI</span><span class="sl">Styling</span></div>
    </div>
  </div>
</div>
</body>
</html>
