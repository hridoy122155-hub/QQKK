<?php
declare(strict_types=1);

/**
 * Secure Media Upload Service (Games, Banners, Branding)
 *
 * Strictly validates MIME type via finfo, file extension, image dimensions,
 * and file size. Stores uploads strictly inside assets/uploads/<folder>/ with
 * randomized safe filenames.
 */

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

final class UploadService
{
    private const ALLOWED_FOLDERS = ['games', 'banners', 'branding', 'popups', 'payments', 'jackpot'];
    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    private const MAX_BYTES = 3145728; // Default 3 MB

    private static function maxUploadBytes(): int
    {
        if (class_exists('SettingsService')) {
            $settings = SettingsService::all();
            $mb = (int) ($settings['security_max_upload_mb'] ?? 3);
            $mb = max(1, min(10, $mb));
            return $mb * 1024 * 1024;
        }
        return self::MAX_BYTES;
    }

    /**
     * Handles an optional image upload from $_FILES[$field].
     * Returns relative path (e.g., "assets/uploads/games/abc123.webp") or null if no file uploaded.
     */
    public static function handleImage(string $field, string $folder): ?string
    {
        if (!in_array($folder, self::ALLOWED_FOLDERS, true)) {
            throw new InvalidArgumentException('Invalid upload category.');
        }
        if (!isset($_FILES[$field]) || !is_array($_FILES[$field])) {
            return null;
        }
        $file = $_FILES[$field];
        $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($err !== UPLOAD_ERR_OK) {
            throw new RuntimeException('File upload failed (code ' . $err . ').');
        }
        $size = (int) ($file['size'] ?? 0);
        $maxBytes = self::maxUploadBytes();
        $maxMb = (int) round($maxBytes / (1024 * 1024));
        if ($size <= 0 || $size > $maxBytes) {
            throw new InvalidArgumentException('Image must be smaller than ' . $maxMb . ' MB.');
        }
        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            throw new RuntimeException('Invalid uploaded file source.');
        }

        $origName = strtolower((string) ($file['name'] ?? ''));
        $extFromName = pathinfo($origName, PATHINFO_EXTENSION);
        if (!in_array($extFromName, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            throw new InvalidArgumentException('Only JPG, PNG, or WebP images are allowed.');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? (string) finfo_file($finfo, $tmp) : '';
        if ($finfo && PHP_VERSION_ID < 80500) {
            finfo_close($finfo);
        }
        if (!isset(self::ALLOWED_MIMES[$mime])) {
            throw new InvalidArgumentException('Uploaded file is not a valid JPG, PNG, or WebP image.');
        }

        $info = @getimagesize($tmp);
        if ($info === false || empty($info[0]) || empty($info[1])) {
            throw new InvalidArgumentException('Uploaded file could not be verified as an image.');
        }

        $targetDir = BASE_PATH . '/assets/uploads/' . $folder;
        if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            throw new RuntimeException('Could not create upload directory. Check folder permissions (0755).');
        }
        if (!is_writable($targetDir)) {
            throw new RuntimeException('Upload directory is not writable. Set assets/uploads/ permissions to 0755.');
        }

        $safeExt = self::ALLOWED_MIMES[$mime];
        $filename = $folder . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $safeExt;
        $dest = $targetDir . '/' . $filename;

        if (!move_uploaded_file($tmp, $dest)) {
            throw new RuntimeException('Failed to save uploaded image.');
        }
        @chmod($dest, 0644);
        return 'assets/uploads/' . $folder . '/' . $filename;
    }

    /**
     * Deletes a previously uploaded file strictly inside assets/uploads/.
     * Never deletes original approved assets inside assets/games/ or assets/images/.
     */
    public static function deleteUploadedFile(string $relativePath): void
    {
        $clean = str_replace('\\', '/', trim($relativePath));
        if ($clean === '' || !str_starts_with($clean, 'assets/uploads/') || str_contains($clean, '..')) {
            return;
        }
        $uploadsRoot = realpath(BASE_PATH . '/assets/uploads');
        $fullPath = realpath(BASE_PATH . '/' . $clean);
        if ($uploadsRoot === false || $fullPath === false) {
            return;
        }
        if (!str_starts_with($fullPath, $uploadsRoot . DIRECTORY_SEPARATOR)) {
            return;
        }
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}
