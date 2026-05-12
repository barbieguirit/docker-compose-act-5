<?php
$host = getenv('DB_HOST') ?: 'platform_docker-db';
$db   = getenv('DB_NAME') ?: 'productsdb';
$user = getenv('DB_USER') ?: 'appuser';
$pass = getenv('DB_PASS') ?: 'apppassword';

$pdo = null;
$error = null;

for ($i = 0; $i < 5; $i++) {
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        break;
    } catch (PDOException $e) {
        $error = $e->getMessage();
        sleep(2);
    }
}

if ($pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        description TEXT,
        price DECIMAL(10,2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
}

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add' && $pdo) {
            $stmt = $pdo->prepare("INSERT INTO products (name, description, price) VALUES (?, ?, ?)");
            $stmt->execute([
                htmlspecialchars(trim($_POST['name'])),
                htmlspecialchars(trim($_POST['description'])),
                floatval($_POST['price'])
            ]);
            $msg = 'success:Product added successfully!';
        } elseif ($_POST['action'] === 'delete' && $pdo) {
            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([intval($_POST['id'])]);
            $msg = 'info:Product deleted.';
        }
    }
}

$products = [];
if ($pdo) {
    $products = $pdo->query("SELECT * FROM products ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
}

[$msgType, $msgText] = $msg ? explode(':', $msg, 2) : ['', ''];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Product Catalog</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;700;800&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
  :root {
    --bg: #0a0a0f; --surface: #12121a; --border: #1e1e2e;
    --accent: #7c3aed; --accent2: #a78bfa; --danger: #ef4444;
    --success: #22c55e; --info: #38bdf8; --text: #e2e8f0;
    --muted: #64748b; --card: #0f0f1a;
  }
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  body { background: var(--bg); color: var(--text); font-family: 'DM Mono', monospace; min-height: 100vh; padding: 2rem 1rem; }
  body::before { content: ''; position: fixed; inset: 0; background: radial-gradient(ellipse 80% 60% at 50% -10%, rgba(124,58,237,0.15), transparent); pointer-events: none; z-index: 0; }
  .container { max-width: 900px; margin: 0 auto; position: relative; z-index: 1; }
  header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 3rem; padding-bottom: 1.5rem; border-bottom: 1px solid var(--border); flex-wrap: wrap; gap: 1rem; }
  .logo { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 1.8rem; background: linear-gradient(135deg, #a78bfa, #7c3aed); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
  .logo span { font-weight: 400; color: var(--muted); -webkit-text-fill-color: var(--muted); font-size: 0.9rem; display: block; font-family: 'DM Mono', monospace; }
  .badge { background: rgba(124,58,237,0.15); border: 1px solid rgba(124,58,237,0.3); color: var(--accent2); padding: 0.3rem 0.8rem; border-radius: 999px; font-size: 0.75rem; }
  .alert { padding: 0.9rem 1.2rem; border-radius: 8px; margin-bottom: 1.5rem; font-size: 0.875rem; border-left: 3px solid; }
  .alert-success { background: rgba(34,197,94,0.1); border-color: var(--success); color: #86efac; }
  .alert-info { background: rgba(56,189,248,0.1); border-color: var(--info); color: #7dd3fc; }
  .grid { display: grid; grid-template-columns: 1fr 1.6fr; gap: 1.5rem; margin-bottom: 2.5rem; }
  @media (max-width: 640px) { .grid { grid-template-columns: 1fr; } }
  .card { background: var(--card); border: 1px solid var(--border); border-radius: 12px; padding: 1.5rem; }
  .card-title { font-family: 'Syne', sans-serif; font-weight: 700; margin-bottom: 1.2rem; color: var(--accent2); text-transform: uppercase; font-size: 0.8rem; letter-spacing: 0.04em; }
  label { display: block; font-size: 0.75rem; color: var(--muted); margin-bottom: 0.4rem; letter-spacing: 0.05em; }
  input, textarea { width: 100%; background: var(--surface); border: 1px solid var(--border); color: var(--text); padding: 0.65rem 0.9rem; border-radius: 7px; font-family: 'DM Mono', monospace; font-size: 0.85rem; margin-bottom: 1rem; outline: none; transition: border-color 0.2s; }
  input:focus, textarea:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(124,58,237,0.15); }
  textarea { resize: vertical; min-height: 80px; }
  .btn { display: inline-flex; align-items: center; justify-content: center; padding: 0.65rem 1.3rem; border-radius: 7px; font-family: 'Syne', sans-serif; font-weight: 700; font-size: 0.85rem; cursor: pointer; border: none; transition: all 0.2s; }
  .btn-primary { background: var(--accent); color: #fff; width: 100%; }
  .btn-primary:hover { background: #6d28d9; transform: translateY(-1px); }
  .btn-danger { background: transparent; border: 1px solid rgba(239,68,68,0.3); color: var(--danger); padding: 0.35rem 0.8rem; font-size: 0.75rem; }
  .btn-danger:hover { background: rgba(239,68,68,0.1); }
  .stat-box { display: flex; flex-direction: column; justify-content: center; padding: 1.5rem; }
  .stat-num { font-family: 'Syne', sans-serif; font-size: 3.5rem; font-weight: 800; background: linear-gradient(135deg, #a78bfa, #7c3aed); -webkit-background-clip: text; -webkit-text-fill-color: transparent; line-height: 1; }
  .stat-label { color: var(--muted); font-size: 0.8rem; margin-top: 0.5rem; }
  .db-status { display: flex; align-items: center; gap: 0.5rem; font-size: 0.75rem; margin-top: 1rem; }
  .dot { width: 8px; height: 8px; border-radius: 50%; }
  .dot-green { background: var(--success); box-shadow: 0 0 6px var(--success); animation: pulse 2s infinite; }
  .dot-red { background: var(--danger); }
  @keyframes pulse { 0%,100% { opacity: 1; } 50% { opacity: 0.4; } }
  .products-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem; }
  .products-title { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 1.1rem; }
  .count-badge { background: rgba(124,58,237,0.2); color: var(--accent2); padding: 0.2rem 0.6rem; border-radius: 999px; font-size: 0.75rem; }
  .product-item { background: var(--card); border: 1px solid var(--border); border-radius: 10px; padding: 1.1rem 1.3rem; display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; margin-bottom: 0.75rem; transition: border-color 0.2s; }
  .product-item:hover { border-color: rgba(124,58,237,0.25); }
  .product-name { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 0.95rem; margin-bottom: 0.25rem; }
  .product-desc { color: var(--muted); font-size: 0.78rem; margin-bottom: 0.4rem; }
  .product-price { font-size: 1.1rem; color: var(--accent2); }
  .product-meta { color: var(--muted); font-size: 0.7rem; }
  .empty { text-align: center; padding: 3rem 1rem; color: var(--muted); border: 1px dashed var(--border); border-radius: 12px; }
</style>
</head>
<body>
<div class="container">
  <header>
    <div class="logo">PRODCAT<span>// docker compose activity</span></div>
    <span class="badge">BarbieGuirit</span>
  </header>

  <?php if ($msgText): ?>
  <div class="alert alert-<?= $msgType ?>"><?= htmlspecialchars($msgText) ?></div>
  <?php endif; ?>

  <div class="grid">
    <div class="card">
      <div class="card-title">+ New Product</div>
      <form method="POST">
        <input type="hidden" name="action" value="add">
        <label>PRODUCT NAME</label>
        <input type="text" name="name" required placeholder="e.g. Wireless Keyboard">
        <label>DESCRIPTION</label>
        <textarea name="description" placeholder="Short description..."></textarea>
        <label>PRICE (PHP)</label>
        <input type="number" name="price" step="0.01" min="0" required placeholder="0.00">
        <button class="btn btn-primary" type="submit">ADD PRODUCT</button>
      </form>
    </div>
    <div class="card stat-box">
      <div class="stat-num"><?= count($products) ?></div>
      <div class="stat-label">total products in catalog</div>
      <div class="db-status">
        <div class="dot <?= $pdo ? 'dot-green' : 'dot-red' ?>"></div>
        <span><?= $pdo ? 'MySQL connected · productsdb' : 'Database offline' ?></span>
      </div>
      <div class="db-status" style="margin-top:0.5rem;">
        <div class="dot" style="background:#38bdf8;box-shadow:0 0 6px #38bdf8;"></div>
        <span>phpMyAdmin → <code>:8080</code></span>
      </div>
      <div class="db-status" style="margin-top:0.5rem;">
        <div class="dot" style="background:#a78bfa;box-shadow:0 0 6px #a78bfa;"></div>
        <span>Web app → <code>:9090</code></span>
      </div>
    </div>
  </div>

  <div class="products-header">
    <div class="products-title">Product Catalog</div>
    <span class="count-badge"><?= count($products) ?> items</span>
  </div>

  <?php if (empty($products)): ?>
  <div class="empty"><div style="font-size:2.5rem;margin-bottom:0.75rem;">📦</div>No products yet. Add your first one above.</div>
  <?php else: ?>
    <?php foreach ($products as $p): ?>
    <div class="product-item">
      <div>
        <div class="product-name"><?= htmlspecialchars($p['name']) ?></div>
        <div class="product-desc"><?= htmlspecialchars($p['description'] ?: '—') ?></div>
        <div class="product-price">₱<?= number_format($p['price'], 2) ?></div>
        <div class="product-meta">#<?= $p['id'] ?> · <?= $p['created_at'] ?></div>
      </div>
      <div>
        <form method="POST">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= $p['id'] ?>">
          <button class="btn btn-danger" type="submit" onclick="return confirm('Delete?')">DEL</button>
        </form>
      </div>
    </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
</body>
</html>