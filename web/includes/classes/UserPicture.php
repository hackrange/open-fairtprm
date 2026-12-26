<?php
/**
 * UserPicture: the picture a person puts on their profile, shown as a small circle beside their name.
 *
 * What is stored is drawn anew from the pixels: a square JPEG of 256 x 256, without the place, camera or any other data
 * of the uploaded file. It is encrypted, only signed-in people get it, and it goes when the person leaves.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
final class UserPicture
{
    const SIDE = 256;
    const MAX_BYTES = 10485760;
    const MAX_PIXELS = 50000000;
    /** Names shown with a circle on one page share one lookup. @var array<int,string> user id => version */
    private static array $versions = [];

    public function __construct(private Database $db) {}

    /** Store an uploaded file ($_FILES entry) as the picture of this user. Throws with an i18n key when it cannot be used. */
    public function save(int $userId, array $file): void
    {
        $path = is_string($file['tmp_name'] ?? null) ? $file['tmp_name'] : '';
        $code = is_int($file['error'] ?? null) ? $file['error'] : UPLOAD_ERR_NO_FILE;
        if ($code === UPLOAD_ERR_NO_FILE) throw new InvalidArgumentException('profile.picture_none');
        if (in_array($code, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || ($file['size'] ?? 0) > self::MAX_BYTES) throw new InvalidArgumentException('profile.picture_too_large');
        if ($code !== UPLOAD_ERR_OK || !is_uploaded_file($path)) throw new RuntimeException('profile.picture_failed');
        $this->store($userId, $path);
    }

    public function store(int $userId, string $path): void
    {
        try {
            $scan = (new VirusScanService())->scan($path);
        } catch (RuntimeException $e) {
            error_log('Profile picture: ' . $e->getMessage());
            throw new RuntimeException('profile.picture_failed');
        }
        if (empty($scan['clean'])) throw new InvalidArgumentException('profile.picture_type');
        $jpeg = self::draw($path);
        $this->db->query('INSERT INTO user_pictures (user_id, picture, version, updated_at) VALUES (?, ?, ?, UTC_TIMESTAMP())
            ON DUPLICATE KEY UPDATE picture = VALUES(picture), version = VALUES(version), updated_at = VALUES(updated_at)',
            [$userId, (new Encryption())->encryptRaw($jpeg), bin2hex(random_bytes(16))]);
        unset(self::$versions[$userId]);
        Auth::recordEvent($userId, 'profile_picture_saved', 'users', $userId, []);
    }

    /** A square JPEG from the middle of the picture. The size is read first: a tiny file can claim a huge picture. */
    private static function draw(string $path): string
    {
        $i = @getimagesize($path);
        $type = $i[2] ?? 0;
        if (!in_array($type, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || $i[0] < 1 || $i[1] < 1) throw new InvalidArgumentException('profile.picture_type');
        if ($i[0] * $i[1] > self::MAX_PIXELS) throw new InvalidArgumentException('profile.picture_too_large');
        $src = match ($type) { IMAGETYPE_JPEG => @imagecreatefromjpeg($path), IMAGETYPE_PNG => @imagecreatefrompng($path), IMAGETYPE_WEBP => @imagecreatefromwebp($path) };
        if (!$src) throw new InvalidArgumentException('profile.picture_type');
        $side = min(imagesx($src), imagesy($src));
        $out = imagecreatetruecolor(self::SIDE, self::SIDE);
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
        imagecopyresampled($out, $src, 0, 0, intdiv(imagesx($src) - $side, 2), intdiv(imagesy($src) - $side, 2), self::SIDE, self::SIDE, $side, $side);
        // A phone stores a picture lying on its side and notes how to turn it
        $turn = $type === IMAGETYPE_JPEG && function_exists('exif_read_data') ? (int)((@exif_read_data($path) ?: [])['Orientation'] ?? 1) : 1;
        if (in_array($turn, [2, 4, 5, 7], true)) imageflip($out, IMG_FLIP_HORIZONTAL);
        $deg = [3 => 180, 4 => 180, 5 => 90, 6 => 270, 7 => 270, 8 => 90][$turn] ?? 0;
        if ($deg) $out = imagerotate($out, $deg, 0);
        ob_start(); imagejpeg($out, null, 88);
        return (string)ob_get_clean();
    }

    public function remove(int $userId): bool
    {
        unset(self::$versions[$userId]);
        return $this->db->query('DELETE FROM user_pictures WHERE user_id = ?', [$userId])->rowCount() === 1;
    }

    /** The picture, for the version a page has shown. Another version, or none: null. */
    public function read(int $userId, string $version): ?string
    {
        $r = $this->db->fetchOne('SELECT picture, version FROM user_pictures WHERE user_id = ?', [$userId]);
        return $r && hash_equals($r['version'], $version) ? (string)(new Encryption())->decryptRaw($r['picture']) : null;
    }

    /** Look these people up at once, before a list of names is printed. */
    public function preload(array $userIds): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        foreach ($ids as $id) self::$versions[$id] = '';
        foreach (array_chunk($ids, 1000) as $some) {
            foreach ($this->db->fetchAll('SELECT user_id, version FROM user_pictures WHERE user_id IN (' . implode(',', $some) . ')') as $r) self::$versions[(int)$r['user_id']] = $r['version'];
        }
    }

    /** The circle as HTML, or '' for someone without a picture. The name stands beside it, so it carries no text itself. */
    public function circle(int $userId, int $size = 28): string
    {
        if (!isset(self::$versions[$userId])) $this->preload([$userId]);
        $v = self::$versions[$userId] ?? '';
        return $v === '' ? '' : '<img class="user-picture" src="' . e('api/user-picture.php?u=' . $userId . '&v=' . $v) . '" alt="" loading="lazy" width="' . $size . '" height="' . $size
            . '" style="width:' . $size . 'px;height:' . $size . 'px;border-radius:50%;object-fit:cover;vertical-align:middle;margin-right:8px;">';
    }
}
