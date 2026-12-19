<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= safe_html($campaign['name']) ?></title>
  <link rel="stylesheet" href="/assets/app.css">
</head>
<body class="player-page">
  <?php
  $priceCents = (int) ($campaign['price_cents'] ?? 0);
  $referencePriceCents = intdiv($priceCents * 140 + 50, 100);
  ?>
  <main class="player-shell" style="--player-accent: <?= safe_html($campaign['player_color']) ?>; --player-width: <?= (int) $campaign['player_width'] ?>%;">
    <?php if ($campaign['player_headline'] !== ''): ?>
      <h1 class="player-headline"><?= safe_html($campaign['player_headline']) ?></h1>
    <?php endif; ?>
    <div
      class="video-frame<?= (int) $campaign['player_rounded'] ? ' rounded' : '' ?><?= (int) $campaign['player_shadow'] ? ' shadow' : '' ?>"
    >
      <video id="vsl" controls controlslist="nodownload" playsinline preload="metadata" poster="" tabindex="0" aria-label="Vídeo da VSL" <?= (int) $campaign['player_autoplay_muted'] ? 'muted' : '' ?>>
        <source src="<?= safe_html($campaign['video_url']) ?>">
        <?php if (!empty($campaign['player_captions_url'])): ?>
          <track kind="captions" src="<?= safe_html($campaign['player_captions_url']) ?>" srclang="pt-BR" label="Português" default>
        <?php endif; ?>
        Seu navegador não suporta vídeo HTML5.
      </video>
      <?php if ((int) $campaign['player_big_play']): ?>
        <button id="big-play-button" class="big-play-button" type="button" aria-label="Reproduzir vídeo">▶</button>
      <?php endif; ?>
      <div class="player-controls" data-player-controls hidden>
        <div class="player-seek">
          <input data-player-seek type="range" min="0" max="1000" step="1" value="0" aria-label="Progresso do vídeo" aria-valuetext="00:00 / 00:00">
        </div>
        <div class="player-control-row">
          <button data-player-play type="button" aria-label="Reproduzir">▶</button>
          <button data-player-back type="button" aria-label="Voltar 10 segundos">−10s</button>
          <button data-player-forward type="button" aria-label="Avançar 10 segundos">+10s</button>
          <span data-player-current-time>00:00</span>
          <span aria-hidden="true">/</span>
          <span data-player-duration>--:--</span>
          <span class="player-control-spacer"></span>
          <select data-player-speed aria-label="Velocidade de reprodução">
            <option value="1">1×</option>
            <option value="1.25">1,25×</option>
            <option value="1.5">1,5×</option>
            <option value="2">2×</option>
          </select>
          <button data-player-captions type="button" aria-label="Desativar legendas" title="Legendas">CC</button>
          <button data-player-pip type="button" aria-label="Picture-in-Picture" title="Picture-in-Picture">▣</button>
          <button data-player-mute type="button" aria-label="Silenciar">🔊</button>
          <input data-player-volume type="range" min="0" max="1" step="0.05" value="1" aria-label="Volume">
          <button data-player-fullscreen type="button" aria-label="Tela cheia">⛶</button>
        </div>
      </div>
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
      <button id="resume-overlay" class="resume-overlay" type="button" hidden>Continuar assistindo</button>
    </div>
    <?php if (!empty($campaign['checkout_url'])): ?>
      <div id="checkout-offer" class="player-offer" <?= (int) $campaign['cta_delay_seconds'] > 0 ? 'hidden' : '' ?>>
        <a id="checkout-cta" class="player-cta" href="<?= safe_html($campaign['checkout_url']) ?>" target="_top" rel="noopener">
          Continuar para o checkout
        </a>
        <?php if ($priceCents > 0): ?>
          <div class="player-price" aria-label="Preço atual">
            <span class="player-price-old">De R$ <?= number_format(intdiv($referencePriceCents, 100), 0, ',', '.') ?>,<?= sprintf('%02d', $referencePriceCents % 100) ?></span>
            <strong class="player-price-current">Por R$ <?= number_format(intdiv($priceCents, 100), 0, ',', '.') ?>,<?= sprintf('%02d', $priceCents % 100) ?></strong>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </main>
  <script>
    window.AUTOPLAYER = {
      campaignId: <?= (int) $campaign['id'] ?>,
      checkoutUrl: <?= json_encode($campaign['checkout_url'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
      autoplayMuted: <?= (int) $campaign['player_autoplay_muted'] ? 'true' : 'false' ?>,
      ctaDelaySeconds: <?= (int) $campaign['cta_delay_seconds'] ?>
    };
  </script>
  <script src="/assets/player.js"></script>
</body>
</html>
