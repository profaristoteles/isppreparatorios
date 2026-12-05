<?php
/**
 * Painel Administrativo: Marketing e Captação — Grupo WhatsApp
 * ISP Preparatórios
 *
 * Exibe métricas reais coletadas na Landing Page /grupo-whatsapp:
 * - Visualizações, sessões únicas, cliques no WhatsApp e taxa de cliques (CTR)
 * - Origem do tráfego, dispositivos, posições dos botões
 * - Desempenho por campanha, conjunto de anúncios (adset) e criativo (ad)
 * - Evolução diária, semanal e mensal
 * - Registro manual de investimento (R$) para cálculo de CPC WhatsApp e CPV
 * - Exportação CSV filtrada
 */

require_once 'auth.php';
require_once '../db_config.php';
require_once 'includes/admin_security.php';
require_once '../includes/MarketingTracker.php';

// Garantir que as tabelas existem (idempotente)
try {
    $pdo->query("SELECT 1 FROM lp_whatsapp_events LIMIT 1");
} catch (Exception $e) {
    require_once __DIR__ . '/../migration_lp_whatsapp.php';
}

// Ações POST: salvar ou remover registro manual de investimento
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token();
    $action = $_POST['action'] ?? '';

    if ($action === 'add_spend') {
        $campName = trim(strip_tags($_POST['campaign_name'] ?? 'Geral')) ?: 'Geral';
        $pStart   = trim($_POST['period_start'] ?? '');
        $pEnd     = trim($_POST['period_end'] ?? '');
        $amount   = (float)str_replace(',', '.', str_replace('.', '', trim($_POST['amount_brl'] ?? '0')));
        if (strpos(trim($_POST['amount_brl'] ?? ''), '.') !== false && strpos(trim($_POST['amount_brl'] ?? ''), ',') === false) {
            $amount = (float)trim($_POST['amount_brl']);
        }
        $notes    = mb_substr(trim(strip_tags($_POST['notes'] ?? '')), 0, 500, 'UTF-8');

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $pStart) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $pEnd) && $amount >= 0) {
            $stmtIns = $pdo->prepare("INSERT INTO lp_whatsapp_ad_spend (campaign_name, period_start, period_end, amount_brl, notes, created_by) VALUES (?, ?, ?, ?, ?, ?)");
            $stmtIns->execute([
                mb_substr($campName, 0, 180, 'UTF-8'),
                $pStart,
                $pEnd,
                round($amount, 2),
                $notes,
                $_SESSION['admin_name'] ?? 'Admin'
            ]);
            $_SESSION['msg'] = "Investimento manual registrado com sucesso!";
        } else {
            $_SESSION['erro'] = "Verifique as datas e o valor informado para o investimento.";
        }
        header("Location: marketing-whatsapp.php?" . http_build_query([
            'start_date' => $_GET['start_date'] ?? '',
            'end_date'   => $_GET['end_date'] ?? '',
            'campaign'   => $_GET['campaign'] ?? '',
            'granularity'=> $_GET['granularity'] ?? 'daily'
        ]));
        exit;
    }

    if ($action === 'delete_spend' && !empty($_POST['spend_id'])) {
        $stmtDel = $pdo->prepare("DELETE FROM lp_whatsapp_ad_spend WHERE id = ?");
        $stmtDel->execute([(int)$_POST['spend_id']]);
        $_SESSION['msg'] = "Registro de investimento removido.";
        header("Location: marketing-whatsapp.php");
        exit;
    }
}

// Filtros
$defaultStart = date('Y-m-d', strtotime('-30 days'));
$defaultEnd   = date('Y-m-d');
$startDate    = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['start_date'] ?? '') ? $_GET['start_date'] : $defaultStart;
$endDate      = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['end_date'] ?? '') ? $_GET['end_date'] : $defaultEnd;
$filterCamp   = trim($_GET['campaign'] ?? '');
$granularity  = in_array($_GET['granularity'] ?? 'daily', ['daily', 'weekly', 'monthly'], true) ? $_GET['granularity'] : 'daily';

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
$whereSql = implode(' AND ', $where);

// 1. KPIs Principais
$stmtKpi = $pdo->prepare("SELECT
    SUM(CASE WHEN event_type = 'page_view' THEN 1 ELSE 0 END) AS total_views,
    COUNT(DISTINCT session_hash) AS total_sessions,
    SUM(CASE WHEN event_type = 'whatsapp_click' THEN 1 ELSE 0 END) AS total_clicks,
    COUNT(DISTINCT CASE WHEN event_type = 'whatsapp_click' THEN session_hash ELSE NULL END) AS unique_clickers
    FROM lp_whatsapp_events WHERE {$whereSql}");
$stmtKpi->execute($params);
$kpi = $stmtKpi->fetch() ?: ['total_views' => 0, 'total_sessions' => 0, 'total_clicks' => 0, 'unique_clickers' => 0];

$totalViews    = (int)$kpi['total_views'];
$totalSessions = (int)$kpi['total_sessions'];
$totalClicks   = (int)$kpi['total_clicks'];
$ctr           = $totalViews > 0 ? ($totalClicks / $totalViews) * 100 : 0.0;

// 2. Investimento manual no período
$spendWhere = ["period_end >= ? AND period_start <= ?"];
$spendParams = [$startDate, $endDate];
if ($filterCamp !== '' && $filterCamp !== '__organic__') {
    $spendWhere[] = "(campaign_name = ? OR campaign_name = 'Geral')";
    $spendParams[] = $filterCamp;
}
$stmtSpendTotal = $pdo->prepare("SELECT COALESCE(SUM(amount_brl), 0) FROM lp_whatsapp_ad_spend WHERE " . implode(' AND ', $spendWhere));
$stmtSpendTotal->execute($spendParams);
$totalSpend = (float)$stmtSpendTotal->fetchColumn();

$costPerClick = ($totalSpend > 0 && $totalClicks > 0) ? ($totalSpend / $totalClicks) : null;
$costPerView  = ($totalSpend > 0 && $totalViews > 0) ? ($totalSpend / $totalViews) : null;

// 3. Lista de campanhas para o filtro
$campaignsList = $pdo->query("SELECT DISTINCT utm_campaign FROM lp_whatsapp_events WHERE utm_campaign <> '' ORDER BY utm_campaign ASC")->fetchAll(PDO::FETCH_COLUMN);

// 4. Evolução diária / semanal / mensal
if ($granularity === 'weekly') {
    $periodExpr = "DATE_FORMAT(created_at, '%x-S%v')";
} elseif ($granularity === 'monthly') {
    $periodExpr = "DATE_FORMAT(created_at, '%Y-%m')";
} else {
    $periodExpr = "DATE(created_at)";
}
$stmtEvo = $pdo->prepare("SELECT {$periodExpr} AS periodo,
    SUM(CASE WHEN event_type = 'page_view' THEN 1 ELSE 0 END) AS views,
    COUNT(DISTINCT session_hash) AS sessions,
    SUM(CASE WHEN event_type = 'whatsapp_click' THEN 1 ELSE 0 END) AS clicks
    FROM lp_whatsapp_events
    WHERE {$whereSql}
    GROUP BY periodo
    ORDER BY periodo DESC
    LIMIT 31");
$stmtEvo->execute($params);
$evolution = $stmtEvo->fetchAll();

// 5. Origem do tráfego
$stmtSources = $pdo->prepare("SELECT
    COALESCE(NULLIF(utm_source, ''), 'Direto / Orgânico') AS src,
    COALESCE(NULLIF(utm_medium, ''), '-') AS med,
    SUM(CASE WHEN event_type = 'page_view' THEN 1 ELSE 0 END) AS views,
    SUM(CASE WHEN event_type = 'whatsapp_click' THEN 1 ELSE 0 END) AS clicks
    FROM lp_whatsapp_events WHERE {$whereSql}
    GROUP BY src, med
    ORDER BY clicks DESC, views DESC
    LIMIT 15");
$stmtSources->execute($params);
$trafficSources = $stmtSources->fetchAll();

// 6. Dispositivos
$stmtDevices = $pdo->prepare("SELECT device_type,
    SUM(CASE WHEN event_type = 'page_view' THEN 1 ELSE 0 END) AS views,
    SUM(CASE WHEN event_type = 'whatsapp_click' THEN 1 ELSE 0 END) AS clicks
    FROM lp_whatsapp_events WHERE {$whereSql}
    GROUP BY device_type
    ORDER BY views DESC");
$stmtDevices->execute($params);
$devices = $stmtDevices->fetchAll();

// 7. Posição dos botões
$stmtPos = $pdo->prepare("SELECT button_position, COUNT(*) AS clicks
    FROM lp_whatsapp_events
    WHERE {$whereSql} AND event_type = 'whatsapp_click'
    GROUP BY button_position
    ORDER BY clicks DESC");
$stmtPos->execute($params);
$positions = $stmtPos->fetchAll();

// 8. Top Campanhas
$stmtTopCamp = $pdo->prepare("SELECT
    COALESCE(NULLIF(utm_campaign, ''), 'Sem UTM (Orgânico/Direto)') AS campaign,
    SUM(CASE WHEN event_type = 'page_view' THEN 1 ELSE 0 END) AS views,
    SUM(CASE WHEN event_type = 'whatsapp_click' THEN 1 ELSE 0 END) AS clicks
    FROM lp_whatsapp_events WHERE {$whereSql}
    GROUP BY campaign
    ORDER BY clicks DESC, views DESC
    LIMIT 15");
$stmtTopCamp->execute($params);
$topCampaigns = $stmtTopCamp->fetchAll();

// 9. Top Conjuntos de Anúncios (Adsets)
$stmtAdsets = $pdo->prepare("SELECT
    COALESCE(NULLIF(utm_term, ''), NULLIF(adset_id, ''), 'Não informado') AS adset_label,
    adset_id,
    SUM(CASE WHEN event_type = 'page_view' THEN 1 ELSE 0 END) AS views,
    SUM(CASE WHEN event_type = 'whatsapp_click' THEN 1 ELSE 0 END) AS clicks
    FROM lp_whatsapp_events WHERE {$whereSql} AND (utm_term <> '' OR adset_id <> '')
    GROUP BY adset_label, adset_id
    ORDER BY clicks DESC, views DESC
    LIMIT 15");
$stmtAdsets->execute($params);
$topAdsets = $stmtAdsets->fetchAll();

// 10. Top Criativos (Ads)
$stmtAds = $pdo->prepare("SELECT
    COALESCE(NULLIF(utm_content, ''), NULLIF(ad_id, ''), 'Não informado') AS ad_label,
    ad_id,
    placement,
    SUM(CASE WHEN event_type = 'page_view' THEN 1 ELSE 0 END) AS views,
    SUM(CASE WHEN event_type = 'whatsapp_click' THEN 1 ELSE 0 END) AS clicks
    FROM lp_whatsapp_events WHERE {$whereSql} AND (utm_content <> '' OR ad_id <> '')
    GROUP BY ad_label, ad_id, placement
    ORDER BY clicks DESC, views DESC
    LIMIT 15");
$stmtAds->execute($params);
$topAds = $stmtAds->fetchAll();

// 11. Histórico de investimentos manuais
$spendHistory = $pdo->query("SELECT * FROM lp_whatsapp_ad_spend ORDER BY period_end DESC, id DESC LIMIT 20")->fetchAll();

$marketingSettings = MarketingTracker::getSettings($pdo);

$posLabels = [
    'hero' => 'Hero (Topo)',
    'benefits' => 'Benefícios',
    'about' => 'Conheça o ISP',
    'final_cta' => 'Chamada Final',
    'sticky_mobile' => 'Botão Fixo Mobile'
];

require_once 'includes/header.php';
?>

<div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
    <div>
        <h2 style="margin: 0; color: #03045e; font-size: 1.45rem;">
            <i class="fab fa-whatsapp" style="color: #16a34a; margin-right: 0.45rem;"></i>
            Marketing e Captação — Grupo WhatsApp
        </h2>
        <p style="margin: 0.35rem 0 0; color: #555; font-size: 0.9rem;">
            Métricas reais da Landing Page <a href="/grupo-whatsapp" target="_blank" style="color: #ff8000; font-weight: 600;">/grupo-whatsapp</a> (dados coletados somente mediante consentimento LGPD).
        </p>
    </div>
    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
        <a href="export_marketing_whatsapp_csv.php?<?= htmlspecialchars(http_build_query(['start_date' => $startDate, 'end_date' => $endDate, 'campaign' => $filterCamp])) ?>" class="btn btn-success btn-sm">
            <i class="fas fa-file-csv"></i> Exportar CSV
        </a>
        <a href="marketing-pixels.php" class="btn btn-secondary btn-sm">
            <i class="fas fa-bullseye"></i> Configurar Pixel (ID: <?= htmlspecialchars($marketingSettings['meta_pixel_id'] ?: 'Pendente') ?>)
        </a>
    </div>
</div>

<!-- Nota Metodológica Transparente -->
<div class="alert alert-warning" style="display: flex; align-items: flex-start; gap: 0.75rem;">
    <i class="fas fa-info-circle" style="margin-top: 3px;"></i>
    <div>
        <strong>Transparência de Métricas:</strong> O evento <code>WhatsAppGroupClick</code> mede exclusivamente a <strong>intenção de ingresso demonstrada pelo clique</strong> no botão da Landing Page. Cliques <strong>não equivalem</strong> automaticamente a novos integrantes confirmados no grupo do WhatsApp. Visitantes que rejeitarem cookies analíticos e publicitários continuam acessando o grupo normalmente sem registro de rastreamento.
    </div>
</div>

<!-- Filtros -->
<div class="card" style="padding: 1rem 1.25rem;">
    <form method="GET" action="marketing-whatsapp.php" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 0.85rem; align-items: end;">
        <div>
            <label style="font-size: 0.8rem; font-weight: 600; display: block; margin-bottom: 0.25rem;">Data inicial</label>
            <input type="date" name="start_date" class="form-control" value="<?= htmlspecialchars($startDate) ?>">
        </div>
        <div>
            <label style="font-size: 0.8rem; font-weight: 600; display: block; margin-bottom: 0.25rem;">Data final</label>
            <input type="date" name="end_date" class="form-control" value="<?= htmlspecialchars($endDate) ?>">
        </div>
        <div>
            <label style="font-size: 0.8rem; font-weight: 600; display: block; margin-bottom: 0.25rem;">Campanha (utm_campaign)</label>
            <select name="campaign" class="form-control">
                <option value="">Todas as campanhas</option>
                <option value="__organic__" <?= $filterCamp === '__organic__' ? 'selected' : '' ?>>Sem UTM (Orgânico / Direto)</option>
                <?php foreach ($campaignsList as $cName): ?>
                    <option value="<?= htmlspecialchars($cName) ?>" <?= $filterCamp === $cName ? 'selected' : '' ?>><?= htmlspecialchars($cName) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label style="font-size: 0.8rem; font-weight: 600; display: block; margin-bottom: 0.25rem;">Agrupamento temporal</label>
            <select name="granularity" class="form-control">
                <option value="daily" <?= $granularity === 'daily' ? 'selected' : '' ?>>Diário</option>
                <option value="weekly" <?= $granularity === 'weekly' ? 'selected' : '' ?>>Semanal</option>
                <option value="monthly" <?= $granularity === 'monthly' ? 'selected' : '' ?>>Mensal</option>
            </select>
        </div>
        <div>
            <button type="submit" class="btn" style="width: 100%; justify-content: center;">
                <i class="fas fa-filter"></i> Aplicar Filtros
            </button>
        </div>
    </form>
</div>

<!-- KPIs Principais -->
<div class="grid-cards">
    <div class="stat-card" style="border-left-color: #03045e;">
        <h3>Visualizações da LP</h3>
        <p class="val"><?= number_format($totalViews, 0, ',', '.') ?></p>
        <small style="color: #666;">Eventos <code>page_view</code> registrados</small>
    </div>
    <div class="stat-card" style="border-left-color: #17a2b8;">
        <h3>Sessões Únicas</h3>
        <p class="val" style="color: #17a2b8;"><?= number_format($totalSessions, 0, ',', '.') ?></p>
        <small style="color: #666;">Por hash anônimo de sessão</small>
    </div>
    <div class="stat-card" style="border-left-color: #16a34a;">
        <h3>Cliques no WhatsApp</h3>
        <p class="val" style="color: #16a34a;"><?= number_format($totalClicks, 0, ',', '.') ?></p>
        <small style="color: #666;"><?= number_format((int)$kpi['unique_clickers'], 0, ',', '.') ?> sessões com clique</small>
    </div>
    <div class="stat-card" style="border-left-color: #ff8000;">
        <h3>Taxa de Cliques (CTR)</h3>
        <p class="val" style="color: #ff8000;"><?= number_format($ctr, 1, ',', '.') ?>%</p>
        <small style="color: #666;">Cliques ÷ Visualizações da LP</small>
    </div>
    <div class="stat-card" style="border-left-color: #6f42c1;">
        <h3>Custo por Clique (WhatsApp)</h3>
        <p class="val" style="color: #6f42c1; font-size: 1.45rem;">
            <?= $costPerClick !== null ? 'R$ ' . number_format($costPerClick, 2, ',', '.') : '—' ?>
        </p>
        <small style="color: #666;">
            Investido: R$ <?= number_format($totalSpend, 2, ',', '.') ?>
            <?= $costPerView !== null ? ' • CPV: R$ ' . number_format($costPerView, 2, ',', '.') : '' ?>
        </small>
    </div>
</div>

<!-- Posição dos Botões + Dispositivos -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1.5rem; margin-bottom: 1.5rem;">
    <div class="card" style="margin-bottom: 0;">
        <h3 style="margin-top: 0; color: #03045e; font-size: 1.05rem;">Cliques por Posição do Botão</h3>
        <table class="table">
            <thead>
                <tr>
                    <th>Posição</th>
                    <th>Cliques</th>
                    <th>Participação</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($positions)): ?>
                    <tr><td colspan="3" style="text-align: center; color: #777;">Nenhum clique registrado no período.</td></tr>
                <?php else: foreach ($positions as $p):
                    $pct = $totalClicks > 0 ? ($p['clicks'] / $totalClicks) * 100 : 0;
                    $label = $posLabels[$p['button_position']] ?? $p['button_position'];
                ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($label) ?></strong> <small style="color: #888;">(<?= htmlspecialchars($p['button_position']) ?>)</small></td>
                        <td><?= number_format((int)$p['clicks'], 0, ',', '.') ?></td>
                        <td><?= number_format($pct, 1, ',', '.') ?>%</td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <div class="card" style="margin-bottom: 0;">
        <h3 style="margin-top: 0; color: #03045e; font-size: 1.05rem;">Distribuição por Dispositivo</h3>
        <table class="table">
            <thead>
                <tr>
                    <th>Dispositivo</th>
                    <th>Visualizações</th>
                    <th>Cliques</th>
                    <th>CTR</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($devices)): ?>
                    <tr><td colspan="4" style="text-align: center; color: #777;">Sem dados no período.</td></tr>
                <?php else: foreach ($devices as $d):
                    $dCtr = $d['views'] > 0 ? ($d['clicks'] / $d['views']) * 100 : 0;
                ?>
                    <tr>
                        <td style="text-transform: capitalize; font-weight: 600;"><?= htmlspecialchars($d['device_type']) ?></td>
                        <td><?= number_format((int)$d['views'], 0, ',', '.') ?></td>
                        <td><?= number_format((int)$d['clicks'], 0, ',', '.') ?></td>
                        <td><?= number_format($dCtr, 1, ',', '.') ?>%</td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Origem do Tráfego + Campanhas -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 1.5rem; margin-bottom: 1.5rem;">
    <div class="card" style="margin-bottom: 0;">
        <h3 style="margin-top: 0; color: #03045e; font-size: 1.05rem;">Origem do Tráfego (utm_source / utm_medium)</h3>
        <table class="table">
            <thead>
                <tr>
                    <th>Origem / Meio</th>
                    <th>Views</th>
                    <th>Cliques</th>
                    <th>CTR</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($trafficSources)): ?>
                    <tr><td colspan="4" style="text-align: center; color: #777;">Sem dados no período.</td></tr>
                <?php else: foreach ($trafficSources as $s):
                    $sCtr = $s['views'] > 0 ? ($s['clicks'] / $s['views']) * 100 : 0;
                ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($s['src']) ?></strong> / <span style="color: #666;"><?= htmlspecialchars($s['med']) ?></span></td>
                        <td><?= number_format((int)$s['views'], 0, ',', '.') ?></td>
                        <td><?= number_format((int)$s['clicks'], 0, ',', '.') ?></td>
                        <td><?= number_format($sCtr, 1, ',', '.') ?>%</td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <div class="card" style="margin-bottom: 0;">
        <h3 style="margin-top: 0; color: #03045e; font-size: 1.05rem;">Campanhas com Melhor Desempenho</h3>
        <table class="table">
            <thead>
                <tr>
                    <th>Campanha</th>
                    <th>Views</th>
                    <th>Cliques</th>
                    <th>CTR</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($topCampaigns)): ?>
                    <tr><td colspan="4" style="text-align: center; color: #777;">Sem dados no período.</td></tr>
                <?php else: foreach ($topCampaigns as $tc):
                    $tcCtr = $tc['views'] > 0 ? ($tc['clicks'] / $tc['views']) * 100 : 0;
                ?>
                    <tr>
                        <td><?= htmlspecialchars($tc['campaign']) ?></td>
                        <td><?= number_format((int)$tc['views'], 0, ',', '.') ?></td>
                        <td><strong><?= number_format((int)$tc['clicks'], 0, ',', '.') ?></strong></td>
                        <td><?= number_format($tcCtr, 1, ',', '.') ?>%</td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Conjuntos de Anúncios (Adsets) e Criativos (Ads) -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 1.5rem; margin-bottom: 1.5rem;">
    <div class="card" style="margin-bottom: 0;">
        <h3 style="margin-top: 0; color: #03045e; font-size: 1.05rem;">Conjuntos de Anúncios (Adsets / utm_term)</h3>
        <table class="table">
            <thead>
                <tr>
                    <th>Conjunto (Adset)</th>
                    <th>Views</th>
                    <th>Cliques</th>
                    <th>CTR</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($topAdsets)): ?>
                    <tr><td colspan="4" style="text-align: center; color: #777;">Nenhum parâmetro <code>adset_id</code> ou <code>utm_term</code> registrado no período.</td></tr>
                <?php else: foreach ($topAdsets as $as):
                    $aCtr = $as['views'] > 0 ? ($as['clicks'] / $as['views']) * 100 : 0;
                ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars($as['adset_label']) ?>
                            <?php if (!empty($as['adset_id']) && $as['adset_id'] !== $as['adset_label']): ?>
                                <br><small style="color: #888;">ID: <?= htmlspecialchars($as['adset_id']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= number_format((int)$as['views'], 0, ',', '.') ?></td>
                        <td><strong><?= number_format((int)$as['clicks'], 0, ',', '.') ?></strong></td>
                        <td><?= number_format($aCtr, 1, ',', '.') ?>%</td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <div class="card" style="margin-bottom: 0;">
        <h3 style="margin-top: 0; color: #03045e; font-size: 1.05rem;">Criativos e Posicionamentos (Ads / utm_content)</h3>
        <table class="table">
            <thead>
                <tr>
                    <th>Criativo / Posicionamento</th>
                    <th>Views</th>
                    <th>Cliques</th>
                    <th>CTR</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($topAds)): ?>
                    <tr><td colspan="4" style="text-align: center; color: #777;">Nenhum parâmetro <code>ad_id</code> ou <code>utm_content</code> registrado no período.</td></tr>
                <?php else: foreach ($topAds as $ad):
                    $adCtr = $ad['views'] > 0 ? ($ad['clicks'] / $ad['views']) * 100 : 0;
                ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars($ad['ad_label']) ?>
                            <?php if (!empty($ad['placement'])): ?>
                                <br><small style="color: #888;">Posicionamento: <?= htmlspecialchars($ad['placement']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= number_format((int)$ad['views'], 0, ',', '.') ?></td>
                        <td><strong><?= number_format((int)$ad['clicks'], 0, ',', '.') ?></strong></td>
                        <td><?= number_format($adCtr, 1, ',', '.') ?>%</td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Evolução Temporal -->
<div class="card">
    <h3 style="margin-top: 0; color: #03045e; font-size: 1.05rem;">
        Evolução <?= $granularity === 'weekly' ? 'Semanal' : ($granularity === 'monthly' ? 'Mensal' : 'Diária') ?>
    </h3>
    <table class="table">
        <thead>
            <tr>
                <th>Período</th>
                <th>Visualizações</th>
                <th>Sessões</th>
                <th>Cliques no WhatsApp</th>
                <th>CTR</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($evolution)): ?>
                <tr><td colspan="5" style="text-align: center; color: #777;">Nenhum evento registrado no período selecionado.</td></tr>
            <?php else: foreach ($evolution as $row):
                $rCtr = $row['views'] > 0 ? ($row['clicks'] / $row['views']) * 100 : 0;
            ?>
                <tr>
                    <td><strong><?= htmlspecialchars($row['periodo']) ?></strong></td>
                    <td><?= number_format((int)$row['views'], 0, ',', '.') ?></td>
                    <td><?= number_format((int)$row['sessions'], 0, ',', '.') ?></td>
                    <td><strong><?= number_format((int)$row['clicks'], 0, ',', '.') ?></strong></td>
                    <td><?= number_format($rCtr, 1, ',', '.') ?>%</td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<!-- Registro Manual de Investimento em Anúncios -->
<div class="card">
    <h3 style="margin-top: 0; color: #03045e; font-size: 1.1rem;">
        <i class="fas fa-wallet" style="color: #ff8000; margin-right: 0.4rem;"></i>
        Registro Manual de Investimento em Campanhas (Cálculo de CPC WhatsApp e CPV)
    </h3>
    <p style="font-size: 0.88rem; color: #555;">
        Informe manualmente os valores investidos no Meta Ads para calcular automaticamente o <strong>Custo por Clique no WhatsApp</strong> e o <strong>Custo por Visualização da LP</strong> com base nos dados reais do período.
    </p>

    <form method="POST" action="marketing-whatsapp.php?<?= htmlspecialchars(http_build_query(['start_date' => $startDate, 'end_date' => $endDate, 'campaign' => $filterCamp])) ?>" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 0.85rem; align-items: end; margin-bottom: 1.5rem;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_spend">
        <div>
            <label style="font-size: 0.8rem; font-weight: 600; display: block; margin-bottom: 0.25rem;">Campanha (utm_campaign ou Geral)</label>
            <input type="text" name="campaign_name" class="form-control" value="<?= htmlspecialchars($filterCamp && $filterCamp !== '__organic__' ? $filterCamp : 'Geral') ?>" required>
        </div>
        <div>
            <label style="font-size: 0.8rem; font-weight: 600; display: block; margin-bottom: 0.25rem;">Início do período</label>
            <input type="date" name="period_start" class="form-control" value="<?= htmlspecialchars($startDate) ?>" required>
        </div>
        <div>
            <label style="font-size: 0.8rem; font-weight: 600; display: block; margin-bottom: 0.25rem;">Fim do período</label>
            <input type="date" name="period_end" class="form-control" value="<?= htmlspecialchars($endDate) ?>" required>
        </div>
        <div>
            <label style="font-size: 0.8rem; font-weight: 600; display: block; margin-bottom: 0.25rem;">Valor investido (R$)</label>
            <input type="text" name="amount_brl" class="form-control" placeholder="Ex: 150,00" required>
        </div>
        <div>
            <label style="font-size: 0.8rem; font-weight: 600; display: block; margin-bottom: 0.25rem;">Observações</label>
            <input type="text" name="notes" class="form-control" placeholder="Opcional">
        </div>
        <div>
            <button type="submit" class="btn btn-success" style="width: 100%; justify-content: center;">
                <i class="fas fa-plus"></i> Registrar Valor
            </button>
        </div>
    </form>

    <?php if (!empty($spendHistory)): ?>
    <table class="table">
        <thead>
            <tr>
                <th>Campanha</th>
                <th>Período</th>
                <th>Investimento</th>
                <th>Observações</th>
                <th style="text-align: right;">Ação</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($spendHistory as $sp): ?>
            <tr>
                <td><strong><?= htmlspecialchars($sp['campaign_name']) ?></strong></td>
                <td><?= date('d/m/Y', strtotime($sp['period_start'])) ?> a <?= date('d/m/Y', strtotime($sp['period_end'])) ?></td>
                <td>R$ <?= number_format((float)$sp['amount_brl'], 2, ',', '.') ?></td>
                <td><?= htmlspecialchars($sp['notes'] ?: '-') ?></td>
                <td style="text-align: right;">
                    <form method="POST" action="marketing-whatsapp.php" style="display: inline;" onsubmit="return confirm('Remover este registro de investimento?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete_spend">
                        <input type="hidden" name="spend_id" value="<?= (int)$sp['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
