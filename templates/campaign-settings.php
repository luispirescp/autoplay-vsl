<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= safe_html($campaign['name']) ?> — Configurações do vídeo</title>
  <link rel="stylesheet" href="/assets/app.css">
</head>
<body>
  <?php require __DIR__ . '/partials/nav.php'; ?>
  <main class="shell">
    <section class="page-heading">
      <div>
        <a class="back-link" href="/campaign/<?= safe_html($campaign['slug']) ?>">← Analytics</a>
        <h1><?= safe_html($campaign['name']) ?></h1>
      </div>
      <button class="copy-button large" type="button" data-copy="<?= safe_html(base_url() . '/p/' . $campaign['slug']) ?>">Copiar player</button>
    </section>

    <nav class="campaign-tabs" aria-label="Navegação da campanha">
      <a href="/campaign/<?= safe_html($campaign['slug']) ?>">Analytics</a>
      <a class="active" href="/campaign/<?= safe_html($campaign['slug']) ?>/settings" aria-current="page">Configurações do vídeo</a>
    </nav>

    <?php if (!empty($_SESSION['flash'])): ?>
      <div class="toast <?= safe_html($_SESSION['flash']['type']) ?>"><?= safe_html($_SESSION['flash']['message']) ?></div>
      <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>

    <section class="panel settings-checkout">
      <div class="panel-heading">
        <div><p class="eyebrow">DESTINO DO BOTÃO</p><h2>Checkout Cakto</h2></div>
      </div>
      <form class="checkout-form" method="post" action="/campaign/checkout">
        <input type="hidden" name="csrf" value="<?= safe_html($_SESSION['csrf']) ?>">
        <input type="hidden" name="id" value="<?= (int) $campaign['id'] ?>">
        <?php $priceCents = (int) ($campaign['price_cents'] ?? 0); ?>
        <label>
          Link de pagamento
          <input name="checkout_url" type="url" value="<?= safe_html($campaign['checkout_url']) ?>" placeholder="https://pay.cakto.com.br/..." required>
        </label>
        <label>
          Preço atual (R$)
          <input name="price" type="text" inputmode="decimal" value="<?= $priceCents > 0 ? intdiv($priceCents, 100) . ',' . sprintf('%02d', $priceCents % 100) : '' ?>" placeholder="57,00" autocomplete="off">
          <small data-price-preview>O preço riscado será calculado automaticamente como 40% acima do preço atual.</small>
        </label>
        <label>
          Exibir botão após (MM:SS)
          <input
            name="cta_time"
            type="text"
            inputmode="numeric"
            maxlength="7"
            pattern="[0-9]{1,4}:[0-5][0-9]"
            value="<?= sprintf('%02d:%02d', intdiv((int) $campaign['cta_delay_seconds'], 60), (int) $campaign['cta_delay_seconds'] % 60) ?>"
            placeholder="00:00"
            required
          >
          <small>Ex.: 07:00 ou 08:12. Use 00:00 para deixar o botão visível desde o início.</small>
        </label>
        <button class="button primary" type="submit">Salvar checkout e CTA</button>
      </form>
    </section>

    <section class="player-appearance-grid">
      <article class="panel">
        <div class="panel-heading">
          <div><p class="eyebrow">PERSONALIZAÇÃO</p><h2>Aparência do player</h2></div>
        </div>
        <form class="appearance-form" method="post" action="/campaign/player-settings" enctype="multipart/form-data">
          <input type="hidden" name="csrf" value="<?= safe_html($_SESSION['csrf']) ?>">
          <input type="hidden" name="id" value="<?= (int) $campaign['id'] ?>">
          <label class="appearance-headline">
            <span>Headline (opcional)</span>
            <input id="player-headline" name="player_headline" type="text" maxlength="180" value="<?= safe_html($campaign['player_headline']) ?>" placeholder="Uma frase para apresentar seu vídeo">
            <small>Será exibida acima do vídeo.</small>
          </label>
          <label class="appearance-headline">
            <span>Legenda WebVTT (opcional)</span>
            <input name="player_captions_url" type="url" maxlength="1000" value="<?= safe_html($campaign['player_captions_url'] ?? '') ?>" placeholder="https://exemplo.com/legenda.vtt">
            <small>Informe um link HTTPS público para um arquivo .vtt em português. O servidor da legenda precisa permitir acesso pelo seu site (CORS).</small>
          </label>
          <label class="appearance-toggle">
            <span><strong>Iniciar vídeo sem som</strong><small>O vídeo fica mudo em loop atrás do aviso. Ao clicar, ativa o som. O progresso só conta depois do clique.</small></span>
            <input id="player-autoplay-muted" name="player_autoplay_muted" type="checkbox" value="1" <?= (int) $campaign['player_autoplay_muted'] ? 'checked' : '' ?>>
          </label>
          <label class="appearance-headline">
            <span>Texto do aviso</span>
            <input id="player-unmute-text" name="player_unmute_text" type="text" maxlength="100" value="<?= safe_html($campaign['player_unmute_text']) ?>" placeholder="Clique para ouvir" required>
            <small>A mensagem aparece sobre o vídeo até a pessoa ativar o som.</small>
          </label>
          <label class="appearance-headline">
            <span>Imagem do aviso (opcional)</span>
            <input id="player-overlay-image" name="player_overlay_image" type="file" accept="image/png,image/jpeg,image/webp">
            <small>JPG, PNG ou WebP, até 5 MB. Recomendamos imagem horizontal; o texto é sobreposto separadamente.</small>
            <div class="overlay-image-status" data-overlay-image-status>
              <img
                <?php if ($campaign['player_overlay_image'] !== ''): ?>src="<?= safe_html($campaign['player_overlay_image']) ?>"<?php endif; ?>
                alt="Prévia da imagem do aviso"
                data-overlay-image-status-image
                <?= $campaign['player_overlay_image'] === '' ? 'hidden' : '' ?>
              >
              <span data-overlay-image-status-text><?= $campaign['player_overlay_image'] !== '' ? 'Imagem salva.' : 'Nenhuma imagem salva.' ?></span>
            </div>
            <small>Para aparecer sobre o vídeo, ative “Iniciar vídeo sem som”.</small>
          </label>
          <?php if ($campaign['player_overlay_image'] !== ''): ?>
            <label class="appearance-toggle">
              <span><strong>Remover imagem atual</strong><small>Volta para o cartão padrão.</small></span>
              <input id="remove-overlay-image" name="remove_overlay_image" type="checkbox" value="1">
            </label>
          <?php endif; ?>
          <label class="appearance-select">
            <span>Largura do player</span>
            <select id="player-width" name="player_width">
              <option value="70" <?= (int) $campaign['player_width'] === 70 ? 'selected' : '' ?>>Compacto (70%)</option>
              <option value="85" <?= (int) $campaign['player_width'] === 85 ? 'selected' : '' ?>>Médio (85%)</option>
              <option value="100" <?= (int) $campaign['player_width'] === 100 ? 'selected' : '' ?>>Amplo (100%)</option>
            </select>
            <small>A largura se adapta à tela do visitante.</small>
          </label>
          <label class="appearance-color">
            <span>Cor de destaque</span>
            <input id="player-color" name="player_color" type="color" value="<?= safe_html($campaign['player_color']) ?>">
          </label>
          <label class="appearance-toggle">
            <span><strong>Bordas arredondadas</strong><small>Suaviza os cantos do vídeo.</small></span>
            <input id="player-rounded" name="player_rounded" type="checkbox" value="1" <?= (int) $campaign['player_rounded'] ? 'checked' : '' ?>>
          </label>
          <label class="appearance-toggle">
            <span><strong>Efeito de sombra</strong><small>Destaca o player na página.</small></span>
            <input id="player-shadow" name="player_shadow" type="checkbox" value="1" <?= (int) $campaign['player_shadow'] ? 'checked' : '' ?>>
          </label>
          <label class="appearance-toggle">
            <span><strong>Botão play central</strong><small>Exibe um botão grande sobre o vídeo pausado.</small></span>
            <input id="player-big-play" name="player_big_play" type="checkbox" value="1" <?= (int) $campaign['player_big_play'] ? 'checked' : '' ?>>
          </label>
          <button class="button primary full" type="submit">Salvar aparência</button>
        </form>
      </article>
      <article class="panel">
        <div class="panel-heading">
          <div><p class="eyebrow">PRÉVIA</p><h2>Veja como ficará</h2></div>
        </div>
        <div class="player-preview-stage">
          <div class="player-preview-content" style="--player-width: <?= (int) $campaign['player_width'] ?>%;">
            <h3 class="player-preview-headline" data-player-preview-headline <?= $campaign['player_headline'] === '' ? 'hidden' : '' ?>><?= safe_html($campaign['player_headline']) ?></h3>
            <div
              class="video-frame<?= (int) $campaign['player_rounded'] ? ' rounded' : '' ?><?= (int) $campaign['player_shadow'] ? ' shadow' : '' ?>"
              style="--player-accent: <?= safe_html($campaign['player_color']) ?>;"
              data-player-preview
            >
              <video data-player-preview-video controls playsinline preload="metadata" <?= (int) $campaign['player_autoplay_muted'] ? 'muted' : '' ?>>
                <source src="<?= safe_html($campaign['video_url']) ?>">
                Seu navegador não suporta vídeo HTML5.
              </video>
              <button
                class="big-play-button"
                type="button"
                aria-label="Reproduzir prévia"
                data-player-preview-play
                <?= (int) $campaign['player_big_play'] ? '' : 'hidden' ?>
              >▶</button>
              <button
                class="unmute-overlay"
                type="button"
                aria-label="<?= safe_html($campaign['player_unmute_text']) ?>"
                data-preview-unmute
                <?= (int) $campaign['player_autoplay_muted'] ? '' : 'hidden' ?>
              >
                <span class="unmute-card<?= $campaign['player_overlay_image'] !== '' ? ' has-image' : '' ?>" data-preview-unmute-card>
                  <img
                    <?php if ($campaign['player_overlay_image'] !== ''): ?>src="<?= safe_html($campaign['player_overlay_image']) ?>"<?php endif; ?>
                    alt=""
                    data-preview-unmute-image
                    <?= $campaign['player_overlay_image'] === '' ? 'hidden' : '' ?>
                  >
                  <span class="unmute-icon" aria-hidden="true" data-preview-unmute-icon <?= $campaign['player_overlay_image'] !== '' ? 'hidden' : '' ?>>🔇</span>
                  <span class="unmute-message">
                    <span data-preview-unmute-title>Seu vídeo já começou</span>
                    <strong data-preview-unmute-text><?= safe_html($campaign['player_unmute_text']) ?></strong>
                  </span>
                </span>
              </button>
            </div>
          </div>
        </div>
      </article>
    </section>
  </main>
  <script src="/assets/app.js"></script>
</body>
</html>
