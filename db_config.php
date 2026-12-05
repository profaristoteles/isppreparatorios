<?php
$host = getenv('DB_HOST') ?: 'localhost';
$db   = getenv('DB_NAME') ?: 'isp_preparatorios';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') ?: '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

// Configuração centralizada de Timezone para horário de Brasília (UTC-3)
if (date_default_timezone_get() !== 'America/Sao_Paulo') {
    date_default_timezone_set('America/Sao_Paulo');
}

if (!isset($pdo)) {
    try {
        $pdo = new PDO($dsn, $user, $pass, $options);
        // Alinhar fuso horário do MySQL com o fuso brasileiro da aplicação
        try {
            $pdo->exec("SET time_zone = '-03:00'");
        } catch (\Exception $eTz) {
            // Em caso de restrição de privilégios ou tabela de timezone ausente, prossegue de forma segura
        }
    } catch (\PDOException $e) {
        // Em produção, não mostramos o erro detalhado por segurança
        if (getenv('ENVIRONMENT') === 'production') {
            die("Erro de conexão. Por favor, tente novamente mais tarde.");
        }
        if (getenv('TEST_MODE') === '1') {
            return;
        }
        die("Erro na conexão com o banco de dados: " . $e->getMessage());
    }
}

// Auto-migration: coluna status em posts (rascunho/publicado)
try {
    $cols = $pdo->query("SHOW COLUMNS FROM posts LIKE 'status'")->fetchAll();
    if (empty($cols)) {
        $pdo->exec("ALTER TABLE posts ADD COLUMN status VARCHAR(20) DEFAULT 'publicado' AFTER cover_image");
    }
    
    $colsSeo = $pdo->query("SHOW COLUMNS FROM posts LIKE 'seo_keywords'")->fetchAll();
    if (empty($colsSeo)) {
        $pdo->exec("ALTER TABLE posts ADD COLUMN seo_keywords VARCHAR(500) DEFAULT '' AFTER status");
    }
} catch (Exception $e) { /* tabela pode não existir ainda */ }

// Auto-migration: coluna ai_openrouter_model na tabela configuracoes
try {
    $cols = $pdo->query("SHOW COLUMNS FROM configuracoes LIKE 'ai_openrouter_model'")->fetchAll();
    if (empty($cols)) {
        $pdo->exec("ALTER TABLE configuracoes ADD COLUMN ai_openrouter_model VARCHAR(255) DEFAULT 'meta-llama/llama-3.3-70b-instruct'");
    }
} catch (Exception $e) { /* tabela pode não existir ainda */ }

// Auto-migration para Aulas Gratuitas (Criação automática das 15 tabelas se free_channels não existir no banco)
try {
    $tableCheck = $pdo->query("SHOW TABLES LIKE 'free_channels'")->fetch();
    if (!$tableCheck) {
        ob_start();
        require_once __DIR__ . '/migration_aulas_gratuitas.php';
        ob_end_clean();
    }
    
    // Auto-migration para suporte a Google Drive / Links Externos em free_materials
    $colsMat = $pdo->query("SHOW COLUMNS FROM free_materials LIKE 'external_url'")->fetchAll();
    if (empty($colsMat)) {
        $pdo->exec("ALTER TABLE free_materials ADD COLUMN external_url VARCHAR(500) DEFAULT '' AFTER file_path");
        $pdo->exec("ALTER TABLE free_materials ADD COLUMN material_type ENUM('file', 'external_url') DEFAULT 'file' AFTER external_url");
        $pdo->exec("ALTER TABLE free_materials MODIFY COLUMN file_path VARCHAR(255) DEFAULT ''");
        $pdo->exec("ALTER TABLE free_materials MODIFY COLUMN original_filename VARCHAR(255) DEFAULT ''");
    }

    // Auto-migration para coluna de compatibilidade has_material em free_videos
    $colsVid = $pdo->query("SHOW COLUMNS FROM free_videos LIKE 'has_material'")->fetchAll();
    if (empty($colsVid)) {
        $pdo->exec("ALTER TABLE free_videos ADD COLUMN has_material TINYINT(1) DEFAULT 0 AFTER is_featured");
    }
} catch (Exception $e) { /* Auto-migração concluída ou em andamento */ }


// Auto-migration para Campanhas de Reserva / Lista de Interesse (Verifica tabelas e novas colunas)
try {
    $tablesNeeded = ['reservation_campaigns', 'reservations', 'reservation_history', 'reservation_notes'];
    $needsMigration = false;
    foreach ($tablesNeeded as $tName) {
        $check = $pdo->query("SHOW TABLES LIKE '{$tName}'")->fetch();
        if (!$check) {
            $needsMigration = true;
            break;
        }
    }

    // Se tabelas já existirem, verificar se as novas colunas de limite por modalidade existem
    if (!$needsMigration) {
        $colCheck = $pdo->query("SHOW COLUMNS FROM reservation_campaigns LIKE 'max_reservations_presencial'")->fetch();
        if (!$colCheck) {
            $needsMigration = true;
        }
    }

    if ($needsMigration) {
        ob_start();
        require_once __DIR__ . '/migration_reservas.php';
        ob_end_clean();
    }
} catch (Exception $e) { /* Auto-migração concluída ou em andamento */ }

// Auto-migration para Infraestrutura de Rastreamento de Marketing e Conversões
try {
    $tablesMktNeeded = ['marketing_settings', 'marketing_campaigns', 'marketing_events', 'marketing_conversions'];
    $needsMktMigration = false;
    foreach ($tablesMktNeeded as $tName) {
        $check = $pdo->query("SHOW TABLES LIKE '{$tName}'")->fetch();
        if (!$check) {
            $needsMktMigration = true;
            break;
        }
    }
    if ($needsMktMigration) {
        ob_start();
        require_once __DIR__ . '/migration_marketing.php';
        ob_end_clean();
    }
} catch (Exception $e) { /* Auto-migração concluída ou em andamento */ }

// Auto-migration para Landing Page Grupo WhatsApp & Métricas de Captação
try {
    $checkLpWa = $pdo->query("SHOW TABLES LIKE 'lp_whatsapp_events'")->fetch();
    $checkLpSpend = $pdo->query("SHOW TABLES LIKE 'lp_whatsapp_ad_spend'")->fetch();
    $checkGa4Col = $pdo->query("SHOW COLUMNS FROM marketing_settings LIKE 'ga4_measurement_id'")->fetch();
    if (!$checkLpWa || !$checkLpSpend || !$checkGa4Col) {
        ob_start();
        require_once __DIR__ . '/migration_lp_whatsapp.php';
        ob_end_clean();
    }
} catch (Exception $e) { /* Auto-migração silenciosa */ }

// Auto-migration: Atualizar itens do menu para a nova plataforma
try {
    $hasPlataforma = $pdo->query("SELECT COUNT(*) FROM menu_items WHERE label = 'Plataforma'")->fetchColumn();
    $hasLegacyItems = $pdo->query("SELECT COUNT(*) FROM menu_items WHERE label IN ('Diferenciais', 'Já sou Aluno(a)')")->fetchColumn();
    
    if (!$hasPlataforma || $hasLegacyItems > 0) {
        $pdo->exec("TRUNCATE TABLE menu_items");
        $stmtInit = $pdo->prepare("INSERT INTO menu_items (label, url, order_index, is_button, target_blank) VALUES (?, ?, ?, ?, ?)");
        $novosItens = [
            ['Início', '/index.php#inicio', 1, 0, 0],
            ['Cursos', '/cursos.php', 2, 0, 0],
            ['Plataforma', '/index.php#plataforma', 3, 0, 0],
            ['Questões', '/index.php#banco-questoes', 4, 0, 0],
            ['Modalidades', '/index.php#modalidades', 5, 0, 0],
            ['Eventos', '/eventos.php', 6, 0, 0],
            ['Aulas Gratuitas', '/aulas-gratuitas', 7, 0, 0],
            ['Editais', '/editais.php', 8, 0, 0],
            ['Apostilas', '/apostilas.php', 9, 0, 0],
            ['Blog', '/blog.php', 10, 0, 0],
            ['Dúvidas', '/index.php#faq', 11, 0, 0],
            ['Área do Aluno', 'https://aluno.isppreparatorios.com.br', 12, 1, 1],
        ];
        foreach ($novosItens as $it) {
            $stmtInit->execute($it);
        }
    } else {
        $pdo->exec("UPDATE menu_items SET label = 'Área do Aluno', url = 'https://aluno.isppreparatorios.com.br', is_button = 1, target_blank = 1 WHERE url LIKE '%classbuild%' OR label LIKE '%Aluno%'");
        $pdo->exec("UPDATE menu_items SET label = 'Questões' WHERE label = 'Banco de Questões'");
    }
} catch (Exception $eMenu) { /* auto-migration silenciosa */ }

// Auto-migration: colunas SEO de posts (meta_title, meta_description, slug, image_alt)
// Garante que existam E tenham tamanho suficiente (VARCHAR 500)
try {
    $seoPostCols = [
        'meta_title' => "VARCHAR(500) DEFAULT ''",
        'meta_description' => "VARCHAR(500) DEFAULT ''",
        'slug' => "VARCHAR(500) DEFAULT ''",
        'image_alt' => "VARCHAR(500) DEFAULT ''"
    ];
    foreach ($seoPostCols as $col => $tipo) {
        $exists = $pdo->query("SHOW COLUMNS FROM posts LIKE " . $pdo->quote($col))->fetchAll();
        if (empty($exists)) {
            $pdo->exec("ALTER TABLE posts ADD COLUMN $col $tipo");
        } else {
            // Expandir coluna se necessário (de VARCHAR(70)/VARCHAR(160) para VARCHAR(500))
            $pdo->exec("ALTER TABLE posts MODIFY COLUMN $col $tipo");
        }
    }
} catch (Exception $e) { /* tabela pode não existir ainda */ }

// Auto-migration: campos editaveis das landing pages de apostilas
try {
    $apostilaCols = [
        'image_alt' => "ALTER TABLE apostilas ADD COLUMN image_alt VARCHAR(255) DEFAULT '' AFTER video_url",
        'sec3_text' => "ALTER TABLE apostilas ADD COLUMN sec3_text TEXT AFTER sec3_title",
        'sec3_bullets' => "ALTER TABLE apostilas ADD COLUMN sec3_bullets TEXT AFTER sec3_text",
        'extra_sections' => "ALTER TABLE apostilas ADD COLUMN extra_sections TEXT AFTER sec3_btn_text"
    ];

    foreach ($apostilaCols as $column => $sql) {
        $cols = $pdo->query("SHOW COLUMNS FROM apostilas LIKE " . $pdo->quote($column))->fetchAll();
        if (empty($cols)) {
            $pdo->exec($sql);
        }
    }
} catch (Exception $e) { /* tabela pode nao existir ainda */ }

// Auto-migration: campos configuráveis de cursos (categoria, recursos/inclusos, formas de pagamento)
try {
    $cursoCols = [
        'category' => "ALTER TABLE cursos ADD COLUMN category VARCHAR(255) DEFAULT '' AFTER title",
        'features' => "ALTER TABLE cursos ADD COLUMN features TEXT AFTER description",
        'payment_methods' => "ALTER TABLE cursos ADD COLUMN payment_methods TEXT AFTER payment_link",
        'price_presencial' => "ALTER TABLE cursos ADD COLUMN price_presencial DECIMAL(10,2) DEFAULT NULL AFTER price",
        'link_presencial' => "ALTER TABLE cursos ADD COLUMN link_presencial VARCHAR(500) DEFAULT '' AFTER price_presencial",
        'price_online' => "ALTER TABLE cursos ADD COLUMN price_online DECIMAL(10,2) DEFAULT NULL AFTER link_presencial",
        'link_online' => "ALTER TABLE cursos ADD COLUMN link_online VARCHAR(500) DEFAULT '' AFTER price_online"
    ];

    foreach ($cursoCols as $column => $sql) {
        $cols = $pdo->query("SHOW COLUMNS FROM cursos LIKE " . $pdo->quote($column))->fetchAll();
        if (empty($cols)) {
            $pdo->exec($sql);
        }
    }
} catch (Exception $e) { /* tabela pode nao existir ainda */ }

// Auto-migration: campos configuráveis de eventos (preços e links presencial/online)
try {
    $eventoCols = [
        'price' => "ALTER TABLE eventos ADD COLUMN price DECIMAL(10,2) DEFAULT NULL AFTER form_embed",
        'payment_link' => "ALTER TABLE eventos ADD COLUMN payment_link VARCHAR(500) DEFAULT '' AFTER price",
        'price_presencial' => "ALTER TABLE eventos ADD COLUMN price_presencial DECIMAL(10,2) DEFAULT NULL AFTER payment_link",
        'link_presencial' => "ALTER TABLE eventos ADD COLUMN link_presencial VARCHAR(500) DEFAULT '' AFTER price_presencial",
        'price_online' => "ALTER TABLE eventos ADD COLUMN price_online DECIMAL(10,2) DEFAULT NULL AFTER link_presencial",
        'link_online' => "ALTER TABLE eventos ADD COLUMN link_online VARCHAR(500) DEFAULT '' AFTER price_online"
    ];

    foreach ($eventoCols as $column => $sql) {
        $cols = $pdo->query("SHOW COLUMNS FROM eventos LIKE " . $pdo->quote($column))->fetchAll();
        if (empty($cols)) {
            $pdo->exec($sql);
        }
    }
} catch (Exception $e) { /* tabela pode nao existir ainda */ }

// Auto-migration: tabela de Lotes com virada automática por data
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS lotes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        item_type ENUM('curso', 'evento') NOT NULL,
        item_id INT NOT NULL,
        lote_name VARCHAR(100) NOT NULL,
        price_presencial DECIMAL(10,2) DEFAULT NULL,
        link_presencial VARCHAR(500) DEFAULT '',
        price_online DECIMAL(10,2) DEFAULT NULL,
        link_online VARCHAR(500) DEFAULT '',
        price_geral DECIMAL(10,2) DEFAULT NULL,
        link_geral VARCHAR(500) DEFAULT '',
        data_virada DATETIME DEFAULT NULL,
        order_index INT DEFAULT 0,
        active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_item (item_type, item_id)
    )");
} catch (Exception $e) { /* falha silenciosa */ }

// Auto-migration: campos de Notificação Administrativa (E-mail & WhatsApp)
try {
    $notifCols = [
        'notify_admin_email' => "VARCHAR(255) DEFAULT ''",
        'notify_admin_whatsapp' => "VARCHAR(50) DEFAULT ''",
        'notify_email_enabled' => "TINYINT(1) DEFAULT 1",
        'notify_whatsapp_enabled' => "TINYINT(1) DEFAULT 1",
        'notify_on_reservation' => "TINYINT(1) DEFAULT 1",
        'notify_on_event' => "TINYINT(1) DEFAULT 1",
        'notify_on_contact' => "TINYINT(1) DEFAULT 1",
        'notify_on_lead' => "TINYINT(1) DEFAULT 0",
        'smtp_enabled' => "TINYINT(1) DEFAULT 0",
        'smtp_host' => "VARCHAR(255) DEFAULT ''",
        'smtp_port' => "INT DEFAULT 587",
        'smtp_user' => "VARCHAR(255) DEFAULT ''",
        'smtp_pass' => "VARCHAR(255) DEFAULT ''",
        'smtp_secure' => "VARCHAR(10) DEFAULT 'tls'",
        'smtp_from_email' => "VARCHAR(255) DEFAULT ''",
        'smtp_from_name' => "VARCHAR(255) DEFAULT 'ISP Preparatórios'",
        'whatsapp_api_provider' => "VARCHAR(50) DEFAULT 'none'",
        'whatsapp_api_url' => "VARCHAR(500) DEFAULT ''",
        'whatsapp_api_key' => "VARCHAR(500) DEFAULT ''",
        'whatsapp_api_instance' => "VARCHAR(255) DEFAULT ''",
        'evocrm_enabled' => "TINYINT(1) DEFAULT 0",
        'evocrm_provider' => "VARCHAR(50) DEFAULT 'evolution'",
        'evocrm_api_url' => "VARCHAR(500) DEFAULT ''",
        'evocrm_api_key' => "VARCHAR(500) DEFAULT ''",
        'evocrm_instance' => "VARCHAR(255) DEFAULT ''"
    ];

    foreach ($notifCols as $col => $definition) {
        $cols = $pdo->query("SHOW COLUMNS FROM configuracoes LIKE " . $pdo->quote($col))->fetchAll();
        if (empty($cols)) {
            $pdo->exec("ALTER TABLE configuracoes ADD COLUMN $col $definition");
        }
    }
} catch (Exception $e) { /* tabela pode nao existir ainda */ }

// Auto-migration: tabelas de Inscrições em Eventos e Log de Notificações
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS event_registrations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        event_id INT NOT NULL,
        lead_id INT NULL,
        name VARCHAR(255) NOT NULL,
        email VARCHAR(255) NOT NULL,
        phone VARCHAR(50) NOT NULL,
        phone_normalized VARCHAR(20) DEFAULT '',
        modality VARCHAR(50) DEFAULT 'geral',
        status VARCHAR(50) DEFAULT 'confirmada',
        notes TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_evt_reg_event (event_id),
        INDEX idx_evt_reg_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS notifications_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        channel ENUM('email', 'whatsapp') NOT NULL,
        event_type VARCHAR(50) NOT NULL,
        recipient VARCHAR(255) NOT NULL,
        title VARCHAR(255) NOT NULL,
        message_preview TEXT,
        status ENUM('sent', 'failed', 'disabled') NOT NULL,
        error_message TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_notif_created (created_at),
        INDEX idx_notif_channel (channel)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (Exception $e) { /* falha silenciosa */ }

// Funções utilitárias globais
function get_config($pdo) {
    $stmt = $pdo->query("SELECT * FROM configuracoes LIMIT 1");
    return $stmt->fetch();
}

function sanitize_input($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

/**
 * Retorna as informações do lote ativo para um curso ou evento com virada automática por data/hora
 */
function get_active_lote_info($pdo, $item_type, $item_id, $default_data = []) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM lotes WHERE item_type = ? AND item_id = ? AND active = 1 ORDER BY order_index ASC, id ASC");
        $stmt->execute([$item_type, $item_id]);
        $lotes = $stmt->fetchAll();
    } catch (\Exception $e) {
        $lotes = [];
    }

    $now = date('Y-m-d H:i:s');
    $active_lote = null;
    $next_lote_date = null;

    if (!empty($lotes)) {
        foreach ($lotes as $index => $lote) {
            $data_virada = $lote['data_virada'];
            if (empty($data_virada) || $data_virada >= $now) {
                $active_lote = $lote;
                $next_lote_date = !empty($data_virada) ? $data_virada : null;
                break;
            }
        }
        if (!$active_lote && count($lotes) > 0) {
            $active_lote = end($lotes);
        }
    }

    $result = [
        'has_lotes' => !empty($lotes),
        'lotes_list' => $lotes,
        'active_lote' => $active_lote,
        'lote_name' => $active_lote ? $active_lote['lote_name'] : null,
        'data_virada' => $next_lote_date,
        'price_presencial' => $active_lote ? $active_lote['price_presencial'] : ($default_data['price_presencial'] ?? null),
        'link_presencial' => $active_lote ? $active_lote['link_presencial'] : ($default_data['link_presencial'] ?? ''),
        'price_online' => $active_lote ? $active_lote['price_online'] : ($default_data['price_online'] ?? null),
        'link_online' => $active_lote ? $active_lote['link_online'] : ($default_data['link_online'] ?? ''),
        'price_geral' => $active_lote ? $active_lote['price_geral'] : ($default_data['price'] ?? null),
        'link_geral' => $active_lote ? $active_lote['link_geral'] : ($default_data['payment_link'] ?? ($default_data['form_link'] ?? '')),
    ];

    return $result;
}
?>
