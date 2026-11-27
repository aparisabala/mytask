<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= h($PAGES[$page]) ?> · Steady Ground</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,700&family=Instrument+Sans:wght@400;500;600&family=JetBrains+Mono:wght@400;600&display=swap">
<link rel="stylesheet" href="assets/app.css">
</head>
<body>
<header class="top">
  <div class="wrap">
    <a class="brand" href="?">Steady Ground</a>
    <nav class="main" aria-label="Main">
      <?php foreach (['home', 'money', 'debts', 'goals'] as $k): ?>
        <a href="?p=<?= $k ?>"<?= $k === $page ? ' aria-current="page"' : '' ?>><?= h($PAGES[$k]) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="account">
      <a href="?p=settings" class="settings-link"<?= $page === 'settings' ? ' aria-current="page"' : '' ?> title="Settings, email reminders, backup">Settings</a>
      <form method="post" class="signout"><?= csrf_field() ?><input type="hidden" name="action" value="logout"><button class="btn small" title="Signed in as <?= h($USER['email']) ?>">Sign out<span class="sr-only"> <?= h($USER['name']) ?></span></button></form>
    </div>
  </div>
</header>
<?php if ($f = flash()): ?>
  <div class="toast <?= h($f[1]) ?>" role="<?= $f[1] === 'err' ? 'alert' : 'status' ?>"><span><?= h($f[0]) ?></span><button type="button" class="x" data-dismiss aria-label="Dismiss">×</button></div>
<?php endif; ?>
<main class="wrap">
  <?= $content ?>
</main>
<footer class="wrap">Projections are a model, not a promise. Your data stays in the MySQL database <span class="num"><?= h(db_config()['name']) ?></span>.</footer>
<script src="assets/app.js"></script>
</body>
</html>
