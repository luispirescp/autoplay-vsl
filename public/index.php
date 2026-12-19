<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = '/' . trim($path, '/');

if (preg_match('#^/(?:assets|media|uploads)/#', $path) || $path === '/favicon.svg') {
    $file = __DIR__ . $path;
    if (is_file($file)) {
        return false;
    }
}

if ($path === '/' || $path === '') {
    $path = '/';
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$appPassword = getenv('APP_PASSWORD') ?: 'admin';
if (is_mysql_database() && (!getenv('APP_PASSWORD') || !getenv('APP_KEY'))) {
    throw new RuntimeException('Configure APP_PASSWORD e APP_KEY no ambiente da hospedagem antes de usar MySQL.');
}

if ($path === '/login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = (string) ($_POST['password'] ?? '');
    if (hash_equals($appPassword, $password)) {
        $_SESSION['authenticated'] = true;
        header('Location: /');
        exit;
    }
    $loginError = 'Senha incorreta.';
}

if ($path === '/logout') {
    $_SESSION = [];
    session_destroy();
    header('Location: /login');
    exit;
}

if (($path === '/login' || $path === '/login/') && empty($_SESSION['authenticated'])) {
    require __DIR__ . '/../templates/login.php';
    exit;
}

if ($path === '/api/event' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($body)) {
        http_response_code(400);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Invalid payload']);
        exit;
    }

    $campaignId = (int) ($body['campaign_id'] ?? 0);
    $eventType = trim((string) ($body['event_type'] ?? ''));
    $allowedEvents = ['play', 'pause', 'resume', 'seeked', 'progress', 'quarter', 'half', 'three_quarters', 'complete', 'heartbeat', 'cta_view', 'checkout_click', 'unmute_click'];
    if (!$campaignId || !in_array($eventType, $allowedEvents, true)) {
        http_response_code(400);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Invalid event']);
        exit;
    }

    $sessionId = substr(preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($body['session_id'] ?? '')), 0, 80);
    $position = max(0, (int) ($body['position_seconds'] ?? 0));
    $duration = max(0, (int) ($body['duration_seconds'] ?? 0));
    $ipHash = hash('sha256', ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown') . app_key());
    $userAgent = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500);

    $campaign = db()->fetch('SELECT id FROM campaigns WHERE id = :id', ['id' => $campaignId]);
    if (!$campaign) {
        http_response_code(404);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Campaign not found']);
        exit;
    }

    db()->execute(
        'INSERT INTO events (campaign_id, session_id, event_type, position_seconds, duration_seconds, ip_hash, user_agent, referrer)
         VALUES (:campaign_id, :session_id, :event_type, :position_seconds, :duration_seconds, :ip_hash, :user_agent, :referrer)',
        [
            'campaign_id' => $campaignId,
            'session_id' => $sessionId,
            'event_type' => $eventType,
            'position_seconds' => $position,
            'duration_seconds' => $duration,
            'ip_hash' => $ipHash,
            'user_agent' => $userAgent,
            'referrer' => substr((string) ($_SERVER['HTTP_REFERER'] ?? ''), 0, 1000),
        ]
    );

    header('Content-Type: application/json');
    echo json_encode(['ok' => true]);
    exit;
}

if (str_starts_with($path, '/p/')) {
    $slug = substr(rawurldecode(substr($path, 3)), 0, 120);
    $campaign = db()->fetch(
        'SELECT * FROM campaigns WHERE slug = :slug AND status = :status',
        ['slug' => $slug, 'status' => 'active']
    );
    if (!$campaign) {
        http_response_code(404);
        require __DIR__ . '/../templates/404.php';
        exit;
    }
    require __DIR__ . '/../templates/player.php';
    exit;
}

if (empty($_SESSION['authenticated'])) {
    header('Location: /login');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'] ?? '', (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        exit('Sessão inválida. Recarregue a página.');
    }
}

if ($path === '/campaign/checkout' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $checkoutUrl = trim((string) ($_POST['checkout_url'] ?? ''));
    $ctaTime = trim((string) ($_POST['cta_time'] ?? '00:00'));
    $priceInput = trim((string) ($_POST['price'] ?? ''));
    $scheme = strtolower((string) parse_url($checkoutUrl, PHP_URL_SCHEME));
    $campaign = db()->fetch('SELECT id, slug FROM campaigns WHERE id = :id', ['id' => $id]);

    if (!$campaign) {
        http_response_code(404);
        require __DIR__ . '/../templates/404.php';
        exit;
    }

    if (!filter_var($checkoutUrl, FILTER_VALIDATE_URL) || $scheme !== 'https') {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Informe uma URL HTTPS válida do checkout Cakto.'];
        header('Location: /campaign/' . rawurlencode($campaign['slug']) . '/settings');
        exit;
    }

    if (preg_match('/^([0-9]{1,4}):([0-5][0-9])$/D', $ctaTime, $ctaTimeParts) !== 1) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Informe o tempo do botão no formato MM:SS, por exemplo 08:12.'];
        header('Location: /campaign/' . rawurlencode($campaign['slug']) . '/settings');
        exit;
    }

    if ($priceInput !== '' && preg_match('/^([0-9]{1,7})(?:[,.]([0-9]{1,2}))?$/D', $priceInput, $priceParts) !== 1) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Informe um preço válido, por exemplo 57,00.'];
        header('Location: /campaign/' . rawurlencode($campaign['slug']) . '/settings');
        exit;
    }

    $priceCents = $priceInput === '' ? 0 : (int) $priceParts[1] * 100 + (int) str_pad($priceParts[2] ?? '', 2, '0');

    $ctaDelaySeconds = (int) $ctaTimeParts[1] * 60 + (int) $ctaTimeParts[2];

    db()->execute(
        'UPDATE campaigns SET checkout_url = :checkout_url, cta_delay_seconds = :cta_delay_seconds, price_cents = :price_cents WHERE id = :id',
        [
            'checkout_url' => $checkoutUrl,
            'cta_delay_seconds' => $ctaDelaySeconds,
            'price_cents' => $priceCents,
            'id' => $id,
        ]
    );
    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Checkout, preço e tempo do botão salvos.'];
    header('Location: /campaign/' . rawurlencode($campaign['slug']) . '/settings');
    exit;
}

if ($path === '/campaign/player-settings' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $campaign = db()->fetch('SELECT id, slug, player_overlay_image FROM campaigns WHERE id = :id', ['id' => $id]);

    if (!$campaign) {
        http_response_code(404);
        require __DIR__ . '/../templates/404.php';
        exit;
    }

    $playerHeadline = trim((string) ($_POST['player_headline'] ?? ''));
    if (strlen($playerHeadline) > 720 || preg_match('/^[^\r\n]{0,180}$/u', $playerHeadline) !== 1) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'A headline pode ter até 180 caracteres e não pode ter quebra de linha.'];
        header('Location: /campaign/' . rawurlencode($campaign['slug']) . '/settings');
        exit;
    }

    $playerColor = trim((string) ($_POST['player_color'] ?? ''));
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $playerColor)) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Escolha uma cor válida para o player.'];
        header('Location: /campaign/' . rawurlencode($campaign['slug']) . '/settings');
        exit;
    }

    $unmuteText = trim((string) ($_POST['player_unmute_text'] ?? ''));
    if (strlen($unmuteText) > 400 || preg_match('/^[^\r\n]{0,100}$/u', $unmuteText) !== 1) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'O texto do aviso deve ter até 100 caracteres e não pode ter quebra de linha.'];
        header('Location: /campaign/' . rawurlencode($campaign['slug']) . '/settings');
        exit;
    }
    if ($unmuteText === '') {
        $unmuteText = 'Clique para ouvir';
    }

    $captionsUrl = trim((string) ($_POST['player_captions_url'] ?? ''));
    if ($captionsUrl !== '') {
        $captionsScheme = strtolower((string) parse_url($captionsUrl, PHP_URL_SCHEME));
        $captionsPath = (string) parse_url($captionsUrl, PHP_URL_PATH);
        if (
            strlen($captionsUrl) > 1000
            || !filter_var($captionsUrl, FILTER_VALIDATE_URL)
            || $captionsScheme !== 'https'
            || strtolower(pathinfo($captionsPath, PATHINFO_EXTENSION)) !== 'vtt'
        ) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Informe um link HTTPS público para um arquivo de legenda .vtt.'];
            header('Location: /campaign/' . rawurlencode($campaign['slug']) . '/settings');
            exit;
        }
    }

    $playerWidth = (int) ($_POST['player_width'] ?? 0);
    if (!in_array($playerWidth, [70, 85, 100], true)) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Escolha um tamanho válido para o player.'];
        header('Location: /campaign/' . rawurlencode($campaign['slug']) . '/settings');
        exit;
    }

    $oldOverlayImage = (string) $campaign['player_overlay_image'];
    $overlayImage = isset($_POST['remove_overlay_image']) ? '' : $oldOverlayImage;
    $overlayFile = $_FILES['player_overlay_image'] ?? null;
    $hasOverlayUpload = is_array($overlayFile)
        && (int) ($overlayFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    if ($hasOverlayUpload) {
        $uploadError = (int) $overlayFile['error'];
        if ($uploadError !== UPLOAD_ERR_OK || !is_uploaded_file((string) $overlayFile['tmp_name'])) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Não foi possível receber a imagem. Verifique o limite de envio e tente novamente.'];
            header('Location: /campaign/' . rawurlencode($campaign['slug']) . '/settings');
            exit;
        }

        $maxImageBytes = 5 * 1024 * 1024;
        if ((int) $overlayFile['size'] <= 0 || (int) $overlayFile['size'] > $maxImageBytes) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'A imagem do aviso deve ter até 5 MB.'];
            header('Location: /campaign/' . rawurlencode($campaign['slug']) . '/settings');
            exit;
        }

        $allowedImageTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        $imageMime = (string) mime_content_type((string) $overlayFile['tmp_name']);
        $imageInfo = @getimagesize((string) $overlayFile['tmp_name']);
        if (
            !isset($allowedImageTypes[$imageMime])
            || !is_array($imageInfo)
            || ($imageInfo['mime'] ?? '') !== $imageMime
            || (int) $imageInfo[0] > 4000
            || (int) $imageInfo[1] > 4000
            || (int) $imageInfo[0] * (int) $imageInfo[1] > 16000000
        ) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Use uma imagem JPG, PNG ou WebP válida, com até 16 megapixels.'];
            header('Location: /campaign/' . rawurlencode($campaign['slug']) . '/settings');
            exit;
        }

        $overlayDirectory = dirname(__DIR__) . '/public/uploads/overlays';
        if (!is_dir($overlayDirectory) && !mkdir($overlayDirectory, 0755, true) && !is_dir($overlayDirectory)) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Não foi possível preparar o armazenamento da imagem.'];
            header('Location: /campaign/' . rawurlencode($campaign['slug']) . '/settings');
            exit;
        }

        $overlayFilename = bin2hex(random_bytes(16)) . '.' . $allowedImageTypes[$imageMime];
        if (!move_uploaded_file((string) $overlayFile['tmp_name'], $overlayDirectory . '/' . $overlayFilename)) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Não foi possível salvar a imagem do aviso.'];
            header('Location: /campaign/' . rawurlencode($campaign['slug']) . '/settings');
            exit;
        }
        $overlayImage = '/uploads/overlays/' . $overlayFilename;
    }

    db()->execute(
        'UPDATE campaigns
         SET player_color = :player_color,
             player_headline = :player_headline,
             player_rounded = :player_rounded,
             player_shadow = :player_shadow,
             player_big_play = :player_big_play,
             player_width = :player_width,
             player_autoplay_muted = :player_autoplay_muted,
             player_overlay_image = :player_overlay_image,
             player_unmute_text = :player_unmute_text,
             player_captions_url = :player_captions_url
         WHERE id = :id',
        [
            'player_color' => strtolower($playerColor),
            'player_headline' => $playerHeadline,
            'player_rounded' => isset($_POST['player_rounded']) ? 1 : 0,
            'player_shadow' => isset($_POST['player_shadow']) ? 1 : 0,
            'player_big_play' => isset($_POST['player_big_play']) ? 1 : 0,
            'player_width' => $playerWidth,
            'player_autoplay_muted' => isset($_POST['player_autoplay_muted']) ? 1 : 0,
            'player_overlay_image' => $overlayImage,
            'player_unmute_text' => $unmuteText,
            'player_captions_url' => $captionsUrl,
            'id' => $id,
        ]
    );

    if ($oldOverlayImage !== '' && $oldOverlayImage !== $overlayImage && str_starts_with($oldOverlayImage, '/uploads/overlays/')) {
        $oldOverlayFile = dirname(__DIR__) . '/public' . $oldOverlayImage;
        if (is_file($oldOverlayFile) && !unlink($oldOverlayFile)) {
            error_log('Unable to remove the replaced player overlay image.');
        }
    }

    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Aparência do player salva.'];
    header('Location: /campaign/' . rawurlencode($campaign['slug']) . '/settings');
    exit;
}

if ($path === '/campaigns/create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string) ($_POST['name'] ?? ''));
    $checkoutUrl = trim((string) ($_POST['checkout_url'] ?? ''));
    $scheme = strtolower((string) parse_url($checkoutUrl, PHP_URL_SCHEME));

    if ($name === '' || !filter_var($checkoutUrl, FILTER_VALIDATE_URL) || $scheme !== 'https') {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Informe o nome da campanha e uma URL HTTPS válida do checkout Cakto.'];
        header('Location: /');
        exit;
    }

    if (empty($_FILES['video']['tmp_name']) || !is_uploaded_file($_FILES['video']['tmp_name'])) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Selecione um arquivo de vídeo.'];
        header('Location: /');
        exit;
    }

    $mime = (string) mime_content_type($_FILES['video']['tmp_name']);
    $allowedMime = ['video/mp4', 'video/webm', 'video/quicktime'];
    if (!in_array($mime, $allowedMime, true)) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Formato não suportado. Use MP4, WebM ou MOV.'];
        header('Location: /');
        exit;
    }

    $maxBytes = 500 * 1024 * 1024;
    if ((int) $_FILES['video']['size'] > $maxBytes) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'O vídeo excede o limite de 500 MB.'];
        header('Location: /');
        exit;
    }

    $extension = match ($mime) {
        'video/webm' => 'webm',
        'video/quicktime' => 'mov',
        default => 'mp4',
    };
    $filename = bin2hex(random_bytes(16)) . '.' . $extension;
    $uploadDir = dirname(__DIR__) . '/public/uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    if (!move_uploaded_file($_FILES['video']['tmp_name'], $uploadDir . '/' . $filename)) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Não foi possível enviar o vídeo.'];
        header('Location: /');
        exit;
    }

    $slug = slugify($name);
    $baseSlug = $slug;
    $counter = 1;
    while (db()->fetch('SELECT id FROM campaigns WHERE slug = :slug', ['slug' => $slug])) {
        $slug = $baseSlug . '-' . $counter++;
    }

    db()->execute(
        'INSERT INTO campaigns (name, slug, video_url, checkout_url, status)
         VALUES (:name, :slug, :video_url, :checkout_url, :status)',
        [
            'name' => $name,
            'slug' => $slug,
            'video_url' => '/uploads/' . $filename,
            'checkout_url' => $checkoutUrl,
            'status' => 'active',
        ]
    );

    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Campanha criada com sucesso.'];
    header('Location: /campaign/' . $slug);
    exit;
}

if (preg_match('#^/campaign/([a-zA-Z0-9_-]+)/settings$#', $path, $matches)) {
    $campaign = db()->fetch('SELECT * FROM campaigns WHERE slug = :slug', ['slug' => $matches[1]]);
    if (!$campaign) {
        http_response_code(404);
        require __DIR__ . '/../templates/404.php';
        exit;
    }
    require __DIR__ . '/../templates/campaign-settings.php';
    exit;
}

if (preg_match('#^/campaign/([a-zA-Z0-9_-]+)$#', $path, $matches)) {
    $campaign = db()->fetch('SELECT * FROM campaigns WHERE slug = :slug', ['slug' => $matches[1]]);
    if (!$campaign) {
        http_response_code(404);
        require __DIR__ . '/../templates/404.php';
        exit;
    }
    require __DIR__ . '/../templates/campaign.php';
    exit;
}

if ($path === '/campaign/analytics/clear' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $campaign = db()->fetch('SELECT id, slug FROM campaigns WHERE id = :id', ['id' => $id]);
    if (!$campaign) {
        http_response_code(404);
        require __DIR__ . '/../templates/404.php';
        exit;
    }

    db()->execute('DELETE FROM events WHERE campaign_id = :id', ['id' => $id]);
    $_SESSION['flash'] = ['type' => 'success', 'message' => 'As métricas desta campanha foram limpas.'];
    header('Location: /campaign/' . rawurlencode($campaign['slug']));
    exit;
}

if ($path === '/campaign/delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $campaign = db()->fetch('SELECT * FROM campaigns WHERE id = :id', ['id' => $id]);
    if ($campaign) {
        $file = dirname(__DIR__) . '/public' . $campaign['video_url'];
        if (str_starts_with($campaign['video_url'], '/uploads/') && is_file($file)) {
            unlink($file);
        }
        if (str_starts_with($campaign['player_overlay_image'], '/uploads/overlays/')) {
            $overlayFile = dirname(__DIR__) . '/public' . $campaign['player_overlay_image'];
            if (is_file($overlayFile)) {
                unlink($overlayFile);
            }
        }
        db()->execute('DELETE FROM events WHERE campaign_id = :id', ['id' => $id]);
        db()->execute('DELETE FROM campaigns WHERE id = :id', ['id' => $id]);
    }
    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Campanha excluída.'];
    header('Location: /');
    exit;
}

$campaigns = db()->fetchAll(
    'SELECT c.*,
        (SELECT COUNT(DISTINCT e.session_id) FROM events e WHERE e.campaign_id = c.id) AS visitor_count,
        (SELECT COUNT(*) FROM events e WHERE e.campaign_id = c.id AND e.event_type = "play") AS play_count,
        (SELECT COUNT(*) FROM events e WHERE e.campaign_id = c.id AND e.event_type = "checkout_click") AS checkout_click_count,
        (SELECT COUNT(*) FROM events e WHERE e.campaign_id = c.id AND e.event_type = "complete") AS completion_count
     FROM campaigns c
     ORDER BY c.created_at DESC'
);
require __DIR__ . '/../templates/dashboard.php';
