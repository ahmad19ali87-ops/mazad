<?php

namespace App\Services;

use App\Models\SecurityLog;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SecureFileUploadService
{
    /**
     * Whitelist of strictly permitted extensions and their canonical MIME types.
     */
    protected const ALLOWED_EXTENSIONS = [
        'jpg'  => ['image/jpeg', 'image/pjpeg'],
        'jpeg' => ['image/jpeg', 'image/pjpeg'],
        'png'  => ['image/png'],
        'webp' => ['image/webp'],
    ];

    /**
     * List of dangerous extensions, scripting keywords, and executable types.
     */
    protected const DANGEROUS_EXTENSIONS = [
        'php', 'phtml', 'php3', 'php4', 'php5', 'php7', 'php8', 'phps', 'phar',
        'sh', 'bash', 'zsh', 'exe', 'bat', 'cmd', 'com', 'vbs', 'vbe', 'wsf', 'wsh',
        'js', 'jsp', 'asp', 'aspx', 'cgi', 'pl', 'py', 'pyc', 'pyw', 'rb',
        'svg', 'svgz', 'html', 'htm', 'shtml', 'xhtml', 'htaccess', 'htpasswd',
        'ini', 'env', 'config', 'sql', 'dll', 'so', 'bin', 'jar'
    ];

    /**
     * Malicious content patterns (PHP code, shell signatures, webshells).
     */
    protected const MALICIOUS_PATTERNS = [
        '/<\?php\b/i',
        '/<\?=\s*[\$_a-zA-Z"\'\(\[]/',
        '/<script\b[^>]*>/i',
        '/__halt_compiler\s*\(\)/i',
        '/\b(eval|passthru|shell_exec|system|popen|proc_open)\s*\(/i',
        '/\b(base64_decode|gzinflate|gzuncompress|str_rot13)\s*\([\'"][A-Za-z0-9+\/=\s]{20,}/i',
        '/\$_(GET|POST|REQUEST|COOKIE|SERVER|FILES)\[/i',
        '/<\s*iframe\b/i',
        '/<\s*object\b/i',
        '/<\s*embed\b/i',
    ];

    protected SecurityMonitorService $securityMonitor;

    public function __construct(SecurityMonitorService $securityMonitor)
    {
        $this->securityMonitor = $securityMonitor;
    }

    /**
     * Thoroughly validate, scan, and inspect an uploaded file.
     * 
     * @return array{is_safe: bool, reason: ?string, safe_extension: ?string, safe_mime: ?string}
     */
    public function inspect(UploadedFile $file, ?string $ip = null): array
    {
        $ip = $ip ?? request()->ip();
        $originalName = $file->getClientOriginalName();
        $realPath = $file->getRealPath();

        // 1. Basic upload check
        if (!$file->isValid() || !file_exists($realPath)) {
            return [
                'is_safe' => false,
                'reason' => __('الملف المرفوع غير صالح أو تم قطعه أثناء الرفع.'),
                'safe_extension' => null,
                'safe_mime' => null,
            ];
        }

        // 2. Check for null byte injection (%00, \0)
        if (str_contains($originalName, "\0") || str_contains($originalName, '%00')) {
            $this->logThreat($ip, 'null_byte_injection', "محاولة حقن Null Byte في اسم الملف: {$originalName}");
            return [
                'is_safe' => false,
                'reason' => __('تم رفض الملف: تم رصد محاولة تلاعب بالاسم والامتداد (Null Byte).'),
                'safe_extension' => null,
                'safe_mime' => null,
            ];
        }

        // 3. Double Extension and Fake Extension Scan
        // Example: image.php.jpg or shell.phar.png or evil.php
        $nameParts = explode('.', strtolower($originalName));
        array_shift($nameParts); // remove base name

        foreach ($nameParts as $part) {
            $part = trim($part);
            if (in_array($part, self::DANGEROUS_EXTENSIONS, true)) {
                $this->logThreat($ip, 'double_extension_attack', "محاولة رفع ملف بامتداد مزدوج أو خطر: {$originalName}");
                return [
                    'is_safe' => false,
                    'reason' => __('تم رفض الملف: يحتوي على امتداد محظور أو امتداد مزدوج مشبوه.'),
                    'safe_extension' => null,
                    'safe_mime' => null,
                ];
            }
        }

        // 4. File extension check from client (allow empty extension to be resolved by magic bytes)
        $clientExt = strtolower($file->getClientOriginalExtension());
        if ($clientExt !== '' && !array_key_exists($clientExt, self::ALLOWED_EXTENSIONS)) {
            return [
                'is_safe' => false,
                'reason' => __('الامتداد (.:ext) غير مسموح به. الامتدادات المسموحة فقط: JPG, JPEG, PNG, WEBP.', ['ext' => $clientExt]),
                'safe_extension' => null,
                'safe_mime' => null,
            ];
        }

        // 5. Binary MIME inspection via Fileinfo (magic bytes)
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $realMime = finfo_file($finfo, $realPath);
        finfo_close($finfo);

        $allowedMimesForExt = $clientExt !== '' ? (self::ALLOWED_EXTENSIONS[$clientExt] ?? []) : [];
        if (!in_array($realMime, $allowedMimesForExt, true)) {
            // Check if it is a genuine valid image format that was simply saved with an alternate extension
            $validImageMimes = [
                'image/jpeg' => 'jpg',
                'image/pjpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
            ];

            if (isset($validImageMimes[$realMime])) {
                // Legitimate image with a slightly mismatched extension (e.g. PNG saved as JPG) - auto-correct cleanly
                $clientExt = $validImageMimes[$realMime];
            } else {
                // Reject safely with warning, but do NOT ban the user's IP for a simple MIME mismatch
                $this->securityMonitor->logSecurityEvent(
                    ip: $ip,
                    eventType: 'mime_type_mismatch',
                    severity: 'medium',
                    url: request()->fullUrl(),
                    method: request()->method(),
                    userAgent: request()->userAgent(),
                    payload: "نوع الملف غير صالح: {$realMime} للامتداد {$clientExt} للملف {$originalName}",
                    actionTaken: 'rejected'
                );

                return [
                    'is_safe' => false,
                    'reason' => __('تم رفض الملف: نوع الملف الفعلي لا يتطابق مع امتداده كصورة صالحة. يرجى اختيار ملف صورة حقيقي (JPG, PNG, WEBP).'),
                    'safe_extension' => null,
                    'safe_mime' => null,
                ];
            }
        }

        // 6. Binary Content Deep Inspection (Anti-Polyglot / WebShell Payload Detection)
        // Scan the file for PHP code, webshells, or executable scripts BEFORE parsing with GD/getimagesize
        $fileSize = $file->getSize();
        if ($fileSize > 10 * 1024 * 1024) { // 10MB limit
            return [
                'is_safe' => false,
                'reason' => __('حجم الصورة يتجاوز الحد الأقصى المسموح (10 ميجابايت).'),
                'safe_extension' => null,
                'safe_mime' => null,
            ];
        }

        $handle = @fopen($realPath, 'rb');
        if ($handle) {
            // Read first 512KB and last 512KB where payloads are commonly hidden
            $contentHead = fread($handle, 524288);
            
            $contentTail = '';
            if ($fileSize > 524288) {
                fseek($handle, max(0, $fileSize - 524288));
                $contentTail = fread($handle, 524288);
            }
            fclose($handle);

            $contentSample = $contentHead . "\n" . $contentTail;

            foreach (self::MALICIOUS_PATTERNS as $pattern) {
                if (preg_match($pattern, $contentSample)) {
                    $this->logThreat($ip, 'embedded_code_in_image', "رصد أكواد برمجية خبيثة مدمجة داخل الصورة: {$originalName}");
                    return [
                        'is_safe' => false,
                        'reason' => __('تم رفض الملف فورياً: تم رصد شيفرات أو نصوص برمجية مخفية داخل الصورة (Webshell / Polyglot Payload).'),
                        'safe_extension' => null,
                        'safe_mime' => null,
                    ];
                }
            }
        }

        // 7. Deep image structure validation using getimagesize()
        $imageInfo = @getimagesize($realPath);
        if ($imageInfo === false) {
            // Reject corrupted/unrecognized image without banning IP (common with unsupported mobile formats or truncated uploads)
            $this->securityMonitor->logSecurityEvent(
                ip: $ip,
                eventType: 'corrupted_image_header',
                severity: 'medium',
                url: request()->fullUrl(),
                method: request()->method(),
                userAgent: request()->userAgent(),
                payload: "فشل قراءة بنية الصورة بواسطة getimagesize: {$originalName}",
                actionTaken: 'rejected'
            );
            return [
                'is_safe' => false,
                'reason' => __('الملف ليس صورة صالحة أو يحتوي على رأس تالف. يرجى اختيار صورة بصيغة JPG أو PNG أو WEBP.'),
                'safe_extension' => null,
                'safe_mime' => null,
            ];
        }

        [$width, $height, $imageType] = $imageInfo;
        if ($width <= 0 || $height <= 0) {
            return [
                'is_safe' => false,
                'reason' => __('أبعاد الصورة غير صالحة.'),
                'safe_extension' => null,
                'safe_mime' => null,
            ];
        }

        $validTypes = [IMAGETYPE_JPEG, IMAGETYPE_PNG];
        if (defined('IMAGETYPE_WEBP')) {
            $validTypes[] = IMAGETYPE_WEBP;
        }
        if (!in_array($imageType, $validTypes, true)) {
            return [
                'is_safe' => false,
                'reason' => __('صيغة الصورة الداخلية غير مدعومة.'),
                'safe_extension' => null,
                'safe_mime' => null,
            ];
        }

        // Determine canonical extension based on real MIME
        $canonicalExt = match ($realMime) {
            'image/jpeg', 'image/pjpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };

        return [
            'is_safe' => true,
            'reason' => null,
            'safe_extension' => $canonicalExt,
            'safe_mime' => $realMime,
        ];
    }

    /**
     * Store an inspected file safely, discarding the client's filename.
     * Optionally re-renders image using GD to neutralize any remaining metadata or steganography.
     */
    public function storeSafely(UploadedFile $file, string $destinationDir, ?string $safeExt = null, bool $listingPhoto = false): string
    {
        $safeExt = $safeExt ?? 'jpg';
        $randomName = Str::uuid()->toString() . '.' . $safeExt;
        $targetDirectory = storage_path('app/public/' . trim($destinationDir, '/'));

        if (!is_dir($targetDirectory)) {
            @mkdir($targetDirectory, 0775, true);
        }

        $destinationPath = $targetDirectory . '/' . $randomName;

        // Try to re-encode image with GD if available to sanitize EXIF / trailing bytes
        $reEncoded = $this->trySanitizeWithGd($file->getRealPath(), $destinationPath, $safeExt, $listingPhoto);

        if (!$reEncoded) {
            // Fallback: move file directly if GD is unavailable or fails
            copy($file->getRealPath(), $destinationPath);
        }

        @chmod($destinationPath, 0644);

        return trim($destinationDir, '/') . '/' . $randomName;
    }

    /**
     * Re-renders image using GD to strip EXIF and destroy any appended payloads.
     */
    protected function trySanitizeWithGd(string $sourcePath, string $destPath, string $ext, bool $listingPhoto = false): bool
    {
        if (!extension_loaded('gd')) {
            return false;
        }

        try {
            $img = match ($ext) {
                'jpg', 'jpeg' => @imagecreatefromjpeg($sourcePath),
                'png' => @imagecreatefrompng($sourcePath),
                'webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sourcePath) : false,
                default => false,
            };

            if (!$img) {
                return false;
            }

            // صور الإعلانات: تُضبط وتُصغَّر وتُوسم مرة واحدة عند الرفع، فلا حمل عند العرض
            if ($listingPhoto) {
                $img = $this->prepareListingPhoto($img, $sourcePath, $ext);
            }

            // Preserve alpha channel for PNG/WEBP
            if (in_array($ext, ['png', 'webp'])) {
                imagealphablending($img, false);
                imagesavealpha($img, true);
            }

            $success = match ($ext) {
                'jpg', 'jpeg' => @imagejpeg($img, $destPath, 90),
                'png' => @imagepng($img, $destPath, 8),
                'webp' => function_exists('imagewebp') ? @imagewebp($img, $destPath, 90) : false,
                default => false,
            };

            imagedestroy($img);
            return (bool) $success;
        } catch (\Throwable $e) {
            Log::warning('GD image sanitization fallback: ' . $e->getMessage());
            return false;
        }
    }

    protected const MAX_PHOTO_SIDE = 1600;

    private function prepareListingPhoto(\GdImage $img, string $sourcePath, string $ext): \GdImage
    {
        // إعادة الترميز تحذف بيانات EXIF، فنطبّق اتجاه التصوير قبلها
        if (in_array($ext, ['jpg', 'jpeg'], true) && function_exists('exif_read_data')) {
            $angle = [3 => 180, 6 => -90, 8 => 90][(int) (@exif_read_data($sourcePath)['Orientation'] ?? 1)] ?? 0;
            if ($angle !== 0) {
                $img = imagerotate($img, $angle, 0) ?: $img;
            }
        }

        imagepalettetotruecolor($img);

        $longest = max(imagesx($img), imagesy($img));
        if ($longest > self::MAX_PHOTO_SIDE) {
            $width = max(1, (int) round(imagesx($img) * self::MAX_PHOTO_SIDE / $longest));
            $height = max(1, (int) round(imagesy($img) * self::MAX_PHOTO_SIDE / $longest));
            $small = imagecreatetruecolor($width, $height);
            imagealphablending($small, false);
            imagesavealpha($small, true);
            imagecopyresampled($small, $img, 0, 0, 0, 0, $width, $height, imagesx($img), imagesy($img));
            $img = $small;
        }

        $this->addWatermark($img);

        return $img;
    }

    /** الشعار قرب الزاوية السفلية بعرض 16% من أصغر بُعدي الصورة، مرفوعاً كي لا تقصّه البطاقات. */
    private function addWatermark(\GdImage $img): void
    {
        $path = public_path('images/watermark.png');
        $mark = is_file($path) ? @imagecreatefrompng($path) : false;
        $side = min(imagesx($img), imagesy($img));
        if (!$mark || $side < 120) {
            return;
        }

        $width = max(48, (int) round($side * 0.16));
        $height = (int) round(imagesy($mark) * $width / imagesx($mark));
        $margin = (int) round($side * 0.03);

        imagealphablending($img, true);
        imagecopyresampled(
            $img, $mark,
            imagesx($img) - $width - $margin, imagesy($img) - $height - (int) round(imagesy($img) * 0.10), 0, 0,
            $width, $height, imagesx($mark), imagesy($mark)
        );
    }

    /**
     * Log a security violation and ban IP only on repeated confirmed upload attacks.
     */
    protected function logThreat(string $ip, string $threatType, string $description): void
    {
        $counterKey = "upload_threat_count_{$ip}";
        $count = Cache::increment($counterKey);
        Cache::put($counterKey, $count, 3600);

        $action = 'rejected';

        // Never instant-ban on a single upload false-positive; ban only on repeated malicious upload attempts (>= 5 in 1 hour)
        $isLocalhost = in_array($ip, ['127.0.0.1', '::1', 'localhost'], true);
        if (!$isLocalhost && $count >= 5) {
            $action = 'blocked';
            $this->securityMonitor->blockIp(
                ip: $ip,
                reason: "حظر أمني: تكرار محاولات رفع ملفات خطرة أو ملغمة ({$threatType} - المحاولات: {$count})",
                hours: 24,
                isPermanent: false,
                blockedBy: 'جدار الحماية وفاحص الملفات (File Shield WAF)'
            );
        }

        $this->securityMonitor->logSecurityEvent(
            ip: $ip,
            eventType: $threatType,
            severity: 'critical',
            url: request()->fullUrl(),
            method: request()->method(),
            userAgent: request()->userAgent(),
            payload: substr($description, 0, 1000),
            actionTaken: $action
        );
    }
}
