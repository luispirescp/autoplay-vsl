<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Entrar — AutoPlayer Analytics</title>
  <link rel="stylesheet" href="/assets/app.css">
</head>
<body class="login-page">
  <main class="login-card">
    <div class="brand-mark">A</div>
    <p class="eyebrow">AUTOPLAYER CONTROL</p>
    <h1>Acesse o painel</h1>
    <?php if (!empty($loginError)): ?>
      <div class="toast error"><?= safe_html($loginError) ?></div>
    <?php endif; ?>
    <form method="post" action="/login">
      <label>
        Senha
        <input name="password" type="password" placeholder="Digite sua senha" autocomplete="current-password" required autofocus>
      </label>
      <button class="button primary full" type="submit">Entrar</button>
    </form>
  </main>
</body>
</html>
