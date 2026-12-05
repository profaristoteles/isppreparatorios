<?php
/**
 * Exportação CSV — Métricas da Landing Page Grupo WhatsApp
 * Protegido por autenticação administrativa.
 */

require_once 'auth.php';
require_once '../db_config.php';

$startDate  = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['start_date'] ?? '') ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));
$endDate    = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['end_date'] ?? '') ? $_GET['end_date'] : date('Y-m-d');
$filterCamp = trim($_GET['campaign'] ?? '');

$where = ["DATE(created_at) BETWEEN ? AND ?"];
$params = [$startDate, $endDate];
if ($filterCamp !== '') {
    if ($filterCamp === '__organic__') {
        $where[] = "(utm_campaign = '' OR utm_campaign IS NULL)";
    } else {
        $where[] = "utm_campaign = ?";
        $params[] = $filterCamp;
    }
}

$stmt = $pdo->prepare("SELECT created_at, event_id, event_type, button_position, device_type,
    utm_source, utm_medium, utm_campaign, utm_content, utm_term,
    campaign_id, adset_id, ad_id, placement, page_path, consent_analytics, consent_marketing
    FROM lp_whatsapp_events
    WHERE " . implode(' AND ', $where) . "
    ORDER BY id DESC");
$stmt->execute($params);

// Proteção contra CSV Formula Injection
function csv_safe($value): string {
    $str = (string)$value;
    if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $str;
    }
    return $str;
}

$filename = 'relatorio-grupo-whatsapp-' . $startDate . '-a-' . $endDate . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('X-Content-Type-Options: nosniff');

$out = fopen('php://output', 'w');
// UTF-8 BOM para Excel
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, [
    'Data/Hora', 'Event ID', 'Tipo', 'Posicao Botao', 'Dispositivo',
    'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term',
    'campaign_id', 'adset_id', 'ad_id', 'placement', 'Pagina',
    'Consent Analytics', 'Consent Marketing'
], ';');

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($out, array_map('csv_safe', [
        $row['created_at'],
        $row['event_id'],
        $row['event_type'],
        $row['button_position'],
        $row['device_type'],
        $row['utm_source'],
        $row['utm_medium'],
        $row['utm_campaign'],
        $row['utm_content'],
        $row['utm_term'],
        $row['campaign_id'],
        $row['adset_id'],
        $row['ad_id'],
        $row['placement'],
        $row['page_path'],
        $row['consent_analytics'],
        $row['consent_marketing']
    ]), ';');
}
fclose($out);
exit;
