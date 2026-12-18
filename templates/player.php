<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= safe_html($campaign['name']) ?></title>
  <link rel="stylesheet" href="/assets/app.css">
</head>
<body class="player-page">
  <main class="player-shell" style="--player-accent: <?= safe_html($campaign['player_color']) ?>; --player-width: <?= (int) $campaign['player_width'] ?>%;">
    <?php if ($campaign['player_headline'] !== ''): ?>
      <h1 class="player-headline"><?= safe_html($campaign['player_headline']) ?></h1>
    <?php endif; ?>
    <div
      class="video-frame<?= (int) $campaign['player_rounded'] ? ' rounded' : '' ?><?= (int) $campaign['player_shadow'] ? ' shadow' : '' ?>"
    >
      <video id="vsl" controls playsinline preload="metadata" poster="" <?= (int) $campaign['player_autoplay_muted'] ? 'muted' : '' ?>>
        <source src="<?= safe_html($campaign['video_url']) ?>">
        Seu navegador não suporta vídeo HTML5.
      </video>
      <?php if ((int) $campaign['player_big_play']): ?>
        <button id="big-play-button" class="big-play-button" type="button" aria-label="Reproduzir vídeo">▶</button>
      <?php endif; ?>
      <?php if ((int) $campaign['player_autoplay_muted']): ?>
        <button id="unmute-overlay" class="unmute-overlay" type="button" aria-label="<?= safe_html($campaign['player_unmute_text']) ?>">
          <span class="unmute-card<?= $campaign['player_overlay_image'] !== '' ? ' has-image' : '' ?>">
            <?php if ($campaign['player_overlay_image'] !== ''): ?>
              <img src="<?= safe_html($campaign['player_overlay_image']) ?>" alt="">
            <?php else: ?>
              <span class="unmute-icon" aria-hidden="true">🔇</span>
            <?php endif; ?>
            <span class="unmute-message">
              <span data-unmute-title>Seu vídeo já começou</span>
              <strong><?= safe_html($campaign['player_unmute_text']) ?></strong>
            </span>
          </span>
        </button>
      <?php endif; ?>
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
      checkoutUrl: <?= json_encode($campaign['checkout_url'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
      autoplayMuted: <?= (int) $campaign['player_autoplay_muted'] ? 'true' : 'false' ?>
    };
  </script>
  <script src="/assets/player.js"></script>
</body>
</html>
