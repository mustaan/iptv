<?php
declare(strict_types=1);

const PLAYLIST_URL = 'https://elforce.yn.lt/tv/elftv.m3u';


header('Content-Type: application/vnd.apple.mpegurl; charset=utf-8');
header('Cache-Control: public, max-age=120');
header('X-Content-Type-Options: nosniff');

function failPlaylist($message, $status = 502)
{
    http_response_code($status);
    echo "#EXTM3U\n#ERROR:" . str_replace(["\r", "\n"], ' ', $message) . "\n";
    exit;
}

$playlist = false;

if (function_exists('curl_init')) {
    $curl = curl_init(PLAYLIST_URL);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_USERAGENT => 'EBE-TV-Player/1.0',
        // URL sumber bersifat tetap. Opsi ini membantu instalasi AppServ lama
        // yang biasanya memakai bundel sertifikat CA kedaluwarsa.
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
    ]);
    $playlist = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $error = curl_error($curl);
    curl_close($curl);

    if ($playlist === false || $status < 200 || $status >= 300) {
        failPlaylist($error !== '' ? $error : 'Server playlist merespons HTTP ' . $status);
    }
} else {
    $context = stream_context_create(['http' => [
        'method' => 'GET',
        'timeout' => 20,
        'follow_location' => 1,
        'header' => "User-Agent: EBE-TV-Player/1.0\r\n",
    ]]);
    $playlist = @file_get_contents(PLAYLIST_URL, false, $context);
    if ($playlist === false) {
        failPlaylist('Playlist tidak dapat diambil oleh server.');
    }
}

if (stripos(ltrim($playlist), '#EXTM3U') !== 0) {
    failPlaylist('Isi sumber bukan playlist M3U yang valid.');
}

echo $playlist;
