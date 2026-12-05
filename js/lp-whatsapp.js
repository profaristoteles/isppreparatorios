/**
 * ISP Preparatórios — Engine de Consentimento LGPD, UTM, Meta Pixel, GA4 e Telemetria
 * Landing Page: /grupo-whatsapp
 *
 * Regras de conformidade implementadas:
 * 1. Zero scripts publicitários ou analíticos carregados antes do consentimento.
 * 2. Todos os botões do WhatsApp funcionam mesmo sem JS, com AdBlocker ou cookies rejeitados.
 * 3. Nenhuma parametrização UTM é anexada ao link final do WhatsApp.
 * 4. Nenhuma informação pessoal (PII) é lida ou transmitida nos parâmetros.
 * 5. Eventos Meta Pixel: PageView, ViewContent e trackCustom('WhatsAppGroupClick') — NUNCA Lead/Purchase.
 * 6. Eventos GA4 / GTM: whatsapp_group_click com posição do botão e parâmetros de campanha.
 * 7. Proteção contra disparos duplicados e sem bloquear a abertura do WhatsApp.
 */
(function (window, document) {
    'use strict';

    var CONFIG = window.ISP_LP_WHATSAPP_CONFIG || {};
    var CONSENT_KEY = 'isp_cookie_consent_v2';
    var SESSION_UTM_KEY = 'isp_lp_wa_utm_v1';
    var SESSION_HASH_KEY = 'isp_lp_wa_sid_v1';

    var ALLOWED_UTM_KEYS = [
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_content',
        'utm_term',
        'campaign_id',
        'adset_id',
        'ad_id',
        'placement'
    ];
    var ALLOWED_POSITIONS = ['hero', 'benefits', 'about', 'final_cta', 'sticky_mobile'];

    var state = {
        metaLoaded: false,
        metaPageEventsSent: false,
        gaLoaded: false,
        gtmLoaded: false,
        firstPartyPageViewSent: false,
        lastClickTimestamps: {},
        sentEventIds: {}
    };

    function debugLog() {
        if (CONFIG.debugMode && window.console && console.info) {
            var args = Array.prototype.slice.call(arguments);
            args.unshift('[ISP LP WhatsApp]');
            console.info.apply(console, args);
        }
    }

    function generateId(prefix) {
        var rand = '';
        try {
            if (window.crypto && window.crypto.getRandomValues) {
                var arr = new Uint8Array(6);
                window.crypto.getRandomValues(arr);
                for (var i = 0; i < arr.length; i++) {
                    rand += arr[i].toString(16).padStart(2, '0');
                }
            } else {
                rand = Math.random().toString(36).slice(2, 12);
            }
        } catch (e) {
            rand = Math.random().toString(36).slice(2, 12);
        }
        return 'isp_' + prefix + '_' + Date.now() + '_' + rand;
    }

    function getSessionId() {
        try {
            var existing = sessionStorage.getItem(SESSION_HASH_KEY);
            if (existing && /^[a-zA-Z0-9_-]{8,64}$/.test(existing)) {
                return existing;
            }
            var sid = generateId('sid');
            sessionStorage.setItem(SESSION_HASH_KEY, sid);
            return sid;
        } catch (e) {
            return generateId('sid');
        }
    }

    function detectDeviceType() {
        var ua = (navigator.userAgent || '').toLowerCase();
        var width = window.innerWidth || document.documentElement.clientWidth || 0;
        if (/ipad|tablet|playbook|silk|(android(?!.*mobi))/i.test(ua) || (width >= 641 && width <= 1024 && 'ontouchstart' in window)) {
            return 'tablet';
        }
        if (/mobi|android|iphone|ipod|blackberry|iemobile|opera mini/i.test(ua) || width <= 640) {
            return 'mobile';
        }
        return 'desktop';
    }

    /* ======================================================================
       1. Validação e Sanitização de Parâmetros UTM / Meta Ads (Anti-XSS / Anti-PII)
       ====================================================================== */
    function sanitizeParamValue(raw, key) {
        if (typeof raw !== 'string') return '';
        var val = raw.trim();
        if (!val) return '';
        // Ignora placeholders dinâmicos não substituídos (ex.: {{campaign.name}})
        if (/^\{\{.*\}\}$/.test(val)) return '';
        // Remove caracteres de controle e HTML
        val = val.replace(/[<>'"`\\]/g, '').replace(/[\u0000-\u001F\u007F]/g, '');

        // IDs técnicos da Meta (campaign_id, adset_id, ad_id, fbclid) aceitam sequências numéricas/alfanuméricas longas
        if (key === 'fbclid') {
            return /^[A-Za-z0-9._-]{6,150}$/.test(val) ? val : '';
        }
        if (key === 'campaign_id' || key === 'adset_id' || key === 'ad_id') {
            return /^[A-Za-z0-9._-]{1,80}$/.test(val) ? val : '';
        }

        // Bloqueia possível PII acidental em campos textuais (e-mails ou telefones brasileiros isolados)
        if (/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/.test(val)) return '';
        if (/^(?:\+?55\s*)?(?:\(?\d{2}\)?[\s.-]*)?9?\d{4}[\s.-]?\d{4}$/.test(val)) return '';
        return val.slice(0, 150);
    }

    function getStoredConsent() {
        try {
            var raw = localStorage.getItem(CONSENT_KEY);
            if (!raw) return null;
            var parsed = JSON.parse(raw);
            if (typeof parsed !== 'object' || parsed === null) return null;
            return {
                necessary: true,
                analytics: Boolean(parsed.analytics),
                marketing: Boolean(parsed.marketing),
                updatedAt: parsed.updatedAt || null
            };
        } catch (e) {
            return null;
        }
    }

    function saveConsent(analytics, marketing) {
        var payload = {
            necessary: true,
            analytics: Boolean(analytics),
            marketing: Boolean(marketing),
            updatedAt: new Date().toISOString()
        };
        try {
            localStorage.setItem(CONSENT_KEY, JSON.stringify(payload));
        } catch (e) {
            debugLog('localStorage indisponível para salvar consentimento.');
        }
        return payload;
    }

    function readAndPersistUtms(consent) {
        var result = {};
        try {
            var stored = sessionStorage.getItem(SESSION_UTM_KEY);
            if (stored) {
                var parsed = JSON.parse(stored);
                if (parsed && typeof parsed === 'object') {
                    result = parsed;
                }
            }
        } catch (e) {}

        try {
            var params = new URLSearchParams(window.location.search);
            var changed = false;
            ALLOWED_UTM_KEYS.forEach(function (key) {
                if (params.has(key)) {
                    var clean = sanitizeParamValue(params.get(key), key);
                    if (clean) {
                        result[key] = clean;
                        changed = true;
                    }
                }
            });

            // fbclid somente quando houver consentimento publicitário
            if (consent && consent.marketing) {
                if (params.has('fbclid')) {
                    var cleanFbclid = sanitizeParamValue(params.get('fbclid'), 'fbclid');
                    if (cleanFbclid) {
                        result.fbclid = cleanFbclid;
                        changed = true;
                    }
                }
            } else if (result.fbclid) {
                delete result.fbclid;
                changed = true;
            }

            if (changed || Object.keys(result).length > 0) {
                sessionStorage.setItem(SESSION_UTM_KEY, JSON.stringify(result));
            }
        } catch (e) {
            debugLog('Erro ao ler parâmetros UTM:', e);
        }

        return result;
    }

    function clearMarketingStorage() {
        try {
            var stored = sessionStorage.getItem(SESSION_UTM_KEY);
            if (stored) {
                var parsed = JSON.parse(stored);
                if (parsed && parsed.fbclid) {
                    delete parsed.fbclid;
                    sessionStorage.setItem(SESSION_UTM_KEY, JSON.stringify(parsed));
                }
            }
        } catch (e) {}
    }

    /* ======================================================================
       2. Carregamento Condicional do Meta Pixel (Somente após Consentimento)
       ====================================================================== */
    function initMetaPixel() {
        var pixelId = (CONFIG.metaPixelId || '').replace(/[^0-9]/g, '');
        if (!CONFIG.metaPixelEnabled || !pixelId) {
            debugLog('Meta Pixel desativado ou sem ID válido.');
            return;
        }

        if (!state.metaLoaded) {
            if (typeof window.fbq !== 'function') {
                (function (f, b, e, v, n, t, s) {
                    if (f.fbq) return;
                    n = f.fbq = function () {
                        n.callMethod ? n.callMethod.apply(n, arguments) : n.queue.push(arguments);
                    };
                    if (!f._fbq) f._fbq = n;
                    n.push = n;
                    n.loaded = !0;
                    n.version = '2.0';
                    n.queue = [];
                    t = b.createElement(e);
                    t.async = !0;
                    t.src = v;
                    t.onerror = function () {
                        debugLog('Script fbevents.js bloqueado ou indisponível.');
                    };
                    s = b.getElementsByTagName(e)[0];
                    s.parentNode.insertBefore(t, s);
                })(window, document, 'script', 'https://connect.facebook.net/en_US/fbevents.js');
            }

            try {
                window.fbq('consent', 'grant');
                window.fbq('init', pixelId);
                if (CONFIG.metaTestEventCode) {
                    window.fbq('set', 'testEventCode', CONFIG.metaTestEventCode);
                }
                state.metaLoaded = true;
                debugLog('Meta Pixel inicializado com consentimento:', pixelId);
            } catch (e) {
                debugLog('Falha ao inicializar Meta Pixel:', e);
                return;
            }
        } else if (typeof window.fbq === 'function') {
            try {
                window.fbq('consent', 'grant');
            } catch (e) {}
        }

        // Dispara PageView e ViewContent exatamente uma vez por visualização de página
        if (!state.metaPageEventsSent && typeof window.fbq === 'function') {
            state.metaPageEventsSent = true;
            try {
                var pvId = generateId('pv');
                window.fbq('track', 'PageView', {}, { eventID: pvId });

                var vcId = generateId('vc');
                window.fbq('track', 'ViewContent', {
                    content_name: 'ISP - Comunidade WhatsApp',
                    content_category: 'Concursos da Educação',
                    content_type: 'landing_page'
                }, { eventID: vcId });

                debugLog('Meta Pixel eventos PageView e ViewContent disparados.', { pvId: pvId, vcId: vcId });
            } catch (e) {
                debugLog('Erro ao disparar PageView/ViewContent:', e);
            }
        }
    }

    function revokeMetaPixel() {
        clearMarketingStorage();
        if (typeof window.fbq === 'function') {
            try {
                window.fbq('consent', 'revoke');
                debugLog('Consentimento Meta Pixel revogado.');
            } catch (e) {}
        }
    }

    /* ======================================================================
       3. Carregamento Condicional de Google Tag Manager & GA4
       ====================================================================== */
    function initAnalytics() {
        window.dataLayer = window.dataLayer || [];

        // GTM institucional existente (GTM-N66CW53H)
        var gtmId = (CONFIG.gtmContainerId || '').trim();
        if (gtmId && /^GTM-[A-Z0-9]+$/i.test(gtmId) && !state.gtmLoaded) {
            state.gtmLoaded = true;
            window.dataLayer.push({ 'gtm.start': new Date().getTime(), event: 'gtm.js' });
            var gtmScript = document.createElement('script');
            gtmScript.async = true;
            gtmScript.src = 'https://www.googletagmanager.com/gtm.js?id=' + encodeURIComponent(gtmId);
            gtmScript.onerror = function () { debugLog('GTM indisponível.'); };
            document.head.appendChild(gtmScript);
            debugLog('GTM carregado após consentimento analítico:', gtmId);
        }

        // GA4 direto opcional (caso configurado via GA4_MEASUREMENT_ID ou Painel Admin)
        var ga4Id = (CONFIG.ga4MeasurementId || '').trim();
        if (ga4Id && /^G-[A-Z0-9]+$/i.test(ga4Id) && !state.gaLoaded) {
            state.gaLoaded = true;
            window.gtag = window.gtag || function () { window.dataLayer.push(arguments); };
            window.gtag('js', new Date());
            window.gtag('config', ga4Id, {
                anonymize_ip: true,
                page_path: window.location.pathname
            });
            var gaScript = document.createElement('script');
            gaScript.async = true;
            gaScript.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(ga4Id);
            gaScript.onerror = function () { debugLog('GA4 gtag.js indisponível.'); };
            document.head.appendChild(gaScript);
            debugLog('GA4 carregado após consentimento analítico:', ga4Id);
        }
    }

    /* ======================================================================
       4. Telemetria First-Party para o Painel Administrativo (Não-Bloqueante)
       ====================================================================== */
    function sendFirstPartyEvent(eventType, buttonPosition, eventId, consent) {
        if (!CONFIG.trackEndpoint) return;
        if (!consent || (!consent.analytics && !consent.marketing)) return;

        var utms = readAndPersistUtms(consent);
        var payload = {
            event_id: eventId,
            event_type: eventType,
            session_hash: getSessionId(),
            button_position: buttonPosition || '',
            page_path: window.location.pathname || '/grupo-whatsapp',
            device_type: detectDeviceType(),
            utm_source: utms.utm_source || '',
            utm_medium: utms.utm_medium || '',
            utm_campaign: utms.utm_campaign || '',
            utm_content: utms.utm_content || '',
            utm_term: utms.utm_term || '',
            campaign_id: utms.campaign_id || '',
            adset_id: utms.adset_id || '',
            ad_id: utms.ad_id || '',
            placement: utms.placement || '',
            referrer: (document.referrer || '').slice(0, 450),
            consent_analytics: consent.analytics ? 1 : 0,
            consent_marketing: consent.marketing ? 1 : 0
        };

        try {
            var body = JSON.stringify(payload);
            if (navigator.sendBeacon) {
                var blob = new Blob([body], { type: 'application/json' });
                navigator.sendBeacon(CONFIG.trackEndpoint, blob);
            } else if (window.fetch) {
                window.fetch(CONFIG.trackEndpoint, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: body,
                    keepalive: true,
                    credentials: 'same-origin'
                }).catch(function () {});
            }
        } catch (e) {
            debugLog('Erro silencioso na telemetria first-party:', e);
        }
    }

    function sendFirstPartyPageViewOnce(consent) {
        if (state.firstPartyPageViewSent) return;
        if (!consent || (!consent.analytics && !consent.marketing)) return;
        state.firstPartyPageViewSent = true;
        sendFirstPartyEvent('page_view', '', generateId('lpv'), consent);
    }

    /* ======================================================================
       5. Aplicação de Preferências de Consentimento
       ====================================================================== */
    function applyConsent(consent) {
        if (!consent) return;
        readAndPersistUtms(consent);

        if (consent.analytics) {
            initAnalytics();
        }
        if (consent.marketing) {
            initMetaPixel();
        } else {
            revokeMetaPixel();
        }
        if (consent.analytics || consent.marketing) {
            sendFirstPartyPageViewOnce(consent);
        }
    }

    /* ======================================================================
       6. Rastreamento de Cliques nos Botões do Grupo de WhatsApp
       ====================================================================== */
    function handleWhatsAppClick(position) {
        var safePos = ALLOWED_POSITIONS.indexOf(position) !== -1 ? position : 'hero';
        var now = Date.now();

        // Proteção contra disparos duplicados acidentais (duplo clique em 1.5s)
        if (state.lastClickTimestamps[safePos] && (now - state.lastClickTimestamps[safePos]) < 1500) {
            debugLog('Duplo clique ignorado para posição:', safePos);
            return;
        }
        state.lastClickTimestamps[safePos] = now;

        var consent = getStoredConsent();
        if (!consent) {
            debugLog('Clique sem consentimento registrado — redirecionamento livre sem rastreamento.');
            return;
        }

        var eventId = generateId('waclick');
        if (state.sentEventIds[eventId]) return;
        state.sentEventIds[eventId] = true;

        var utms = readAndPersistUtms(consent);
        var pagePath = window.location.pathname || '/grupo-whatsapp';

        // 1) Meta Pixel: evento personalizado WhatsAppGroupClick (somente se marketing consentido)
        if (consent.marketing && typeof window.fbq === 'function') {
            var metaParams = {
                button_position: safePos,
                page_path: pagePath,
                campaign_source: utms.utm_source || 'direct',
                campaign_medium: utms.utm_medium || 'none',
                campaign_name: utms.utm_campaign || 'none'
            };
            if (utms.adset_id) metaParams.adset_id = utms.adset_id;
            if (utms.ad_id) metaParams.ad_id = utms.ad_id;
            if (utms.campaign_id) metaParams.campaign_id = utms.campaign_id;
            if (utms.utm_content) metaParams.campaign_content = utms.utm_content;
            if (utms.placement) metaParams.placement = utms.placement;

            try {
                window.fbq('trackCustom', 'WhatsAppGroupClick', metaParams, { eventID: eventId });
                debugLog('Meta Pixel trackCustom WhatsAppGroupClick disparado:', metaParams);
            } catch (e) {
                debugLog('Erro ao disparar WhatsAppGroupClick:', e);
            }
        }

        // 2) GA4 / GTM: evento personalizado whatsapp_group_click (somente se analytics consentido)
        if (consent.analytics) {
            var gaParams = {
                button_position: safePos,
                page_path: pagePath,
                campaign_source: utms.utm_source || 'direct',
                campaign_medium: utms.utm_medium || 'none',
                campaign_name: utms.utm_campaign || 'none',
                adset_id: utms.adset_id || '',
                ad_id: utms.ad_id || ''
            };

            try {
                window.dataLayer = window.dataLayer || [];
                window.dataLayer.push(Object.assign({ event: 'whatsapp_group_click', event_id: eventId }, gaParams));
                if (typeof window.gtag === 'function') {
                    window.gtag('event', 'whatsapp_group_click', gaParams);
                }
                debugLog('GA4/GTM whatsapp_group_click disparado:', gaParams);
            } catch (e) {
                debugLog('Erro ao disparar whatsapp_group_click no GA4/GTM:', e);
            }
        }

        // 3) Painel Administrativo (first-party beacon não-bloqueante)
        if (consent.analytics || consent.marketing) {
            sendFirstPartyEvent('whatsapp_click', safePos, eventId, consent);
        }
    }

    function bindWhatsAppButtons() {
        var buttons = document.querySelectorAll('[data-wa-cta]');
        buttons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                // NÃO chama preventDefault(): abertura do WhatsApp é sempre imediata e garantida
                var pos = btn.getAttribute('data-wa-position') || 'hero';
                handleWhatsAppClick(pos);
            });
        });
    }

    /* ======================================================================
       7. Interface Acessível do Banner e Modal de Cookies (WCAG 2.2 AA)
       ====================================================================== */
    function initCookieUI() {
        var banner = document.getElementById('lp-cookie-banner');
        var modalBackdrop = document.getElementById('lp-cookie-modal-backdrop');
        var modal = document.getElementById('lp-cookie-modal');
        var chkAnalytics = document.getElementById('cookie-opt-analytics');
        var chkMarketing = document.getElementById('cookie-opt-marketing');

        var btnAcceptAll = document.getElementById('cookie-accept-all');
        var btnRejectAll = document.getElementById('cookie-reject-all');
        var btnOpenPrefs = document.getElementById('cookie-open-prefs');
        var btnFooterPrefs = document.getElementById('open-cookie-preferences');
        var btnModalClose = document.getElementById('cookie-modal-close');
        var btnModalSave = document.getElementById('cookie-save-prefs');
        var btnModalAcceptAll = document.getElementById('cookie-modal-accept-all');
        var btnModalRejectAll = document.getElementById('cookie-modal-reject-all');

        var lastFocusedBeforeModal = null;

        function syncBodyCookieClass() {
            var bannerOpen = banner && !banner.hidden;
            var modalOpen = modalBackdrop && !modalBackdrop.hidden;
            document.body.classList.toggle('cookie-ui-open', Boolean(bannerOpen || modalOpen));
        }

        function showBanner() {
            if (!banner) return;
            banner.hidden = false;
            syncBodyCookieClass();
        }

        function hideBanner() {
            if (!banner) return;
            banner.hidden = true;
            syncBodyCookieClass();
        }

        function openModal(triggerEl) {
            if (!modalBackdrop || !modal) return;
            lastFocusedBeforeModal = triggerEl || document.activeElement;
            var current = getStoredConsent() || { analytics: false, marketing: false };
            if (chkAnalytics) chkAnalytics.checked = Boolean(current.analytics);
            if (chkMarketing) chkMarketing.checked = Boolean(current.marketing);

            modalBackdrop.hidden = false;
            syncBodyCookieClass();
            if (btnModalClose) btnModalClose.focus();
        }

        function closeModal() {
            if (!modalBackdrop) return;
            modalBackdrop.hidden = true;
            syncBodyCookieClass();
            if (lastFocusedBeforeModal && typeof lastFocusedBeforeModal.focus === 'function') {
                lastFocusedBeforeModal.focus();
            }
        }

        function commitChoice(analytics, marketing) {
            var consent = saveConsent(analytics, marketing);
            hideBanner();
            closeModal();
            applyConsent(consent);
        }

        if (btnAcceptAll) {
            btnAcceptAll.addEventListener('click', function () { commitChoice(true, true); });
        }
        if (btnRejectAll) {
            btnRejectAll.addEventListener('click', function () { commitChoice(false, false); });
        }
        if (btnOpenPrefs) {
            btnOpenPrefs.addEventListener('click', function () { openModal(btnOpenPrefs); });
        }
        if (btnFooterPrefs) {
            btnFooterPrefs.addEventListener('click', function () { openModal(btnFooterPrefs); });
        }
        if (btnModalClose) {
            btnModalClose.addEventListener('click', closeModal);
        }
        if (btnModalSave) {
            btnModalSave.addEventListener('click', function () {
                commitChoice(Boolean(chkAnalytics && chkAnalytics.checked), Boolean(chkMarketing && chkMarketing.checked));
            });
        }
        if (btnModalAcceptAll) {
            btnModalAcceptAll.addEventListener('click', function () { commitChoice(true, true); });
        }
        if (btnModalRejectAll) {
            btnModalRejectAll.addEventListener('click', function () { commitChoice(false, false); });
        }

        // Fechar modal clicando fora ou pressionando Escape + Focus Trap acessível
        if (modalBackdrop) {
            modalBackdrop.addEventListener('click', function (e) {
                if (e.target === modalBackdrop) closeModal();
            });
        }

        document.addEventListener('keydown', function (e) {
            if (!modalBackdrop || modalBackdrop.hidden) return;
            if (e.key === 'Escape') {
                e.preventDefault();
                closeModal();
                return;
            }
            if (e.key === 'Tab' && modal) {
                var focusables = modal.querySelectorAll('button, [href], input:not([disabled]), [tabindex]:not([tabindex="-1"])');
                if (!focusables.length) return;
                var first = focusables[0];
                var last = focusables[focusables.length - 1];
                if (e.shiftKey && document.activeElement === first) {
                    e.preventDefault();
                    last.focus();
                } else if (!e.shiftKey && document.activeElement === last) {
                    e.preventDefault();
                    first.focus();
                }
            }
        });

        // Verifica escolha prévia ao carregar a página
        var existingConsent = getStoredConsent();
        if (existingConsent) {
            hideBanner();
            applyConsent(existingConsent);
        } else {
            // Apenas lê UTMs não-publicitários (sem fbclid) enquanto aguarda decisão do usuário
            readAndPersistUtms({ analytics: false, marketing: false });
            showBanner();
        }
    }

    /* ======================================================================
       8. Botão Fixo Mobile (Exibe apenas após passar o CTA do Hero)
       ====================================================================== */
    function initStickyMobileCta() {
        var stickyBar = document.getElementById('lp-sticky-mobile');
        var heroCta = document.getElementById('hero-wa-cta');
        if (!stickyBar || !heroCta || !('IntersectionObserver' in window)) return;

        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                // Mostra barra fixa somente quando o botão do Hero já saiu do topo da tela
                var passedHero = !entry.isIntersecting && entry.boundingClientRect.top < 0;
                stickyBar.classList.toggle('is-visible', passedHero);
                stickyBar.setAttribute('aria-hidden', passedHero ? 'false' : 'true');
            });
        }, { threshold: 0 });

        observer.observe(heroCta);
    }

    /* ======================================================================
       9. Galeria de Capturas Reais da Plataforma (Abas Acessíveis ARIA)
       ====================================================================== */
    function initShowcaseTabs() {
        var tabList = document.querySelector('[role="tablist"]');
        if (!tabList) return;
        var tabs = Array.prototype.slice.call(tabList.querySelectorAll('[role="tab"]'));

        function activateTab(tab) {
            tabs.forEach(function (t) {
                var selected = (t === tab);
                t.setAttribute('aria-selected', selected ? 'true' : 'false');
                t.setAttribute('tabindex', selected ? '0' : '-1');
                var panelId = t.getAttribute('aria-controls');
                var panel = panelId ? document.getElementById(panelId) : null;
                if (panel) panel.hidden = !selected;
            });
        }

        tabs.forEach(function (tab, idx) {
            tab.addEventListener('click', function () { activateTab(tab); });
            tab.addEventListener('keydown', function (e) {
                var nextIdx = null;
                if (e.key === 'ArrowRight') nextIdx = (idx + 1) % tabs.length;
                else if (e.key === 'ArrowLeft') nextIdx = (idx - 1 + tabs.length) % tabs.length;
                else if (e.key === 'Home') nextIdx = 0;
                else if (e.key === 'End') nextIdx = tabs.length - 1;
                if (nextIdx !== null) {
                    e.preventDefault();
                    activateTab(tabs[nextIdx]);
                    tabs[nextIdx].focus();
                }
            });
        });
    }

    /* ======================================================================
       Inicialização Segura
       ====================================================================== */
    function bootstrap() {
        bindWhatsAppButtons();
        initCookieUI();
        initStickyMobileCta();
        initShowcaseTabs();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootstrap);
    } else {
        bootstrap();
    }

    // API pública mínima para depuração/integração
    window.ispLpWhatsApp = {
        getConsent: getStoredConsent,
        openPreferences: function () {
            var btn = document.getElementById('open-cookie-preferences');
            if (btn) btn.click();
        }
    };
})(window, document);
