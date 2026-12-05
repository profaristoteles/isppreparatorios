<?php
$dynamic_title = "Política de Cookies";
$dynamic_desc = "Saiba como o ISP Preparatórios utiliza cookies necessários, analíticos e publicitários em conformidade com a LGPD e como gerenciar suas preferências.";
require_once 'db_config.php';
require_once 'includes/header.php';
$site_config = get_config($pdo);
$empresa = 'ISP PREPARATÓRIOS';
$email = htmlspecialchars($site_config['email'] ?? 'isppreparatorios@gmail.com');
?>

<div class="container section-padding" style="max-width: 920px; padding-top: 8rem;">
    <div class="section-header reveal" style="text-align: center;">
        <span class="hero-pre-title">TRANSPARÊNCIA & LGPD</span>
        <h1>Política de Cookies</h1>
        <p style="color: var(--text-secondary); font-size: 0.9rem;">Última atualização: <?= date('d/m/Y') ?></p>
    </div>

    <div class="content-block reveal" style="padding: 2.5rem; line-height: 1.8; color: var(--text-secondary);">
        <h2 style="color: var(--brand-orange); font-size: 1.35rem; margin-top: 0;">1. O que são cookies?</h2>
        <p>Cookies são pequenos arquivos de texto armazenados no seu navegador quando você visita páginas na internet. Eles permitem lembrar preferências essenciais de navegação e, mediante o seu consentimento, viabilizar análises estatísticas e mensuração de campanhas educativas e publicitárias do <strong style="color: #fff;"><?= $empresa ?></strong>.</p>

        <h2 style="color: var(--brand-orange); font-size: 1.35rem; margin-top: 2rem;">2. Categorias de cookies utilizadas</h2>
        <ul>
            <li><strong style="color: #fff;">Cookies necessários (sempre ativos):</strong> indispensáveis para o funcionamento básico do site, segurança de formulários, acessibilidade e armazenamento da sua escolha de consentimento de privacidade.</li>
            <li><strong style="color: #fff;">Cookies analíticos (opcionais — mediante consentimento):</strong> utilizados para compreender como os visitantes interagem com nossas páginas (como visualizações, dispositivos, origem de campanhas via parâmetros UTM e cliques em botões), por meio de ferramentas como Google Tag Manager, Google Analytics 4 e telemetria estatística agregada sem dados pessoais identificáveis.</li>
            <li><strong style="color: #fff;">Cookies publicitários (opcionais — mediante consentimento):</strong> utilizados para mensurar o desempenho de anúncios no Facebook e Instagram por meio do <strong style="color: #fff;">Meta Pixel</strong> e para construir públicos de remarketing. Esses scripts <strong>não são carregados</strong> nas landing pages antes da sua autorização expressa.</li>
        </ul>

        <h2 style="color: var(--brand-orange); font-size: 1.35rem; margin-top: 2rem;">3. Parâmetros de campanha (UTM)</h2>
        <p>Quando você acessa uma página do <?= $empresa ?> a partir de um anúncio ou publicação em redes sociais, parâmetros de origem de campanha (como <code>utm_source</code>, <code>utm_medium</code> e <code>utm_campaign</code>) podem ser lidos temporariamente durante a sessão de navegação para identificar qual divulgação gerou a visita. Não transmitimos nome, telefone, e-mail ou outros dados pessoais em URLs ou parâmetros publicitários.</p>

        <h2 style="color: var(--brand-orange); font-size: 1.35rem; margin-top: 2rem;">4. Comunidades externas (WhatsApp)</h2>
        <p>Ao clicar para participar da comunidade gratuita de estudos no WhatsApp, você será redirecionado para a plataforma externa WhatsApp (Meta Platforms). O uso do aplicativo é regido pelas políticas próprias do WhatsApp e, em grupos convencionais, o seu número de telefone poderá ficar visível para outros participantes conforme as configurações da plataforma.</p>

        <h2 style="color: var(--brand-orange); font-size: 1.35rem; margin-top: 2rem;">5. Como gerenciar ou revogar seu consentimento</h2>
        <p>Você pode aceitar todos os cookies, rejeitar cookies não necessários ou personalizar suas preferências a qualquer momento diretamente pelo botão <strong>"Revisar preferências de cookies"</strong> disponível no rodapé da Landing Page, ou configurando o bloqueio/limpeza de cookies no seu navegador. A rejeição de cookies analíticos ou publicitários não impede o acesso ao site nem o ingresso no grupo gratuito de WhatsApp.</p>

        <div style="margin-top: 1.5rem; padding: 1.25rem; background: rgba(255, 128, 0, 0.1); border: 1px solid rgba(255, 128, 0, 0.35); border-radius: 12px;">
            <p style="margin: 0 0 0.85rem; color: #fff;">Deseja limpar suas preferências de cookies salvas neste navegador agora?</p>
            <button type="button" id="reset-cookies-policy-btn" class="btn" style="padding: 0.65rem 1.3rem; font-size: 0.82rem;">Limpar preferências de cookies salvas</button>
            <span id="reset-cookies-feedback" style="display: inline-block; margin-left: 0.8rem; color: #34d399; font-size: 0.88rem;" role="status" aria-live="polite"></span>
        </div>

        <h2 style="color: var(--brand-orange); font-size: 1.35rem; margin-top: 2rem;">6. Contato e direitos do titular (LGPD)</h2>
        <p>Para dúvidas sobre cookies, privacidade ou exercício dos direitos previstos na Lei nº 13.709/2018 (LGPD), consulte também nossa <a href="/privacidade.php" style="color: var(--brand-orange); text-decoration: underline;">Política de Privacidade</a> ou entre em contato pelo e-mail <strong style="color: #fff;"><?= $email ?></strong>.</p>
    </div>
</div>

<script>
(function() {
    var btn = document.getElementById('reset-cookies-policy-btn');
    var fb = document.getElementById('reset-cookies-feedback');
    if (btn) {
        btn.addEventListener('click', function() {
            try {
                localStorage.removeItem('isp_cookie_consent_v2');
                localStorage.removeItem('lgpd_accepted');
                sessionStorage.removeItem('isp_lp_wa_utm_v1');
            } catch (e) {}
            if (fb) {
                fb.textContent = 'Preferências removidas! Ao acessar a Landing Page, você poderá escolher novamente.';
            }
        });
    }
})();
</script>

<?php require_once 'includes/footer.php'; ?>
