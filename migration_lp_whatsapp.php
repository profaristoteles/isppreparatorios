<?php
/**
 * Migration para Landing Page Grupo WhatsApp & Painel de Métricas Meta Ads
 * ISP Preparatórios
 *
 * Cria tabelas:
 * - lp_whatsapp_events (visualizações e cliques da LP /grupo-whatsapp sem PII)
 * - lp_whatsapp_ad_spend (registro manual de investimentos em campanhas)
 *
 * Adiciona coluna ga4_measurement_id em marketing_settings e registra campanha padrão.
 * Idempotente e não-destrutiva.
 */

require_once __DIR__ . '/db_config.php';

try {
    // 1. Tabela de eventos first-party da Landing Page /grupo-whatsapp
    $pdo->exec("CREATE TABLE IF NOT EXISTS lp_whatsapp_events (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        event_id VARCHAR(100) NOT NULL UNIQUE,
        event_type ENUM('page_view', 'whatsapp_click') NOT NULL,
        session_hash VARCHAR(64) NOT NULL DEFAULT '',
        button_position VARCHAR(40) NOT NULL DEFAULT '',
        page_path VARCHAR(255) NOT NULL DEFAULT '/grupo-whatsapp',
        device_type ENUM('mobile', 'tablet', 'desktop', 'unknown') NOT NULL DEFAULT 'unknown',
        utm_source VARCHAR(120) NOT NULL DEFAULT '',
        utm_medium VARCHAR(120) NOT NULL DEFAULT '',
        utm_campaign VARCHAR(180) NOT NULL DEFAULT '',
        utm_content VARCHAR(180) NOT NULL DEFAULT '',
        utm_term VARCHAR(180) NOT NULL DEFAULT '',
        campaign_id VARCHAR(80) NOT NULL DEFAULT '',
        adset_id VARCHAR(80) NOT NULL DEFAULT '',
        ad_id VARCHAR(80) NOT NULL DEFAULT '',
        placement VARCHAR(120) NOT NULL DEFAULT '',
        referrer VARCHAR(500) NOT NULL DEFAULT '',
        consent_analytics TINYINT(1) NOT NULL DEFAULT 0,
        consent_marketing TINYINT(1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_lpwa_created (created_at),
        INDEX idx_lpwa_type_created (event_type, created_at),
        INDEX idx_lpwa_session (session_hash),
        INDEX idx_lpwa_campaign (utm_campaign),
        INDEX idx_lpwa_source (utm_source),
        INDEX idx_lpwa_position (button_position),
        INDEX idx_lpwa_device (device_type)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 2. Tabela de registro manual de investimento em campanhas (para CPC WhatsApp e CPV)
    $pdo->exec("CREATE TABLE IF NOT EXISTS lp_whatsapp_ad_spend (
        id INT AUTO_INCREMENT PRIMARY KEY,
        campaign_name VARCHAR(180) NOT NULL DEFAULT 'Geral',
        period_start DATE NOT NULL,
        period_end DATE NOT NULL,
        amount_brl DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        notes VARCHAR(500) NOT NULL DEFAULT '',
        created_by VARCHAR(120) NOT NULL DEFAULT '',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_lpwa_spend_period (period_start, period_end),
        INDEX idx_lpwa_spend_campaign (campaign_name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 3. Coluna opcional ga4_measurement_id em marketing_settings
    $colsGa4 = $pdo->query("SHOW COLUMNS FROM marketing_settings LIKE 'ga4_measurement_id'")->fetchAll();
    if (empty($colsGa4)) {
        $pdo->exec("ALTER TABLE marketing_settings ADD COLUMN ga4_measurement_id VARCHAR(50) DEFAULT '' AFTER meta_pixel_id");
    }

    // 4. Registrar campanha padrão em marketing_campaigns (se ainda não existir)
    $stmtCamp = $pdo->prepare("SELECT id FROM marketing_campaigns WHERE slug = ? LIMIT 1");
    $stmtCamp->execute(['comunidade-whatsapp-educacao']);
    if (!$stmtCamp->fetchColumn()) {
        $stmtIns = $pdo->prepare("INSERT INTO marketing_campaigns (
            name, slug, status, description, landing_page,
            primary_event, default_utm_source, default_utm_medium, default_utm_campaign
        ) VALUES (
            'Comunidade Gratuita WhatsApp — Concursos da Educação',
            'comunidade-whatsapp-educacao',
            'ativa',
            'Captação de professores, pedagogos e estudantes de licenciatura para o grupo gratuito de estudos do ISP Preparatórios no WhatsApp.',
            '/grupo-whatsapp',
            'WhatsAppGroupClick',
            'meta',
            'paid_social',
            'comunidade_whatsapp_educacao'
        )");
        $stmtIns->execute();
    }

    // 5. Registrar evento personalizado WhatsAppGroupClick em marketing_events (se ainda não existir)
    $stmtEvt = $pdo->prepare("SELECT id FROM marketing_events WHERE event_name = 'WhatsAppGroupClick' LIMIT 1");
    $stmtEvt->execute();
    if (!$stmtEvt->fetchColumn()) {
        $paramsJson = json_encode([
            'content_name' => 'ISP - Comunidade WhatsApp',
            'content_category' => 'Concursos da Educação',
            'content_type' => 'landing_page'
        ], JSON_UNESCAPED_UNICODE);

        $stmtInsEvt = $pdo->prepare("INSERT INTO marketing_events (
            name, event_name, trigger_type, trigger_selector, page_path, parameters_json, active
        ) VALUES (
            'Clique Grupo WhatsApp (LP)',
            'WhatsAppGroupClick',
            'element_click',
            '[data-wa-cta]',
            '/grupo-whatsapp',
            ?,
            1
        )");
        $stmtInsEvt->execute([$paramsJson]);
    }
} catch (Exception $e) {
    error_log("Erro na execução da migration_lp_whatsapp.php: " . $e->getMessage());
}
