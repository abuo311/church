<?php
/** Validate + save an uploaded image (resized to $maxW wide, EXIF-rotated). Returns saved filename or null. */
function save_upload_image(string $tmp, string $destBase, int $maxW = 1600): ?string {
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    $exts = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    if (!isset($exts[$mime])) return null;
    $dest = $destBase . '.' . $exts[$mime];
    $load = ['image/jpeg' => 'imagecreatefromjpeg', 'image/png' => 'imagecreatefrompng', 'image/webp' => 'imagecreatefromwebp'];
    $save = ['image/jpeg' => 'imagejpeg', 'image/png' => 'imagepng', 'image/webp' => 'imagewebp'];
    if (isset($load[$mime]) && function_exists($load[$mime]) && function_exists($save[$mime])) {
        $img = @$load[$mime]($tmp);
        if ($img) {
            if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
                $ex = @exif_read_data($tmp); $rot = [3 => 180, 6 => -90, 8 => 90][$ex['Orientation'] ?? 1] ?? 0;
                if ($rot && ($r = imagerotate($img, $rot, 0))) $img = $r;
            }
            if (imagesx($img) > $maxW && ($sc = imagescale($img, $maxW))) $img = $sc;
            if ($mime !== 'image/jpeg') { imagealphablending($img, false); imagesavealpha($img, true); }
            $ok = $mime === 'image/png' ? imagepng($img, $dest, 6) : $save[$mime]($img, $dest, 85);
            imagedestroy($img);
            if ($ok) return basename($dest);
        }
    }
    return move_uploaded_file($tmp, $dest) ? basename($dest) : null;
}
