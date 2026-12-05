<?php
require_once __DIR__ . '/db_config.php';

$is_preview_mode = !empty($is_preview_mode);

if (!$is_preview_mode) {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

    $stmt = $pdo->prepare("SELECT * FROM cursos WHERE id = ? AND active = 1");
    $stmt->execute([$id]);
    $curso = $stmt->fetch();

    if (!$curso) {
        header("Location: cursos.php");
        exit;
    }
} else {
    $hide_chat_widget = true;
}

$link_venda = !empty($curso['payment_link']) ? $curso['payment_link'] : ("inscricao.php?curso_id=" . (int)($curso['id'] ?? 0));

$dynamic_title = !empty($curso['meta_title']) ? $curso['meta_title'] : ($curso['title'] ?: 'Pré-visualização de Curso');
$dynamic_desc = !empty($curso['meta_description']) ? $curso['meta_description'] : mb_substr(strip_tags($curso['description'] ?? ''), 0, 160) . '...';

require_once __DIR__ . '/includes/header.php';

if (!function_exists('render_html_or_text')) {
    function render_html_or_text($content) {
        if (empty($content)) return '';
        if (preg_match('/<(p|br|ul|ol|li|strong|em|div|span|h[1-6])[> ]/i', $content)) {
            return $content;
        }
        return nl2br(htmlspecialchars($content));
    }
}

$thumb_src = '';
if (!empty($preview_thumbnail_src)) {
    $thumb_src = $preview_thumbnail_src;
} elseif (!empty($curso['thumbnail'])) {
    $thumb_src = '/uploads/' . $curso['thumbnail'];
}
?>

<?php if ($is_preview_mode): ?>
<div role="status" style="position: fixed; top: 76px; left: 0; right: 0; z-index: 9990; background: linear-gradient(90deg, #ff8000, #e65100); color: #fff; padding: 0.55rem 1rem; font-size: 0.84rem; font-weight: 600; display: flex; align-items: center; justify-content: center; gap: 0.75rem; flex-wrap: wrap; box-shadow: 0 4px 16px rgba(0,0,0,0.35);">
    <span>👁️ MODO PRÉ-VISUALIZAÇÃO — <?= htmlspecialchars($preview_label ?? 'Alterações ainda não salvas') ?></span>
    <span style="background: rgba(0,0,0,0.22); padding: 0.15rem 0.6rem; border-radius: 999px; font-size: 0.75rem;">Pixels e Chat desativados no preview</span>
</div>
<?php endif; ?>

<main style="background: var(--obsidian-deep); min-height: 100vh;<?= $is_preview_mode ? ' padding-top: 38px;' : '' ?>">
    <!-- Course Header / Hero -->
    <section style="padding: 10rem 5% 4rem; background: radial-gradient(circle at top right, var(--prism-cyan) 0%, transparent 40%), radial-gradient(circle at bottom left, var(--prism-amber) 0%, transparent 40%); border-bottom: 1px solid var(--glass-border);">
        <div class="container" style="display: flex; flex-wrap: wrap; gap: 4rem; align-items: center;">
            <div style="flex: 1; min-width: 300px;">
                <?php if (!empty($curso['category'])): ?>
                    <span style="font-family: var(--font-mono); color: var(--brand-orange); letter-spacing: 2px; text-transform: uppercase; font-size: 0.8rem; margin-bottom: 1rem; display: block;"><?= htmlspecialchars($curso['category']) ?></span>
                <?php endif; ?>
                <h1 style="font-size: clamp(2.5rem, 5vw, 4rem); line-height: 1.1; margin-bottom: 1.5rem;"><?= htmlspecialchars($curso['title']) ?></h1>
                
                <div style="display: flex; gap: 2rem; margin-bottom: 2rem; color: rgba(255, 255, 255, 0.85); font-family: var(--font-mono); font-size: 0.9rem;">
                    <div>
                        <strong style="display: block; color: var(--text-primary);">DURAÇÃO</strong>
                        <?= htmlspecialchars($curso['duration']) ?>
                    </div>
                    <div>
                        <strong style="display: block; color: var(--text-primary);">MODALIDADE</strong>
                        <?= htmlspecialchars($curso['modality'] ?: 'Presencial e Online') ?>
                    </div>
                </div>
            </div>
            
            <div style="flex: 1; min-width: 300px; display: flex; justify-content: center;">
                <?php if($thumb_src): ?>
                    <div style="background: rgba(255,255,255,0.05); border-radius: 12px; padding: 1rem; border: 1px solid rgba(255,255,255,0.1); box-shadow: 0 20px 40px rgba(0,0,0,0.5);">
                        <img src="<?= htmlspecialchars($thumb_src, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($curso['image_alt'] ?: $curso['title']) ?>" style="width: 100%; max-width: 500px; max-height: 400px; object-fit: contain; border-radius: 8px;">
                    </div>
                <?php else: ?>
                    <div style="width: 100%; max-width: 500px; height: 300px; background: rgba(255,255,255,0.05); border-radius: 12px; display: flex; align-items: center; justify-content: center; border: 1px solid rgba(255,255,255,0.1);">
                        <span style="color: rgba(255, 255, 255, 0.85);">Sem Imagem</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Details Section -->
    <section class="section-padding" style="padding-top: 4rem;">
        <div class="container" style="display: flex; flex-wrap: wrap; gap: 4rem;">
            <!-- Left: Description -->
            <div style="flex: 2; min-width: 300px;">
                <h2 style="font-size: 2rem; margin-bottom: 2rem; color: var(--brand-orange);">Sobre o Curso</h2>
                <div style="color: rgba(255, 255, 255, 0.85); font-size: 1.1rem; line-height: 1.8; margin-bottom: 3rem;">
                    <?= render_html_or_text($curso['description']) ?>
                </div>


            </div>
            
            <!-- Right: Investment Card -->
            <?php 
            $lote_info = ($is_preview_mode && isset($preview_lote_info))
                ? $preview_lote_info
                : get_active_lote_info($pdo, 'curso', $curso['id'], $curso);
            $is_reserva = ($curso['status'] ?? 'Disponível') == 'Pegando Reserva'; 
            
            $has_modalities = (!empty($lote_info['price_presencial']) || !empty($lote_info['price_online']));
            ?>
            <div style="flex: 1; min-width: 320px;">
                <div style="background: rgba(255,255,255,0.02); border: 1px solid var(--glass-border); border-radius: 16px; padding: 2.5rem; position: sticky; top: 120px; box-shadow: 0 20px 40px rgba(0,0,0,0.4);">
                    
                    <?php if (!empty($lote_info['lote_name'])): ?>
                        <!-- Badge do Lote Ativo -->
                        <div style="background: rgba(255,128,0,0.12); border: 1px solid var(--brand-orange); border-radius: 8px; padding: 0.8rem 1rem; margin-bottom: 1.5rem; text-align: center;">
                            <span style="color: var(--brand-orange); font-weight: 700; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px; display: block;">
                                🏷️ <?= htmlspecialchars($lote_info['lote_name']) ?> VIGENTE
                            </span>
                            <?php if (!empty($lote_info['data_virada'])): ?>
                                <small style="color: rgba(255,255,255,0.8); font-size: 0.8rem; display: block; margin-top: 4px;">
                                    ⏳ Virada de Lote em: <strong><?= date('d/m/Y \à\s H:i', strtotime($lote_info['data_virada'])) ?></strong>
                                </small>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if($is_reserva): ?>
                        <h3 style="font-size: 1.2rem; margin-bottom: 1rem; color: var(--brand-orange); text-transform: uppercase; font-weight: 700; letter-spacing: 1px;">🚨 Reserva de Vagas</h3>
                        <div style="font-size: 1.1rem; color: var(--text-primary); margin-bottom: 2rem; line-height: 1.6; border-left: 3px solid var(--brand-orange); padding-left: 1rem;">
                            Garanta seu lugar na próxima turma! Os valores e condições especiais de pré-venda serão informados pela nossa equipe após o seu cadastro.
                        </div>
                    <?php else: ?>
                        <h3 style="font-size: 1.2rem; margin-bottom: 1rem; color: rgba(255, 255, 255, 0.85);">Investimento</h3>

                        <?php if ($has_modalities): ?>
                            <!-- Opções por Modalidade (Presencial e Online) -->
                            <div style="display: flex; flex-direction: column; gap: 1.2rem; margin-bottom: 2rem;">
                                <?php if (!empty($lote_info['price_presencial'])): ?>
                                    <div style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,128,0,0.3); border-radius: 10px; padding: 1.2rem;">
                                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                                            <span style="font-weight: 700; color: #fff; font-size: 0.95rem;">🏫 Presencial</span>
                                            <span style="font-size: 1.4rem; font-weight: 700; color: var(--brand-orange); font-family: var(--font-mono);">
                                                R$ <?= number_format($lote_info['price_presencial'], 2, ',', '.') ?>
                                            </span>
                                        </div>
                                        <?php 
                                        $btn_link_pres = !empty($lote_info['link_presencial']) ? $lote_info['link_presencial'] : $link_venda;
                                        ?>
                                        <a href="<?= htmlspecialchars($btn_link_pres) ?>" target="_blank" class="btn" style="width: 100%; font-size: 0.9rem; padding: 0.8rem; text-align: center; display: block; box-sizing: border-box; background: var(--brand-orange); border-color: var(--brand-orange); margin-top: 0.5rem;">
                                            Garantir Vaga Presencial
                                        </a>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($lote_info['price_online'])): ?>
                                    <div style="background: rgba(255,255,255,0.03); border: 1px solid rgba(0,204,255,0.3); border-radius: 10px; padding: 1.2rem;">
                                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                                            <span style="font-weight: 700; color: #fff; font-size: 0.95rem;">💻 Online</span>
                                            <span style="font-size: 1.4rem; font-weight: 700; color: #00ccff; font-family: var(--font-mono);">
                                                R$ <?= number_format($lote_info['price_online'], 2, ',', '.') ?>
                                            </span>
                                        </div>
                                        <?php 
                                        $btn_link_onl = !empty($lote_info['link_online']) ? $lote_info['link_online'] : $link_venda;
                                        ?>
                                        <a href="<?= htmlspecialchars($btn_link_onl) ?>" target="_blank" class="btn" style="width: 100%; font-size: 0.9rem; padding: 0.8rem; text-align: center; display: block; box-sizing: border-box; background: transparent; border-color: #00ccff; color: #00ccff; margin-top: 0.5rem;">
                                            Garantir Vaga Online
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <!-- Valor Único Geral -->
                            <?php 
                            $final_price = !empty($lote_info['price_geral']) ? $lote_info['price_geral'] : $curso['price'];
                            $final_link = !empty($lote_info['link_geral']) ? $lote_info['link_geral'] : $link_venda;
                            ?>
                            <div style="font-size: 3rem; font-weight: 700; color: var(--text-primary); margin-bottom: 2rem; font-family: var(--font-mono);">
                                <span style="font-size: 1.5rem; vertical-align: super;">R$</span> <?= number_format($final_price, 2, ',', '.') ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                    
                    <ul style="list-style: none; margin: 0 0 2rem 0; padding: 0; color: rgba(255, 255, 255, 0.85);">
                        <?php 
                        if (!empty($curso['features'])) {
                            $feature_items = preg_split('/\r\n|\r|\n/', trim($curso['features']));
                            foreach ($feature_items as $f_item) {
                                $f_item = trim($f_item);
                                if ($f_item !== '') {
                                    echo '<li style="margin-bottom: 0.8rem; display: flex; align-items: center; gap: 10px;">';
                                    echo '<span style="color: #25D366;">✓</span> ' . htmlspecialchars($f_item);
                                    echo '</li>';
                                }
                            }
                        } else {
                            $default_features = [
                                $is_reserva ? "Prioridade de Matrícula" : "Acesso Imediato",
                                "Material em PDF",
                                "Simulados",
                                "Suporte"
                            ];
                            foreach ($default_features as $f_item) {
                                echo '<li style="margin-bottom: 0.8rem; display: flex; align-items: center; gap: 10px;">';
                                echo '<span style="color: #25D366;">✓</span> ' . htmlspecialchars($f_item);
                                echo '</li>';
                            }
                        }
                        ?>
                    </ul>

                    <?php if(!$has_modalities): ?>
                        <?php if($is_reserva): ?>
                            <a href="<?= htmlspecialchars($link_venda) ?>" <?= !empty($curso['payment_link']) ? 'target="_blank"' : '' ?> class="btn" style="width: 100%; font-size: 1rem; padding: 1.2rem; text-align: center; display: block; box-sizing: border-box; background: var(--brand-orange); border-color: var(--brand-orange);">Reservar Minha Vaga</a>
                        <?php else: ?>
                            <a href="<?= htmlspecialchars($final_link) ?>" target="_blank" class="btn" style="width: 100%; font-size: 1rem; padding: 1.2rem; text-align: center; display: block; box-sizing: border-box;">Garantir Minha Vaga</a>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if (!empty($curso['payment_methods'])): ?>
                        <div style="margin-top: 1.5rem; padding-top: 1.2rem; border-top: 1px solid var(--glass-border);">
                            <span style="display: block; font-size: 0.75rem; color: rgba(255,255,255,0.6); margin-bottom: 0.6rem; text-transform: uppercase; letter-spacing: 1px; font-family: var(--font-mono);">Formas de Pagamento</span>
                            <div style="display: flex; flex-wrap: wrap; gap: 0.4rem;">
                                <?php 
                                $pm_list = array_map('trim', explode(',', $curso['payment_methods']));
                                foreach ($pm_list as $pm): 
                                    if (empty($pm)) continue;
                                    $icon = '💳';
                                    $pm_lower = mb_strtolower($pm);
                                    if (strpos($pm_lower, 'pix') !== false) $icon = '⚡';
                                    elseif (strpos($pm_lower, 'boleto') !== false) $icon = '📄';
                                    elseif (strpos($pm_lower, 'recorrente') !== false || strpos($pm_lower, 'assinatura') !== false) $icon = '🔄';
                                ?>
                                    <span style="background: rgba(255, 255, 255, 0.06); border: 1px solid rgba(255, 255, 255, 0.12); color: rgba(255, 255, 255, 0.9); font-size: 0.8rem; padding: 0.35rem 0.65rem; border-radius: 6px; font-family: var(--font-mono); display: inline-flex; align-items: center; gap: 4px;">
                                        <?= $icon ?> <?= htmlspecialchars($pm) ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div style="text-align: center; margin-top: 1.5rem;">
                        <a href="https://wa.me/559931999394" target="_blank" style="color: #25D366; text-decoration: none; font-size: 0.9rem; font-weight: 500;">Dúvidas? Fale pelo WhatsApp</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
