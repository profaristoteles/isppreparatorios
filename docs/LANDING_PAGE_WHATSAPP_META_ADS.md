# Documentação Técnica — Landing Page Grupo WhatsApp & Rastreamento Meta Ads (ISP Preparatórios)

**Data de implementação:** 05/12/2026  
**URL Oficial da Landing Page:** `https://isppreparatorios.com.br/grupo-whatsapp`  
**Link Oficial do Grupo de WhatsApp:** `https://chat.whatsapp.com/Ev0hvWMbM7cC0kvve9HhRF`  
**Política de Cookies:** `https://isppreparatorios.com.br/politica-cookies`  
**Painel Administrativo de Métricas:** `https://isppreparatorios.com.br/admin/marketing-whatsapp.php`

---

## 1. Resumo da Arquitetura e Diagnóstico Prévio

Antes da implementação, foi realizado o diagnóstico completo do repositório e da infraestrutura existente:

- **Stack do Site Institucional:** PHP 8.3 (imagem Docker `php:8.3-apache` com `mod_rewrite`, GD, PDO MySQL), MySQL 8.0 (`isp_db`), CSS3/HTML5/JS Vanilla.
- **Containers e Proxy:** `isp_web` (`ghcr.io/profaristoteles/isppreparatorios:latest`) + `isp_db` (`mysql:8.0`), publicados atrás do **Traefik** com TLS/HTTPS automático (Let's Encrypt) para `isppreparatorios.com.br` e `www.isppreparatorios.com.br`.
- **Pipeline de Deploy:** GitHub Actions (`.github/workflows/deploy.yml`) constrói a imagem Docker no push para `main`, publica no GHCR e aciona o webhook do Portainer.
- **Volume de Uploads:** `/var/www/html/uploads` é montado como volume externo (`isp_uploads_data`) e ignorado no Git. Por isso, todos os novos ativos da Landing Page (incluindo logo otimizado, WebPs da plataforma e imagem Open Graph 1200×630) foram versionados em `img/lp-whatsapp/`.
- **Rastreamento Existente Reaproveitado:**
  - **Meta Pixel:** já centralizado em `includes/MarketingTracker.php` e `admin/marketing-pixels.php` com o ID **`854510411013557`**. Foi estendido para suportar também `META_PIXEL_ID` via variável de ambiente, sem duplicar instalações.
  - **Google Tag Manager:** já presente no site institucional com container **`GTM-N66CW53H`**. Foi adicionado suporte opcional ao **Google Analytics 4 (`GA4_MEASUREMENT_ID` / campo no painel)** com carregamento condicionado ao consentimento analítico na Landing Page.
- **Isolamento:** Nenhuma funcionalidade existente (área do aluno, pagamentos, banco de questões, cursos, reservas, blog, eventos, Evolution API/EvoCRM) foi modificada ou interrompida.

---

## 2. Arquivos Criados e Modificados

### Arquivos Criados
| Arquivo | Finalidade |
|---|---|
| `grupo-whatsapp.php` | Landing Page completa (8 seções, SEO, Open Graph, JSON-LD, WCAG 2.2 AA, consentimento LGPD) |
| `css/lp-whatsapp.css` | Estilos mobile-first dedicados, contraste WCAG 2.2 AA, sticky mobile bar sem conflito com cookies |
| `js/lp-whatsapp.js` | Gerenciador de consentimento LGPD, parser UTM/Meta Ads, disparo condicional Meta Pixel + GA4/GTM + beacon |
| `ajax_lp_whatsapp_track.php` | Endpoint first-party seguro (`sendBeacon`/JSON) com sanitização anti-XSS/anti-PII e deduplicação por `event_id` |
| `migration_lp_whatsapp.php` | Auto-migration idempotente para `lp_whatsapp_events`, `lp_whatsapp_ad_spend`, `ga4_measurement_id` e seed da campanha |
| `politica-cookies.php` | Página dedicada da Política de Cookies (acessível em `/politica-cookies`) com botão de limpeza de preferências |
| `admin/marketing-whatsapp.php` | Painel administrativo **Marketing e Captação — Grupo WhatsApp** com KPIs, filtros e registro de investimento |
| `admin/export_marketing_whatsapp_csv.php` | Exportação CSV protegida por login admin e proteção contra CSV Formula Injection |
| `img/lp-whatsapp/og-grupo-whatsapp.png` / `.webp` | Imagem institucional Open Graph **1200 × 630 px** |
| `img/lp-whatsapp/logo-isp.webp` / `.png` | Logotipo oficial otimizado (3 KB WebP) |
| `img/lp-whatsapp/*.webp` | Capturas reais da plataforma convertidas para WebP com dimensões explícitas (`CLS = 0`) |
| `docs/LANDING_PAGE_WHATSAPP_META_ADS.md` | Esta documentação técnica |

### Arquivos Modificados
| Arquivo | Alteração |
|---|---|
| `.htaccess` | Rotas `/grupo-whatsapp` e `/politica-cookies`, compressão GZIP (`mod_deflate`) e cache de ativos (`mod_expires`) |
| `db_config.php` | Auto-migration idempotente disparada automaticamente caso `lp_whatsapp_events`, `lp_whatsapp_ad_spend` ou `ga4_measurement_id` não existam |
| `includes/MarketingTracker.php` | Suporte a variáveis de ambiente `META_PIXEL_ID`, `GA4_MEASUREMENT_ID` e `GTM_CONTAINER_ID` mantendo compatibilidade total |
| `.env.example` | Documentação das variáveis `META_PIXEL_ID`, `GA4_MEASUREMENT_ID` e `GTM_CONTAINER_ID` |
| `privacidade.php` | Inclusão das cláusulas de cookies analíticos/publicitários e transparência sobre ingresso no grupo externo de WhatsApp |
| `includes/footer.php` | Adição do link para `/politica-cookies` na coluna Legal |
| `sitemap.php` | Inclusão de `/grupo-whatsapp` (prioridade `0.9`) e `/politica-cookies` |
| `admin/includes/header.php` | Adição do link `Grupo WhatsApp (LP)` no menu lateral `Marketing & Rastreamento` |
| `admin/marketing-pixels.php` | Exibição da origem ativa do `META_PIXEL_ID` (env vs BD) e campo opcional `GA4 Measurement ID` |

---

## 3. Meta Pixel, Consentimento LGPD e Eventos Implementados

### Situação do Meta Pixel
- **ID configurado:** `854510411013557` (já existente na conta institucional do ISP em `marketing_settings`).
- **Configurabilidade:** pode ser alterado no painel `/admin/marketing-pixels.php` ou sobrescrito por variável de ambiente `META_PIXEL_ID=` no container/Portainer (sem alterar código).
- **Atenção do Administrador:** confirme no Gerenciador de Eventos da Meta se o Pixel `854510411013557` pertence à Conta Empresarial (Business Manager) oficial que executará os anúncios do grupo de WhatsApp; caso deseje trocar, basta atualizar em `/admin/marketing-pixels.php` ou definir `META_PIXEL_ID`.

### Controle de Consentimento (LGPD)
Na página `/grupo-whatsapp`, **nenhum script do Meta Pixel (`fbevents.js`), GTM ou GA4 é carregado antes do consentimento**:
- **Aceitar todos:** habilita `analytics` (GTM/GA4 + painel first-party) e `marketing` (Meta Pixel + `fbclid`).
- **Rejeitar não necessários** (mesmo nível de facilidade visual): bloqueia totalmente scripts analíticos e publicitários; os botões do WhatsApp funcionam normalmente como links diretos nativos.
- **Personalizar preferências:** modal acessível (WCAG 2.2 AA, `Esc`, focus trap) separando *Cookies necessários*, *Cookies analíticos* e *Cookies publicitários*.
- **Revogação:** o visitante pode clicar em **"Revisar preferências de cookies"** no rodapé a qualquer momento. Ao revogar `marketing`, o script executa `fbq('consent', 'revoke')` e remove `fbclid` da sessão.

### Eventos Implementados

| Plataforma | Evento | Tipo | Condição de Disparo | Parâmetros |
|---|---|---|---|---|
| Meta Pixel | `PageView` | Padrão | 1× por visualização após consentimento `marketing` | `{ eventID }` único |
| Meta Pixel | `ViewContent` | Padrão | 1× por visualização após consentimento `marketing` | `content_name: "ISP - Comunidade WhatsApp"`, `content_category: "Concursos da Educação"`, `content_type: "landing_page"`, `{ eventID }` |
| Meta Pixel | `WhatsAppGroupClick` | Personalizado (`trackCustom`) | Clique em qualquer botão `[data-wa-cta]` após consentimento `marketing` (debounce 1.5s) | `button_position` (`hero`, `benefits`, `about`, `final_cta`, `sticky_mobile`), `page_path`, `campaign_source`, `campaign_medium`, `campaign_name`, `adset_id`, `ad_id`, `campaign_id`, `campaign_content`, `placement`, `{ eventID }` |
| GA4 / GTM | `whatsapp_group_click` | Personalizado (`gtag` + `dataLayer`) | Clique em qualquer botão `[data-wa-cta]` após consentimento `analytics` | `button_position`, `page_path`, `campaign_source`, `campaign_medium`, `campaign_name`, `adset_id`, `ad_id` |
| Painel ISP | `page_view` / `whatsapp_click` | First-party (`sendBeacon`) | Após consentimento `analytics` ou `marketing` | Armazenado em `lp_whatsapp_events` e `marketing_conversions` sem PII |

> **Regra de integridade:** os eventos `Lead`, `CompleteRegistration` e `Purchase` **nunca** são disparados pelo clique no botão do WhatsApp. `WhatsAppGroupClick` representa exclusivamente intenção de ingresso demonstrada pelo clique.

---

## 4. Rastreamento com Parâmetros UTM (Meta Ads Dinâmicos)

Cole o modelo abaixo no campo **Parâmetros de URL** no nível do anúncio no Meta Ads Manager:

```text
utm_source={{site_source_name}}&utm_medium=paid_social&utm_campaign={{campaign.name}}&utm_content={{ad.name}}&utm_term={{adset.name}}&campaign_id={{campaign.id}}&adset_id={{adset.id}}&ad_id={{ad.id}}&placement={{placement}}
```

- **Validação e Sanitização:** o script `js/lp-whatsapp.js` e o backend `ajax_lp_whatsapp_track.php` validam todos os parâmetros, descartam placeholders não resolvidos (`{{...}}`), bloqueiam qualquer padrão semelhante a e-mail ou telefone (anti-PII) e removem caracteres HTML/controle (anti-XSS).
- **Persistência temporária:** salva apenas em `sessionStorage` durante a sessão ativa; `fbclid` só é capturado se o consentimento `marketing` estiver ativo.
- **Link do WhatsApp preservado:** nenhum parâmetro UTM é concatenado ao link `https://chat.whatsapp.com/Ev0hvWMbM7cC0kvve9HhRF`.

---

## 5. Passo a Passo — Configurações Externas (Meta Ads e GA4)

### 5.1. Configurar Conversão Personalizada no Gerenciador de Eventos da Meta
1. Acesse o **Gerenciador de Eventos da Meta** (Meta Business Suite → Gerenciador de Eventos).
2. No menu lateral esquerdo, clique em **Conversões personalizadas** → **Criar conversão personalizada**.
3. Preencha:
   - **Nome:** `ISP - Clique Grupo WhatsApp`
   - **Fonte de dados:** selecione o Pixel institucional do ISP (`854510411013557`).
   - **Evento:** selecione o evento personalizado `WhatsAppGroupClick` (caso ainda não apareça, acesse `/grupo-whatsapp`, aceite os cookies, clique em um botão do WhatsApp com a aba *Testar Eventos* aberta para que a Meta reconheça o evento).
   - **Regras (opcional):** `page_path` contém `/grupo-whatsapp`.
4. Clique em **Criar** e valide o recebimento na aba **Testar Eventos** usando o Meta Pixel Helper.
5. Ao criar campanhas futuras, diferencie sempre: **Visualizações da LP** ≠ **Cliques no botão (`WhatsAppGroupClick`)** ≠ **Integrantes efetivos no grupo**.

### 5.2. Criar Públicos Personalizados de Remarketing na Meta
No **Gerenciador de Anúncios → Públicos → Criar público → Público personalizado → Site** (usando o Pixel `854510411013557`):

1. **Visitantes da LP — 7 dias:** Evento `Pessoas que visitaram páginas específicas da Web`, URL contém `/grupo-whatsapp`, retenção `7 dias`.
2. **Visitantes da LP — 30 dias:** Mesma regra, retenção `30 dias`.
3. **Visitantes da LP — 90 dias:** Mesma regra, retenção `90 dias`.
4. **Visitantes da LP — 180 dias:** Mesma regra, retenção `180 dias`.
5. **Pessoas que clicaram nos botões do WhatsApp:** Evento `WhatsAppGroupClick`, retenção `180 dias` (ou `30/90` conforme estratégia).
6. **Visitantes que NÃO clicaram nos botões do WhatsApp:** Incluir `Visitantes de /grupo-whatsapp` (ex.: últimos 30 dias) **E EXCLUIR** pessoas que acionaram `WhatsAppGroupClick` nos últimos 30 dias.

### 5.3. Marcar `whatsapp_group_click` como Evento Principal no Google Analytics 4
1. Caso o GA4 esteja conectado dentro do GTM (`GTM-N66CW53H`), crie no GTM:
   - **Acionador:** Evento personalizado = `whatsapp_group_click`.
   - **Tag:** Evento do GA4 com nome `whatsapp_group_click` e parâmetros `button_position`, `campaign_source`, `campaign_medium`, `campaign_name`, `adset_id`, `ad_id` (lidos da Camada de Dados / `dataLayer`).
   - *(Alternativa direta)* Informe o ID `G-XXXXXXXXXX` em `/admin/marketing-pixels.php` (ou `GA4_MEASUREMENT_ID`) para envio direto via `gtag.js`.
2. No painel do **Google Analytics 4**: acesse **Administrador → Exibição de dados → Eventos**.
3. Localize `whatsapp_group_click` (ou clique em **Criar evento** / aguarde o primeiro disparo validado no **DebugView**).
4. Ative a chave **Marcar como evento principal** (Key Event).

---

## 6. Avaliação de Expansões Futuras

### 6.1. Integração Futura com Evolution API / Evolution Go (Seção 11)
O repositório já possui o serviço `includes/evocrm_service.php` integrado à Evolution API. Para acompanhar futuramente o crescimento real do grupo (quantidade atual, entradas/dia, saídas/dia e crescimento líquido) **sem afetar a produção**:
- **Arquitetura recomendada (isolada):**
  1. Configurar um webhook somente-leitura na Evolution API escutando exclusivamente o evento `GROUP_PARTICIPANTS_UPDATE` (`action`: `add` / `remove`) filtrado pelo JID específico do grupo de estudos, ou um cron diário de leitura via endpoint `/group/findGroupInfos/{instance}?groupJid=...`.
  2. Persistir apenas contadores agregados diários (`date`, `total_members`, `joined_count`, `left_count`, `net_growth`) em tabela isolada `lp_whatsapp_group_snapshots`, **sem armazenar números de telefone dos membros** e **sem enviar contatos à Meta**.
  3. Nunca reiniciar ou reconectar a instância WhatsApp de produção nem atribuir automaticamente um novo integrante a um clique/anúncio específico sem correlação técnica comprovada.

### 6.2. Expansão para Meta Conversions API — CAPI (Seção 13)
O painel `/admin/marketing-pixels.php` e a tabela `marketing_settings` já possuem os campos `capi_enabled`, `capi_access_token` e `capi_test_code`, e o endpoint `ajax_lp_whatsapp_track.php` já recebe e persiste o mesmo `event_id` usado no navegador (`fbq(..., { eventID })`).
- **Para ativar na Fase 2:** implementar envio assíncrono server-side via Graph API (`https://graph.facebook.com/v20.0/{PIXEL_ID}/events`) condicionado estritamente a `consent_marketing = 1` (jamais usar CAPI para contornar rejeição de cookies), utilizando o mesmo `event_id` para deduplicação automática, com token armazenado exclusivamente no servidor/variável de ambiente e fila com log controlado de falhas.

---

## 7. Backup e Procedimento de Rollback

- **Tag Git de Backup Criada antes das alterações:** `backup/pre-lp-whatsapp-2026-12-05` (apontando para o commit `e982885`).
- **Backup local de segurança:** cópia dos arquivos originais preservada em `scratch/backup_pre_lp_whatsapp_20261205/` (fora do versionamento Git).
- **Procedimento de Rollback Completo (caso necessário):**
  1. Reverter o commit no repositório:
     ```bash
     git revert <hash-do-commit>
     git push origin main
     ```
     Ou restaurar o estado exato da tag anterior:
     ```bash
     git checkout backup/pre-lp-whatsapp-2026-12-05 -- .htaccess db_config.php includes/MarketingTracker.php includes/footer.php privacidade.php sitemap.php admin/includes/header.php admin/marketing-pixels.php .env.example
     ```
  2. O push na branch `main` aciona automaticamente o GitHub Actions e restaura o container `isp_web` via Portainer.
  3. As tabelas novas (`lp_whatsapp_events`, `lp_whatsapp_ad_spend`) são isoladas e não-destrutivas — não afetam nenhuma tabela existente mesmo após rollback.
