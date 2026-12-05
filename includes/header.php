<?php
require_once __DIR__ . '/../db_config.php';
$site_config = get_config($pdo);

// Sobrescrevendo cores via variáveis CSS inline, se configuradas no BD
$primary = $site_config['theme_color_primary'] ?? '#03045e';
$secondary = $site_config['theme_color_secondary'] ?? '#ff8000';

$tem_depoimentos = $pdo->query("SELECT COUNT(*) FROM depoimentos WHERE active=1")->fetchColumn();

// Buscar itens do menu
$menu_items = $pdo->query("SELECT * FROM menu_items ORDER BY order_index ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <?php if (empty($is_preview_mode)): ?>
    <!-- Google Tag Manager -->
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
    new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
    j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
    'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
    })(window,document,'script','dataLayer','GTM-N66CW53H');</script>
    <!-- End Google Tag Manager -->
    <?php else: ?>
    <meta name="robots" content="noindex, nofollow">
    <?php endif; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php
        $fallback_desc = !empty($site_config['site_description']) ? $site_config['site_description'] : "A melhor plataforma de estudos e cursos para você garantir sua aprovação. Estude com a ISP Preparatórios.";
        $dynamic_desc = $dynamic_desc ?? $fallback_desc;
        $page_title = isset($dynamic_title) ? $dynamic_title . " | ISP Preparatórios" : "ISP Preparatórios | Elite - Concursos Públicos em Caxias, MA";
        $current_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
    ?>
    <title><?= htmlspecialchars($page_title) ?></title>
    <link rel="icon" type="image/png" href="/uploads/favicon.png">
    <link rel="canonical" href="<?= htmlspecialchars($current_url) ?>">
    
    <!-- SEO Meta Tags -->
    <meta name="description" content="<?= htmlspecialchars($dynamic_desc ?? 'ISP Preparatórios — Cursos preparatórios para concursos públicos em Caxias, MA. Aprove-se com nossa metodologia de elite.') ?>">
    <meta name="keywords" content="<?= !empty($dynamic_keywords) ? htmlspecialchars($dynamic_keywords) : 'concurso público, caxias ma, preparatório, educação especial, inclusiva, curso online, curso presencial' ?>">
    
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= htmlspecialchars($current_url) ?>">
    <meta property="og:title" content="<?= htmlspecialchars($page_title) ?>">
    <meta property="og:description" content="<?= htmlspecialchars($dynamic_desc ?? 'ISP Preparatórios — Cursos preparatórios para concursos públicos em Caxias, MA.') ?>">
    <meta property="og:image" content="https://isppreparatorios.com.br/uploads/logo.png">

    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="<?= htmlspecialchars($current_url) ?>">
    <meta property="twitter:title" content="<?= htmlspecialchars($page_title) ?>">
    <meta property="twitter:description" content="<?= htmlspecialchars($dynamic_desc ?? 'ISP Preparatórios — Cursos preparatórios para concursos públicos em Caxias, MA.') ?>">
    <meta property="twitter:image" content="https://isppreparatorios.com.br/uploads/logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="/css/accessibility.css?v=<?= time() ?>">
    <style>
        :root {
            --brand-blue: <?= htmlspecialchars($primary) ?>;
            --brand-orange: <?= htmlspecialchars($secondary) ?>;
            --prism-cyan: <?= htmlspecialchars($primary) ?>80; /* Com transparência */
            --prism-violet: <?= htmlspecialchars($primary) ?>;
            --prism-amber: <?= htmlspecialchars($secondary) ?>80; /* Com transparência */
        }
    </style>
    <?php
    if (empty($is_preview_mode)) {
        require_once __DIR__ . '/MarketingTracker.php';
        echo MarketingTracker::renderHeaderScript($pdo);
    }
    ?>
</head>
<body>
    <?php if (empty($is_preview_mode)): ?>
    <!-- Google Tag Manager (noscript) -->
    <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-N66CW53H"
    height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
    <!-- End Google Tag Manager (noscript) -->
    <?php endif; ?>

    <!-- Skip Navigation (Acessibilidade) -->
    <a href="#main-content" class="skip-link">Pular para o conteúdo principal</a>

    <div class="prism-overlay" aria-hidden="true"></div>

    <nav class="main-header-nav" role="navigation" aria-label="Menu principal">
        <a href="/index.php" style="text-decoration: none;" aria-label="ISP Preparatórios — Página inicial">
            <div class="logo">
                <?php if(file_exists(__DIR__ . '/../uploads/logo.png') || file_exists('uploads/logo.png')): ?>
                    <img src="/uploads/logo.png" alt="Logo ISP Preparatórios">
                <?php else: ?>
                    ISP.
                <?php endif; ?>
            </div>
        </a>
        <button class="mobile-menu-toggle" aria-label="Abrir menu de navegação" aria-expanded="false" style="display: none; cursor: pointer; color: var(--text-primary); background: none; border: none; padding: 8px;">
            <svg viewBox="0 0 24 24" width="30" height="30" fill="currentColor" aria-hidden="true">
                <path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z"/>
            </svg>
        </button>
        <?php
            // Separar itens principais, secundários (dropdown) e botões de destaque
            $primary_items = [];
            $secondary_items = [];
            $button_items = [];
            
            $secondary_labels = ['aulas gratuitas', 'editais', 'apostilas', 'blog', 'dúvidas', 'faq', 'perguntas frequentes'];
            
            foreach($menu_items as $item) {
                if ($item['label'] === 'Depoimentos' && $tem_depoimentos == 0) continue;
                
                if (!empty($item['is_button'])) {
                    $button_items[] = $item;
                } elseif (in_array(mb_strtolower(trim($item['label'])), $secondary_labels)) {
                    $secondary_items[] = $item;
                } else {
                    $primary_items[] = $item;
                }
            }
        ?>
        <div class="nav-links" role="menubar" id="primary-navigation">
            <?php foreach($primary_items as $item): ?>
                <?php 
                    $target = $item['target_blank'] ? 'target="_blank" rel="noopener noreferrer"' : '';
                    $label = $item['label'] === 'Banco de Questões' ? 'Questões' : $item['label'];
                    $aria = $item['target_blank'] ? 'aria-label="' . htmlspecialchars($label) . ' - abre em nova aba"' : '';
                ?>
                <a href="<?= htmlspecialchars($item['url']) ?>" <?= $target ?> role="menuitem" <?= $aria ?>><?= htmlspecialchars($label) ?></a>
            <?php endforeach; ?>

            <?php if(!empty($secondary_items)): ?>
                <!-- Dropdown Mais Recursos (Acessível) -->
                <div class="nav-dropdown" role="none">
                    <button type="button" class="nav-dropdown-toggle" id="nav-more-toggle" aria-haspopup="true" aria-expanded="false" aria-controls="nav-more-menu">
                        <span>Mais</span>
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor" aria-hidden="true"><path d="M7 10l5 5 5-5z"/></svg>
                    </button>
                    <div id="nav-more-menu" class="nav-dropdown-menu" role="menu" aria-labelledby="nav-more-toggle">
                        <?php foreach($secondary_items as $item): ?>
                            <?php 
                                $target = $item['target_blank'] ? 'target="_blank" rel="noopener noreferrer"' : '';
                                $aria = $item['target_blank'] ? 'aria-label="' . htmlspecialchars($item['label']) . ' - abre em nova aba"' : '';
                            ?>
                            <a href="<?= htmlspecialchars($item['url']) ?>" <?= $target ?> role="menuitem" <?= $aria ?>><?= htmlspecialchars($item['label']) ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php foreach($button_items as $item): ?>
                <?php 
                    $is_aluno = (stripos($item['label'], 'aluno') !== false);
                    $btn_class = $is_aluno ? 'nav-btn-aluno' : 'nav-btn-alt';
                    $btn_label = $is_aluno ? 'Área do Aluno' : $item['label'];
                    $target = $item['target_blank'] ? 'target="_blank" rel="noopener noreferrer"' : '';
                    $aria = $item['target_blank'] ? 'aria-label="' . htmlspecialchars($btn_label) . ' - abre em nova aba"' : '';
                ?>
                <a href="<?= htmlspecialchars($item['url']) ?>" class="<?= $btn_class ?>" <?= $target ?> role="menuitem" <?= $aria ?>>
                    <?php if($is_aluno): ?>
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true" style="margin-right: 4px;"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
                    <?php endif; ?>
                    <?= htmlspecialchars($btn_label) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </nav>

    <!-- Widget de Acessibilidade -->
    <div id="accessibility-widget" class="a11y-widget" role="complementary" aria-label="Opções de acessibilidade">
        <button id="a11y-toggle" class="a11y-toggle-btn" aria-label="Abrir opções de acessibilidade" aria-expanded="false" title="Acessibilidade">
            <svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor" aria-hidden="true">
                <path d="M12 2c1.1 0 2 .9 2 2s-.9 2-2 2-2-.9-2-2 .9-2 2-2zm9 7h-6v13h-2v-6h-2v6H9V9H3V7h18v2z"/>
            </svg>
        </button>
        <div id="a11y-panel" class="a11y-panel" role="dialog" aria-label="Painel de acessibilidade" aria-hidden="true">
            <h3>Acessibilidade</h3>
            <div class="a11y-option">
                <span>Tamanho do texto</span>
                <div class="a11y-controls">
                    <button onclick="changeFontSize(-1)" aria-label="Diminuir tamanho do texto" title="Diminuir texto">A-</button>
                    <button onclick="changeFontSize(0)" aria-label="Tamanho padrão do texto" title="Tamanho padrão">A</button>
                    <button onclick="changeFontSize(1)" aria-label="Aumentar tamanho do texto" title="Aumentar texto">A+</button>
                </div>
            </div>
            <div class="a11y-option">
                <span>Alto contraste</span>
                <button onclick="toggleHighContrast()" id="btn-contrast" aria-label="Ativar alto contraste" title="Alto contraste">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2" fill="none"/><path d="M12 2a10 10 0 0 1 0 20V2z"/></svg>
                </button>
            </div>
            <div class="a11y-option">
                <span>Destacar links</span>
                <button onclick="toggleLinkHighlight()" id="btn-links" aria-label="Destacar links na página" title="Destacar links">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M3.9 12c0-1.71 1.39-3.1 3.1-3.1h4V7H7c-2.76 0-5 2.24-5 5s2.24 5 5 5h4v-1.9H7c-1.71 0-3.1-1.39-3.1-3.1zM8 13h8v-2H8v2zm9-6h-4v1.9h4c1.71 0 3.1 1.39 3.1 3.1s-1.39 3.1-3.1 3.1h-4V17h4c2.76 0 5-2.24 5-5s-2.24-5-5-5z"/></svg>
                </button>
            </div>
            <div class="a11y-option">
                <span>Fonte legível</span>
                <button onclick="toggleReadableFont()" id="btn-font" aria-label="Ativar fonte mais legível" title="Fonte legível">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M9.93 13.5h4.14L12 7.98 9.93 13.5zM20 2H4c-1.1 0-2 .9-2 2v16c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm-4.05 16.5-1.14-3H9.17l-1.12 3H5.96l5.11-13h1.86l5.11 13h-2.09z"/></svg>
                </button>
            </div>
        </div>
    </div>

    <main id="main-content" role="main">
