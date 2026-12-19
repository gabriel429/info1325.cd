<?php
/**
 * Crée une copie WebP allégée à côté d'une image JPEG/PNG téléversée
 * (ex. photo.jpg -> photo.jpg.webp). Le .htaccess sert ensuite cette copie
 * aux navigateurs compatibles. Ne bloque jamais un upload : en cas de souci,
 * on garde simplement l'original.
 */
function sn_make_webp_copy(string $path): void {
    try {
        if (!function_exists('imagewebp') || !is_file($path)) return;
        $info = @getimagesize($path);
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) return;
        $origSize = filesize($path);
        if ($origSize < 40 * 1024) return;

        // Garde-fou mémoire (~5 octets par pixel pour GD)
        $limit = ini_get('memory_limit');
        if ($limit !== false && $limit !== '' && $limit !== '-1') {
            $u = strtolower(substr($limit, -1));
            $bytes = (int)$limit * ($u === 'g' ? 1073741824 : ($u === 'm' ? 1048576 : ($u === 'k' ? 1024 : 1)));
            if ($info[0] * $info[1] * 5 > 0.6 * ($bytes - memory_get_usage())) return;
        }

        $src = $info[2] === IMAGETYPE_JPEG ? @imagecreatefromjpeg($path) : @imagecreatefrompng($path);
        if (!$src) return;
        $isPng = $info[2] === IMAGETYPE_PNG;
        if (!imageistruecolor($src)) imagepalettetotruecolor($src);

        $w = imagesx($src); $h = imagesy($src);
        if ($w > 1920) {
            $nw = 1920; $nh = (int)round($h * 1920 / $w);
            $dst = imagecreatetruecolor($nw, $nh);
            if ($isPng) {
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
                imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
            }
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($src);
            $src = $dst;
        } elseif ($isPng) {
            imagealphablending($src, false);
            imagesavealpha($src, true);
        }

        $webp = $path . '.webp';
        $ok = @imagewebp($src, $webp, 80);
        imagedestroy($src);
        if ($ok && is_file($webp) && filesize($webp) > 0.85 * $origSize) {
            @unlink($webp); // gain insuffisant : on garde l'original seul
        }
    } catch (Throwable $e) {
        if (isset($webp) && is_file($webp)) @unlink($webp);
    }
}
