<?php
$events = db()->fetchAll(
    'SELECT session_id, event_type, position_seconds, duration_seconds, created_at
     FROM events WHERE campaign_id = :id ORDER BY created_at DESC',
    ['id' => $campaign['id']]
);
$eventCounts = [];
$visitorActivity = [];
foreach ($events as $event) {
    $eventCounts[$event['event_type']] = ($eventCounts[$event['event_type']] ?? 0) + 1;

    $sessionId = $event['session_id'] !== '' ? $event['session_id'] : 'unknown';
    if (!isset($visitorActivity[$sessionId])) {
        $visitorActivity[$sessionId] = [
            'last_activity' => $event['created_at'],
            'max_position' => 0,
            'duration_seconds' => 0,
            'started' => false,
            'completed' => false,
            'checkout_clicked' => false,
            'events' => [],
        ];
    }

    $visitorActivity[$sessionId]['max_position'] = max(
        $visitorActivity[$sessionId]['max_position'],
        (int) $event['position_seconds']
    );
    $visitorActivity[$sessionId]['duration_seconds'] = max(
        $visitorActivity[$sessionId]['duration_seconds'],
        (int) $event['duration_seconds']
    );
    $visitorActivity[$sessionId]['started'] = $visitorActivity[$sessionId]['started'] || $event['event_type'] === 'play';
    $visitorActivity[$sessionId]['completed'] = $visitorActivity[$sessionId]['completed'] || $event['event_type'] === 'complete';
    $visitorActivity[$sessionId]['checkout_clicked'] = $visitorActivity[$sessionId]['checkout_clicked'] || $event['event_type'] === 'checkout_click';
    $visitorActivity[$sessionId]['events'][] = $event;
}
$visitorActivity = array_slice(array_values($visitorActivity), 0, 20);
$eventLabels = [
    'play' => 'Iniciou o vídeo',
    'pause' => 'Pausou o vídeo',
    'progress' => 'Progresso do vídeo',
    'quarter' => 'Assistiu 25%',
    'half' => 'Assistiu 50%',
    'three_quarters' => 'Assistiu 75%',
    'complete' => 'Conclusão (98%)',
    'heartbeat' => 'Reprodução em andamento',
    'checkout_click' => 'Clicou no checkout',
];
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

    <?php if (!empty($_SESSION['flash'])): ?>
      <div class="toast <?= safe_html($_SESSION['flash']['type']) ?>"><?= safe_html($_SESSION['flash']['message']) ?></div>
      <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>

    <section class="kpi-grid">
      <article><span>Visitantes únicos</span><strong><?= format_number($visitorCount) ?></strong></article>
      <article><span>Reproduções</span><strong><?= format_number($playCount) ?></strong></article>
      <article><span>Cliques no checkout</span><strong><?= format_number($checkoutClickCount) ?></strong></article>
      <article><span>Conclusões</span><strong><?= format_number($completionCount) ?></strong></article>
      <article><span>Taxa de conclusão</span><strong><?= $playCount ? round(($completionCount / $playCount) * 100) : 0 ?>%</strong></article>
    </section>

    <section class="player-appearance-grid">
      <article class="panel">
        <div class="panel-heading">
          <div><p class="eyebrow">PERSONALIZAÇÃO</p><h2>Aparência do player</h2></div>
        </div>
        <form class="appearance-form" method="post" action="/campaign/player-settings">
          <input type="hidden" name="csrf" value="<?= safe_html($_SESSION['csrf']) ?>">
          <input type="hidden" name="id" value="<?= (int) $campaign['id'] ?>">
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
          <div
            class="video-frame<?= (int) $campaign['player_rounded'] ? ' rounded' : '' ?><?= (int) $campaign['player_shadow'] ? ' shadow' : '' ?>"
            style="--player-accent: <?= safe_html($campaign['player_color']) ?>;"
            data-player-preview
          >
            <video data-player-preview-video controls playsinline preload="metadata">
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
          </div>
        </div>
      </article>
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
      <div class="panel-heading">
        <div>
          <p class="eyebrow">AUDIÊNCIA</p>
          <h2>Atividade por visitante</h2>
          <p class="panel-description">Um resumo por navegador. O histórico técnico fica recolhido nos detalhes.</p>
        </div>
      </div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Visitante</th><th>Progresso</th><th>Checkout</th><th>Última atividade</th><th>Histórico</th></tr></thead>
          <tbody>
            <?php foreach ($visitorActivity as $index => $visitor): ?>
              <?php
                $progressPercent = $visitor['duration_seconds'] > 0
                    ? min(100, round(($visitor['max_position'] / $visitor['duration_seconds']) * 100))
                    : 0;
                $visitorEvents = array_slice($visitor['events'], 0, 12);
              ?>
              <tr>
                <td><strong class="visitor-name">Visitante <?= format_number($index + 1) ?></strong></td>
                <td>
                  <div class="visitor-progress">
                    <strong><?= $visitor['started'] ? $progressPercent . '%' : 'Não iniciou' ?></strong>
                    <?php if ($visitor['started']): ?>
                      <div class="progress-track"><i style="width: <?= $progressPercent ?>%"></i></div>
                      <?php if ($visitor['completed']): ?><span class="visitor-note">Conclusão registrada</span><?php endif; ?>
                    <?php endif; ?>
                  </div>
                </td>
                <td>
                  <span class="visitor-badge <?= $visitor['checkout_clicked'] ? 'yes' : 'no' ?>">
                    <?= $visitor['checkout_clicked'] ? 'Clicou' : 'Não clicou' ?>
                  </span>
                </td>
                <td><?= safe_html((string) $visitor['last_activity']) ?></td>
                <td>
                  <details class="visitor-details">
                    <summary>Ver <?= format_number(count($visitor['events'])) ?> eventos</summary>
                    <?php if (count($visitor['events']) > count($visitorEvents)): ?>
                      <p class="visitor-note">Exibindo os 12 mais recentes.</p>
                    <?php endif; ?>
                    <ol class="visitor-event-list">
                      <?php foreach ($visitorEvents as $visitorEvent): ?>
                        <li>
                          <span><?= safe_html($eventLabels[$visitorEvent['event_type']] ?? $visitorEvent['event_type']) ?></span>
                          <span><?= (int) $visitorEvent['position_seconds'] ?>s · <?= safe_html((string) $visitorEvent['created_at']) ?></span>
                        </li>
                      <?php endforeach; ?>
                    </ol>
                  </details>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$visitorActivity): ?>
              <tr><td colspan="5" class="empty-table">Nenhuma atividade registrada.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>
  <script src="/assets/app.js"></script>
</body>
</html>
