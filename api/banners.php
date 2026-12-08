<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/error-logging.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');

$manifest = __DIR__ . '/../assets/images/banners/slides.json';
$slides = [];
if (is_file($manifest)) {
    $decoded = json_decode((string) file_get_contents($manifest), true);
    if (is_array($decoded)) {
        foreach ($decoded as $slide) {
            if (is_array($slide) && isset($slide['file']) && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', (string) $slide['file'])) {
                $slides[] = [
                    'src' => 'assets/images/banners/' . $slide['file'],
                    'alt' => (string) ($slide['alt'] ?? 'BCA Classes in Ranchi'),
                ];
            }
        }
    }
}
echo json_encode($slides, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
