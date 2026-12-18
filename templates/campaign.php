<?php
$events = db()->fetchAll(
    'SELECT event_type, position_seconds, duration_seconds, created_at
     FROM events WHERE campaign_id = :id ORDER BY created_at DESC',
    ['id' => $campaign['id']]
);
$eventCounts = [];
foreach ($events as $event) {
    $eventCounts[$event['event_type']] = ($eventCounts[$event['event_type']] ?? 0) + 1;
}
$visitors = db()->fetchAll(
    'SELECT COUNT(DISTINCT session_id) AS total FROM events WHERE campaign_id = :id',
    ['id' => $campaign['id']]
);
$visitorCount = (int) ($visitors[0]['total'] ?? 0);
$playCount = (int) ($eventCounts['play'] ?? 0);
$checkoutClickCount = (int) ($eventCounts['checkout_click'] ?? 0);
$completionCount = (int) ($eventCounts['complete'] ?? 0);
$quartileCounts = [
    'quarter' => (int) ($eventCounts['quarter'] ?? 0),
    'half' => (int) ($eventCounts['half'] ?? 0),
    'three_quarters' => (int) ($eventCounts['three_quarters'] ?? 0),
];
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= safe_html($campaign['name']) ?> — Analytics</title>
  <link rel="stylesheet" href="/assets/app.css">
</head>
<body>
  <?php require __DIR__ . '/partials/nav.php'; ?>
  <main class="shell">
    <section class="page-heading">
      <div>
        <a class="back-link" href="/">← Campanhas</a>
        <h1><?= safe_html($campaign['name']) ?></h1>
      </div>
      <div class="heading-actions">
        <button class="copy-button large" type="button" data-copy="<?= safe_html(base_url() . '/p/' . $campaign['slug']) ?>">Copiar player</button>
        <form method="post" action="/campaign/delete" onsubmit="return confirm('Excluir esta campanha e todos os eventos?')">
          <input type="hidden" name="csrf" value="<?= safe_html($_SESSION['csrf']) ?>">
          <input type="hidden" name="id" value="<?= (int) $campaign['id'] ?>">
          <button class="icon-button danger" type="submit" aria-label="Excluir campanha">×</button>
        </form>
      </div>
    </section>

    <section class="kpi-grid">
      <article><span>Visitantes únicos</span><strong><?= format_number($visitorCount) ?></strong></article>
      <article><span>Reproduções</span><strong><?= format_number($playCount) ?></strong></article>
      <article><span>Cliques no checkout</span><strong><?= format_number($checkoutClickCount) ?></strong></article>
      <article><span>Conclusões</span><strong><?= format_number($completionCount) ?></strong></article>
      <article><span>Taxa de conclusão</span><strong><?= $playCount ? round(($completionCount / $playCount) * 100) : 0 ?>%</strong></article>
    </section>

    <section class="analytics-grid">
      <article class="panel retention-panel">
        <div class="panel-heading"><div><p class="eyebrow">RETENÇÃO</p><h2>Progresso da audiência</h2></div></div>
        <div class="retention-bars">
          <?php
          $retentionStages = [
            ['Início', $playCount],
            ['25%', $quartileCounts['quarter']],
            ['50%', $quartileCounts['half']],
            ['75%', $quartileCounts['three_quarters']],
            ['100%', $completionCount],
          ];
          foreach ($retentionStages as $stage):
            $percent = $playCount ? min(100, round(($stage[1] / $playCount) * 100)) : 0;
          ?>
            <div class="retention-row">
              <span><?= $stage[0] ?></span>
              <div><i style="width: <?= $percent ?>%"></i></div>
              <strong><?= $percent ?>%</strong>
            </div>
          <?php endforeach; ?>
        </div>
      </article>
      <article class="panel">
        <div class="panel-heading"><div><p class="eyebrow">PLAYER</p><h2>Informações</h2></div></div>
        <dl class="info-list">
          <div><dt>Status</dt><dd><span class="status"><i></i> Ativa</span></dd></div>
          <div><dt>Player rastreado</dt><dd><code><?= safe_html(base_url() . '/p/' . $campaign['slug']) ?></code></dd></div>
          <div><dt>Arquivo MP4</dt><dd><code><?= safe_html(base_url() . $campaign['video_url']) ?></code></dd></div>
          <div><dt>Último evento</dt><dd><?= $events ? safe_html((string) $events[0]['created_at']) : 'Nenhum evento' ?></dd></div>
        </dl>
        <form class="checkout-form" method="post" action="/campaign/checkout">
          <input type="hidden" name="csrf" value="<?= safe_html($_SESSION['csrf']) ?>">
          <input type="hidden" name="id" value="<?= (int) $campaign['id'] ?>">
          <label>
            Checkout Cakto do botão da VSL
            <input name="checkout_url" type="url" value="<?= safe_html($campaign['checkout_url']) ?>" placeholder="https://pay.cakto.com.br/..." required>
          </label>
          <button class="button primary" type="submit">Salvar checkout</button>
        </form>
      </article>
    </section>

    <section class="panel">
      <div class="panel-heading"><div><p class="eyebrow">ATIVIDADE</p><h2>Eventos recentes</h2></div></div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Evento</th><th>Posição</th><th>Data</th></tr></thead>
          <tbody>
            <?php foreach (array_slice($events, 0, 20) as $event): ?>
              <tr>
                <td><span class="event-tag"><?= safe_html($event['event_type']) ?></span></td>
                <td><?= (int) $event['position_seconds'] ?>s</td>
                <td><?= safe_html((string) $event['created_at']) ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$events): ?>
              <tr><td colspan="3" class="empty-table">Nenhum evento registrado.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>
  <script src="/assets/app.js"></script>
</body>
</html>
