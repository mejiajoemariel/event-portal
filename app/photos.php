<?php
declare(strict_types=1);

// Student photos: validated, re-encoded as a 400x400 JPEG (this also strips hidden data), and kept outside the web folder.

const PHOTO_MAX_BYTES = 5 * 1024 * 1024;

function photo_dir(): string
{
    $d = STORAGE_ROOT . '/photos';
    if (!is_dir($d)) {
        @mkdir($d, 0750, true);
    }
    return $d;
}

function photo_name_ok(string $name): bool
{
    return (bool)preg_match('/^\d+_[a-f0-9]{16}\.(jpg|png)$/', $name);
}

function thumb_dir(): string
{
    $d = photo_dir() . '/thumbs';
    if (!is_dir($d)) {
        @mkdir($d, 0750, true);
    }
    return $d;
}

function delete_student_photo(?string $name): void
{
    if ($name && photo_name_ok($name)) {
        @unlink(photo_dir() . '/' . $name);
        @unlink(thumb_dir() . '/' . $name);
    }
}

/** Small square thumbnail (96 px, about 3 KB) used in lists and sheets. Made on first use if missing. Returns its path, or null when the server has no image library. */
function photo_thumb(string $name): ?string
{
    $src = photo_dir() . '/' . $name;
    $dst = thumb_dir() . '/' . preg_replace('/\.(png|jpg)$/', '.jpg', $name);
    if (is_file($dst)) {
        return $dst;
    }
    if (!function_exists('imagecreatefromstring') || !is_file($src)) {
        return null;
    }
    $img = @imagecreatefromstring((string)file_get_contents($src));
    if (!$img) {
        return null;
    }
    $w = imagesx($img);
    $h = imagesy($img);
    $s = min($w, $h);
    $out = imagecreatetruecolor(96, 96);
    imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
    imagecopyresampled($out, $img, 0, 0, intdiv($w - $s, 2), intdiv($h - $s, 2), 96, 96, $s, $s);
    ob_start();
    imagejpeg($out, null, 80);
    $bytes = (string)ob_get_clean();
    if ($bytes === '' || @file_put_contents($dst, $bytes) === false) {
        return null;
    }
    @chmod($dst, 0640);
    return $dst;
}

/** Checks and stores an uploaded photo. Returns the stored file name. Throws RuntimeException with a message for the user. */
function save_uploaded_photo(int $studentId, ?array $file): string
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        throw new RuntimeException('Choose a photo first.');
    }
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > PHOTO_MAX_BYTES) {
        throw new RuntimeException('The photo is larger than 5 MB. Choose a smaller one.');
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('The upload failed. Please try again.');
    }
    $info = @getimagesize($file['tmp_name']);
    $types = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];
    if (!$info || !in_array($info[2], $types, true)) {
        throw new RuntimeException('Upload a JPG, PNG, or WebP photo.');
    }
    [$w, $h] = $info;
    if (min($w, $h) < 150) {
        throw new RuntimeException('The photo is too small. It must be at least 150 by 150 pixels.');
    }
    if ($w * $h > 16000000) {
        throw new RuntimeException('The photo is too large (over 16 megapixels). Use a smaller photo or a lower camera quality setting.');
    }

    if (!function_exists('imagecreatefromstring')) {                 // fallback when the server has no image library
        if ($file['size'] > 2 * 1024 * 1024 || $info[2] === IMAGETYPE_WEBP) {
            throw new RuntimeException('This server cannot resize photos. Upload a JPG or PNG under 2 MB.');
        }
        $name = $studentId . '_' . bin2hex(random_bytes(8)) . ($info[2] === IMAGETYPE_PNG ? '.png' : '.jpg');
        if (!move_uploaded_file($file['tmp_name'], photo_dir() . '/' . $name)) {
            throw new RuntimeException('The photo could not be saved.');
        }
        @chmod(photo_dir() . '/' . $name, 0640);
        return $name;
    }

    $img = @imagecreatefromstring((string)file_get_contents($file['tmp_name']));
    if (!$img) {
        throw new RuntimeException('This photo could not be read. Try another one.');
    }
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {          // phone photos: turn upright
        $ex = @exif_read_data($file['tmp_name']);
        $deg = [3 => 180, 6 => -90, 8 => 90][(int)($ex['Orientation'] ?? 1)] ?? 0;
        if ($deg) {
            $rot = imagerotate($img, $deg, 0);
            if ($rot) {
                $img = $rot;
            }
        }
    }
    $w = imagesx($img);
    $h = imagesy($img);
    $s = min($w, $h);
    $out = imagecreatetruecolor(400, 400);
    imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));                 // transparent PNGs get a white background
    imagecopyresampled($out, $img, 0, 0, intdiv($w - $s, 2), intdiv($h - $s, 2), 400, 400, $s, $s);
    ob_start();
    imagejpeg($out, null, 85);
    $bytes = (string)ob_get_clean();
    $name = $studentId . '_' . bin2hex(random_bytes(8)) . '.jpg';
    if ($bytes === '' || file_put_contents(photo_dir() . '/' . $name, $bytes) === false) {
        throw new RuntimeException('The photo could not be saved.');
    }
    @chmod(photo_dir() . '/' . $name, 0640);
    photo_thumb($name);
    return $name;
}

function student_has_photo(array $user): bool
{
    if (empty($user['student_id'])) {
        return true;
    }
    $r = q('SELECT photo_path FROM students WHERE id = ?', [$user['student_id']])->fetch();
    return (bool)($r && $r['photo_path']);
}

/** Round photo, or the student's initials when there is no photo. $r needs: sid, first, last, has_photo. */
function avatar(array $r, int $size = 40): string
{
    $cls = 'avatar' . ($size > 64 ? ' big' : ($size > 48 ? ' mid' : ''));
    if (!empty($r['has_photo'])) {
        $args = ['id' => $r['sid']];
        if ($size <= 64) {
            $args['t'] = 1;                                  // thumbnail for lists, sheets and small spots
        }
        return '<span class="' . $cls . '"><img src="' . e(url('photofile', $args)) . '" alt="" width="' . ($size > 64 ? 72 : ($size > 48 ? 56 : 40)) . '" height="' . ($size > 64 ? 72 : ($size > 48 ? 56 : 40)) . '" loading="lazy" decoding="async"></span>';
    }
    return '<span class="' . $cls . '">' . e(initials((string)$r['first'], (string)$r['last'])) . '</span>';
}
