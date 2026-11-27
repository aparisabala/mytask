<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($PAGES[$page]) ?> · Steady Ground</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,700&family=Instrument+Sans:wght@400;500;600&family=JetBrains+Mono:wght@400;600&display=swap">
<link rel="stylesheet" href="assets/app.css">
</head>
<body>
<header class="top">
  <div class="wrap">
    <a class="brand" href="?">Steady Ground</a>
    <nav aria-label="Main">
      <?php foreach ($PAGES as $k => $label): ?>
        <a href="?p=<?= h($k) ?>"<?= $k === $page ? ' aria-current="page"' : '' ?>><?= h($label) ?></a>
      <?php endforeach; ?>
    </nav>
  </div>
</header>
<main class="wrap">
  <?php if ($f = flash()): ?><p class="flash <?= h($f[1]) ?>" role="status"><?= h($f[0]) ?></p><?php endif; ?>
  <?= $content ?>
</main>
<footer class="wrap">Projections are a model, not a promise. Your data stays on this computer in <span class="num">data/steady.sqlite</span>.</footer>
<script src="assets/app.js"></script>
</body>
</html>
