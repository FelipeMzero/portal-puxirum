<?php
/**
 * Componente Universal: Galeria de Fotos Disponíveis + Ajuste de Enquadramento para o Site
 * Variáveis opcionais antes do include:
 *   $pickerDefaultAspect = '16:9' | '4:3' | '1:1' | 'free' (default: '16:9')
 */
if (!isset($mediaImages)) {
    $mediaImages = getAvailableGalleryImages();
}
$pickerDefaultAspect = $pickerDefaultAspect ?? '16:9';
?>
<!-- Modal: Galeria de Fotos Disponíveis -->
<div id="mediaPickerModal" class="modal-overlay">
    <div class="modal-box" style="max-width:880px;text-align:left;padding:24px">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid #e2e8f0">
            <div>
                <h3 class="modal-box__title" style="margin:0;display:flex;align-items:center;gap:8px">
                    <?= icon('image', 22) ?> Galeria de Fotos Disponíveis
                </h3>
                <p style="margin:2px 0 0;font-size:.8rem;color:var(--admin-text-muted)">Escolha uma foto já enviada no sistema ou envie uma nova imagem</p>
            </div>
            <button type="button" class="btn btn--ghost btn--sm" onclick="closeMediaPicker()" style="font-size:1.4rem;line-height:1">&times;</button>
        </div>

        <div style="display:grid;grid-template-columns:1fr 260px;gap:20px" class="media-picker-layout">
            <div style="min-width:0">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:10px;flex-wrap:wrap">
                    <span style="font-size:.82rem;font-weight:700;color:var(--admin-text)">Fotos no Servidor (<?= count($mediaImages) ?>)</span>
                    <input type="search" id="mediaPickerSearch" class="form__input" placeholder="Buscar foto pelo nome..." style="max-width:240px;padding:7px 12px;font-size:.82rem" oninput="filterMediaPicker(this.value)">
                </div>

                <div id="media-picker-grid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(125px,1fr));gap:10px;max-height:46vh;overflow-y:auto;padding:4px">
                    <?php foreach ($mediaImages as $img): ?>
                    <?php $imgLabel = $img['original_name'] ?: $img['filename']; ?>
                    <div class="media-picker-item"
                         data-id="<?= (int)$img['id'] ?>"
                         data-path="<?= e($img['path']) ?>"
                         data-name="<?= e(mb_strtolower($imgLabel . ' ' . $img['path'])) ?>"
                         onclick="pickMedia(this)"
                         ondblclick="pickMedia(this); confirmMediaSelection();"
                         style="border:2px solid #e2e8f0;border-radius:10px;overflow:hidden;cursor:pointer;transition:all .18s;background:#f8fafc">
                        <div style="width:100%;height:92px;background:repeating-conic-gradient(#f1f5f9 0% 25%, #ffffff 0% 50%) 50% / 16px 16px;display:flex;align-items:center;justify-content:center;overflow:hidden">
                            <img src="<?= APP_URL . '/imagens/' . e($img['path']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;display:block" loading="lazy">
                        </div>
                        <div style="padding:5px 7px;font-size:.68rem;color:var(--admin-text-muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;text-align:center" title="<?= e($imgLabel) ?>">
                            <?= e($imgLabel) ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($mediaImages)): ?>
                    <p style="grid-column:1/-1;text-align:center;padding:36px;color:var(--admin-text-muted)">Nenhuma imagem disponível ainda.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div style="display:flex;flex-direction:column;gap:12px">
                <span style="font-size:.82rem;font-weight:700;color:var(--admin-text)">Enviar Nova Foto</span>
                <div id="modal-dropzone" style="border:2px dashed var(--gold);border-radius:14px;padding:28px 14px;text-align:center;background:#fffdf5;cursor:pointer;transition:all .2s" onclick="document.getElementById('modal-file-input').click()">
                    <div style="color:var(--gold);margin-bottom:8px"><?= icon('upload-cloud', 34) ?></div>
                    <p style="font-size:.82rem;font-weight:700;color:var(--admin-text);margin:0">Clique para enviar</p>
                    <p style="font-size:.73rem;color:var(--admin-text-muted);margin:4px 0 0">ou arraste uma foto do computador</p>
                    <input type="file" id="modal-file-input" accept="image/png,image/jpeg,image/webp,image/bmp,image/avif" style="display:none" onchange="uploadFromModal(this)">
                </div>

                <div id="modal-upload-progress" style="display:none">
                    <div style="height:6px;background:#edf2f7;border-radius:3px;overflow:hidden">
                        <div id="modal-upload-bar" style="height:100%;width:0%;background:var(--gold);border-radius:3px;transition:width .3s"></div>
                    </div>
                    <p id="modal-upload-status" style="font-size:.75rem;color:var(--admin-text-muted);margin-top:6px;text-align:center">Enviando...</p>
                </div>
                <div id="modal-upload-error" style="display:none;padding:8px 12px;background:#fef2f2;border-radius:8px;font-size:.78rem;color:#b91c1c"></div>

                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:12px;font-size:.75rem;color:var(--admin-text-muted);line-height:1.45">
                    <strong style="color:var(--admin-text);display:block;margin-bottom:4px">💡 Dica rápida:</strong>
                    Você pode clicar duas vezes sobre qualquer foto da galeria para usá-la imediatamente ou ajustar o enquadramento.
                </div>
            </div>
        </div>

        <div class="modal-box__actions" style="margin-top:18px;padding-top:14px;border-top:1px solid #e2e8f0;display:flex;gap:10px;justify-content:flex-end;flex-wrap:wrap">
            <button type="button" class="btn btn--outline btn--sm" onclick="closeMediaPicker()">Cancelar</button>
            <button type="button" class="btn btn--outline btn--sm" id="modal-use-direct-btn" disabled onclick="useMediaWithoutCrop()">
                <?= icon('check', 15) ?> Usar Sem Recortar
            </button>
            <button type="button" class="btn btn--primary btn--sm" id="modal-select-btn" disabled onclick="confirmMediaSelection()">
                <?= icon('crop', 15) ?> Ajustar Enquadramento
            </button>
        </div>
    </div>
</div>

<!-- Modal: Ajustador Visual de Foto para o Site -->
<div id="cropModal" class="modal-overlay">
    <div class="modal-box" style="max-width:760px;text-align:left;padding:24px">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px;padding-bottom:10px;border-bottom:1px solid #e2e8f0">
            <div>
                <h3 class="modal-box__title" style="margin:0;display:flex;align-items:center;gap:8px">
                    <?= icon('crop', 20) ?> Ajustar Foto para Exibição no Site
                </h3>
                <p style="margin:2px 0 0;font-size:.8rem;color:var(--admin-text-muted)">Arraste a imagem e ajuste o zoom para escolher exatamente como ela aparecerá no site</p>
            </div>
            <button type="button" class="btn btn--ghost btn--sm" onclick="closeCropModal()" style="font-size:1.4rem;line-height:1">&times;</button>
        </div>

        <!-- Seletor de Proporção -->
        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:12px;background:#f8fafc;padding:8px 12px;border-radius:10px;border:1px solid #e2e8f0">
            <span style="font-size:.78rem;font-weight:700;color:var(--admin-text)">Formato no site:</span>
            <div style="display:flex;gap:6px;flex-wrap:wrap">
                <button type="button" class="btn btn--outline btn--sm crop-aspect-btn" data-aspect="16:9" onclick="setCropAspect('16:9')" style="padding:5px 10px;font-size:.75rem">16:9 (Curso / Capa)</button>
                <button type="button" class="btn btn--outline btn--sm crop-aspect-btn" data-aspect="4:3" onclick="setCropAspect('4:3')" style="padding:5px 10px;font-size:.75rem">4:3 (Notícia / Galeria)</button>
                <button type="button" class="btn btn--outline btn--sm crop-aspect-btn" data-aspect="1:1" onclick="setCropAspect('1:1')" style="padding:5px 10px;font-size:.75rem">1:1 (Perfil / Logo)</button>
                <button type="button" class="btn btn--outline btn--sm crop-aspect-btn" data-aspect="fit" onclick="setCropAspect('fit')" style="padding:5px 10px;font-size:.75rem">Inteira (Ajustar Sem Cortar)</button>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 210px;gap:16px;align-items:center" class="crop-workspace-grid">
            <div id="cropContainer" style="position:relative;width:100%;height:320px;overflow:hidden;border-radius:12px;background:#0f172a;cursor:grab;touch-action:none;user-select:none;box-shadow:inset 0 0 20px rgba(0,0,0,.6)">
                <img id="cropImage" src="" style="display:block;position:absolute;pointer-events:none;transform-origin:top left;max-width:none">
                <div id="cropOverlay" style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:280px;height:158px;border:2.5px solid var(--gold-bright, #d4af37);border-radius:10px;box-shadow:0 0 0 9999px rgba(15,23,42,.72);pointer-events:none;transition:width .18s,height .18s,border-radius .18s"></div>
            </div>

            <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;background:#f8fafc;padding:14px;border-radius:12px;border:1px solid #e2e8f0;text-align:center">
                <span style="font-size:.72rem;font-weight:700;color:var(--admin-text-muted);text-transform:uppercase;letter-spacing:.04em;margin-bottom:8px">Prévia no Site</span>
                <div style="width:100%;display:flex;align-items:center;justify-content:center;min-height:130px;background:repeating-conic-gradient(#e2e8f0 0% 25%, #ffffff 0% 50%) 50% / 14px 14px;border-radius:8px;padding:6px;border:1px solid #cbd5e1">
                    <canvas id="cropLiveCanvas" width="320" height="180" style="max-width:100%;max-height:140px;border-radius:6px;display:block"></canvas>
                </div>
                <small id="cropDimensionsInfo" style="margin-top:8px;font-size:.72rem;color:var(--admin-text-muted)">800 × 450 px</small>
            </div>
        </div>

        <div style="display:flex;align-items:center;gap:16px;margin-top:14px;background:#f8fafc;padding:10px 14px;border-radius:10px;border:1px solid #e2e8f0;flex-wrap:wrap">
            <div style="flex:1;min-width:180px">
                <label style="font-size:.78rem;font-weight:700;color:var(--admin-text);display:flex;justify-content:space-between;margin-bottom:4px">
                    <span>Zoom da Imagem</span>
                    <span id="zoomLevel" style="color:var(--gold);font-weight:800">100%</span>
                </label>
                <input type="range" id="cropZoomRange" min="40" max="300" value="100" style="width:100%;accent-color:var(--gold)" oninput="setCropZoom(this.value)">
            </div>
            <div style="display:flex;gap:6px">
                <button type="button" class="btn btn--outline btn--sm" onclick="resetCrop()"><?= icon('rotate-ccw', 14) ?> Centralizar</button>
            </div>
        </div>

        <div class="modal-box__actions" style="margin-top:16px;padding-top:12px;border-top:1px solid #e2e8f0;display:flex;gap:10px;justify-content:flex-end;flex-wrap:wrap">
            <button type="button" class="btn btn--outline btn--sm" onclick="closeCropModal()">Cancelar</button>
            <button type="button" class="btn btn--primary btn--sm" onclick="confirmCrop()"><?= icon('check', 16) ?> Aplicar Ajuste na Foto</button>
        </div>
    </div>
</div>

<style>
.media-picker-item:hover { border-color: var(--gold) !important; transform: translateY(-2px); }
.media-picker-item.selected { border-color: var(--gold) !important; background: #fefce8 !important; box-shadow: 0 0 0 3px rgba(163,150,40,.22) !important; }
.crop-aspect-btn.active { background: var(--admin-sidebar) !important; color: #fff !important; border-color: var(--admin-sidebar) !important; }
@media (max-width: 768px) {
    .media-picker-layout, .crop-workspace-grid { grid-template-columns: 1fr !important; }
}
</style>

<script>
let cropMediaPath = '';
let cropOffsetX = 0, cropOffsetY = 0;
let cropDragStartX = 0, cropDragStartY = 0;
let cropStartOffX = 0, cropStartOffY = 0;
let cropDragActive = false;
let cropZoom = 1;
let cropAspectMode = '<?= e($pickerDefaultAspect) ?>';
let selectedMediaData = null;

function ensurePickerHiddenInputs() {
    const form = document.querySelector('form.form') || document.querySelector('main form');
    if (!form) return null;
    ['logo_media_id', 'orphan_path', 'cropped_data_url', 'crop_x', 'crop_y', 'crop_size'].forEach(name => {
        if (!document.getElementById(name)) {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.id = name;
            inp.name = name;
            inp.value = name === 'logo_media_id' ? '0' : '';
            form.appendChild(inp);
        }
    });
    return form;
}

function openMediaPicker(defaultAspect) {
    if (defaultAspect) cropAspectMode = defaultAspect;
    ensurePickerHiddenInputs();
    closeCropModal();
    selectedMediaData = null;
    document.querySelectorAll('.media-picker-item').forEach(i => i.classList.remove('selected'));
    const selBtn = document.getElementById('modal-select-btn');
    const dirBtn = document.getElementById('modal-use-direct-btn');
    if (selBtn) selBtn.disabled = true;
    if (dirBtn) dirBtn.disabled = true;
    document.getElementById('mediaPickerModal').classList.add('modal-overlay--open');
}

function closeMediaPicker() {
    document.getElementById('mediaPickerModal')?.classList.remove('modal-overlay--open');
}

function filterMediaPicker(query) {
    const q = (query || '').toLowerCase().trim();
    document.querySelectorAll('#media-picker-grid .media-picker-item').forEach(item => {
        const name = item.getAttribute('data-name') || '';
        item.style.display = (!q || name.indexOf(q) !== -1) ? '' : 'none';
    });
}

function pickMedia(el) {
    document.querySelectorAll('.media-picker-item').forEach(i => i.classList.remove('selected'));
    el.classList.add('selected');
    selectedMediaData = { id: parseInt(el.dataset.id || '0', 10), path: el.dataset.path };
    const selBtn = document.getElementById('modal-select-btn');
    const dirBtn = document.getElementById('modal-use-direct-btn');
    if (selBtn) selBtn.disabled = false;
    if (dirBtn) dirBtn.disabled = false;
}

function applySelectedMediaFields(dataUrl) {
    ensurePickerHiddenInputs();
    if (selectedMediaData) {
        document.getElementById('logo_media_id').value = selectedMediaData.id || 0;
        document.getElementById('orphan_path').value = selectedMediaData.id === 0 ? selectedMediaData.path : '';
        const nameEl = document.getElementById('selected-logo-name');
        if (nameEl) nameEl.textContent = selectedMediaData.path;
    }
    const previewImg = document.getElementById('selected-logo-img') || document.getElementById('preview') || document.getElementById('photo-preview') || document.getElementById('main-preview');
    const previewWrap = document.getElementById('selected-logo-preview') || document.getElementById('preview_container');
    const displaySrc = dataUrl || (selectedMediaData ? '<?= APP_URL ?>/imagens/' + selectedMediaData.path : '');
    if (previewImg && displaySrc) {
        previewImg.src = displaySrc;
        previewImg.style.display = 'block';
    }
    if (previewWrap) {
        previewWrap.style.display = 'block';
    }
    const remInput = document.getElementById('remove_image');
    if (remInput) remInput.value = '0';
}

function useMediaWithoutCrop() {
    if (!selectedMediaData) return;
    closeMediaPicker();
    ensurePickerHiddenInputs();
    document.getElementById('cropped_data_url').value = '';
    cropMediaPath = '<?= APP_URL ?>/imagens/' + selectedMediaData.path;
    applySelectedMediaFields(cropMediaPath);
}

function confirmMediaSelection() {
    if (!selectedMediaData) return;
    closeMediaPicker();
    applySelectedMediaFields('');
    cropMediaPath = '<?= APP_URL ?>/imagens/' + selectedMediaData.path;
    openCropModal(cropMediaPath);
}

function reopenCropModal() {
    if (cropMediaPath) {
        openCropModal(cropMediaPath);
    } else {
        openMediaPicker();
    }
}

function uploadFromModal(input) {
    const file = input.files && input.files[0];
    if (!file) return;
    const formData = new FormData();
    formData.append('file', file);
    formData.append('csrf_token', '<?= csrfToken() ?>');
    const progress = document.getElementById('modal-upload-progress');
    const status = document.getElementById('modal-upload-status');
    const bar = document.getElementById('modal-upload-bar');
    const errorEl = document.getElementById('modal-upload-error');
    errorEl.style.display = 'none';
    progress.style.display = 'block';
    bar.style.width = '60%';
    status.textContent = 'Enviando...';

    fetch('<?= APP_URL ?>/admin/actions/media-upload.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.error) {
                bar.style.width = '0%';
                progress.style.display = 'none';
                errorEl.textContent = data.error;
                errorEl.style.display = 'block';
                return;
            }
            bar.style.width = '100%';
            status.textContent = 'Concluído!';
            const grid = document.getElementById('media-picker-grid');
            const div = document.createElement('div');
            const label = data.original_name || data.filename || data.path;
            div.className = 'media-picker-item';
            div.dataset.id = data.id;
            div.dataset.path = data.path;
            div.dataset.name = (label + ' ' + data.path).toLowerCase();
            div.onclick = function() { pickMedia(this); };
            div.ondblclick = function() { pickMedia(this); confirmMediaSelection(); };
            div.style.cssText = 'border:2px solid #e2e8f0;border-radius:10px;overflow:hidden;cursor:pointer;transition:all .18s;background:#f8fafc';
            div.innerHTML = '<div style="width:100%;height:92px;background:#f1f5f9;display:flex;align-items:center;justify-content:center;overflow:hidden"><img src="<?= APP_URL ?>/imagens/' + data.path + '" alt="" style="width:100%;height:100%;object-fit:cover;display:block"></div><div style="padding:5px 7px;font-size:.68rem;color:var(--admin-text-muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;text-align:center"></div>';
            div.lastElementChild.textContent = label;
            grid.insertBefore(div, grid.firstChild);
            pickMedia(div);
            progress.style.display = 'none';
            input.value = '';
        })
        .catch(err => {
            bar.style.width = '0%';
            progress.style.display = 'none';
            errorEl.textContent = 'Erro de conexão: ' + err.message;
            errorEl.style.display = 'block';
        });
}

function getOverlayDimensions() {
    if (cropAspectMode === '1:1') return { w: 210, h: 210, outW: 500, outH: 500, radius: '14px' };
    if (cropAspectMode === '4:3') return { w: 264, h: 198, outW: 800, outH: 600, radius: '10px' };
    if (cropAspectMode === 'fit') return { w: 280, h: 200, outW: 900, outH: 640, radius: '10px' };
    return { w: 288, h: 162, outW: 880, outH: 495, radius: '10px' }; // 16:9 default
}

function setCropAspect(aspect) {
    cropAspectMode = aspect;
    document.querySelectorAll('.crop-aspect-btn').forEach(btn => {
        btn.classList.toggle('active', btn.dataset.aspect === aspect);
    });
    if (aspect === 'fit') {
        cropOffsetX = 0;
        cropOffsetY = 0;
        cropZoom = 1;
        document.getElementById('cropZoomRange').value = 100;
        document.getElementById('zoomLevel').textContent = '100%';
    }
    applyCropTransform();
}

function openCropModal(imgSrc) {
    const img = document.getElementById('cropImage');
    img.crossOrigin = 'anonymous';
    img.onload = function() {
        cropOffsetX = 0;
        cropOffsetY = 0;
        cropZoom = 1;
        document.getElementById('cropZoomRange').value = 100;
        document.getElementById('zoomLevel').textContent = '100%';
        setCropAspect(cropAspectMode);
        document.getElementById('cropModal').classList.add('modal-overlay--open');
        requestAnimationFrame(applyCropTransform);
    };
    img.src = imgSrc;
}

function closeCropModal() {
    document.getElementById('cropModal')?.classList.remove('modal-overlay--open');
}

function setCropZoom(val) {
    cropZoom = parseInt(val, 10) / 100;
    document.getElementById('zoomLevel').textContent = val + '%';
    applyCropTransform();
}

function resetCrop() {
    cropOffsetX = 0;
    cropOffsetY = 0;
    cropZoom = 1;
    document.getElementById('cropZoomRange').value = 100;
    document.getElementById('zoomLevel').textContent = '100%';
    applyCropTransform();
}

function applyCropTransform() {
    const img = document.getElementById('cropImage');
    const container = document.getElementById('cropContainer');
    const overlay = document.getElementById('cropOverlay');
    if (!img || !img.naturalWidth || !container || !overlay) return;

    const spec = getOverlayDimensions();
    overlay.style.width = spec.w + 'px';
    overlay.style.height = spec.h + 'px';
    overlay.style.borderRadius = spec.radius;

    const cW = container.clientWidth || 460;
    const cH = container.clientHeight || 320;

    // Escala base para cobrir ou caber na máscara
    const baseScale = cropAspectMode === 'fit'
        ? Math.min(spec.w / img.naturalWidth, spec.h / img.naturalHeight)
        : Math.max(spec.w / img.naturalWidth, spec.h / img.naturalHeight);
    const scale = baseScale * cropZoom;

    const dispW = img.naturalWidth * scale;
    const dispH = img.naturalHeight * scale;

    img.style.width = dispW + 'px';
    img.style.height = dispH + 'px';
    img.style.left = ((cW - dispW) / 2 + cropOffsetX) + 'px';
    img.style.top = ((cH - dispH) / 2 + cropOffsetY) + 'px';

    renderLiveCropPreview(spec, cW, cH, scale, dispW, dispH);
}

function renderLiveCropPreview(spec, cW, cH, scale, dispW, dispH) {
    const canvas = document.getElementById('cropLiveCanvas');
    const img = document.getElementById('cropImage');
    const info = document.getElementById('cropDimensionsInfo');
    if (!canvas || !img || !img.naturalWidth) return;

    canvas.width = spec.outW;
    canvas.height = spec.outH;
    if (info) info.textContent = spec.outW + ' × ' + spec.outH + ' px';

    const ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, canvas.width, canvas.height);

    const maskLeft = (cW - spec.w) / 2;
    const maskTop = (cH - spec.h) / 2;
    const imgLeft = (cW - dispW) / 2 + cropOffsetX;
    const imgTop = (cH - dispH) / 2 + cropOffsetY;

    const sx = (maskLeft - imgLeft) / scale;
    const sy = (maskTop - imgTop) / scale;
    const sw = spec.w / scale;
    const sh = spec.h / scale;

    ctx.drawImage(img, sx, sy, sw, sh, 0, 0, canvas.width, canvas.height);
}

function confirmCrop() {
    const canvas = document.getElementById('cropLiveCanvas');
    if (canvas) {
        ensurePickerHiddenInputs();
        const isPngOrWebp = cropMediaPath.toLowerCase().endsWith('.png') || cropMediaPath.toLowerCase().endsWith('.webp') || cropAspectMode === 'fit';
        const mime = isPngOrWebp ? 'image/png' : 'image/jpeg';
        const dataUrl = canvas.toDataURL(mime, 0.92);
        document.getElementById('cropped_data_url').value = dataUrl;
        applySelectedMediaFields(dataUrl);
    }
    closeCropModal();
}

(function() {
    const dz = document.getElementById('modal-dropzone');
    if (dz) {
        dz.addEventListener('dragover', e => { e.preventDefault(); dz.style.background = '#fefce8'; });
        dz.addEventListener('dragleave', () => { dz.style.background = '#fffdf5'; });
        dz.addEventListener('drop', e => {
            e.preventDefault();
            dz.style.background = '#fffdf5';
            if (e.dataTransfer.files && e.dataTransfer.files.length) {
                const inp = document.getElementById('modal-file-input');
                inp.files = e.dataTransfer.files;
                uploadFromModal(inp);
            }
        });
    }

    const container = document.getElementById('cropContainer');
    if (!container) return;
    container.addEventListener('mousedown', e => {
        cropDragActive = true;
        cropDragStartX = e.clientX;
        cropDragStartY = e.clientY;
        cropStartOffX = cropOffsetX;
        cropStartOffY = cropOffsetY;
        container.style.cursor = 'grabbing';
        e.preventDefault();
    });
    document.addEventListener('mousemove', e => {
        if (!cropDragActive) return;
        cropOffsetX = cropStartOffX + (e.clientX - cropDragStartX);
        cropOffsetY = cropStartOffY + (e.clientY - cropDragStartY);
        applyCropTransform();
    });
    document.addEventListener('mouseup', () => {
        if (cropDragActive) {
            cropDragActive = false;
            container.style.cursor = 'grab';
        }
    });
    container.addEventListener('touchstart', e => {
        if (!e.touches.length) return;
        cropDragActive = true;
        cropDragStartX = e.touches[0].clientX;
        cropDragStartY = e.touches[0].clientY;
        cropStartOffX = cropOffsetX;
        cropStartOffY = cropOffsetY;
    }, { passive: true });
    document.addEventListener('touchmove', e => {
        if (!cropDragActive || !e.touches.length) return;
        cropOffsetX = cropStartOffX + (e.touches[0].clientX - cropDragStartX);
        cropOffsetY = cropStartOffY + (e.touches[0].clientY - cropDragStartY);
        applyCropTransform();
    }, { passive: true });
    document.addEventListener('touchend', () => { cropDragActive = false; }, { passive: true });
})();
</script>
