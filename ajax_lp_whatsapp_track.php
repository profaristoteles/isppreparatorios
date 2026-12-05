<?php
/**
 * Endpoint First-Party de Telemetria da Landing Page /grupo-whatsapp
 * ISP Preparatórios
 *
 * - Recebe eventos via navigator.sendBeacon / fetch keepalive (JSON)
 * - Valida estritamente entradas, remove qualquer potencial PII
 * - Garante deduplicação via event_id UNIQUE
 * - Registra em lp_whatsapp_events e (para whatsapp_click) também em marketing_conversions
 * - Nunca bloqueia a experiência do visitante
 */

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'method_not_allowed']);
    exit;
}

$rawBody = file_get_contents('php://input');
if (!$rawBody || strlen($rawBody) > 8192) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'invalid_payload']);
    exit;
}

$data = json_decode($rawBody, true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'invalid_json']);
    exit;
}

// Exige consentimento analítico ou publicitário declarado
$consentAnalytics = !empty($data['consent_analytics']) ? 1 : 0;
$consentMarketing = !empty($data['consent_marketing']) ? 1 : 0;
if (!$consentAnalytics && !$consentMarketing) {
    http_response_code(202);
    echo json_encode(['ok' => true, 'skipped' => 'no_consent']);
    exit;
}

// Função de sanitização rigorosa (sem HTML, sem PII, tamanho limitado)
function lp_wa_clean($val, int $maxLen = 150, bool $isTechnicalId = false): string {
    if (!is_string($val)) return '';
    $val = trim(strip_tags($val));
    $val = preg_replace('/[\x00-\x1F\x7F<>\"\'`\\\\]/u', '', $val);
    if ($val === '' || preg_match('/^\{\{.*\}\}$/', $val)) return '';
    if ($isTechnicalId) {
        return preg_match('/^[A-Za-z0-9._\-]{1,' . $maxLen . '}$/', $val) ? $val : '';
    }
    // Descarta se parecer e-mail ou número de telefone isolado
    if (preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $val)) return '';
    if (preg_match('/^(?:\+?55\s*)?(?:\(?\d{2}\)?[\s.\-]*)?9?\d{4}[\s.\-]?\d{4}$/', $val)) return '';
    return mb_substr($val, 0, $maxLen, 'UTF-8');
}

$allowedTypes = ['page_view', 'whatsapp_click'];
$eventType = $data['event_type'] ?? '';
if (!in_array($eventType, $allowedTypes, true)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'invalid_event_type']);
    exit;
}

$allowedPositions = ['', 'hero', 'benefits', 'about', 'final_cta', 'sticky_mobile'];
$buttonPosition = lp_wa_clean($data['button_position'] ?? '', 40);
if (!in_array($buttonPosition, $allowedPositions, true)) {
    $buttonPosition = ($eventType === 'whatsapp_click') ? 'hero' : '';
}

$allowedDevices = ['mobile', 'tablet', 'desktop', 'unknown'];
$deviceType = lp_wa_clean($data['device_type'] ?? 'unknown', 20);
if (!in_array($deviceType, $allowedDevices, true)) {
    $deviceType = 'unknown';
}

$eventId = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)($data['event_id'] ?? ''));
if (strlen($eventId) < 8 || strlen($eventId) > 95) {
    $eventId = 'isp_' . $eventType . '_' . time() . '_' . bin2hex(random_bytes(6));
}

$sessionRaw = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)($data['session_hash'] ?? ''));
$sessionHash = $sessionRaw !== '' ? hash('sha256', $sessionRaw . '_isp_lpwa') : hash('sha256', bin2hex(random_bytes(8)));

$pagePath    = lp_wa_clean($data['page_path'] ?? '/grupo-whatsapp', 255) ?: '/grupo-whatsapp';
$utmSource   = lp_wa_clean($data['utm_source'] ?? '', 120);
$utmMedium   = lp_wa_clean($data['utm_medium'] ?? '', 120);
$utmCampaign = lp_wa_clean($data['utm_campaign'] ?? '', 180);
$utmContent  = lp_wa_clean($data['utm_content'] ?? '', 180);
$utmTerm     = lp_wa_clean($data['utm_term'] ?? '', 180);
$campaignId  = lp_wa_clean($data['campaign_id'] ?? '', 80, true);
$adsetId     = lp_wa_clean($data['adset_id'] ?? '', 80, true);
$adId        = lp_wa_clean($data['ad_id'] ?? '', 80, true);
$placement   = lp_wa_clean($data['placement'] ?? '', 120);
$referrer    = lp_wa_clean($data['referrer'] ?? '', 450);

require_once __DIR__ . '/db_config.php';
require_once __DIR__ . '/includes/MarketingTracker.php';

try {
    $stmt = $pdo->prepare("INSERT IGNORE INTO lp_whatsapp_events (
        event_id, event_type, session_hash, button_position, page_path, device_type,
        utm_source, utm_medium, utm_campaign, utm_content, utm_term,
        campaign_id, adset_id, ad_id, placement, referrer,
        consent_analytics, consent_marketing
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    $stmt->execute([
        $eventId,
        $eventType,
        $sessionHash,
        $buttonPosition,
        $pagePath,
        $deviceType,
        $utmSource,
        $utmMedium,
        $utmCampaign,
        $utmContent,
        $utmTerm,
        $campaignId,
        $adsetId,
        $adId,
        $placement,
        $referrer,
        $consentAnalytics,
        $consentMarketing
    ]);

    // Registrar também no log centralizado marketing_conversions quando for clique no WhatsApp
    if ($eventType === 'whatsapp_click' && $stmt->rowCount() > 0) {
        $camp = MarketingTracker::getCampaignBySlug($pdo, 'comunidade-whatsapp-educacao');
        MarketingTracker::recordConversion($pdo, [
            'event_id'      => $eventId,
            'event_name'    => 'WhatsAppGroupClick',
            'campaign_id'   => $camp['id'] ?? null,
            'campaign_slug' => 'comunidade-whatsapp-educacao',
            'entity_type'   => 'whatsapp_group',
            'page_url'      => $pagePath,
            'referrer'      => $referrer,
            'utm_source'    => $utmSource,
            'utm_medium'    => $utmMedium,
            'utm_campaign'  => $utmCampaign,
            'utm_content'   => $utmContent,
            'utm_term'      => $utmTerm,
            'status'        => $consentMarketing ? 'sent_browser' : 'recorded',
            'payload_json'  => [
                'button_position' => $buttonPosition,
                'device_type'     => $deviceType,
                'campaign_id'     => $campaignId,
                'adset_id'        => $adsetId,
                'ad_id'           => $adId,
                'placement'       => $placement
            ]
        ]);
    }

    echo json_encode(['ok' => true, 'event_id' => $eventId]);
} catch (Exception $e) {
    error_log('ajax_lp_whatsapp_track error: ' . $e->getMessage());
    http_response_code(200);
    echo json_encode(['ok' => false]);
}
