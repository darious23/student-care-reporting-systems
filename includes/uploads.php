<?php

define('CONCERN_MAX_IMAGES', 5);
define('CONCERN_MAX_IMAGE_BYTES', 5 * 1024 * 1024);

function concern_uploads_base_dir() {
    return __DIR__ . '/../uploads/concerns';
}

function concern_allowed_image_types() {
    return [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];
}

function ensure_attachments_schema($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS concern_attachments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        concern_id INT NOT NULL,
        stored_name VARCHAR(255) NOT NULL,
        original_name VARCHAR(255) NOT NULL,
        mime_type VARCHAR(100) NOT NULL,
        file_size INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (concern_id) REFERENCES concerns(id) ON DELETE CASCADE,
        INDEX idx_concern_id (concern_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    @$conn->query($sql);
}

function normalize_proof_files($fileField) {
    if (empty($fileField) || !isset($fileField['name'])) {
        return [];
    }
    if (!is_array($fileField['name'])) {
        return [$fileField];
    }
    $files = [];
    $count = count($fileField['name']);
    for ($i = 0; $i < $count; $i++) {
        if (($fileField['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $files[] = [
            'name' => $fileField['name'][$i],
            'type' => $fileField['type'][$i],
            'tmp_name' => $fileField['tmp_name'][$i],
            'error' => $fileField['error'][$i],
            'size' => $fileField['size'][$i],
        ];
    }
    return $files;
}

function save_concern_attachments($conn, $concernId, $fileField) {
    $concernId = (int) $concernId;
    $errors = [];
    $saved = 0;
    $files = normalize_proof_files($fileField);

    if ($concernId <= 0) {
        return ['saved' => 0, 'errors' => ['Invalid report.']];
    }
    if (count($files) > CONCERN_MAX_IMAGES) {
        return ['saved' => 0, 'errors' => ['You can upload at most ' . CONCERN_MAX_IMAGES . ' images.']];
    }
    if (count($files) === 0) {
        return ['saved' => 0, 'errors' => []];
    }

    $existing = get_concern_attachments($conn, $concernId);
    if (count($existing) + count($files) > CONCERN_MAX_IMAGES) {
        return ['saved' => 0, 'errors' => ['This report already has the maximum number of images.']];
    }

    $allowed = concern_allowed_image_types();
    $dir = concern_uploads_base_dir() . '/' . $concernId;
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        return ['saved' => 0, 'errors' => ['Could not create upload folder. Check server permissions.']];
    }

    $stmt = $conn->prepare(
        "INSERT INTO concern_attachments (concern_id, stored_name, original_name, mime_type, file_size)
         VALUES (?, ?, ?, ?, ?)"
    );

    foreach ($files as $file) {
        $label = $file['name'] ?: 'image';

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = $label . ': upload failed.';
            continue;
        }
        if ($file['size'] > CONCERN_MAX_IMAGE_BYTES) {
            $errors[] = $label . ': file is too large (max 5 MB each).';
            continue;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
        if ($finfo) {
            finfo_close($finfo);
        }
        if (!isset($allowed[$mime])) {
            $errors[] = $label . ': only JPG, PNG, GIF, and WebP images are allowed.';
            continue;
        }

        $ext = $allowed[$mime];
        $stored = bin2hex(random_bytes(16)) . '.' . $ext;
        $dest = $dir . '/' . $stored;

        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            $errors[] = $label . ': could not save on server.';
            continue;
        }

        $original = basename($file['name']);
        $size = (int) $file['size'];
        $stmt->bind_param('isssi', $concernId, $stored, $original, $mime, $size);
        if ($stmt->execute()) {
            $saved++;
        } else {
            @unlink($dest);
            $errors[] = $label . ': database error.';
        }
    }

    return ['saved' => $saved, 'errors' => $errors];
}

function get_concern_attachments($conn, $concernId) {
    $concernId = (int) $concernId;
    $stmt = $conn->prepare(
        "SELECT * FROM concern_attachments WHERE concern_id = ? ORDER BY id ASC"
    );
    $stmt->bind_param('i', $concernId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function delete_concern_attachment_files($conn, $concernId) {
    $concernId = (int) $concernId;
    $dir = concern_uploads_base_dir() . '/' . $concernId;
    if (is_dir($dir)) {
        foreach (glob($dir . '/*') ?: [] as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }
}

function render_concern_attachments($attachments, $canView = true) {
    if (empty($attachments)) {
        return '';
    }
    ob_start();
    ?>
    <div class="evidence-section">
        <h3>Photo evidence (<?= count($attachments) ?>)</h3>
        <div class="evidence-grid">
            <?php foreach ($attachments as $att): ?>
                <a href="view_attachment.php?id=<?= (int) $att['id'] ?>" class="evidence-thumb" target="_blank" rel="noopener">
                    <img src="view_attachment.php?id=<?= (int) $att['id'] ?>" alt="<?= htmlspecialchars($att['original_name']) ?>" loading="lazy">
                    <span class="evidence-thumb__name"><?= htmlspecialchars($att['original_name']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
