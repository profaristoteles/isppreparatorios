<?php
/**
 * Pré-visualização Fiel da Página do Curso (Apenas Administradores Autenticados)
 * Suporta:
 *  - POST: pré-visualização em tempo real do formulário ANTES de salvar/publicar (inclusive imagem recém-selecionada e lotes em edição)
 *  - GET ?id=X: pré-visualização de curso já salvo (inclusive rascunhos com active = 0)
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../db_config.php';
require_once __DIR__ . '/includes/admin_security.php';

$is_preview_mode = true;
$preview_thumbnail_src = '';
$preview_lote_info = null;
$preview_label = 'Rascunho / Pré-visualização';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token();

    $curso_id = !empty($_POST['id']) ? (int)$_POST['id'] : 0;
    $existing_thumb = '';
    if ($curso_id > 0) {
        $stmtOld = $pdo->prepare("SELECT thumbnail FROM cursos WHERE id = ? LIMIT 1");
        $stmtOld->execute([$curso_id]);
        $existing_thumb = (string)($stmtOld->fetchColumn() ?: '');
    }

    // Imagem recém-selecionada via Data URL (validada estritamente para formatos de imagem seguros)
    $postedDataUrl = trim((string)($_POST['preview_thumbnail_data'] ?? ''));
    if ($postedDataUrl !== '' && preg_match('/^data:image\/(png|jpeg|jpg|webp|gif);base64,[A-Za-z0-9+\/=]+$/', $postedDataUrl) && strlen($postedDataUrl) <= 6 * 1024 * 1024) {
        $preview_thumbnail_src = $postedDataUrl;
    } elseif ($existing_thumb !== '') {
        $preview_thumbnail_src = '/uploads/' . $existing_thumb;
    }

    $curso = [
        'id'               => $curso_id,
        'title'            => trim((string)($_POST['title'] ?? '')) ?: 'Título do Curso (Pré-visualização)',
        'category'         => trim((string)($_POST['category'] ?? '')),
        'price'            => is_numeric($_POST['price'] ?? null) ? (float)$_POST['price'] : 0.0,
        'price_presencial' => (!empty($_POST['price_presencial']) && is_numeric($_POST['price_presencial'])) ? (float)$_POST['price_presencial'] : null,
        'link_presencial'  => trim((string)($_POST['link_presencial'] ?? '')),
        'price_online'     => (!empty($_POST['price_online']) && is_numeric($_POST['price_online'])) ? (float)$_POST['price_online'] : null,
        'link_online'      => trim((string)($_POST['link_online'] ?? '')),
        'duration'         => trim((string)($_POST['duration'] ?? '')) ?: 'A definir',
        'modality'         => trim((string)($_POST['modality'] ?? '')) ?: 'Presencial e Online',
        'active'           => isset($_POST['active']) ? 1 : 0,
        'description'      => (string)($_POST['description'] ?? ''),
        'features'         => (string)($_POST['features'] ?? ''),
        'payment_link'     => trim((string)($_POST['payment_link'] ?? '')),
        'payment_methods'  => trim((string)($_POST['payment_methods'] ?? '')),
        'status'           => trim((string)($_POST['status'] ?? '')) ?: 'Disponível',
        'thumbnail'        => $existing_thumb,
        'image_alt'        => trim((string)($_POST['image_alt'] ?? '')),
        'slug'             => trim((string)($_POST['slug'] ?? '')),
        'meta_title'       => trim((string)($_POST['meta_title'] ?? '')),
        'meta_description' => trim((string)($_POST['meta_description'] ?? ''))
    ];

    // Simula a exata regra de virada de lotes do site com os lotes preenchidos no formulário
    $lotes = [];
    if (!empty($_POST['lote_name']) && is_array($_POST['lote_name'])) {
        foreach ($_POST['lote_name'] as $idx => $lname) {
            $lname = trim((string)$lname);
            if ($lname === '') continue;
            $rawDate = trim((string)($_POST['lote_data_virada'][$idx] ?? ''));
            $dvirada = $rawDate !== '' ? str_replace('T', ' ', $rawDate) . (strlen($rawDate) === 16 ? ':00' : '') : null;
            $lotes[] = [
                'lote_name'        => $lname,
                'data_virada'      => $dvirada,
                'price_presencial' => (!empty($_POST['lote_price_presencial'][$idx]) && is_numeric($_POST['lote_price_presencial'][$idx])) ? (float)$_POST['lote_price_presencial'][$idx] : null,
                'link_presencial'  => trim((string)($_POST['lote_link_presencial'][$idx] ?? '')),
                'price_online'     => (!empty($_POST['lote_price_online'][$idx]) && is_numeric($_POST['lote_price_online'][$idx])) ? (float)$_POST['lote_price_online'][$idx] : null,
                'link_online'      => trim((string)($_POST['lote_link_online'][$idx] ?? '')),
                'price_geral'      => (!empty($_POST['lote_price_geral'][$idx]) && is_numeric($_POST['lote_price_geral'][$idx])) ? (float)$_POST['lote_price_geral'][$idx] : null,
                'link_geral'       => trim((string)($_POST['lote_link_geral'][$idx] ?? '')),
            ];
        }
    }

    $now = date('Y-m-d H:i:s');
    $active_lote = null;
    $next_lote_date = null;
    if (!empty($lotes)) {
        foreach ($lotes as $lote) {
            $dv = $lote['data_virada'];
            if (empty($dv) || $dv >= $now) {
                $active_lote = $lote;
                $next_lote_date = !empty($dv) ? $dv : null;
                break;
            }
        }
        if (!$active_lote) {
            $active_lote = end($lotes);
        }
    }

    $preview_lote_info = [
        'has_lotes'        => !empty($lotes),
        'lotes_list'       => $lotes,
        'active_lote'      => $active_lote,
        'lote_name'        => $active_lote ? $active_lote['lote_name'] : null,
        'data_virada'      => $next_lote_date,
        'price_presencial' => $active_lote ? $active_lote['price_presencial'] : $curso['price_presencial'],
        'link_presencial'  => $active_lote ? $active_lote['link_presencial'] : $curso['link_presencial'],
        'price_online'     => $active_lote ? $active_lote['price_online'] : $curso['price_online'],
        'link_online'      => $active_lote ? $active_lote['link_online'] : $curso['link_online'],
        'price_geral'      => $active_lote ? $active_lote['price_geral'] : $curso['price'],
        'link_geral'       => $active_lote ? $active_lote['link_geral'] : $curso['payment_link'],
    ];

    $statusVis = $curso['active'] ? 'Publicado (alterações ainda não salvas)' : 'Rascunho (não visível ao público)';
    $preview_label = $statusVis;
} else {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $stmt = $pdo->prepare("SELECT * FROM cursos WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $curso = $stmt->fetch();

    if (!$curso) {
        http_response_code(404);
        echo '<div style="font-family: Poppins, sans-serif; padding: 3rem; text-align: center; color: #333;"><h2>Curso não encontrado</h2><p>O curso solicitado para pré-visualização não existe.</p></div>';
        exit;
    }

    $preview_label = ((int)($curso['active'] ?? 1) === 0)
        ? 'Rascunho salvo (Inativo no site)'
        : 'Curso publicado (Visualização administrativa)';
}

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
chdir(__DIR__ . '/..');
require __DIR__ . '/../template-curso.php';
