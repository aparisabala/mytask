<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= $setup ? 'Create your account' : 'Sign in' ?> · Steady Ground</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,700&family=Instrument+Sans:wght@400;500;600&family=JetBrains+Mono:wght@400;600&display=swap">
<link rel="stylesheet" href="assets/app.css">
</head>
<body class="auth">
<main>
  <section class="card auth-card">
    <p class="brand">Steady Ground</p>
    <h1><?= $setup ? 'Create your account' : 'Sign in' ?></h1>
    <?php if ($setup): ?><p class="muted small">No account exists yet. The first account is yours; you can add other people later in Settings.</p><?php endif; ?>
    <?php if ($error): ?><p class="flash err" role="alert"><?= h($error) ?></p><?php endif; ?>
    <form method="post" class="stack">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <?php if ($setup): ?>
        <div class="field"><label for="an">Name</label><input id="an" name="name" required maxlength="80" autocomplete="name" value="<?= h($name) ?>" autofocus></div>
      <?php endif; ?>
      <div class="field"><label for="ae">Email</label><input type="email" id="ae" name="email" required maxlength="190" autocomplete="<?= $setup ? 'email' : 'username' ?>" value="<?= h($email) ?>"<?= $setup ? '' : ' autofocus' ?>></div>
      <div class="field"><label for="ap">Password</label><input type="password" id="ap" name="password" required minlength="<?= $setup ? PASSWORD_MIN : 1 ?>" autocomplete="<?= $setup ? 'new-password' : 'current-password' ?>"></div>
      <?php if ($setup): ?>
        <div class="field"><label for="ap2">Password again</label><input type="password" id="ap2" name="password2" required minlength="<?= PASSWORD_MIN ?>" autocomplete="new-password"></div>
        <p class="muted small">At least <?= PASSWORD_MIN ?> characters.</p>
      <?php endif; ?>
      <button class="btn primary"><?= $setup ? 'Create account' : 'Sign in' ?></button>
    </form>
  </section>
</main>
</body>
</html>
