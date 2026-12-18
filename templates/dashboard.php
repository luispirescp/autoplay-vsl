<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AutoPlayer Analytics</title>
  <link rel="stylesheet" href="/assets/app.css">
</head>
<body>
  <?php require __DIR__ . '/partials/nav.php'; ?>
  <main class="shell">
    <?php if (!empty($_SESSION['flash'])): ?>
      <div class="toast <?= safe_html($_SESSION['flash']['type']) ?>"><?= safe_html($_SESSION['flash']['message']) ?></div>
      <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>

    <section class="page-heading">
      <div>
        <p class="eyebrow">VISÃO GERAL</p>
        <h1>Campanhas</h1>
      </div>
      <button class="button primary" type="button" onclick="document.getElementById('new-campaign').showModal()">
        <span>+</span> Nova campanha
      </button>
    </section>

    <?php if (!$campaigns): ?>
      <section class="empty-state">
        <div class="empty-icon">▶</div>
        <h2>Crie sua primeira VSL</h2>
        <p>O vídeo toca no AutoPlayer para registrar a audiência. O botão da VSL leva o visitante ao checkout Cakto.</p>
        <button class="button primary" type="button" onclick="document.getElementById('new-campaign').showModal()">Criar campanha</button>
      </section>
    <?php else: ?>
      <section class="campaign-grid">
        <?php foreach ($campaigns as $campaign): ?>
          <article class="campaign-card">
            <div class="card-top">
              <div>
                <span class="status"><i></i> Ativa</span>
                <h2><?= safe_html($campaign['name']) ?></h2>
              </div>
              <a class="icon-button" href="/campaign/<?= safe_html($campaign['slug']) ?>" aria-label="Abrir analytics">↗</a>
            </div>
            <div class="metrics-row">
              <div><strong><?= format_number((int) $campaign['visitor_count']) ?></strong><span>Visitantes</span></div>
              <div><strong><?= format_number((int) $campaign['play_count']) ?></strong><span>Play</span></div>
              <div><strong><?= format_number((int) $campaign['checkout_click_count']) ?></strong><span>Cliques no checkout</span></div>
            </div>
            <div class="card-footer">
              <div>
                <span>URL da VSL rastreada</span>
                <code><?= safe_html(base_url() . '/p/' . $campaign['slug']) ?></code>
              </div>
              <button class="copy-button" type="button" data-copy="<?= safe_html(base_url() . '/p/' . $campaign['slug']) ?>">Copiar</button>
            </div>
            <div class="card-footer">
              <div>
                <span>MP4 direto (sem tracking)</span>
                <code><?= safe_html(base_url() . $campaign['video_url']) ?></code>
              </div>
              <button class="copy-button" type="button" data-copy="<?= safe_html(base_url() . $campaign['video_url']) ?>">Copiar</button>
            </div>
          </article>
        <?php endforeach; ?>
      </section>
    <?php endif; ?>
  </main>

  <dialog id="new-campaign" class="modal">
    <form method="post" action="/campaigns/create" enctype="multipart/form-data">
      <input type="hidden" name="csrf" value="<?= safe_html($_SESSION['csrf']) ?>">
      <div class="modal-head">
        <div><p class="eyebrow">NOVA CAMPANHA</p><h2>Adicionar VSL</h2></div>
        <button class="close-button" type="button" onclick="document.getElementById('new-campaign').close()">×</button>
      </div>
      <label>
        Nome da campanha
        <input name="name" placeholder="Ex.: VSL Produto Principal" required>
      </label>
      <label>
        Link do checkout Cakto
        <input name="checkout_url" type="url" placeholder="https://pay.cakto.com.br/..." required>
      </label>
      <div class="upload-hint">
        A URL da VSL abre o player rastreado. O visitante usa o botão abaixo do vídeo para ir ao checkout.
      </div>
      <label class="upload-zone" id="upload-zone">
        <input id="video-input" name="video" type="file" accept="video/mp4,video/webm,video/quicktime" required>
        <div class="upload-icon">↑</div>
        <strong>Selecione o vídeo</strong>
        <span id="upload-name">MP4, WebM ou MOV • até 500 MB</span>
      </label>
      <button class="button primary full" type="submit">Criar campanha</button>
    </form>
  </dialog>
  <script src="/assets/app.js"></script>
</body>
</html>
