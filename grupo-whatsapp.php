<?php
/**
 * Landing Page de Captação — Comunidade Gratuita de Estudos no WhatsApp
 * URL oficial: https://isppreparatorios.com.br/grupo-whatsapp
 * ISP Preparatórios
 */

// Cabeçalhos de segurança HTTP (compatíveis com Meta Pixel e GA4 após consentimento)
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

require_once __DIR__ . '/db_config.php';
require_once __DIR__ . '/includes/MarketingTracker.php';

if (isset($pdo) && $pdo instanceof PDO) {
    $marketingSettings = MarketingTracker::getSettings($pdo);
} else {
    $envPx = trim((string)(getenv('META_PIXEL_ID') ?: ''));
    $marketingSettings = [
        'meta_pixel_enabled'   => 1,
        'meta_pixel_id'        => $envPx !== '' ? $envPx : '854510411013557',
        'meta_test_event_code' => '',
        'ga4_measurement_id'   => trim((string)(getenv('GA4_MEASUREMENT_ID') ?: '')),
        'gtm_container_id'     => trim((string)(getenv('GTM_CONTAINER_ID') ?: 'GTM-N66CW53H')),
        'debug_mode'           => 0
    ];
}
$siteConfig = [];
try {
    if (isset($pdo)) {
        $siteConfig = get_config($pdo) ?: [];
    }
} catch (Exception $e) {
    $siteConfig = [];
}

$whatsappGroupUrl = 'https://chat.whatsapp.com/Ev0hvWMbM7cC0kvve9HhRF';
$canonicalUrl     = 'https://isppreparatorios.com.br/grupo-whatsapp';
$ogImageUrl       = 'https://isppreparatorios.com.br/img/lp-whatsapp/og-grupo-whatsapp.png';
$instagramUrl     = !empty($siteConfig['instagram']) ? $siteConfig['instagram'] : 'https://www.instagram.com/isppreparatorios/';
$youtubeUrl       = !empty($siteConfig['youtube']) ? $siteConfig['youtube'] : 'https://www.youtube.com/@ISPPreparat%C3%B3rios';

$cssVersion = file_exists(__DIR__ . '/css/lp-whatsapp.css') ? filemtime(__DIR__ . '/css/lp-whatsapp.css') : time();
$jsVersion  = file_exists(__DIR__ . '/js/lp-whatsapp.js') ? filemtime(__DIR__ . '/js/lp-whatsapp.js') : time();

$lpTrackerConfig = [
    'metaPixelEnabled'  => !empty($marketingSettings['meta_pixel_enabled']) && !empty($marketingSettings['meta_pixel_id']),
    'metaPixelId'       => preg_replace('/[^0-9]/', '', (string)($marketingSettings['meta_pixel_id'] ?? '')),
    'metaTestEventCode' => (string)($marketingSettings['meta_test_event_code'] ?? ''),
    'ga4MeasurementId'  => (string)($marketingSettings['ga4_measurement_id'] ?? ''),
    'gtmContainerId'    => (string)($marketingSettings['gtm_container_id'] ?? 'GTM-N66CW53H'),
    'debugMode'         => !empty($marketingSettings['debug_mode']),
    'trackEndpoint'     => '/ajax_lp_whatsapp_track.php'
];

// Ícone SVG oficial do WhatsApp reutilizável (decorativo com aria-hidden="true")
$whatsappSvg = '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 0 0-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413Z"/></svg>';

$faqItems = [
    [
        'q' => 'Preciso pagar para participar do grupo?',
        'a' => 'Não. A participação na comunidade de WhatsApp do ISP Preparatórios é gratuita.'
    ],
    [
        'q' => 'Preciso estar matriculado em algum curso?',
        'a' => 'Não. O grupo está aberto aos interessados em concursos públicos da Educação.'
    ],
    [
        'q' => 'Quais concursos são divulgados?',
        'a' => 'Principalmente concursos da Educação do Maranhão, Piauí, Ceará e oportunidades nacionais.'
    ],
    [
        'q' => 'O grupo disponibiliza materiais e aulas gratuitas?',
        'a' => 'Sim. São divulgados materiais, questões, aulas e revisões gratuitas conforme a programação do ISP Preparatórios.'
    ],
    [
        'q' => 'Todos os cursos do ISP são gratuitos?',
        'a' => 'Não. A comunidade é gratuita, mas também divulgamos cursos, preparatórios, produtos e serviços pagos de participação opcional.'
    ],
    [
        'q' => 'Posso sair do grupo quando desejar?',
        'a' => 'Sim. A participação é voluntária e você pode sair a qualquer momento.'
    ],
    [
        'q' => 'Meu número de telefone ficará visível?',
        'a' => 'Em grupos convencionais de WhatsApp, seu número de telefone poderá ficar visível para outros participantes, conforme as regras e configurações da plataforma.'
    ]
];

$faqSchemaEntities = [];
foreach ($faqItems as $item) {
    $faqSchemaEntities[] = [
        '@type' => 'Question',
        'name' => $item['q'],
        'acceptedAnswer' => [
            '@type' => 'Answer',
            'text' => $item['a']
        ]
    ];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grupo Gratuito de Concursos para Professores | ISP Preparatórios</title>
    <meta name="description" content="Participe gratuitamente do grupo de WhatsApp do ISP Preparatórios e acompanhe concursos da Educação, aulas, questões, materiais de estudo e oportunidades.">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="icon" type="image/png" href="/uploads/favicon.png">
    <link rel="apple-touch-icon" href="/img/lp-whatsapp/logo-isp.png">

    <!-- Open Graph / Facebook / WhatsApp -->
    <meta property="og:locale" content="pt_BR">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="ISP Preparatórios">
    <meta property="og:url" content="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:title" content="Grupo Gratuito de Concursos para Professores | ISP Preparatórios">
    <meta property="og:description" content="Participe gratuitamente do grupo de WhatsApp do ISP Preparatórios e acompanhe concursos da Educação, aulas, questões, materiais de estudo e oportunidades.">
    <meta property="og:image" content="<?= htmlspecialchars($ogImageUrl, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:image:type" content="image/png">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="Comunidade Gratuita de Estudos — Concursos públicos da Educação — ISP Preparatórios">

    <!-- Twitter / X -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Grupo Gratuito de Concursos para Professores | ISP Preparatórios">
    <meta name="twitter:description" content="Participe gratuitamente do grupo de WhatsApp do ISP Preparatórios e acompanhe concursos da Educação, aulas, questões, materiais de estudo e oportunidades.">
    <meta name="twitter:image" content="<?= htmlspecialchars($ogImageUrl, ENT_QUOTES, 'UTF-8') ?>">

    <!-- Performance: Preconnect Google Fonts + Preload do recurso visual principal -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/lp-whatsapp.css?v=<?= $cssVersion ?>">

    <!-- Dados Estruturados (SEO) -->
    <script type="application/ld+json">
    <?= json_encode([
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'WebPage',
                'url' => $canonicalUrl,
                'name' => 'Grupo Gratuito de Concursos para Professores | ISP Preparatórios',
                'description' => 'Participe gratuitamente do grupo de WhatsApp do ISP Preparatórios e acompanhe concursos da Educação, aulas, questões, materiais de estudo e oportunidades.',
                'inLanguage' => 'pt-BR',
                'publisher' => [
                    '@type' => 'EducationalOrganization',
                    'name' => 'ISP Preparatórios',
                    'url' => 'https://isppreparatorios.com.br/',
                    'logo' => 'https://isppreparatorios.com.br/img/lp-whatsapp/logo-isp.png'
                ]
            ],
            [
                '@type' => 'FAQPage',
                'mainEntity' => $faqSchemaEntities
            ]
        ]
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>
    </script>

    <!-- Configuração segura para rastreamento condicionado ao consentimento LGPD -->
    <script>
        window.ISP_LP_WHATSAPP_CONFIG = <?= json_encode($lpTrackerConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    </script>
</head>
<body>
    <a href="#conteudo-principal" class="skip-link">Pular para o conteúdo principal</a>

    <!-- Cabeçalho limpo e focado -->
    <header class="lp-header" role="banner">
        <div class="lp-container lp-header-inner">
            <a href="https://isppreparatorios.com.br/" class="lp-brand" aria-label="ISP Preparatórios — Voltar ao site institucional">
                <picture>
                    <source srcset="/img/lp-whatsapp/logo-isp.webp" type="image/webp">
                    <img src="/img/lp-whatsapp/logo-isp.png" alt="Logotipo oficial do ISP Preparatórios" width="42" height="42" class="lp-brand-logo" decoding="async">
                </picture>
                <span class="lp-brand-text">
                    <span class="lp-brand-name">ISP Preparatórios</span>
                    <span class="lp-brand-sub">Concursos da Educação</span>
                </span>
            </a>

            <div class="lp-header-badge" aria-label="Comunidade gratuita de estudos no WhatsApp">
                <span class="lp-header-dot" aria-hidden="true"></span>
                <span>Comunidade Gratuita no WhatsApp</span>
            </div>
        </div>
    </header>

    <main id="conteudo-principal">
        <!-- =================================================================
             SEÇÃO 1 — HERO SECTION
             ================================================================= -->
        <section class="lp-hero" aria-labelledby="hero-title">
            <div class="lp-container">
                <div class="lp-hero-grid">
                    <div class="lp-hero-content">
                        <span class="lp-eyebrow">COMUNIDADE GRATUITA DE ESTUDOS</span>
                        <h1 id="hero-title">Sua aprovação <span class="accent">começa aqui!</span></h1>
                        <p class="lp-hero-subtitle">
                            Faça parte da comunidade gratuita do ISP Preparatórios e tenha acesso a conteúdos, materiais, questões e informações para sua preparação em concursos públicos da Educação.
                        </p>
                        <p class="lp-hero-region">
                            Fique por dentro das oportunidades do Maranhão, Piauí, Ceará e dos principais concursos nacionais.
                        </p>

                        <div class="lp-hero-cta-wrap">
                            <a id="hero-wa-cta"
                               href="<?= htmlspecialchars($whatsappGroupUrl, ENT_QUOTES, 'UTF-8') ?>"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="wa-cta-btn"
                               data-wa-cta
                               data-wa-position="hero"
                               aria-label="Entrar no grupo gratuito do WhatsApp do ISP Preparatórios (abre em nova aba)">
                                <?= $whatsappSvg ?>
                                <span>ENTRAR NO GRUPO GRATUITO DO WHATSAPP</span>
                            </a>
                            <p class="lp-hero-micro wa-cta-micro">
                                Acesso gratuito • Sem mensalidade • Sem compromisso
                            </p>
                        </div>
                    </div>

                    <div class="lp-hero-visual">
                        <div class="lp-device-frame">
                            <div class="lp-device-bar" aria-hidden="true">
                                <div class="lp-device-dots">
                                    <span class="lp-dot-r"></span>
                                    <span class="lp-dot-y"></span>
                                    <span class="lp-dot-g"></span>
                                </div>
                                <span class="lp-device-url">aluno.isppreparatorios.com.br</span>
                            </div>
                            <div class="lp-device-screen">
                                <picture>
                                    <source srcset="/img/lp-whatsapp/home-aluno.webp" type="image/webp">
                                    <img src="/img/plataforma/home-aluno.png"
                                         alt="Captura de tela real do Ambiente Virtual de Aprendizagem do ISP Preparatórios exibindo cursos, progresso e ferramentas de estudo"
                                         width="960"
                                         height="773"
                                         fetchpriority="high"
                                         decoding="async">
                                </picture>
                            </div>
                        </div>

                        <div class="lp-hero-highlights" aria-label="Destaques da comunidade">
                            <div class="lp-mini-pill">
                                <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M12 2L1 7l11 5 9-4.09V17h2V7L12 2zm-7 9.18V16l7 3.82L19 16v-4.82L12 15l-7-3.82z"/></svg>
                                <span>Foco em Educação</span>
                            </div>
                            <div class="lp-mini-pill">
                                <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/></svg>
                                <span>MA • PI • CE • Nacional</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- =================================================================
             SEÇÃO 2 — BENEFÍCIOS DA COMUNIDADE (6 Cards)
             ================================================================= -->
        <section class="lp-section" id="beneficios" aria-labelledby="beneficios-title">
            <div class="lp-container">
                <div class="lp-section-head">
                    <span class="lp-section-tag">O QUE VOCÊ RECEBE NO GRUPO</span>
                    <h2 id="beneficios-title">Tudo o que você precisa para começar sua preparação</h2>
                </div>

                <div class="lp-benefits-grid">
                    <!-- Benefício 1 -->
                    <article class="lp-benefit-card">
                        <div class="lp-icon-badge" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-5 14H7v-2h7v2zm3-4H7v-2h10v2zm0-4H7V7h10v2z"/></svg>
                        </div>
                        <h3>Notícias e editais de concursos</h3>
                        <p>Receba informações sobre concursos públicos da Educação, editais, inscrições, oportunidades e novidades.</p>
                    </article>

                    <!-- Benefício 2 -->
                    <article class="lp-benefit-card">
                        <div class="lp-icon-badge" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor"><path d="M4 6H2v14c0 1.1.9 2 2 2h14v-2H4V6zm16-4H8c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm-8 12.5v-9l6 4.5-6 4.5z"/></svg>
                        </div>
                        <h3>Aulas e revisões gratuitas</h3>
                        <p>Acompanhe a programação de aulas, revisões e atividades gratuitas disponibilizadas pelo ISP Preparatórios.</p>
                    </article>

                    <!-- Benefício 3 -->
                    <article class="lp-benefit-card">
                        <div class="lp-icon-badge" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor"><path d="M18 2H6c-1.1 0-2 .9-2 2v16c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zM9 4h2v5l-1-.75L9 9V4zm9 16H6V4h1v9l3-2.25L13 13V4h5v16z"/></svg>
                        </div>
                        <h3>Materiais de estudo</h3>
                        <p>Tenha acesso aos materiais pedagógicos e conteúdos de preparação disponibilizados em nossa comunidade.</p>
                    </article>

                    <!-- Benefício 4 -->
                    <article class="lp-benefit-card">
                        <div class="lp-icon-badge" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                        </div>
                        <h3>Banco de questões gratuito</h3>
                        <p>Pratique com questões de concursos públicos e conheça as ferramentas de estudo da plataforma ISP.</p>
                    </article>

                    <!-- Benefício 5 -->
                    <article class="lp-benefit-card">
                        <div class="lp-icon-badge" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor"><path d="M15 1H9v2h6V1zm-4 13h2V8h-2v6zm8.03-6.61l1.42-1.42c-.43-.51-.9-.99-1.41-1.41l-1.42 1.42C16.07 4.74 14.12 4 12 4c-4.97 0-9 4.03-9 9s4.02 9 9 9 9-4.03 9-9c0-2.12-.74-4.07-1.97-5.61zM12 20c-3.87 0-7-3.13-7-7s3.13-7 7-7 7 3.13 7 7-3.13 7-7 7z"/></svg>
                        </div>
                        <h3>Simulados e dicas de estudo</h3>
                        <p>Acompanhe a divulgação de simulados, estratégias de preparação e orientações para melhorar seu desempenho.</p>
                    </article>

                    <!-- Benefício 6 -->
                    <article class="lp-benefit-card">
                        <div class="lp-icon-badge" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor"><path d="M12 22c1.1 0 2-.9 2-2h-4a2 2 0 0 0 2 2zm6-6v-5c0-3.07-1.64-5.64-4.5-6.32V4a1.5 1.5 0 0 0-3 0v.68C7.63 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2z"/></svg>
                        </div>
                        <h3>Oportunidades e novidades</h3>
                        <p>Receba informações sobre novos cursos, intensivos, aulões, apostilas e oportunidades de preparação.</p>
                    </article>
                </div>

                <div class="lp-section-cta">
                    <a href="<?= htmlspecialchars($whatsappGroupUrl, ENT_QUOTES, 'UTF-8') ?>"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="wa-cta-btn"
                       data-wa-cta
                       data-wa-position="benefits"
                       aria-label="Entrar no grupo gratuito do WhatsApp (seção benefícios, abre em nova aba)">
                        <?= $whatsappSvg ?>
                        <span>ENTRAR NO GRUPO GRATUITO DO WHATSAPP</span>
                    </a>
                    <p class="wa-cta-micro">Sem formulário de cadastro • Acesso direto pelo convite oficial</p>
                </div>
            </div>
        </section>

        <!-- =================================================================
             SEÇÃO 3 — PARA QUEM É ESTA COMUNIDADE?
             ================================================================= -->
        <section class="lp-section lp-section-alt" id="para-quem" aria-labelledby="para-quem-title">
            <div class="lp-container">
                <div class="lp-section-head">
                    <span class="lp-section-tag">PÚBLICO-ALVO</span>
                    <h2 id="para-quem-title">Uma comunidade feita para quem deseja conquistar uma vaga na Educação</h2>
                </div>

                <div class="lp-audience-grid">
                    <ul class="lp-audience-list">
                        <li class="lp-audience-item">
                            <span class="lp-audience-check" aria-hidden="true">
                                <svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                            </span>
                            <span>Professores da Educação Básica.</span>
                        </li>
                        <li class="lp-audience-item">
                            <span class="lp-audience-check" aria-hidden="true">
                                <svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                            </span>
                            <span>Pedagogos.</span>
                        </li>
                        <li class="lp-audience-item">
                            <span class="lp-audience-check" aria-hidden="true">
                                <svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                            </span>
                            <span>Estudantes de Pedagogia e demais licenciaturas.</span>
                        </li>
                        <li class="lp-audience-item">
                            <span class="lp-audience-check" aria-hidden="true">
                                <svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                            </span>
                            <span>Professores de Atendimento Educacional Especializado — AEE.</span>
                        </li>
                        <li class="lp-audience-item">
                            <span class="lp-audience-check" aria-hidden="true">
                                <svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                            </span>
                            <span>Profissionais da Educação Especial Inclusiva.</span>
                        </li>
                        <li class="lp-audience-item">
                            <span class="lp-audience-check" aria-hidden="true">
                                <svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                            </span>
                            <span>Candidatos a concursos municipais, estaduais e federais da Educação.</span>
                        </li>
                        <li class="lp-audience-item">
                            <span class="lp-audience-check" aria-hidden="true">
                                <svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                            </span>
                            <span>Profissionais que desejam iniciar ou avançar na carreira pública.</span>
                        </li>
                    </ul>

                    <div class="lp-audience-visual-card">
                        <picture>
                            <source srcset="/img/lp-whatsapp/aula-desktop.webp" type="image/webp">
                            <img src="/img/plataforma/aula-desktop.png"
                                 alt="Captura de tela real da sala de aula virtual do ISP Preparatórios com videoaula e grade organizada de disciplinas"
                                 width="960"
                                 height="703"
                                 loading="lazy"
                                 decoding="async">
                        </picture>
                        <div class="lp-region-strip" aria-label="Abrangência prioritária">
                            <span class="lp-region-chip">Maranhão</span>
                            <span class="lp-region-chip">Piauí</span>
                            <span class="lp-region-chip">Ceará</span>
                            <span class="lp-region-chip">Concursos Nacionais</span>
                        </div>
                        <p class="lp-visual-caption">
                            Conteúdos, notícias de editais e oportunidades pensados para quem estuda para redes municipais, estaduais e federais da Educação.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- =================================================================
             SEÇÃO 4 — CONHEÇA O ISP PREPARATÓRIOS
             ================================================================= -->
        <section class="lp-section" id="conheca-isp" aria-labelledby="conheca-isp-title">
            <div class="lp-container">
                <div class="lp-section-head">
                    <span class="lp-section-tag">CONHEÇA O ISP PREPARATÓRIOS</span>
                    <h2 id="conheca-isp-title">Muito mais do que um grupo de WhatsApp</h2>
                </div>

                <div class="lp-about-intro">
                    <p>
                        O ISP Preparatórios oferece soluções educacionais para candidatos a concursos públicos, integrando aulas, materiais de estudo, recursos tecnológicos e estratégias de preparação.
                    </p>
                    <p>
                        Nossa plataforma foi desenvolvida para proporcionar uma experiência de aprendizagem organizada, dinâmica e direcionada aos desafios dos concursos públicos da Educação.
                    </p>
                </div>

                <div class="lp-features-grid" aria-label="Recursos disponíveis na plataforma ISP Preparatórios">
                    <div class="lp-feature-pill">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                        <span>Banco de questões</span>
                    </div>
                    <div class="lp-feature-pill">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M15 1H9v2h6V1zm-4 13h2V8h-2v6zm8.03-6.61l1.42-1.42c-.43-.51-.9-.99-1.41-1.41l-1.42 1.42C16.07 4.74 14.12 4 12 4c-4.97 0-9 4.03-9 9s4.02 9 9 9 9-4.03 9-9c0-2.12-.74-4.07-1.97-5.61z"/></svg>
                        <span>Simulados personalizados</span>
                    </div>
                    <div class="lp-feature-pill">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M4 6H2v14c0 1.1.9 2 2 2h14v-2H4V6zm16-4H8c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm0 14H8V4h12v12z"/></svg>
                        <span>Flashcards</span>
                    </div>
                    <div class="lp-feature-pill">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm-2 12H6v-2h12v2zm0-3H6V9h12v2zm0-3H6V6h12v2z"/></svg>
                        <span>Tutor com inteligência artificial</span>
                    </div>
                    <div class="lp-feature-pill">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M17 10.5V7c0-.55-.45-1-1-1H4c-.55 0-1 .45-1 1v10c0 .55.45 1 1 1h12c.55 0 1-.45 1-1v-3.5l4 4v-11l-4 4z"/></svg>
                        <span>Aulas ao vivo</span>
                    </div>
                    <div class="lp-feature-pill">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M20 18c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2H4c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2H0v2h24v-2h-4zM4 6h16v10H4V6z"/></svg>
                        <span>Ambiente Virtual de Aprendizagem</span>
                    </div>
                    <div class="lp-feature-pill">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M12 3L1 9l11 6 9-4.91V17h2V9L12 3zm-7 9.18V16l7 3.82L19 16v-3.82L12 16l-7-3.82z"/></svg>
                        <span>Cursos preparatórios</span>
                    </div>
                    <div class="lp-feature-pill">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M14 2H6c-1.1 0-2 .9-2 2v16c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg>
                        <span>Materiais complementares</span>
                    </div>
                </div>

                <!-- Galeria acessível com capturas reais da plataforma -->
                <div class="lp-showcase-box">
                    <div class="lp-showcase-tabs" role="tablist" aria-label="Visualizações reais da plataforma ISP Preparatórios">
                        <button type="button"
                                class="lp-showcase-tab"
                                role="tab"
                                id="tab-questoes"
                                aria-selected="true"
                                aria-controls="panel-questoes"
                                tabindex="0">
                            Banco de Questões
                        </button>
                        <button type="button"
                                class="lp-showcase-tab"
                                role="tab"
                                id="tab-materiais"
                                aria-selected="false"
                                aria-controls="panel-materiais"
                                tabindex="-1">
                            Sala de Aula e Materiais
                        </button>
                        <button type="button"
                                class="lp-showcase-tab"
                                role="tab"
                                id="tab-ava"
                                aria-selected="false"
                                aria-controls="panel-ava"
                                tabindex="-1">
                            Painel do Aluno (AVA)
                        </button>
                    </div>

                    <div id="panel-questoes" class="lp-showcase-panel" role="tabpanel" aria-labelledby="tab-questoes">
                        <picture>
                            <source srcset="/img/lp-whatsapp/lista-exercicios.webp" type="image/webp">
                            <img src="/img/plataforma/lista-exercicios.png"
                                 alt="Captura real do Banco de Questões do ISP Preparatórios com filtros por banca, disciplina e listas de exercícios"
                                 width="960"
                                 height="703"
                                 loading="lazy"
                                 decoding="async">
                        </picture>
                        <p class="lp-showcase-note">Resolução de questões com filtros por banca, disciplina e acompanhamento de desempenho no AVA.</p>
                    </div>

                    <div id="panel-materiais" class="lp-showcase-panel" role="tabpanel" aria-labelledby="tab-materiais" hidden>
                        <picture>
                            <source srcset="/img/lp-whatsapp/aula-desktop-materiais.webp" type="image/webp">
                            <img src="/img/plataforma/aula-desktop-materiais.png"
                                 alt="Captura real da sala de aula virtual do ISP com materiais didáticos complementares integrados"
                                 width="960"
                                 height="633"
                                 loading="lazy"
                                 decoding="async">
                        </picture>
                        <p class="lp-showcase-note">Videoaulas organizadas por módulo acompanhadas de materiais complementares na mesma tela.</p>
                    </div>

                    <div id="panel-ava" class="lp-showcase-panel" role="tabpanel" aria-labelledby="tab-ava" hidden>
                        <picture>
                            <source srcset="/img/lp-whatsapp/home-aluno.webp" type="image/webp">
                            <img src="/img/plataforma/home-aluno.png"
                                 alt="Captura real da tela inicial da Área do Aluno do ISP Preparatórios"
                                 width="960"
                                 height="773"
                                 loading="lazy"
                                 decoding="async">
                        </picture>
                        <p class="lp-showcase-note">Painel central da Área do Aluno (aluno.isppreparatorios.com.br) acessível pelo computador ou celular.</p>
                    </div>
                </div>

                <div class="lp-section-cta">
                    <a href="<?= htmlspecialchars($whatsappGroupUrl, ENT_QUOTES, 'UTF-8') ?>"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="wa-cta-btn"
                       data-wa-cta
                       data-wa-position="about"
                       aria-label="Entrar no grupo gratuito do WhatsApp (seção conheça o ISP, abre em nova aba)">
                        <?= $whatsappSvg ?>
                        <span>ENTRAR NO GRUPO GRATUITO DO WHATSAPP</span>
                    </a>
                    <p class="wa-cta-micro">Os recursos da plataforma variam conforme a modalidade ou plano contratado.</p>
                </div>
            </div>
        </section>

        <!-- =================================================================
             SEÇÃO 5 — COMO PARTICIPAR? (3 Etapas)
             ================================================================= -->
        <section class="lp-section lp-section-alt" id="como-participar" aria-labelledby="como-participar-title">
            <div class="lp-container">
                <div class="lp-section-head">
                    <span class="lp-section-tag">SIMPLES E RÁPIDO</span>
                    <h2 id="como-participar-title">Como participar?</h2>
                </div>

                <ol class="lp-steps-grid" style="list-style: none;">
                    <li class="lp-step-card">
                        <span class="lp-step-num" aria-hidden="true">1</span>
                        <h3>Clique no botão de participação</h3>
                        <p>Toque em qualquer botão verde desta página para abrir o convite oficial do grupo.</p>
                    </li>
                    <li class="lp-step-card">
                        <span class="lp-step-num" aria-hidden="true">2</span>
                        <h3>Abra o WhatsApp e confirme sua entrada no grupo</h3>
                        <p>Confirme o ingresso diretamente no aplicativo ou no WhatsApp Web, sem precisar preencher formulários.</p>
                    </li>
                    <li class="lp-step-card">
                        <span class="lp-step-num" aria-hidden="true">3</span>
                        <h3>Acompanhe os conteúdos, materiais e oportunidades divulgados</h3>
                        <p>Receba notícias de editais, aulas gratuitas, questões e novidades para a sua preparação.</p>
                    </li>
                </ol>
            </div>
        </section>

        <!-- =================================================================
             SEÇÃO 6 — PERGUNTAS FREQUENTES (FAQ Acessível)
             ================================================================= -->
        <section class="lp-section" id="faq" aria-labelledby="faq-title">
            <div class="lp-container">
                <div class="lp-section-head">
                    <span class="lp-section-tag">TIRE SUAS DÚVIDAS</span>
                    <h2 id="faq-title">Perguntas frequentes</h2>
                </div>

                <div class="lp-faq-list">
                    <?php foreach ($faqItems as $item): ?>
                    <details class="lp-faq-item">
                        <summary>
                            <span><?= htmlspecialchars($item['q'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="lp-faq-chevron" aria-hidden="true">
                                <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M7.41 8.59L12 13.17l4.59-4.58L18 10l-6 6-6-6z"/></svg>
                            </span>
                        </summary>
                        <div class="lp-faq-body">
                            <?= htmlspecialchars($item['a'], ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    </details>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- =================================================================
             SEÇÃO 7 — CHAMADA FINAL
             ================================================================= -->
        <section class="lp-final-cta" aria-labelledby="final-cta-title">
            <div class="lp-container">
                <div class="lp-final-box">
                    <span class="lp-eyebrow">COMUNIDADE ABERTA E GRATUITA</span>
                    <h2 id="final-cta-title">Dê o próximo passo rumo à sua aprovação!</h2>
                    <p>
                        Junte-se à comunidade do ISP Preparatórios e acompanhe oportunidades, conteúdos e estratégias para sua preparação em concursos públicos da Educação.
                    </p>
                    <a href="<?= htmlspecialchars($whatsappGroupUrl, ENT_QUOTES, 'UTF-8') ?>"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="wa-cta-btn"
                       data-wa-cta
                       data-wa-position="final_cta"
                       aria-label="Quero participar do grupo gratuito do WhatsApp do ISP Preparatórios (abre em nova aba)">
                        <?= $whatsappSvg ?>
                        <span>QUERO PARTICIPAR DO GRUPO GRATUITO</span>
                    </a>
                    <p class="wa-cta-micro">Acesso gratuito • Sem mensalidade • Sem compromisso</p>
                    <p class="lp-external-note">
                        O ingresso ocorre na plataforma externa WhatsApp, onde seu número de telefone poderá ficar visível aos demais participantes do grupo conforme as regras do aplicativo.
                    </p>
                </div>
            </div>
        </section>
    </main>

    <!-- =====================================================================
         SEÇÃO 8 — RODAPÉ INSTITUCIONAL
         ===================================================================== -->
    <footer class="lp-footer" role="contentinfo">
        <div class="lp-container">
            <div class="lp-footer-grid">
                <div class="lp-footer-brand">
                    <a href="https://isppreparatorios.com.br/" class="lp-brand" aria-label="Site oficial do ISP Preparatórios">
                        <picture>
                            <source srcset="/img/lp-whatsapp/logo-isp.webp" type="image/webp">
                            <img src="/img/lp-whatsapp/logo-isp.png" alt="Logotipo do ISP Preparatórios" width="42" height="42" class="lp-brand-logo" loading="lazy" decoding="async">
                        </picture>
                        <span class="lp-brand-text">
                            <span class="lp-brand-name">ISP Preparatórios</span>
                            <span class="lp-brand-sub">Educação & Concursos Públicos</span>
                        </span>
                    </a>
                    <p class="lp-footer-desc">
                        Preparação especializada para concursos públicos da Educação, com foco em aulas, materiais didáticos e ferramentas tecnológicas de estudo.
                    </p>
                    <p class="lp-footer-cnpj">ISP Preparatórios • CNPJ: 28.335.828/0001-10 • Caxias — MA</p>
                </div>

                <div class="lp-footer-col">
                    <h3>Institucional</h3>
                    <ul class="lp-footer-links">
                        <li><a href="https://isppreparatorios.com.br/">Site oficial ISP Preparatórios</a></li>
                        <li><a href="https://aluno.isppreparatorios.com.br/" target="_blank" rel="noopener noreferrer">Área do Aluno (AVA)</a></li>
                        <li><a href="<?= htmlspecialchars($instagramUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">Instagram @isppreparatorios</a></li>
                        <li><a href="<?= htmlspecialchars($youtubeUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">YouTube @ISPPreparatórios</a></li>
                    </ul>
                </div>

                <div class="lp-footer-col">
                    <h3>Privacidade e Termos</h3>
                    <ul class="lp-footer-links">
                        <li><a href="/privacidade.php">Política de Privacidade</a></li>
                        <li><a href="/politica-cookies">Política de Cookies</a></li>
                        <li><a href="/termos.php">Termos de Uso</a></li>
                        <li>
                            <button type="button" id="open-cookie-preferences" class="lp-cookie-revise-btn">
                                Revisar preferências de cookies
                            </button>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="lp-footer-bottom">
                <p>© <?= date('Y') ?> ISP Preparatórios. Todos os direitos reservados.</p>
            </div>
        </div>
    </footer>

    <!-- Botão Fixo Inferior Mobile (oculta automaticamente se o banner de cookies estiver aberto) -->
    <div id="lp-sticky-mobile" class="lp-sticky-mobile" aria-hidden="true">
        <a href="<?= htmlspecialchars($whatsappGroupUrl, ENT_QUOTES, 'UTF-8') ?>"
           target="_blank"
           rel="noopener noreferrer"
           class="wa-cta-btn"
           data-wa-cta
           data-wa-position="sticky_mobile"
           aria-label="Entrar no grupo gratuito do WhatsApp (barra fixa inferior, abre em nova aba)">
            <?= $whatsappSvg ?>
            <span>ENTRAR NO GRUPO GRATUITO</span>
        </a>
    </div>

    <!-- Banner de Consentimento de Cookies LGPD (Acessível WCAG 2.2 AA) -->
    <aside id="lp-cookie-banner" class="lp-cookie-banner" role="region" aria-label="Preferências de cookies e privacidade" hidden>
        <div class="lp-cookie-inner">
            <div class="lp-cookie-text">
                <h2>Sua privacidade e preferências de cookies</h2>
                <p>
                    Utilizamos cookies necessários para o funcionamento desta página e, somente com o seu consentimento, cookies analíticos e publicitários (como Google Analytics e Meta Pixel) para mensurar campanhas. Você pode aceitar, rejeitar ou personalizar suas escolhas a qualquer momento. Saiba mais em nossa
                    <a href="/privacidade.php">Política de Privacidade</a> e <a href="/politica-cookies">Política de Cookies</a>.
                </p>
            </div>
            <div class="lp-cookie-actions">
                <button type="button" id="cookie-accept-all" class="lp-cookie-btn lp-cookie-btn-accept">Aceitar todos</button>
                <button type="button" id="cookie-reject-all" class="lp-cookie-btn lp-cookie-btn-reject">Rejeitar não necessários</button>
                <button type="button" id="cookie-open-prefs" class="lp-cookie-btn lp-cookie-btn-prefs">Personalizar preferências</button>
            </div>
        </div>
    </aside>

    <!-- Modal de Personalização de Preferências de Cookies -->
    <div id="lp-cookie-modal-backdrop" class="lp-cookie-modal-backdrop" hidden>
        <div id="lp-cookie-modal" class="lp-cookie-modal" role="dialog" aria-modal="true" aria-labelledby="cookie-modal-title">
            <div class="lp-cookie-modal-head">
                <h2 id="cookie-modal-title">Personalizar preferências de cookies</h2>
                <button type="button" id="cookie-modal-close" class="lp-cookie-close" aria-label="Fechar janela de preferências de cookies">&times;</button>
            </div>

            <div class="lp-cookie-cat">
                <div class="lp-cookie-cat-top">
                    <span class="lp-cookie-cat-title">Cookies necessários</span>
                    <span class="lp-cookie-always">Sempre ativos</span>
                </div>
                <p class="lp-cookie-cat-desc">
                    Essenciais para o funcionamento básico da página, segurança e armazenamento da sua escolha de consentimento. Não coletam dados para publicidade.
                </p>
            </div>

            <div class="lp-cookie-cat">
                <div class="lp-cookie-cat-top">
                    <span class="lp-cookie-cat-title">Cookies analíticos</span>
                    <label class="lp-switch-label" for="cookie-opt-analytics">
                        <input type="checkbox" id="cookie-opt-analytics">
                        <span>Permitir</span>
                    </label>
                </div>
                <p class="lp-cookie-cat-desc">
                    Ajudam a compreender o desempenho da página, origem do tráfego e cliques nos botões do WhatsApp por meio de métricas agregadas (ex.: Google Analytics 4 / Tag Manager).
                </p>
            </div>

            <div class="lp-cookie-cat">
                <div class="lp-cookie-cat-top">
                    <span class="lp-cookie-cat-title">Cookies publicitários</span>
                    <label class="lp-switch-label" for="cookie-opt-marketing">
                        <input type="checkbox" id="cookie-opt-marketing">
                        <span>Permitir</span>
                    </label>
                </div>
                <p class="lp-cookie-cat-desc">
                    Permitem o carregamento do Meta Pixel para mensurar o desempenho de campanhas no Facebook e Instagram e construir públicos de remarketing. Só são ativados com sua autorização expressa.
                </p>
            </div>

            <div class="lp-cookie-modal-footer">
                <button type="button" id="cookie-save-prefs" class="lp-cookie-btn lp-cookie-btn-accept">Salvar preferências</button>
                <button type="button" id="cookie-modal-reject-all" class="lp-cookie-btn lp-cookie-btn-reject">Rejeitar não necessários</button>
                <button type="button" id="cookie-modal-accept-all" class="lp-cookie-btn lp-cookie-btn-prefs">Aceitar todos</button>
            </div>
        </div>
    </div>

    <script src="/js/lp-whatsapp.js?v=<?= $jsVersion ?>" defer></script>
</body>
</html>
