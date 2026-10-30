<?php

function uploadFile(array $file, string $type = 'image'): array {
    $allowedImages = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/bmp', 'image/tiff', 'image/avif'];
    $allowedVideos = ['video/mp4', 'video/webm', 'video/ogg'];
    $allowedDocs   = ['application/pdf', 'application/msword',
                      'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                      'application/vnd.ms-powerpoint',
                      'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                      'application/zip', 'application/x-zip-compressed',
                      'application/x-rar-compressed', 'application/vnd.rar',
                      'application/vnd.ms-excel',
                      'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];

    $maxSizes = [
        'image'    => UPLOAD_MAX_IMAGE,
        'video'    => UPLOAD_MAX_VIDEO,
        'document' => UPLOAD_MAX_DOC,
    ];

    $allowedTypes = [
        'image'    => $allowedImages,
        'video'    => $allowedVideos,
        'document' => $allowedDocs,
    ];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Erro no upload do arquivo.'];
    }

    $mime = mime_content_type($file['tmp_name']);
    if (!in_array($mime, $allowedTypes[$type])) {
        return ['success' => false, 'message' => 'Tipo de arquivo não permitido.'];
    }

    if ($file['size'] > $maxSizes[$type]) {
        return ['success' => false, 'message' => 'Arquivo excede o tamanho máximo permitido.'];
    }

    $extMap = [
        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif',
        'image/bmp' => 'bmp', 'image/tiff' => 'tiff', 'image/avif' => 'avif',
        'video/mp4'  => 'mp4', 'video/webm' => 'webm', 'video/ogg'  => 'ogg',
        'application/pdf' => 'pdf',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-powerpoint' => 'ppt',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
        'application/zip' => 'zip',
        'application/x-zip-compressed' => 'zip',
        'application/x-rar-compressed' => 'rar',
        'application/vnd.rar' => 'rar',
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
    ];

    $ext      = $extMap[$mime] ?? 'bin';
    $filename = bin2hex(random_bytes(16)) . '.' . $ext;

    $destDir = __DIR__ . '/../imagens';
    $dest    = $destDir . '/' . $filename;
    $path    = $filename;

    if (!is_dir($destDir)) {
        mkdir($destDir, 0755, true);
    }

    if ($type === 'image' && in_array($mime, ['image/jpeg', 'image/png', 'image/webp'])) {
        resizeImage($file['tmp_name'], $dest, 1920, 1080);
    } else {
        move_uploaded_file($file['tmp_name'], $dest);
    }

    // $path já foi definido acima

    $stmt = db()->prepare('
        INSERT INTO media (filename, original_name, mime_type, type, size_bytes, path, uploaded_by)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([
        $filename,
        $file['name'],
        $mime,
        $type,
        $file['size'],
        $path,
        $_SESSION['admin_id'] ?? null,
    ]);

    return [
        'success' => true,
        'id'      => (int) db()->lastInsertId(),
        'path'    => $path,
    ];
}

function resizeImage(string $src, string $dest, int $maxW, int $maxH): void {
    $info = getimagesize($src);
    if (!$info) {
        copy($src, $dest);
        return;
    }

    [$w, $h] = $info;
    $srcImg = null;
    if (function_exists('imagecreatefromjpeg')) {
        $srcImg = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($src),
            IMAGETYPE_PNG  => @imagecreatefrompng($src),
            IMAGETYPE_WEBP => @imagecreatefromwebp($src),
            IMAGETYPE_BMP  => @imagecreatefrombmp($src),
            IMAGETYPE_AVIF => @imagecreatefromavif($src),
            default        => null,
        };
    }

    if (!$srcImg) {
        copy($src, $dest);
        return;
    }

    $ratio = min($maxW / $w, $maxH / $h, 1);
    $newW  = (int) round($w * $ratio);
    $newH  = (int) round($h * $ratio);

    $dstImg = imagecreatetruecolor($newW, $newH);
    if (in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
        imagealphablending($dstImg, false);
        imagesavealpha($dstImg, true);
        $transparent = imagecolorallocatealpha($dstImg, 0, 0, 0, 127);
        imagefilledrectangle($dstImg, 0, 0, $newW, $newH, $transparent);
    }
    imagecopyresampled($dstImg, $srcImg, 0, 0, 0, 0, $newW, $newH, $w, $h);

    match ($info[2]) {
        IMAGETYPE_JPEG => imagejpeg($dstImg, $dest, 88),
        IMAGETYPE_PNG  => imagepng($dstImg, $dest, 6),
        IMAGETYPE_WEBP => imagewebp($dstImg, $dest, 88),
        default        => imagejpeg($dstImg, $dest, 88),
    };

    imagedestroy($srcImg);
    imagedestroy($dstImg);
}

function cropSquare(string $src, string $dest, int $size, int $cropX = -1, int $cropY = -1): void {
    $info = getimagesize($src);
    if (!$info) { copy($src, $dest); return; }

    [$w, $h] = $info;
    $srcImg = null;
    if (function_exists('imagecreatefromjpeg')) {
        $srcImg = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($src),
            IMAGETYPE_PNG  => @imagecreatefrompng($src),
            IMAGETYPE_WEBP => @imagecreatefromwebp($src),
            IMAGETYPE_BMP  => @imagecreatefrombmp($src),
            IMAGETYPE_AVIF => @imagecreatefromavif($src),
            default        => null,
        };
    }
    if (!$srcImg) { copy($src, $dest); return; }

    // Default to center crop
    if ($cropX < 0 || $cropY < 0) {
        $cropX = (int)(($w - $size) / 2);
        $cropY = (int)(($h - $size) / 2);
    }

    // Clamp to image bounds
    $cropSize = $size;
    if ($cropX < 0) { $cropSize += $cropX; $cropX = 0; }
    if ($cropY < 0) { $cropSize += $cropY; $cropY = 0; }
    if ($cropX + $cropSize > $w) $cropSize = $w - $cropX;
    if ($cropY + $cropSize > $h) $cropSize = $h - $cropY;
    if ($cropSize <= 0) { $cropSize = min($w, $h); $cropX = (int)(($w - $cropSize) / 2); $cropY = (int)(($h - $cropSize) / 2); }

    $dstImg = imagecreatetruecolor($cropSize, $cropSize);
    if (in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
        imagealphablending($dstImg, false);
        imagesavealpha($dstImg, true);
        $transparent = imagecolorallocatealpha($dstImg, 0, 0, 0, 127);
        imagefilledrectangle($dstImg, 0, 0, $cropSize, $cropSize, $transparent);
    }
    imagecopyresampled($dstImg, $srcImg, 0, 0, $cropX, $cropY, $cropSize, $cropSize, $cropSize, $cropSize);

    // If final size differs from crop, resize
    if ($cropSize !== $size) {
        $finalImg = imagecreatetruecolor($size, $size);
        if (in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            imagealphablending($finalImg, false);
            imagesavealpha($finalImg, true);
            $transparent = imagecolorallocatealpha($finalImg, 0, 0, 0, 127);
            imagefilledrectangle($finalImg, 0, 0, $size, $size, $transparent);
        }
        imagecopyresampled($finalImg, $dstImg, 0, 0, 0, 0, $size, $size, $cropSize, $cropSize);
        imagedestroy($dstImg);
        $dstImg = $finalImg;
    }

    match ($info[2]) {
        IMAGETYPE_JPEG => imagejpeg($dstImg, $dest, 88),
        IMAGETYPE_PNG  => imagepng($dstImg, $dest, 6),
        IMAGETYPE_WEBP => imagewebp($dstImg, $dest, 88),
        default        => imagejpeg($dstImg, $dest, 88),
    };

    imagedestroy($srcImg);
    imagedestroy($dstImg);
}

/**
 * Retorna todas as fotos disponíveis (tabela media + arquivos na pasta /imagens/)
 */
function getAvailableGalleryImages(): array {
    $pdo = db();
    $mediaImages = $pdo->query("SELECT id, path, original_name, filename FROM media WHERE type = 'image' ORDER BY created_at DESC")->fetchAll();
    $imagensDir = __DIR__ . '/../imagens';
    $knownPaths = array_column($mediaImages, 'path');
    $orphans = glob($imagensDir . '/{*.jpg,*.jpeg,*.png,*.webp,*.gif,*.bmp,*.avif}', GLOB_BRACE) ?: [];
    foreach ($orphans as $file) {
        $base = basename($file);
        if (!in_array($base, $knownPaths, true)) {
            $mediaImages[] = [
                'id' => 0,
                'path' => $base,
                'original_name' => $base,
                'filename' => $base
            ];
        }
    }
    return $mediaImages;
}

/**
 * Salva uma imagem ajustada/recortada via Canvas Base64 (PNG/JPEG/WebP) na tabela media
 */
function saveCroppedDataUrl(string $croppedDataUrl, string $labelPrefix = 'cropped'): ?int {
    if (empty($croppedDataUrl) || !str_starts_with($croppedDataUrl, 'data:image/')) {
        return null;
    }
    $parts = explode(',', $croppedDataUrl, 2);
    if (count($parts) !== 2) return null;
    $decoded = base64_decode($parts[1]);
    if (!$decoded) return null;

    $ext = str_contains($parts[0], 'png') ? 'png' : (str_contains($parts[0], 'webp') ? 'webp' : 'jpg');
    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    $destPath = __DIR__ . '/../imagens/' . $filename;
    if (file_put_contents($destPath, $decoded) === false) {
        return null;
    }
    $mime = mime_content_type($destPath) ?: ('image/' . ($ext === 'jpg' ? 'jpeg' : $ext));
    $size = filesize($destPath) ?: strlen($decoded);
    $stmt = db()->prepare('INSERT INTO media (filename, original_name, mime_type, type, size_bytes, path, uploaded_by) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$filename, $labelPrefix . '_' . date('Ymd_His') . '.' . $ext, $mime, 'image', $size, $filename, $_SESSION['admin_id'] ?? null]);
    return (int)db()->lastInsertId();
}

/**
 * Resolve uma imagem enviada por formulário (Canvas recortado, foto existente da galeria ou upload de arquivo)
 */
function resolveSubmittedMediaImage(string $fileField = 'image', string $labelPrefix = 'img'): array {
    $pdo = db();
    $imagensDir = __DIR__ . '/../imagens';

    // 1. Se o usuário ajustou/recortou no editor visual (Canvas data URL)
    $croppedDataUrl = $_POST['cropped_data_url'] ?? '';
    if (!empty($croppedDataUrl) && str_starts_with($croppedDataUrl, 'data:image/')) {
        $newId = saveCroppedDataUrl($croppedDataUrl, $labelPrefix);
        if ($newId) {
            return ['id' => $newId, 'error' => null];
        }
    }

    // 2. Se escolheu uma foto existente da tabela media
    $selectedMediaId = (int)($_POST['logo_media_id'] ?? 0);
    if ($selectedMediaId > 0) {
        return ['id' => $selectedMediaId, 'error' => null];
    }

    // 3. Se escolheu uma foto órfã da pasta /imagens/
    $orphanPath = trim($_POST['orphan_path'] ?? '');
    if ($orphanPath !== '') {
        $safeBase = basename($orphanPath);
        $filePath = $imagensDir . '/' . $safeBase;
        if (file_exists($filePath)) {
            $mime = mime_content_type($filePath) ?: 'image/jpeg';
            $size = filesize($filePath) ?: 0;
            $stmt = $pdo->prepare('INSERT INTO media (filename, original_name, mime_type, type, size_bytes, path, uploaded_by) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$safeBase, $safeBase, $mime, 'image', $size, $safeBase, $_SESSION['admin_id'] ?? null]);
            return ['id' => (int)$pdo->lastInsertId(), 'error' => null];
        }
    }

    // 4. Se enviou arquivo diretamente pelo input type="file"
    if (!empty($_FILES[$fileField]['tmp_name']) && $_FILES[$fileField]['error'] === UPLOAD_ERR_OK) {
        $upload = uploadFile($_FILES[$fileField], 'image');
        if ($upload['success']) {
            return ['id' => (int)$upload['id'], 'error' => null];
        }
        return ['id' => null, 'error' => $upload['message']];
    }

    return ['id' => null, 'error' => null];
}

function deleteMedia(int $id): bool {
    $stmt = db()->prepare('SELECT path FROM media WHERE id = ?');
    $stmt->execute([$id]);
    $media = $stmt->fetch();

    if ($media) {
        $filePath = __DIR__ . '/../imagens/' . $media['path'];
        if (file_exists($filePath)) {
            @unlink($filePath);
        }
    }

    $stmt = db()->prepare('DELETE FROM media WHERE id = ?');
    return $stmt->execute([$id]);
}
