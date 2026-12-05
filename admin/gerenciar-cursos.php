<?php
require_once 'auth.php';
require_once '../db_config.php';
require_once 'includes/admin_security.php';

// Criar pasta de uploads se não existir
if (!is_dir('../uploads')) {
    mkdir('../uploads', 0755, true);
}

function curso_slugify(string $text): string {
    $text = mb_strtolower(trim($text), 'UTF-8');
    $map = [
        'á'=>'a','à'=>'a','ã'=>'a','â'=>'a','ä'=>'a',
        'é'=>'e','è'=>'e','ê'=>'e','ë'=>'e',
        'í'=>'i','ì'=>'i','î'=>'i','ï'=>'i',
        'ó'=>'o','ò'=>'o','õ'=>'o','ô'=>'o','ö'=>'o',
        'ú'=>'u','ù'=>'u','û'=>'u','ü'=>'u',
        'ç'=>'c','ñ'=>'n'
    ];
    $text = strtr($text, $map);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-');
}

// Ações POST (Salvar / Excluir com proteção CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token();

    // Exclusão segura via POST
    if (($_POST['form_action'] ?? '') === 'delete' && !empty($_POST['delete_id'])) {
        $delId = (int)$_POST['delete_id'];
        try {
            $pdo->prepare("DELETE FROM cursos WHERE id = ?")->execute([$delId]);
            $pdo->prepare("DELETE FROM lotes WHERE item_type = 'curso' AND item_id = ?")->execute([$delId]);
            $_SESSION['msg'] = "Curso removido com sucesso.";
        } catch (\PDOException $e) {
            $_SESSION['erro'] = "Erro ao remover curso: " . $e->getMessage();
        }
        header("Location: gerenciar-cursos.php");
        exit;
    }

    // Inserção / Edição
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $price = ($_POST['price'] !== '' && is_numeric($_POST['price'])) ? (float)$_POST['price'] : 0;
    $duration = trim($_POST['duration'] ?? '');
    $modality = trim($_POST['modality'] ?? '') ?: 'Presencial e Online';

    // Suporte aos botões "Salvar Rascunho" vs "Salvar e Publicar"
    $saveMode = $_POST['save_mode'] ?? 'checkbox';
    if ($saveMode === 'draft') {
        $active = 0;
    } elseif ($saveMode === 'publish') {
        $active = 1;
    } else {
        $active = isset($_POST['active']) ? 1 : 0;
    }

    $description = $_POST['description'] ?? '';
    $features = $_POST['features'] ?? '';
    $payment_link = trim($_POST['payment_link'] ?? '');
    $payment_methods = trim($_POST['payment_methods'] ?? '');
    $info_extra = $_POST['info_extra'] ?? '';
    $disciplinas = $_POST['disciplinas'] ?? '';
    $conteudo = $_POST['conteudo'] ?? '';
    $status = trim($_POST['status'] ?? '') ?: 'Disponível';
    $image_alt = trim($_POST['image_alt'] ?? '');

    // Modalidades Presencial e Online
    $price_presencial = (isset($_POST['price_presencial']) && $_POST['price_presencial'] !== '' && is_numeric($_POST['price_presencial'])) ? (float)$_POST['price_presencial'] : null;
    $link_presencial = trim($_POST['link_presencial'] ?? '');
    $price_online = (isset($_POST['price_online']) && $_POST['price_online'] !== '' && is_numeric($_POST['price_online'])) ? (float)$_POST['price_online'] : null;
    $link_online = trim($_POST['link_online'] ?? '');

    // SEO
    $slug = trim($_POST['slug'] ?? '');
    if ($slug === '' && $title !== '') {
        $slug = curso_slugify($title);
    } else {
        $slug = curso_slugify($slug);
    }
    $meta_title = trim($_POST['meta_title'] ?? '');
    $meta_description = trim($_POST['meta_description'] ?? '');

    // Upload de Imagem
    $thumbnail = '';
    if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['thumbnail']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $thumbnail = uniqid('curso_') . '.' . $ext;
            move_uploaded_file($_FILES['thumbnail']['tmp_name'], '../uploads/' . $thumbnail);
        }
    }

    try {
        if (!empty($_POST['id'])) {
            $curso_id = (int)$_POST['id'];
            if ($thumbnail) {
                $stmt = $pdo->prepare("UPDATE cursos SET title=?, category=?, price=?, price_presencial=?, link_presencial=?, price_online=?, link_online=?, duration=?, modality=?, active=?, description=?, features=?, payment_link=?, payment_methods=?, info_extra=?, disciplinas=?, conteudo=?, status=?, thumbnail=?, image_alt=?, slug=?, meta_title=?, meta_description=? WHERE id=?");
                $stmt->execute([$title, $category, $price, $price_presencial, $link_presencial, $price_online, $link_online, $duration, $modality, $active, $description, $features, $payment_link, $payment_methods, $info_extra, $disciplinas, $conteudo, $status, $thumbnail, $image_alt, $slug, $meta_title, $meta_description, $curso_id]);
            } else {
                $stmt = $pdo->prepare("UPDATE cursos SET title=?, category=?, price=?, price_presencial=?, link_presencial=?, price_online=?, link_online=?, duration=?, modality=?, active=?, description=?, features=?, payment_link=?, payment_methods=?, info_extra=?, disciplinas=?, conteudo=?, status=?, image_alt=?, slug=?, meta_title=?, meta_description=? WHERE id=?");
                $stmt->execute([$title, $category, $price, $price_presencial, $link_presencial, $price_online, $link_online, $duration, $modality, $active, $description, $features, $payment_link, $payment_methods, $info_extra, $disciplinas, $conteudo, $status, $image_alt, $slug, $meta_title, $meta_description, $curso_id]);
            }
            $_SESSION['msg'] = $active ? "Curso atualizado e publicado com sucesso!" : "Curso salvo como rascunho!";
        } else {
            $stmt = $pdo->prepare("INSERT INTO cursos (title, category, price, price_presencial, link_presencial, price_online, link_online, duration, modality, active, description, features, payment_link, payment_methods, info_extra, disciplinas, conteudo, status, thumbnail, image_alt, slug, meta_title, meta_description) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$title, $category, $price, $price_presencial, $link_presencial, $price_online, $link_online, $duration, $modality, $active, $description, $features, $payment_link, $payment_methods, $info_extra, $disciplinas, $conteudo, $status, $thumbnail, $image_alt, $slug, $meta_title, $meta_description]);
            $curso_id = (int)$pdo->lastInsertId();
            $_SESSION['msg'] = $active ? "Novo curso cadastrado e publicado!" : "Novo curso salvo como rascunho!";
        }

        // Salvar Lotes do Curso
        $pdo->prepare("DELETE FROM lotes WHERE item_type = 'curso' AND item_id = ?")->execute([$curso_id]);
        if (!empty($_POST['lote_name']) && is_array($_POST['lote_name'])) {
            $stmtLote = $pdo->prepare("INSERT INTO lotes (item_type, item_id, lote_name, data_virada, price_presencial, link_presencial, price_online, link_online, price_geral, link_geral, order_index) VALUES ('curso', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            foreach ($_POST['lote_name'] as $idx => $lname) {
                $lname = trim((string)$lname);
                if ($lname === '') continue;
                $rawDv = trim((string)($_POST['lote_data_virada'][$idx] ?? ''));
                $dvirada = $rawDv !== '' ? str_replace('T', ' ', $rawDv) . (strlen($rawDv) === 16 ? ':00' : '') : null;
                $ppres = (isset($_POST['lote_price_presencial'][$idx]) && $_POST['lote_price_presencial'][$idx] !== '') ? (float)$_POST['lote_price_presencial'][$idx] : null;
                $lpres = trim((string)($_POST['lote_link_presencial'][$idx] ?? ''));
                $ponl = (isset($_POST['lote_price_online'][$idx]) && $_POST['lote_price_online'][$idx] !== '') ? (float)$_POST['lote_price_online'][$idx] : null;
                $lonl = trim((string)($_POST['lote_link_online'][$idx] ?? ''));
                $pgeral = (isset($_POST['lote_price_geral'][$idx]) && $_POST['lote_price_geral'][$idx] !== '') ? (float)$_POST['lote_price_geral'][$idx] : null;
                $lgeral = trim((string)($_POST['lote_link_geral'][$idx] ?? ''));
                $stmtLote->execute([$curso_id, $lname, $dvirada, $ppres, $lpres, $ponl, $lonl, $pgeral, $lgeral, $idx]);
            }
        }
    } catch (\PDOException $e) {
        if (strpos($e->getMessage(), 'Data too long') !== false) {
            $_SESSION['erro'] = "Erro ao salvar: O texto inserido em um dos campos excedeu o limite máximo de caracteres.";
        } else {
            $_SESSION['erro'] = "Erro no banco de dados: " . $e->getMessage();
        }
    }
    header("Location: gerenciar-cursos.php");
    exit;
}

$cursos = $pdo->query("SELECT * FROM cursos ORDER BY id DESC")->fetchAll();

// Carregar lotes de todos os cursos
$lotes_by_course = [];
try {
    $stmtL = $pdo->query("SELECT * FROM lotes WHERE item_type = 'curso' ORDER BY order_index ASC, id ASC");
    foreach ($stmtL->fetchAll() as $l) {
        $lotes_by_course[$l['item_id']][] = $l;
    }
} catch (Exception $e) {}

// KPIs
$kpi_total = count($cursos);
$kpi_publicados = 0;
$kpi_rascunhos = 0;
$kpi_reservas = 0;
foreach ($cursos as $c) {
    if (isset($c['active']) && (int)$c['active'] === 0) {
        $kpi_rascunhos++;
    } else {
        $kpi_publicados++;
    }
    if (($c['status'] ?? 'Disponível') === 'Pegando Reserva') {
        $kpi_reservas++;
    }
}

require_once 'includes/header.php';
?>

<!-- TinyMCE CDN -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/tinymce/6.8.3/tinymce.min.js" referrerpolicy="origin"></script>

<style>
    /* =====================================================================
       Estúdio Profissional de Cadastro & Pré-visualização de Cursos
       ===================================================================== */
    .cm-page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1rem;
        margin-bottom: 1.5rem;
    }
    .cm-page-title {
        margin: 0;
        color: #03045e;
        font-size: 1.5rem;
        font-weight: 800;
        display: flex;
        align-items: center;
        gap: 0.6rem;
    }
    .cm-page-subtitle {
        margin: 0.25rem 0 0;
        color: #64748b;
        font-size: 0.9rem;
    }
    .cm-header-actions {
        display: flex;
        gap: 0.6rem;
        flex-wrap: wrap;
    }

    /* Editor Card */
    .cm-editor-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 4px 18px rgba(3, 4, 94, 0.06);
        overflow: hidden;
        margin-bottom: 2rem;
    }

    .cm-editor-toolbar {
        background: linear-gradient(135deg, #03045e 0%, #070a7a 100%);
        color: #ffffff;
        padding: 1rem 1.5rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1rem;
    }
    .cm-mode-indicator {
        display: flex;
        align-items: center;
        gap: 0.7rem;
    }
    .cm-mode-pill {
        background: rgba(255, 128, 0, 0.22);
        border: 1px solid #ff8000;
        color: #ffb76b;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.8px;
        padding: 0.25rem 0.7rem;
        border-radius: 999px;
    }
    .cm-mode-pill.is-editing {
        background: rgba(16, 185, 129, 0.2);
        border-color: #34d399;
        color: #6ee7b7;
    }
    .cm-editor-heading {
        font-size: 1.05rem;
        font-weight: 700;
        margin: 0;
        color: #ffffff;
    }

    .cm-toolbar-btns {
        display: flex;
        gap: 0.5rem;
        flex-wrap: wrap;
        align-items: center;
    }
    .cm-btn-preview {
        background: #ff8000;
        color: #ffffff;
        border: none;
        padding: 0.55rem 1.1rem;
        border-radius: 8px;
        font-size: 0.86rem;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        box-shadow: 0 4px 12px rgba(255, 128, 0, 0.35);
        transition: transform 0.15s ease, background 0.15s ease;
    }
    .cm-btn-preview:hover {
        background: #e67300;
        transform: translateY(-1px);
    }
    .cm-btn-ghost-light {
        background: rgba(255, 255, 255, 0.12);
        color: #ffffff;
        border: 1px solid rgba(255, 255, 255, 0.25);
        padding: 0.52rem 0.95rem;
        border-radius: 8px;
        font-size: 0.84rem;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        transition: background 0.15s ease;
    }
    .cm-btn-ghost-light:hover {
        background: rgba(255, 255, 255, 0.22);
    }

    /* Abas do Formulário */
    .cm-tabs-nav {
        display: flex;
        gap: 0.25rem;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 0.65rem 1.25rem 0;
        overflow-x: auto;
    }
    .cm-tab-btn {
        background: transparent;
        border: 1px solid transparent;
        border-bottom: none;
        border-radius: 8px 8px 0 0;
        padding: 0.7rem 1.1rem;
        font-family: inherit;
        font-size: 0.86rem;
        font-weight: 600;
        color: #475569;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        white-space: nowrap;
        transition: all 0.2s ease;
        position: relative;
        bottom: -1px;
    }
    .cm-tab-btn:hover {
        color: #03045e;
        background: rgba(3, 4, 94, 0.04);
    }
    .cm-tab-btn.active {
        background: #ffffff;
        color: #03045e;
        border-color: #e2e8f0;
        border-bottom: 2px solid #ffffff;
        box-shadow: 0 -2px 0 #ff8000 inset;
    }
    .cm-tab-count {
        background: #e2e8f0;
        color: #334155;
        font-size: 0.7rem;
        font-weight: 700;
        padding: 0.1rem 0.45rem;
        border-radius: 999px;
    }
    .cm-tab-btn.active .cm-tab-count {
        background: #ff8000;
        color: #ffffff;
    }

    .cm-tab-panel {
        display: none;
        padding: 1.75rem 1.5rem;
    }
    .cm-tab-panel.active {
        display: block;
    }

    /* Grids de campos */
    .cm-grid-2 {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 1.25rem;
    }
    .cm-grid-3 {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 1rem;
    }
    .cm-grid-info {
        display: grid;
        grid-template-columns: 1.45fr 0.85fr;
        gap: 1.75rem;
        align-items: start;
    }
    @media (max-width: 960px) {
        .cm-grid-info, .cm-grid-2, .cm-grid-3 {
            grid-template-columns: 1fr;
        }
    }

    .cm-section-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 1.25rem;
        margin-bottom: 1.25rem;
    }
    .cm-section-box h4 {
        margin: 0 0 0.35rem;
        color: #03045e;
        font-size: 1rem;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    .cm-section-hint {
        margin: 0 0 1rem;
        color: #64748b;
        font-size: 0.84rem;
    }

    /* Upload de Capa com Preview Instantâneo */
    .cm-cover-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 1.25rem;
    }
    .cm-cover-preview {
        width: 100%;
        aspect-ratio: 1 / 1;
        max-height: 260px;
        border-radius: 10px;
        border: 2px dashed #cbd5e1;
        background: #ffffff;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        margin-bottom: 1rem;
        position: relative;
        cursor: pointer;
        transition: border-color 0.2s ease, background 0.2s ease;
    }
    .cm-cover-preview:hover {
        border-color: #ff8000;
        background: #fffaf5;
    }
    .cm-cover-preview img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .cm-cover-placeholder {
        text-align: center;
        padding: 1.25rem;
        color: #64748b;
        font-size: 0.85rem;
    }
    .cm-cover-placeholder i {
        font-size: 2.2rem;
        color: #94a3b8;
        margin-bottom: 0.5rem;
        display: block;
    }
    .cm-cover-badge {
        position: absolute;
        bottom: 8px;
        right: 8px;
        background: rgba(3, 4, 94, 0.88);
        color: #ffffff;
        font-size: 0.72rem;
        font-weight: 600;
        padding: 0.25rem 0.6rem;
        border-radius: 6px;
    }

    /* Toggle Switch de Visibilidade */
    .cm-visibility-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        padding: 0.9rem 1.1rem;
    }
    .cm-visibility-card strong {
        display: block;
        color: #0f172a;
        font-size: 0.92rem;
    }
    .cm-visibility-card small {
        color: #64748b;
        font-size: 0.8rem;
    }

    /* Cards de Modalidades (Presencial / Online) */
    .cm-modality-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-top: 3px solid #ff8000;
        border-radius: 10px;
        padding: 1.15rem;
    }
    .cm-modality-card.is-online {
        border-top-color: #0284c7;
    }
    .cm-modality-card h5 {
        margin: 0 0 0.85rem;
        font-size: 0.95rem;
        font-weight: 700;
        color: #03045e;
        display: flex;
        align-items: center;
        gap: 0.45rem;
    }

    /* Lotes Limpos e Profissionais */
    .cm-lote-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-left: 4px solid #ff8000;
        border-radius: 10px;
        padding: 1.15rem 1.25rem;
        margin-bottom: 1rem;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
    }
    .cm-lote-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.75rem;
        margin-bottom: 0.9rem;
        padding-bottom: 0.6rem;
        border-bottom: 1px solid #f1f5f9;
    }
    .cm-lote-subgrid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 0.85rem;
        background: #f8fafc;
        padding: 0.9rem;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
    }
    @media (max-width: 900px) {
        .cm-lote-subgrid {
            grid-template-columns: 1fr;
        }
    }

    /* Chips de Atalho (Recursos & Pagamento) */
    .cm-chips-wrap {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        margin-bottom: 0.75rem;
    }
    .cm-chip-btn {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        color: #334155;
        font-family: inherit;
        font-size: 0.8rem;
        font-weight: 600;
        padding: 0.35rem 0.75rem;
        border-radius: 999px;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .cm-chip-btn:hover {
        border-color: #ff8000;
        color: #03045e;
        background: #fff7ed;
    }
    .cm-pm-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 0.45rem 0.85rem;
        font-size: 0.84rem;
        font-weight: 600;
        color: #334155;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .cm-pm-pill:has(input:checked) {
        border-color: #03045e;
        background: #eef2ff;
        color: #03045e;
    }

    /* Mini Checklist Preview */
    .cm-checklist-preview {
        background: #03045e;
        color: #f1f5f9;
        border-radius: 10px;
        padding: 1.15rem;
    }
    .cm-checklist-preview h5 {
        margin: 0 0 0.75rem;
        color: #ff9924;
        font-size: 0.82rem;
        text-transform: uppercase;
        letter-spacing: 0.8px;
    }
    .cm-checklist-preview ul {
        list-style: none;
        padding: 0;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: 0.45rem;
        font-size: 0.86rem;
    }

    /* Google SERP Preview */
    .cm-serp-box {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 1.15rem 1.25rem;
        margin-top: 1rem;
    }
    .cm-serp-url {
        font-size: 0.78rem;
        color: #202124;
        margin-bottom: 0.2rem;
        word-break: break-all;
    }
    .cm-serp-title {
        font-size: 1.12rem;
        color: #1a0dab;
        font-weight: 500;
        margin: 0 0 0.25rem;
        line-height: 1.3;
    }
    .cm-serp-desc {
        font-size: 0.86rem;
        color: #4d5156;
        margin: 0;
        line-height: 1.5;
    }
    .cm-char-counter {
        float: right;
        font-size: 0.75rem;
        font-weight: 600;
        color: #64748b;
    }
    .cm-char-counter.over {
        color: #dc2626;
    }

    /* Rodapé do Editor */
    .cm-editor-footer {
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        padding: 1rem 1.5rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.85rem;
    }
    .cm-step-nav {
        display: flex;
        gap: 0.5rem;
    }
    .cm-save-actions {
        display: flex;
        gap: 0.6rem;
        flex-wrap: wrap;
    }

    /* Lista / Catálogo de Cursos */
    .cm-catalog-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.85rem;
        margin-bottom: 1rem;
    }
    .cm-search-box {
        position: relative;
        min-width: 260px;
        flex: 1;
        max-width: 420px;
    }
    .cm-search-box i {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
    }
    .cm-search-box input {
        padding-left: 36px;
    }
    .cm-filter-pills {
        display: flex;
        gap: 0.4rem;
        flex-wrap: wrap;
    }
    .cm-filter-pill {
        background: #f1f5f9;
        border: 1px solid #cbd5e1;
        color: #475569;
        padding: 0.4rem 0.85rem;
        border-radius: 999px;
        font-size: 0.8rem;
        font-weight: 600;
        cursor: pointer;
    }
    .cm-filter-pill.active {
        background: #03045e;
        border-color: #03045e;
        color: #ffffff;
    }
    .cm-thumb-cell {
        width: 56px;
        height: 56px;
        border-radius: 8px;
        object-fit: cover;
        border: 1px solid #e2e8f0;
        display: block;
    }
    .cm-thumb-empty {
        width: 56px;
        height: 56px;
        border-radius: 8px;
        background: #f1f5f9;
        color: #94a3b8;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        border: 1px solid #e2e8f0;
    }
    .cm-actions-cell {
        display: flex;
        gap: 0.35rem;
        flex-wrap: wrap;
    }

    /* =====================================================================
       Modal de Pré-visualização Fiel (Desktop / Tablet / Mobile)
       ===================================================================== */
    .cm-preview-modal {
        position: fixed;
        inset: 0;
        z-index: 99999;
        background: rgba(2, 6, 23, 0.88);
        backdrop-filter: blur(6px);
        display: none;
        flex-direction: column;
    }
    .cm-preview-modal.is-open {
        display: flex;
    }
    .cm-preview-topbar {
        background: #0f172a;
        color: #ffffff;
        border-bottom: 1px solid rgba(255, 255, 255, 0.12);
        padding: 0.7rem 1.25rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
    }
    .cm-preview-title-wrap {
        display: flex;
        align-items: center;
        gap: 0.65rem;
    }
    .cm-preview-title-wrap strong {
        font-size: 0.95rem;
        color: #ffffff;
    }
    .cm-preview-tag {
        background: #ff8000;
        color: #ffffff;
        font-size: 0.7rem;
        font-weight: 700;
        padding: 0.18rem 0.55rem;
        border-radius: 999px;
        text-transform: uppercase;
    }
    .cm-device-switcher {
        display: inline-flex;
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.15);
        border-radius: 8px;
        padding: 3px;
        gap: 3px;
    }
    .cm-device-btn {
        background: transparent;
        border: none;
        color: #cbd5e1;
        padding: 0.4rem 0.85rem;
        border-radius: 6px;
        font-family: inherit;
        font-size: 0.8rem;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
    }
    .cm-device-btn.active {
        background: #ff8000;
        color: #ffffff;
    }
    .cm-preview-stage {
        flex: 1;
        display: flex;
        justify-content: center;
        align-items: stretch;
        padding: 1rem;
        overflow: hidden;
        position: relative;
    }
    .cm-preview-frame-shell {
        width: 100%;
        height: 100%;
        background: #03045e;
        border-radius: 12px;
        overflow: hidden;
        border: 1px solid rgba(255, 255, 255, 0.18);
        box-shadow: 0 24px 60px rgba(0, 0, 0, 0.6);
        transition: width 0.25s ease;
        position: relative;
    }
    .cm-preview-frame-shell.mode-tablet {
        width: 768px;
        max-width: 100%;
    }
    .cm-preview-frame-shell.mode-mobile {
        width: 390px;
        max-width: 100%;
        border: 6px solid #1e293b;
        border-radius: 26px;
    }
    .cm-preview-iframe {
        width: 100%;
        height: 100%;
        border: none;
        background: #03045e;
        display: block;
    }
    .cm-preview-loader {
        position: absolute;
        inset: 0;
        background: rgba(3, 4, 94, 0.92);
        color: #ffffff;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.75rem;
        font-size: 0.95rem;
        z-index: 5;
    }
    .cm-preview-loader[hidden] {
        display: none;
    }
</style>

<!-- Cabeçalho da Página -->
<div class="cm-page-header">
    <div>
        <h2 class="cm-page-title">
            <i class="fas fa-graduation-cap" style="color: #ff8000;"></i>
            Gestão de Cursos Preparatórios
        </h2>
        <p class="cm-page-subtitle">
            Cadastre, organize e <strong>pré-visualize exatamente como a página do curso ficará no site</strong> (Desktop, Tablet e Mobile) antes de publicar.
        </p>
    </div>
    <div class="cm-header-actions">
        <a href="/cursos.php" target="_blank" class="btn btn-secondary">
            <i class="fas fa-external-link-alt"></i> Ver Catálogo no Site
        </a>
        <button type="button" class="btn" style="background: #ff8000;" onclick="startNewCourse()">
            <i class="fas fa-plus"></i> Novo Curso
        </button>
    </div>
</div>

<!-- Cards de Resumo (KPIs) -->
<div class="grid-cards">
    <div class="stat-card" style="border-left-color: #03045e;">
        <h3>Total de Cursos</h3>
        <p class="val"><?= $kpi_total ?></p>
    </div>
    <div class="stat-card" style="border-left-color: #16a34a;">
        <h3>Publicados no Site</h3>
        <p class="val" style="color: #16a34a;"><?= $kpi_publicados ?></p>
    </div>
    <div class="stat-card" style="border-left-color: #64748b;">
        <h3>Rascunhos (Inativos)</h3>
        <p class="val" style="color: #64748b;"><?= $kpi_rascunhos ?></p>
    </div>
    <div class="stat-card" style="border-left-color: #ff8000;">
        <h3>Pegando Reserva</h3>
        <p class="val" style="color: #ff8000;"><?= $kpi_reservas ?></p>
    </div>
</div>

<!-- =========================================================================
     ESTÚDIO DE CADASTRO E EDIÇÃO DE CURSO (COM ABAS E PREVIEW AO VIVO)
     ========================================================================= -->
<div class="cm-editor-card" id="courseEditorCard">
    <form method="POST" enctype="multipart/form-data" id="courseMainForm">
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="curso_id">
        <input type="hidden" name="save_mode" id="curso_save_mode" value="checkbox">
        <input type="hidden" id="curso_existing_thumbnail" value="">

        <!-- Barra Superior do Editor -->
        <div class="cm-editor-toolbar">
            <div class="cm-mode-indicator">
                <span class="cm-mode-pill" id="editorModePill">Novo Curso</span>
                <h3 class="cm-editor-heading" id="editorModeTitle">Cadastrar novo curso preparatório</h3>
            </div>
            <div class="cm-toolbar-btns">
                <button type="button" class="cm-btn-preview" onclick="openFormPreview('modal')">
                    <i class="fas fa-eye"></i> Pré-visualizar Página
                </button>
                <button type="button" class="cm-btn-ghost-light" onclick="openFormPreview('newtab')" title="Abrir pré-visualização em uma nova aba">
                    <i class="fas fa-external-link-alt"></i> Nova Aba
                </button>
                <button type="button" class="cm-btn-ghost-light" onclick="resetForm()" title="Limpar formulário para cadastrar um novo curso">
                    <i class="fas fa-eraser"></i> Limpar
                </button>
            </div>
        </div>

        <!-- Navegação por Abas -->
        <div class="cm-tabs-nav" role="tablist" aria-label="Etapas do cadastro do curso">
            <button type="button" class="cm-tab-btn active" data-tab="tab-info" role="tab" aria-selected="true">
                <i class="fas fa-info-circle"></i> 1. Informações &amp; Capa
            </button>
            <button type="button" class="cm-tab-btn" data-tab="tab-desc" role="tab" aria-selected="false">
                <i class="fas fa-align-left"></i> 2. Descrição &amp; Conteúdo
            </button>
            <button type="button" class="cm-tab-btn" data-tab="tab-pricing" role="tab" aria-selected="false">
                <i class="fas fa-tags"></i> 3. Preços, Modalidades &amp; Lotes
                <span class="cm-tab-count" id="tabLotesCount">0</span>
            </button>
            <button type="button" class="cm-tab-btn" data-tab="tab-sales" role="tab" aria-selected="false">
                <i class="fas fa-shopping-cart"></i> 4. Caixa de Venda &amp; Pagamento
            </button>
            <button type="button" class="cm-tab-btn" data-tab="tab-seo" role="tab" aria-selected="false">
                <i class="fas fa-search"></i> 5. SEO &amp; Google
            </button>
        </div>

        <!-- ABA 1: INFORMAÇÕES BÁSICAS & CAPA -->
        <div class="cm-tab-panel active" id="tab-info" role="tabpanel">
            <div class="cm-grid-info">
                <div>
                    <div class="cm-grid-2">
                        <div class="form-group">
                            <label for="curso_title">Título do Curso *</label>
                            <input type="text" name="title" id="curso_title" class="form-control" required placeholder="Ex: SEDUC MA — Preparatório Completo" oninput="updateSeoPreview()">
                        </div>
                        <div class="form-group">
                            <label for="curso_category">Subtítulo / Categoria <small style="color: #64748b; font-weight: 400;">(Opcional)</small></label>
                            <input type="text" name="category" id="curso_category" class="form-control" placeholder="Ex: Concurso Educação • Pós-Edital">
                        </div>
                    </div>

                    <div class="cm-grid-3">
                        <div class="form-group">
                            <label for="curso_duration">Duração / Carga Horária</label>
                            <input type="text" name="duration" id="curso_duration" class="form-control" placeholder="Ex: 144h">
                        </div>
                        <div class="form-group">
                            <label for="curso_modality">Modalidade</label>
                            <select name="modality" id="curso_modality" class="form-control">
                                <option value="Presencial e Online">Presencial e Online</option>
                                <option value="100% Online">100% Online</option>
                                <option value="Presencial">Presencial</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="curso_status">Status de Vagas</label>
                            <select name="status" id="curso_status" class="form-control">
                                <option value="Disponível">Disponível (Matrículas Abertas)</option>
                                <option value="Pegando Reserva">Pegando Reserva (Lista de Espera)</option>
                            </select>
                        </div>
                    </div>

                    <div class="cm-visibility-card">
                        <div>
                            <strong>Visibilidade no Site</strong>
                            <small>Desmarque para manter como <strong>Rascunho</strong> e revisar na pré-visualização antes de publicar.</small>
                        </div>
                        <label style="display: inline-flex; align-items: center; gap: 0.5rem; cursor: pointer; font-weight: 700; color: #03045e; margin: 0;">
                            <input type="checkbox" name="active" id="curso_active" value="1" checked style="width: 20px; height: 20px; accent-color: #16a34a;">
                            <span>Publicado</span>
                        </label>
                    </div>
                </div>

                <!-- Coluna Direita: Upload e Pré-visualização da Capa -->
                <div class="cm-cover-box">
                    <label style="font-weight: 700; color: #03045e; display: block; margin-bottom: 0.65rem;">
                        <i class="fas fa-image" style="color: #ff8000;"></i> Capa do Curso (Thumbnail 1:1)
                    </label>
                    <div class="cm-cover-preview" id="coverPreviewBox" onclick="document.getElementById('curso_thumbnail').click()" title="Clique para selecionar uma nova imagem de capa">
                        <div class="cm-cover-placeholder" id="coverPlaceholder">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <strong>Clique para enviar a capa</strong><br>
                            <span>Formatos JPG, PNG ou WebP (ideal 1080×1080)</span>
                        </div>
                        <img id="coverPreviewImg" src="" alt="Pré-visualização da capa" style="display: none;">
                        <span class="cm-cover-badge" id="coverPreviewBadge" style="display: none;">Capa atual</span>
                    </div>
                    <input type="file" name="thumbnail" id="curso_thumbnail" class="form-control" accept="image/jpeg,image/png,image/webp" onchange="handleCoverFileChange(this)">

                    <div class="form-group" style="margin-top: 0.85rem; margin-bottom: 0;">
                        <label for="curso_image_alt">Texto Alternativo da Imagem (Acessibilidade &amp; SEO)</label>
                        <input type="text" name="image_alt" id="curso_image_alt" class="form-control" placeholder="Ex: Capa do preparatório SEDUC MA ISP">
                    </div>
                </div>
            </div>
        </div>

        <!-- ABA 2: DESCRIÇÃO & CONTEÚDO -->
        <div class="cm-tab-panel" id="tab-desc" role="tabpanel">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 0.85rem;">
                <div>
                    <h4 style="margin: 0; color: #03045e; font-size: 1.05rem;">Descrição Completa (Seção "Sobre o Curso")</h4>
                    <small style="color: #64748b;">Organize o texto com títulos, listas e negrito. Use o botão <strong>Pré-visualizar Página</strong> a qualquer momento para conferir o contraste no layout real do site.</small>
                </div>
                <button type="button" class="btn btn-sm" style="background: #ff8000;" onclick="openFormPreview('modal')">
                    <i class="fas fa-eye"></i> Ver como ficou na página
                </button>
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <textarea name="description" id="curso_desc" class="form-control" rows="10"></textarea>
            </div>
        </div>

        <!-- ABA 3: PREÇOS, MODALIDADES & LOTES -->
        <div class="cm-tab-panel" id="tab-pricing" role="tabpanel">
            <div class="cm-section-box">
                <h4><i class="fas fa-money-bill-wave" style="color: #16a34a;"></i> Valor e Link Padrão (Preço Único)</h4>
                <p class="cm-section-hint">Preencha quando o curso tiver um valor único ou link padrão de checkout/reserva.</p>
                <div class="cm-grid-2">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="curso_price">Preço Padrão (R$) <small style="color: #64748b; font-weight: 400;">(Opcional se usar modalidades)</small></label>
                        <input type="number" step="0.01" name="price" id="curso_price" class="form-control" placeholder="Ex: 297.00">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="curso_payment_link">Link Padrão de Pagamento / Reserva</label>
                        <input type="url" name="payment_link" id="curso_payment_link" class="form-control" placeholder="https://portal.isentidos.com.br/...">
                    </div>
                </div>
            </div>

            <div class="cm-section-box">
                <h4><i class="fas fa-layer-group" style="color: #ff8000;"></i> Preços &amp; Links Diferenciados por Modalidade</h4>
                <p class="cm-section-hint">Quando preenchidos, a página do curso exibe automaticamente cartões separados para <strong>Presencial</strong> e <strong>Online</strong>.</p>
                <div class="cm-grid-2">
                    <div class="cm-modality-card">
                        <h5>🏫 Modalidade Presencial</h5>
                        <div class="form-group">
                            <label for="curso_price_presencial">Preço Presencial (R$)</label>
                            <input type="number" step="0.01" name="price_presencial" id="curso_price_presencial" class="form-control" placeholder="Ex: 450.00">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="curso_link_presencial">Link de Checkout Presencial</label>
                            <input type="url" name="link_presencial" id="curso_link_presencial" class="form-control" placeholder="https://...">
                        </div>
                    </div>

                    <div class="cm-modality-card is-online">
                        <h5>💻 Modalidade Online</h5>
                        <div class="form-group">
                            <label for="curso_price_online">Preço Online (R$)</label>
                            <input type="number" step="0.01" name="price_online" id="curso_price_online" class="form-control" placeholder="Ex: 320.00">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="curso_link_online">Link de Checkout Online</label>
                            <input type="url" name="link_online" id="curso_link_online" class="form-control" placeholder="https://...">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Lotes de Venda com Virada Automática -->
            <div class="cm-section-box" style="border-color: #fdba74; background: #fffaf5;">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 1rem;">
                    <div>
                        <h4 style="margin: 0; color: #c2410c;"><i class="fas fa-stopwatch"></i> Lotes de Venda &amp; Virada Automática por Data</h4>
                        <p class="cm-section-hint" style="margin: 0.25rem 0 0;">O sistema ativa automaticamente o próximo lote na data/hora programada — você também pode testar o resultado na Pré-visualização!</p>
                    </div>
                    <button type="button" class="btn" style="background: #ff8000;" onclick="addLoteRow()">
                        <i class="fas fa-plus"></i> Adicionar Lote
                    </button>
                </div>
                <div id="lotes_container"></div>
            </div>
        </div>

        <!-- ABA 4: CAIXA DE VENDA & PAGAMENTO -->
        <div class="cm-tab-panel" id="tab-sales" role="tabpanel">
            <div class="cm-grid-info">
                <div>
                    <div class="form-group">
                        <label for="curso_features">O que inclui no Curso (Itens da caixa lateral de investimento — 1 por linha)</label>
                        <div class="cm-chips-wrap" aria-label="Atalhos para adicionar benefícios">
                            <button type="button" class="cm-chip-btn" onclick="appendFeatureItem('Acesso Imediato')">+ Acesso Imediato</button>
                            <button type="button" class="cm-chip-btn" onclick="appendFeatureItem('Material em PDF')">+ Material em PDF</button>
                            <button type="button" class="cm-chip-btn" onclick="appendFeatureItem('Simulados Cronometrados')">+ Simulados</button>
                            <button type="button" class="cm-chip-btn" onclick="appendFeatureItem('Banco de Questões')">+ Banco de Questões</button>
                            <button type="button" class="cm-chip-btn" onclick="appendFeatureItem('Aulas ao Vivo + Gravações')">+ Aulas ao Vivo</button>
                            <button type="button" class="cm-chip-btn" onclick="appendFeatureItem('Suporte Pedagógico')">+ Suporte</button>
                        </div>
                        <textarea name="features" id="curso_features" class="form-control" rows="6" placeholder="Acesso Imediato&#10;Material em PDF&#10;Simulados&#10;Suporte" oninput="renderChecklistPreview()"></textarea>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="curso_payment_methods">Formas de Pagamento Aceitas</label>
                        <div class="cm-chips-wrap">
                            <label class="cm-pm-pill"><input type="checkbox" class="pm-chk" value="Cartão de Crédito" onchange="togglePaymentMethod('Cartão de Crédito', this.checked)"> 💳 Cartão de Crédito</label>
                            <label class="cm-pm-pill"><input type="checkbox" class="pm-chk" value="Pix" onchange="togglePaymentMethod('Pix', this.checked)"> ⚡ Pix</label>
                            <label class="cm-pm-pill"><input type="checkbox" class="pm-chk" value="Boleto Bancário" onchange="togglePaymentMethod('Boleto Bancário', this.checked)"> 📄 Boleto Bancário</label>
                            <label class="cm-pm-pill"><input type="checkbox" class="pm-chk" value="Assinatura Recorrente" onchange="togglePaymentMethod('Assinatura Recorrente', this.checked)"> 🔄 Assinatura Recorrente</label>
                        </div>
                        <input type="text" name="payment_methods" id="curso_payment_methods" class="form-control" placeholder="Ex: Cartão de Crédito, Pix, Boleto Bancário" oninput="syncCheckboxesFromInput()">
                    </div>
                </div>

                <div>
                    <div class="cm-checklist-preview">
                        <h5>Prévia da Lista na Caixa de Venda</h5>
                        <ul id="featuresLiveList"></ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- ABA 5: SEO & GOOGLE PREVIEW -->
        <div class="cm-tab-panel" id="tab-seo" role="tabpanel">
            <div class="cm-grid-2">
                <div>
                    <div class="form-group">
                        <label for="curso_slug">Slug (URL Amigável)</label>
                        <div style="display: flex; gap: 0.5rem;">
                            <input type="text" name="slug" id="curso_slug" class="form-control" placeholder="exemplo-de-curso" oninput="updateSeoPreview()">
                            <button type="button" class="btn btn-secondary" onclick="fillSlugFromTitle()" style="white-space: nowrap;">
                                <i class="fas fa-magic"></i> Gerar
                            </button>
                        </div>
                        <small style="color: #64748b;">URL final: <code>https://isppreparatorios.com.br/curso/<span id="slugUrlPreview">seu-curso</span></code></small>
                    </div>

                    <div class="form-group">
                        <label for="curso_meta_title">
                            Meta Title (Título no Google)
                            <span class="cm-char-counter" id="metaTitleCounter">0/60</span>
                        </label>
                        <input type="text" name="meta_title" id="curso_meta_title" class="form-control" placeholder="Deixe vazio para usar o título do curso" oninput="updateSeoPreview()">
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="curso_meta_description">
                            Meta Description (Resumo no Google)
                            <span class="cm-char-counter" id="metaDescCounter">0/160</span>
                        </label>
                        <textarea name="meta_description" id="curso_meta_description" class="form-control" rows="3" placeholder="Resumo atrativo para resultados de busca (até 160 caracteres)..." oninput="updateSeoPreview()"></textarea>
                    </div>
                </div>

                <div>
                    <label style="font-weight: 700; color: #03045e; display: block; margin-bottom: 0.5rem;">
                        <i class="fab fa-google" style="color: #4285f4;"></i> Pré-visualização nos Resultados do Google
                    </label>
                    <div class="cm-serp-box">
                        <div class="cm-serp-url" id="serpUrl">https://isppreparatorios.com.br/curso/seu-curso</div>
                        <div class="cm-serp-title" id="serpTitle">Título do Curso | ISP Preparatórios</div>
                        <p class="cm-serp-desc" id="serpDesc">Preencha a descrição ou meta description para visualizar como este curso aparecerá nos resultados de pesquisa.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Rodapé Fixo do Editor -->
        <div class="cm-editor-footer">
            <div class="cm-step-nav">
                <button type="button" class="btn btn-secondary" id="btnPrevTab" onclick="navigateTab(-1)">
                    <i class="fas fa-arrow-left"></i> Anterior
                </button>
                <button type="button" class="btn btn-secondary" id="btnNextTab" onclick="navigateTab(1)">
                    Próxima Etapa <i class="fas fa-arrow-right"></i>
                </button>
            </div>

            <div class="cm-save-actions">
                <button type="button" class="cm-btn-preview" onclick="openFormPreview('modal')">
                    <i class="fas fa-eye"></i> Pré-visualizar
                </button>
                <button type="button" class="btn btn-secondary" onclick="submitCourseWithMode('draft')">
                    <i class="fas fa-file-alt"></i> Salvar Rascunho
                </button>
                <button type="button" class="btn btn-success" onclick="submitCourseWithMode('publish')" style="font-weight: 700;">
                    <i class="fas fa-check-circle"></i> Salvar e Publicar
                </button>
            </div>
        </div>
    </form>
</div>

<!-- =========================================================================
     CATÁLOGO DE CURSOS CADASTRADOS (COM BUSCA, FILTROS E PREVIEW DIRETO)
     ========================================================================= -->
<div class="card">
    <div class="cm-catalog-bar">
        <div>
            <h3 style="margin: 0; color: #03045e; font-size: 1.2rem;">
                <i class="fas fa-list-ul" style="color: #ff8000;"></i> Cursos Cadastrados
            </h3>
            <small style="color: #64748b;">Clique em <strong>Preview</strong> para visualizar qualquer curso (inclusive rascunhos) antes de publicar.</small>
        </div>

        <div class="cm-search-box">
            <i class="fas fa-search"></i>
            <input type="text" id="catalogSearch" class="form-control" placeholder="Buscar curso por título ou categoria..." oninput="filterCatalog()">
        </div>

        <div class="cm-filter-pills">
            <button type="button" class="cm-filter-pill active" data-cat-filter="all" onclick="setCatalogFilter('all', this)">Todos (<?= $kpi_total ?>)</button>
            <button type="button" class="cm-filter-pill" data-cat-filter="published" onclick="setCatalogFilter('published', this)">Publicados (<?= $kpi_publicados ?>)</button>
            <button type="button" class="cm-filter-pill" data-cat-filter="draft" onclick="setCatalogFilter('draft', this)">Rascunhos (<?= $kpi_rascunhos ?>)</button>
            <button type="button" class="cm-filter-pill" data-cat-filter="reserva" onclick="setCatalogFilter('reserva', this)">Reserva (<?= $kpi_reservas ?>)</button>
        </div>
    </div>

    <div style="overflow-x: auto;">
        <table class="table" id="coursesCatalogTable">
            <thead>
                <tr>
                    <th style="width: 68px;">Capa</th>
                    <th>Curso / Modalidade</th>
                    <th>Status</th>
                    <th>Visibilidade</th>
                    <th>Valores / Lotes</th>
                    <th style="width: 280px;">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($cursos)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 2rem; color: #64748b;">Nenhum curso cadastrado ainda.</td>
                    </tr>
                <?php else: foreach ($cursos as $c):
                    $isDraft = isset($c['active']) && (int)$c['active'] === 0;
                    $isReserva = ($c['status'] ?? 'Disponível') === 'Pegando Reserva';
                    $courseLotes = $lotes_by_course[$c['id']] ?? [];
                    $publicUrl = !empty($c['slug']) ? '/curso/' . $c['slug'] : '/curso-detalhes.php?id=' . $c['id'];
                ?>
                <tr class="cm-course-row"
                    data-title="<?= htmlspecialchars(mb_strtolower($c['title'] . ' ' . ($c['category'] ?? '')), ENT_QUOTES, 'UTF-8') ?>"
                    data-published="<?= $isDraft ? '0' : '1' ?>"
                    data-reserva="<?= $isReserva ? '1' : '0' ?>">
                    <td>
                        <?php if (!empty($c['thumbnail'])): ?>
                            <img src="../uploads/<?= htmlspecialchars($c['thumbnail']) ?>" alt="" class="cm-thumb-cell">
                        <?php else: ?>
                            <div class="cm-thumb-empty"><i class="fas fa-image"></i></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <strong style="color: #0f172a; font-size: 0.94rem; display: block;"><?= htmlspecialchars($c['title']) ?></strong>
                        <small style="color: #64748b;">
                            #<?= (int)$c['id'] ?>
                            <?php if (!empty($c['category'])): ?> • <?= htmlspecialchars($c['category']) ?><?php endif; ?>
                            <?php if (!empty($c['duration'])): ?> • ⏱ <?= htmlspecialchars($c['duration']) ?><?php endif; ?>
                            • 📍 <?= htmlspecialchars($c['modality'] ?: 'Presencial e Online') ?>
                        </small>
                    </td>
                    <td>
                        <?php if ($isReserva): ?>
                            <span class="badge badge-warning">🚨 Reserva</span>
                        <?php else: ?>
                            <span class="badge badge-success">✅ Disponível</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($isDraft): ?>
                            <span class="badge badge-secondary"><i class="fas fa-eye-slash"></i> Rascunho</span>
                        <?php else: ?>
                            <span class="badge badge-info"><i class="fas fa-globe"></i> Publicado</span>
                        <?php endif; ?>
                    </td>
                    <td style="font-size: 0.84rem;">
                        <?php if (!empty($c['price_presencial']) || !empty($c['price_online'])): ?>
                            <?php if (!empty($c['price_presencial'])): ?>
                                <div>🏫 <strong>R$ <?= number_format((float)$c['price_presencial'], 2, ',', '.') ?></strong></div>
                            <?php endif; ?>
                            <?php if (!empty($c['price_online'])): ?>
                                <div>💻 <strong>R$ <?= number_format((float)$c['price_online'], 2, ',', '.') ?></strong></div>
                            <?php endif; ?>
                        <?php elseif ((float)$c['price'] > 0): ?>
                            <strong>R$ <?= number_format((float)$c['price'], 2, ',', '.') ?></strong>
                        <?php else: ?>
                            <span style="color: #64748b;">Sob consulta</span>
                        <?php endif; ?>
                        <?php if (!empty($courseLotes)): ?>
                            <span class="badge badge-warning" style="margin-top: 4px;">🏷️ <?= count($courseLotes) ?> lote(s)</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="cm-actions-cell">
                            <button type="button" class="btn btn-sm" style="background: #ff8000;" onclick="openSavedPreview(<?= (int)$c['id'] ?>, <?= htmlspecialchars(json_encode($c['title']), ENT_QUOTES, 'UTF-8') ?>)" title="Pré-visualizar página deste curso">
                                <i class="fas fa-eye"></i> Preview
                            </button>
                            <?php if (!$isDraft): ?>
                                <a href="<?= htmlspecialchars($publicUrl) ?>" target="_blank" class="btn btn-sm btn-secondary" title="Abrir página publicada no site">
                                    <i class="fas fa-external-link-alt"></i>
                                </a>
                            <?php endif; ?>
                            <button type="button" class="btn btn-sm" onclick="editarCurso(<?= htmlspecialchars(json_encode($c), ENT_QUOTES, 'UTF-8') ?>)" title="Editar curso">
                                <i class="fas fa-edit"></i> Editar
                            </button>
                            <form method="POST" action="gerenciar-cursos.php" style="display: inline;" onsubmit="return confirm('Tem certeza que deseja excluir este curso e seus lotes?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="form_action" value="delete">
                                <input type="hidden" name="delete_id" value="<?= (int)$c['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger" title="Excluir curso">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Formulário Oculto Auxiliar para Enviar Preview ao Vivo sem Salvar no BD -->
<form id="previewCourseForm" method="POST" action="preview-curso.php" style="display: none;"></form>

<!-- =========================================================================
     MODAL DE PRÉ-VISUALIZAÇÃO FIEL (DESKTOP / TABLET / MOBILE)
     ========================================================================= -->
<div class="cm-preview-modal" id="coursePreviewModal" role="dialog" aria-modal="true" aria-labelledby="previewModalTitle">
    <div class="cm-preview-topbar">
        <div class="cm-preview-title-wrap">
            <span class="cm-preview-tag">Pré-visualização</span>
            <strong id="previewModalTitle">Página do Curso</strong>
        </div>

        <div class="cm-device-switcher" role="group" aria-label="Tamanho da tela de pré-visualização">
            <button type="button" class="cm-device-btn active" data-device="desktop" onclick="setPreviewDevice('desktop', this)">
                <i class="fas fa-desktop"></i> Desktop
            </button>
            <button type="button" class="cm-device-btn" data-device="tablet" onclick="setPreviewDevice('tablet', this)">
                <i class="fas fa-tablet-alt"></i> Tablet
            </button>
            <button type="button" class="cm-device-btn" data-device="mobile" onclick="setPreviewDevice('mobile', this)">
                <i class="fas fa-mobile-alt"></i> Mobile
            </button>
        </div>

        <div style="display: flex; gap: 0.5rem; align-items: center;">
            <button type="button" class="cm-btn-ghost-light" id="btnPreviewRefresh" onclick="refreshCurrentPreview()">
                <i class="fas fa-sync-alt"></i> Atualizar
            </button>
            <button type="button" class="cm-btn-ghost-light" id="btnPreviewOpenTab" onclick="openCurrentPreviewInNewTab()">
                <i class="fas fa-external-link-alt"></i> Nova Aba
            </button>
            <button type="button" class="btn btn-danger btn-sm" onclick="closePreviewModal()" style="padding: 0.45rem 0.9rem;">
                <i class="fas fa-times"></i> Fechar
            </button>
        </div>
    </div>

    <div class="cm-preview-stage">
        <div class="cm-preview-frame-shell" id="previewFrameShell">
            <div class="cm-preview-loader" id="previewLoader">
                <i class="fas fa-circle-notch fa-spin" style="font-size: 2rem; color: #ff8000;"></i>
                <span>Renderizando página fiel do curso...</span>
            </div>
            <iframe name="coursePreviewIframe" id="coursePreviewIframe" class="cm-preview-iframe" title="Pré-visualização da página do curso"></iframe>
        </div>
    </div>
</div>

<script>
const lotesByCourse = <?= json_encode($lotes_by_course, JSON_UNESCAPED_UNICODE) ?>;
const tabOrder = ['tab-info', 'tab-desc', 'tab-pricing', 'tab-sales', 'tab-seo'];
let currentTabIdx = 0;
let loteCounter = 0;
let selectedCoverDataUrl = '';
let lastPreviewContext = { type: 'form', id: null };
let currentCatalogFilter = 'all';

/* =========================================================================
   1. Navegação por Abas do Editor
   ========================================================================= */
function activateTabById(tabId) {
    const idx = tabOrder.indexOf(tabId);
    if (idx === -1) return;
    currentTabIdx = idx;

    document.querySelectorAll('.cm-tab-btn').forEach(btn => {
        const isActive = btn.getAttribute('data-tab') === tabId;
        btn.classList.toggle('active', isActive);
        btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
    });

    document.querySelectorAll('.cm-tab-panel').forEach(panel => {
        panel.classList.toggle('active', panel.id === tabId);
    });

    document.getElementById('btnPrevTab').disabled = (currentTabIdx === 0);
    document.getElementById('btnNextTab').disabled = (currentTabIdx === tabOrder.length - 1);
}

document.querySelectorAll('.cm-tab-btn').forEach(btn => {
    btn.addEventListener('click', () => activateTabById(btn.getAttribute('data-tab')));
});

function navigateTab(delta) {
    const next = currentTabIdx + delta;
    if (next >= 0 && next < tabOrder.length) {
        activateTabById(tabOrder[next]);
    }
}

/* =========================================================================
   2. TinyMCE (Tema Claro Profissional integrado ao Painel Admin)
   ========================================================================= */
tinymce.init({
    selector: '#curso_desc',
    plugins: 'anchor autolink charmap codesample emoticons image link lists media searchreplace table visualblocks wordcount code preview',
    toolbar: 'undo redo | blocks fontsize | bold italic underline | forecolor backcolor | align | bullist numlist | link image table | removeformat code',
    height: 360,
    language: 'pt_BR',
    menubar: false,
    branding: false,
    content_style: 'body { font-family: Poppins, Helvetica, Arial, sans-serif; font-size: 15px; line-height: 1.7; color: #1e293b; padding: 8px 12px; }',
    valid_children: '+body[style],+div[style]',
    extended_valid_elements: 'style[type|media|scoped]',
    setup: function(editor) {
        editor.on('change keyup', function() {
            updateSeoPreview();
        });
    }
});

/* =========================================================================
   3. Upload & Pré-visualização Instantânea da Capa
   ========================================================================= */
function showCoverPreview(src, badgeText) {
    const img = document.getElementById('coverPreviewImg');
    const placeholder = document.getElementById('coverPlaceholder');
    const badge = document.getElementById('coverPreviewBadge');

    if (src) {
        img.src = src;
        img.style.display = 'block';
        placeholder.style.display = 'none';
        badge.textContent = badgeText || 'Capa atual';
        badge.style.display = 'inline-block';
    } else {
        img.src = '';
        img.style.display = 'none';
        placeholder.style.display = 'block';
        badge.style.display = 'none';
    }
}

function handleCoverFileChange(input) {
    if (!input.files || !input.files[0]) {
        selectedCoverDataUrl = '';
        const existing = document.getElementById('curso_existing_thumbnail').value;
        showCoverPreview(existing ? '../uploads/' + existing : '', 'Capa salva');
        return;
    }

    const file = input.files[0];
    if (file.size > 5 * 1024 * 1024) {
        alert('A imagem selecionada ultrapassa 5 MB. Escolha uma imagem otimizada.');
        input.value = '';
        return;
    }

    const reader = new FileReader();
    reader.onload = function(e) {
        selectedCoverDataUrl = e.target.result || '';
        showCoverPreview(selectedCoverDataUrl, 'Nova capa (não salva)');
    };
    reader.readAsDataURL(file);
}

/* =========================================================================
   4. Gerenciador de Lotes (Cards Claros & Contagem na Aba)
   ========================================================================= */
function updateLotesCountBadge() {
    const count = document.querySelectorAll('#lotes_container .lote-row-item').length;
    const badge = document.getElementById('tabLotesCount');
    if (badge) badge.textContent = count;
}

function checkLotesEmptyState() {
    const container = document.getElementById('lotes_container');
    const items = container.querySelectorAll('.lote-row-item');
    let emptyNotice = document.getElementById('lotes_empty_notice');

    if (items.length === 0) {
        if (!emptyNotice) {
            emptyNotice = document.createElement('div');
            emptyNotice.id = 'lotes_empty_notice';
            emptyNotice.style.cssText = 'background: #ffffff; border: 2px dashed #fdba74; border-radius: 10px; padding: 1.5rem; text-align: center;';
            emptyNotice.innerHTML = `
                <p style="color: #475569; margin: 0 0 0.85rem; font-size: 0.9rem;">
                    <strong>Nenhum lote programado.</strong><br>
                    Adicione lotes caso queira virada automática de preço por data/hora (ex: 1º Lote, 2º Lote).
                </p>
                <button type="button" class="btn" style="background: #ff8000;" onclick="addLoteRow()">
                    <i class="fas fa-plus"></i> Cadastrar 1º Lote
                </button>
            `;
            container.appendChild(emptyNotice);
        }
    } else if (emptyNotice) {
        emptyNotice.remove();
    }
    updateLotesCountBadge();
}

function escapeAttr(str) {
    return String(str || '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

function addLoteRow(lote = {}) {
    const emptyNotice = document.getElementById('lotes_empty_notice');
    if (emptyNotice) emptyNotice.remove();

    loteCounter++;
    const container = document.getElementById('lotes_container');
    const div = document.createElement('div');
    div.className = 'cm-lote-card lote-row-item';

    const dvirada = lote.data_virada ? String(lote.data_virada).replace(' ', 'T').substring(0, 16) : '';

    div.innerHTML = `
        <div class="cm-lote-head">
            <strong style="color: #03045e; font-size: 0.95rem;"><i class="fas fa-tag" style="color: #ff8000;"></i> Lote #${loteCounter}</strong>
            <button type="button" onclick="this.closest('.lote-row-item').remove(); checkLotesEmptyState();" class="btn btn-sm btn-danger">
                <i class="fas fa-times"></i> Remover
            </button>
        </div>
        <div class="cm-grid-2" style="margin-bottom: 0.85rem;">
            <div class="form-group" style="margin-bottom: 0;">
                <label>Nome do Lote *</label>
                <input type="text" name="lote_name[]" class="form-control" placeholder="Ex: 1º Lote Promocional" value="${escapeAttr(lote.lote_name)}" required>
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label>Data/Hora Limite de Virada <small style="color: #64748b; font-weight: 400;">(Encerra este lote)</small></label>
                <input type="datetime-local" name="lote_data_virada[]" class="form-control" value="${escapeAttr(dvirada)}">
            </div>
        </div>
        <div class="cm-lote-subgrid">
            <div>
                <label style="font-size: 0.82rem; font-weight: 700; color: #c2410c; display: block; margin-bottom: 0.35rem;">🏫 Presencial</label>
                <input type="number" step="0.01" name="lote_price_presencial[]" class="form-control" placeholder="R$ Presencial" value="${escapeAttr(lote.price_presencial)}" style="margin-bottom: 6px;">
                <input type="url" name="lote_link_presencial[]" class="form-control" placeholder="Link Checkout Presencial" value="${escapeAttr(lote.link_presencial)}">
            </div>
            <div>
                <label style="font-size: 0.82rem; font-weight: 700; color: #0369a1; display: block; margin-bottom: 0.35rem;">💻 Online</label>
                <input type="number" step="0.01" name="lote_price_online[]" class="form-control" placeholder="R$ Online" value="${escapeAttr(lote.price_online)}" style="margin-bottom: 6px;">
                <input type="url" name="lote_link_online[]" class="form-control" placeholder="Link Checkout Online" value="${escapeAttr(lote.link_online)}">
            </div>
            <div>
                <label style="font-size: 0.82rem; font-weight: 700; color: #334155; display: block; margin-bottom: 0.35rem;">🎯 Valor Único (Opcional)</label>
                <input type="number" step="0.01" name="lote_price_geral[]" class="form-control" placeholder="R$ Geral" value="${escapeAttr(lote.price_geral)}" style="margin-bottom: 6px;">
                <input type="url" name="lote_link_geral[]" class="form-control" placeholder="Link Checkout Geral" value="${escapeAttr(lote.link_geral)}">
            </div>
        </div>
    `;
    container.appendChild(div);
    updateLotesCountBadge();
}

/* =========================================================================
   5. Caixa de Venda (Checklist + Formas de Pagamento)
   ========================================================================= */
function appendFeatureItem(text) {
    const ta = document.getElementById('curso_features');
    const lines = ta.value.split(/\r?\n/).map(s => s.trim()).filter(Boolean);
    if (!lines.includes(text)) {
        lines.push(text);
        ta.value = lines.join('\n');
    }
    renderChecklistPreview();
}

function renderChecklistPreview() {
    const ta = document.getElementById('curso_features');
    const ul = document.getElementById('featuresLiveList');
    if (!ul) return;
    const lines = ta.value.split(/\r?\n/).map(s => s.trim()).filter(Boolean);
    const items = lines.length ? lines : ['Acesso Imediato (padrão)', 'Material em PDF (padrão)', 'Simulados (padrão)', 'Suporte (padrão)'];
    ul.innerHTML = items.map(item => `<li><span style="color:#34d399; font-weight:700; margin-right:6px;">✓</span>${escapeAttr(item)}</li>`).join('');
}

function togglePaymentMethod(method, checked) {
    const input = document.getElementById('curso_payment_methods');
    let current = input.value.split(',').map(s => s.trim()).filter(Boolean);
    if (checked) {
        if (!current.includes(method)) current.push(method);
    } else {
        current = current.filter(m => m !== method);
    }
    input.value = current.join(', ');
}

function syncCheckboxesFromInput() {
    const inputVal = document.getElementById('curso_payment_methods').value.toLowerCase();
    document.querySelectorAll('.pm-chk').forEach(chk => {
        chk.checked = inputVal.includes(chk.value.toLowerCase());
    });
}

/* =========================================================================
   6. SEO & Pré-visualização do Google (SERP)
   ========================================================================= */
function generateSlug(text) {
    return text.toString().toLowerCase().trim()
        .replace(/[áàãâä]/g, 'a')
        .replace(/[éèêë]/g, 'e')
        .replace(/[íìîï]/g, 'i')
        .replace(/[óòõôö]/g, 'o')
        .replace(/[úùûü]/g, 'u')
        .replace(/[ç]/g, 'c')
        .replace(/[ñ]/g, 'n')
        .replace(/[\s\W-]+/g, '-')
        .replace(/^-+|-+$/g, '');
}

function fillSlugFromTitle() {
    const t = document.getElementById('curso_title').value.trim();
    if (t) {
        document.getElementById('curso_slug').value = generateSlug(t);
        updateSeoPreview();
    }
}

function updateSeoPreview() {
    const title = document.getElementById('curso_title').value.trim() || 'Título do Curso';
    const slugRaw = document.getElementById('curso_slug').value.trim();
    const slug = slugRaw ? generateSlug(slugRaw) : generateSlug(title);
    const metaTitle = document.getElementById('curso_meta_title').value.trim();
    const metaDesc = document.getElementById('curso_meta_description').value.trim();

    let fallbackDesc = '';
    if (window.tinymce && tinymce.get('curso_desc')) {
        fallbackDesc = tinymce.get('curso_desc').getContent({ format: 'text' }).trim().substring(0, 160);
    }

    const displayTitle = metaTitle || (title + ' | ISP Preparatórios');
    const displayDesc = metaDesc || fallbackDesc || 'Preencha a descrição ou meta description para visualizar como este curso aparecerá no Google.';

    document.getElementById('slugUrlPreview').textContent = slug || 'seu-curso';
    document.getElementById('serpUrl').textContent = 'https://isppreparatorios.com.br/curso/' + (slug || 'seu-curso');
    document.getElementById('serpTitle').textContent = displayTitle;
    document.getElementById('serpDesc').textContent = displayDesc;

    const tc = document.getElementById('metaTitleCounter');
    const dc = document.getElementById('metaDescCounter');
    tc.textContent = metaTitle.length + '/60';
    tc.classList.toggle('over', metaTitle.length > 60);
    dc.textContent = metaDesc.length + '/160';
    dc.classList.toggle('over', metaDesc.length > 160);
}

/* =========================================================================
   7. Pré-visualização Fiel da Página do Curso (ANTES e DEPOIS de Salvar)
   ========================================================================= */
function buildPreviewHiddenForm(targetName) {
    if (window.tinymce && tinymce.get('curso_desc')) {
        tinymce.triggerSave();
    }

    const mainForm = document.getElementById('courseMainForm');
    const previewForm = document.getElementById('previewCourseForm');
    previewForm.innerHTML = '';
    previewForm.target = targetName;

    const fd = new FormData(mainForm);
    for (const [key, val] of fd.entries()) {
        if (val instanceof File) continue; // capa vai via Data URL abaixo
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = key;
        input.value = val;
        previewForm.appendChild(input);
    }

    if (selectedCoverDataUrl) {
        const imgInput = document.createElement('input');
        imgInput.type = 'hidden';
        imgInput.name = 'preview_thumbnail_data';
        imgInput.value = selectedCoverDataUrl;
        previewForm.appendChild(imgInput);
    }

    return previewForm;
}

function openFormPreview(mode) {
    const titleVal = document.getElementById('curso_title').value.trim() || 'Novo Curso (Pré-visualização)';
    lastPreviewContext = { type: 'form', id: null };

    if (mode === 'newtab') {
        const pf = buildPreviewHiddenForm('_blank');
        pf.submit();
        return;
    }

    const modal = document.getElementById('coursePreviewModal');
    const loader = document.getElementById('previewLoader');
    document.getElementById('previewModalTitle').textContent = titleVal + ' — Prévia ao vivo (não salva)';
    modal.classList.add('is-open');
    document.body.style.overflow = 'hidden';
    loader.hidden = false;

    const pf = buildPreviewHiddenForm('coursePreviewIframe');
    pf.submit();
}

function openSavedPreview(cursoId, cursoTitle) {
    lastPreviewContext = { type: 'saved', id: cursoId, title: cursoTitle };
    const modal = document.getElementById('coursePreviewModal');
    const loader = document.getElementById('previewLoader');
    const iframe = document.getElementById('coursePreviewIframe');

    document.getElementById('previewModalTitle').textContent = (cursoTitle || ('Curso #' + cursoId)) + ' — Prévia salva';
    modal.classList.add('is-open');
    document.body.style.overflow = 'hidden';
    loader.hidden = false;
    iframe.src = 'preview-curso.php?id=' + encodeURIComponent(cursoId) + '&_t=' + Date.now();
}

function refreshCurrentPreview() {
    if (lastPreviewContext.type === 'saved' && lastPreviewContext.id) {
        openSavedPreview(lastPreviewContext.id, lastPreviewContext.title);
    } else {
        openFormPreview('modal');
    }
}

function openCurrentPreviewInNewTab() {
    if (lastPreviewContext.type === 'saved' && lastPreviewContext.id) {
        window.open('preview-curso.php?id=' + encodeURIComponent(lastPreviewContext.id), '_blank', 'noopener');
    } else {
        openFormPreview('newtab');
    }
}

function setPreviewDevice(device, btn) {
    const shell = document.getElementById('previewFrameShell');
    shell.classList.remove('mode-tablet', 'mode-mobile');
    if (device === 'tablet') shell.classList.add('mode-tablet');
    if (device === 'mobile') shell.classList.add('mode-mobile');

    document.querySelectorAll('.cm-device-btn').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
}

function closePreviewModal() {
    const modal = document.getElementById('coursePreviewModal');
    modal.classList.remove('is-open');
    document.body.style.overflow = '';
}

document.getElementById('coursePreviewIframe').addEventListener('load', function() {
    document.getElementById('previewLoader').hidden = true;
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && document.getElementById('coursePreviewModal').classList.contains('is-open')) {
        closePreviewModal();
    }
});

/* =========================================================================
   8. Salvar (Rascunho / Publicar), Editar e Resetar
   ========================================================================= */
function submitCourseWithMode(mode) {
    const form = document.getElementById('courseMainForm');
    const titleInput = document.getElementById('curso_title');
    if (!titleInput.value.trim()) {
        activateTabById('tab-info');
        titleInput.focus();
        alert('Informe o Título do Curso antes de salvar.');
        return;
    }

    if (window.tinymce && tinymce.get('curso_desc')) {
        tinymce.triggerSave();
    }

    const slugInput = document.getElementById('curso_slug');
    if (!slugInput.value.trim()) {
        slugInput.value = generateSlug(titleInput.value);
    }

    document.getElementById('curso_save_mode').value = mode;
    document.getElementById('curso_active').checked = (mode === 'publish');
    form.submit();
}

function startNewCourse() {
    resetForm();
    document.getElementById('courseEditorCard').scrollIntoView({ behavior: 'smooth', block: 'start' });
    setTimeout(() => document.getElementById('curso_title').focus(), 300);
}

function editarCurso(curso) {
    document.getElementById('curso_id').value = curso.id;
    document.getElementById('curso_title').value = curso.title || '';
    document.getElementById('curso_category').value = curso.category || '';
    document.getElementById('curso_price').value = curso.price || '';
    document.getElementById('curso_price_presencial').value = curso.price_presencial || '';
    document.getElementById('curso_link_presencial').value = curso.link_presencial || '';
    document.getElementById('curso_price_online').value = curso.price_online || '';
    document.getElementById('curso_link_online').value = curso.link_online || '';
    document.getElementById('curso_duration').value = curso.duration || '';
    document.getElementById('curso_modality').value = curso.modality || 'Presencial e Online';
    document.getElementById('curso_active').checked = curso.active != 0;
    document.getElementById('curso_features').value = curso.features || '';
    document.getElementById('curso_payment_link').value = curso.payment_link || '';
    document.getElementById('curso_payment_methods').value = curso.payment_methods || '';
    document.getElementById('curso_status').value = curso.status || 'Disponível';
    document.getElementById('curso_image_alt').value = curso.image_alt || '';
    document.getElementById('curso_slug').value = curso.slug || '';
    document.getElementById('curso_meta_title').value = curso.meta_title || '';
    document.getElementById('curso_meta_description').value = curso.meta_description || '';

    // Capa existente
    selectedCoverDataUrl = '';
    document.getElementById('curso_thumbnail').value = '';
    document.getElementById('curso_existing_thumbnail').value = curso.thumbnail || '';
    showCoverPreview(curso.thumbnail ? '../uploads/' + curso.thumbnail : '', 'Capa salva');

    // TinyMCE
    if (window.tinymce && tinymce.get('curso_desc')) {
        tinymce.get('curso_desc').setContent(curso.description || '');
    } else {
        document.getElementById('curso_desc').value = curso.description || '';
    }

    // Lotes
    document.getElementById('lotes_container').innerHTML = '';
    loteCounter = 0;
    if (lotesByCourse[curso.id] && lotesByCourse[curso.id].length > 0) {
        lotesByCourse[curso.id].forEach(lote => addLoteRow(lote));
    } else {
        checkLotesEmptyState();
    }

    // Atualizar UI do cabeçalho do editor
    const pill = document.getElementById('editorModePill');
    pill.textContent = 'Editando #' + curso.id;
    pill.classList.add('is-editing');
    document.getElementById('editorModeTitle').textContent = curso.title || ('Curso #' + curso.id);

    syncCheckboxesFromInput();
    renderChecklistPreview();
    updateSeoPreview();
    activateTabById('tab-info');
    document.getElementById('courseEditorCard').scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function resetForm() {
    document.getElementById('courseMainForm').reset();
    document.getElementById('curso_id').value = '';
    document.getElementById('curso_existing_thumbnail').value = '';
    document.getElementById('curso_active').checked = true;
    selectedCoverDataUrl = '';
    showCoverPreview('', '');

    if (window.tinymce && tinymce.get('curso_desc')) {
        tinymce.get('curso_desc').setContent('');
    } else {
        document.getElementById('curso_desc').value = '';
    }

    document.getElementById('lotes_container').innerHTML = '';
    loteCounter = 0;
    checkLotesEmptyState();

    const pill = document.getElementById('editorModePill');
    pill.textContent = 'Novo Curso';
    pill.classList.remove('is-editing');
    document.getElementById('editorModeTitle').textContent = 'Cadastrar novo curso preparatório';

    syncCheckboxesFromInput();
    renderChecklistPreview();
    updateSeoPreview();
    activateTabById('tab-info');
}

/* =========================================================================
   9. Busca e Filtros do Catálogo de Cursos
   ========================================================================= */
function setCatalogFilter(filter, btn) {
    currentCatalogFilter = filter;
    document.querySelectorAll('.cm-filter-pill').forEach(p => p.classList.remove('active'));
    if (btn) btn.classList.add('active');
    filterCatalog();
}

function filterCatalog() {
    const term = (document.getElementById('catalogSearch').value || '').toLowerCase().trim();
    document.querySelectorAll('#coursesCatalogTable tbody .cm-course-row').forEach(row => {
        const title = row.getAttribute('data-title') || '';
        const isPub = row.getAttribute('data-published') === '1';
        const isRes = row.getAttribute('data-reserva') === '1';

        let matchFilter = true;
        if (currentCatalogFilter === 'published') matchFilter = isPub;
        else if (currentCatalogFilter === 'draft') matchFilter = !isPub;
        else if (currentCatalogFilter === 'reserva') matchFilter = isRes;

        const matchSearch = !term || title.includes(term);
        row.style.display = (matchFilter && matchSearch) ? '' : 'none';
    });
}

// Inicialização
document.addEventListener('DOMContentLoaded', function() {
    checkLotesEmptyState();
    renderChecklistPreview();
    updateSeoPreview();
    activateTabById('tab-info');
});
</script>

<?php require_once 'includes/footer.php'; ?>
