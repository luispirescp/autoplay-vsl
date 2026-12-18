<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= safe_html($campaign['name']) ?></title>
  <link rel="stylesheet" href="/assets/app.css">
</head>
<body class="player-page">
  <main class="player-shell">
    <div class="video-frame">
      <video id="vsl" controls playsinline preload="metadata" poster="">
        <source src="<?= safe_html($campaign['video_url']) ?>">
        Seu navegador não suporta vídeo HTML5.
      </video>
    </div>
    <?php if (!empty($campaign['checkout_url'])): ?>
      <a id="checkout-cta" class="player-cta" href="<?= safe_html($campaign['checkout_url']) ?>" rel="noopener">
        Continuar para o checkout
      </a>
    <?php endif; ?>
  </main>
  <script>
    window.AUTOPLAYER = {
      campaignId: <?= (int) $campaign['id'] ?>,
      checkoutUrl: <?= json_encode($campaign['checkout_url'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
    };
  </script>
  <script src="/assets/player.js"></script>
</body>
</html>
