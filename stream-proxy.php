<?php
// Proxy HLS same-origin untuk mengatasi pembatasan browser yang tidak dialami VLC.
// Kompatibel dengan PHP 7.3.

set_time_limit(40);

function failStream($message, $status = 502)
{
    http_response_code($status);
    header('Content-Type: text/plain; charset=utf-8');
    echo $message;
    exit;
}

function isPublicHost($host)
{
    $ips = gethostbynamel($host);
    if ($ips === false || count($ips) === 0) return false;
    foreach ($ips as $ip) {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }
    }
    return true;
}

function absoluteUrl($base, $relative)
{
    if (preg_match('~^https?://~i', $relative)) return $relative;
    $parts = parse_url($base);
    if (!$parts || empty($parts['scheme']) || empty($parts['host'])) return '';
    $origin = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
    if (substr($relative, 0, 2) === '//') return $parts['scheme'] . ':' . $relative;
    if (substr($relative, 0, 1) === '/') return $origin . $relative;
    $path = isset($parts['path']) ? $parts['path'] : '/';
    $dir = preg_replace('~/[^/]*$~', '/', $path);
    $full = $dir . $relative;
    $segments = array();
    foreach (explode('/', $full) as $segment) {
        if ($segment === '..') array_pop($segments);
        elseif ($segment !== '.' && $segment !== '') $segments[] = $segment;
    }
    return $origin . '/' . implode('/', $segments);
}

function proxyUrl($url)
{
    global $extraUserAgent, $extraReferer;
    $query = 'url=' . rawurlencode($url);
    if ($extraUserAgent !== '') $query .= '&ua=' . rawurlencode($extraUserAgent);
    if ($extraReferer !== '') $query .= '&ref=' . rawurlencode($extraReferer);
    return 'stream-proxy.php?' . $query;
}

// Opsi User-Agent/Referer dari playlist (#EXTVLCOPT atau suffix "|ua=...&ref=...")
// diteruskan ke sumber dan ke semua segmen turunan.
$extraUserAgent = isset($_GET['ua']) ? trim((string) $_GET['ua']) : '';
$extraReferer = isset($_GET['ref']) ? trim((string) $_GET['ref']) : '';
$extraUserAgent = preg_replace('/[\r\n]/', '', substr($extraUserAgent, 0, 300));
if ($extraReferer !== '' && !preg_match('~^https?://~i', $extraReferer)) $extraReferer = '';
$extraReferer = preg_replace('/[\r\n]/', '', substr($extraReferer, 0, 500));

$url = isset($_GET['url']) ? trim($_GET['url']) : '';
$parts = parse_url($url);
if (!$parts || !in_array(strtolower(isset($parts['scheme']) ? $parts['scheme'] : ''), array('http', 'https'), true) || empty($parts['host'])) {
    failStream('URL stream tidak valid.', 400);
}
if (!isPublicHost($parts['host'])) failStream('Host stream tidak diizinkan.', 403);
if (!function_exists('curl_init')) failStream('Ekstensi cURL belum aktif pada server.');

// Intechmedia menolak permintaan bila menyertakan Referer dari playlist.
if (preg_match('/(^|\.)intechmedia\.net$/i', $parts['host'])) $extraReferer = '';

$requestHeaders = array('Accept: */*');
if ($extraReferer !== '') $requestHeaders[] = 'Referer: ' . $extraReferer;
if (isset($_SERVER['HTTP_RANGE'])) $requestHeaders[] = 'Range: ' . $_SERVER['HTTP_RANGE'];

// Server Intechmedia mengalihkan init/segmen video ke halaman informasi
// bila user-agent tidak dikenali. Gunakan identitas desktop yang konsisten.
$proxyUserAgent = $extraUserAgent !== ''
    ? $extraUserAgent
    : (isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : 'Mozilla/5.0 EBE-TV');
if (preg_match('/(^|\.)intechmedia\.net$/i', $parts['host'])) {
    $proxyUserAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36';
}

$curl = curl_init($url);
curl_setopt_array($curl, array(
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_CONNECTTIMEOUT => 8,
    CURLOPT_TIMEOUT => 35,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => 0,
    CURLOPT_USERAGENT => $proxyUserAgent,
    CURLOPT_HTTPHEADER => $requestHeaders,
    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
    CURLOPT_HEADER => true,
    CURLOPT_ENCODING => '',
));
$response = curl_exec($curl);
if ($response === false) {
    $error = curl_error($curl);
    curl_close($curl);
    failStream('Stream gagal diambil: ' . $error);
}

$status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
$headerSize = (int) curl_getinfo($curl, CURLINFO_HEADER_SIZE);
$contentType = (string) curl_getinfo($curl, CURLINFO_CONTENT_TYPE);
$effectiveUrl = (string) curl_getinfo($curl, CURLINFO_EFFECTIVE_URL);
$headerBlock = substr($response, 0, $headerSize);
$body = substr($response, $headerSize);
curl_close($curl);

// Respons 206 tanpa Content-Range membuat pemutar native HLS gagal mem-parse
// segmen fMP4 (misalnya VTV/Intechmedia). Teruskan header dari server sumber.
$contentRange = '';
if (preg_match_all('~^Content-Range:[ \t]*(.+)$~mi', $headerBlock, $rangeMatches)) {
    $contentRange = trim(end($rangeMatches[1]));
}

if ($status < 200 || $status >= 300) failStream('Server stream merespons HTTP ' . $status, $status ?: 502);

$isManifest = stripos($contentType, 'mpegurl') !== false || preg_match('~\.m3u8(?:$|\?)~i', $effectiveUrl);
if ($isManifest) {
    $lines = preg_split('/\r\n|\r|\n/', $body);
    foreach ($lines as &$line) {
        $trimmed = trim($line);
        if ($trimmed !== '' && $trimmed[0] !== '#') {
            $resolved = absoluteUrl($effectiveUrl, $trimmed);
            if ($resolved !== '') $line = proxyUrl($resolved);
        } elseif (strpos($trimmed, 'URI="') !== false) {
            $line = preg_replace_callback('/URI="([^"]+)"/', function ($match) use ($effectiveUrl) {
                return 'URI="' . proxyUrl(absoluteUrl($effectiveUrl, $match[1])) . '"';
            }, $line);
        }
    }
    unset($line);
    // Isi manifest diubah oleh proxy, jadi status 206/Content-Range dari sumber
    // tidak lagi relevan dan harus dibuang.
    http_response_code(200);
    header('Content-Type: application/vnd.apple.mpegurl');
    header('Cache-Control: no-cache');
    echo implode("\n", $lines);
    exit;
}

// Beberapa server HLS (termasuk VTV/Intechmedia) mengirim init MP4 sebagai
// application/octet-stream. Safari/native HLS membutuhkan MIME video yang tepat.
if (preg_match('~\.(?:mp4|m4s)(?:$|\?)~i', $effectiveUrl)) {
    $contentType = 'video/mp4';
} elseif (preg_match('~\.ts(?:$|\?)~i', $effectiveUrl)) {
    $contentType = 'video/mp2t';
}

if ($status === 206 && $contentRange !== '') {
    header('Content-Range: ' . $contentRange);
} elseif ($status === 206) {
    $status = 200;
}
http_response_code($status);
header('Content-Type: ' . ($contentType !== '' ? $contentType : 'application/octet-stream'));
header('Cache-Control: public, max-age=10');
header('Accept-Ranges: bytes');
header('Access-Control-Allow-Origin: *');
echo $body;
