<?php
// WebView lama (Android 5.1 / Chrome 39) tidak mendukung JavaScript & CSS modern
// yang dipakai halaman ini, sehingga daftar saluran tidak bisa dimuat.
// Untuk perangkat seperti itu, alihkan ke halaman STB yang khusus dibuat
// untuk remote TV (ES5, tanpa CSS grid/variabel, dan pemutar hls.js versi lama).
$ua = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
if (!isset($_GET['modern']) && preg_match('/Chrome\/(\d+)/', $ua, $uaMatch) && (int) $uaMatch[1] < 60) {
    header('Location: stb.html', true, 302);
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#080b14">
    <title>EBE TV</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@600;700&family=Rajdhani:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="hls.min.js"></script>
    <script>if (!window.Hls) { document.write('<script src="https://cdn.jsdelivr.net/npm/hls.js@1.6.13/dist/hls.min.js"><\/script>'); }</script>
    <style>
        :root { color-scheme: dark; --cyan:#00f0ff; --pink:#ff35d3; --green:#42ffab; --panel:rgba(14,20,38,.88); --line:rgba(0,240,255,.22); }
        * { box-sizing:border-box; }
        body { margin:0; min-height:100vh; font-family:Rajdhani,system-ui,sans-serif; color:#edfaff; background:#080b14 radial-gradient(circle at 15% 10%,rgba(0,240,255,.12),transparent 35%) fixed; }
        body::before { content:""; position:fixed; inset:0; pointer-events:none; opacity:.18; background-image:linear-gradient(rgba(0,240,255,.09) 1px,transparent 1px),linear-gradient(90deg,rgba(0,240,255,.09) 1px,transparent 1px); background-size:32px 32px; mask-image:linear-gradient(to bottom,#000,transparent 80%); }
        .app { position:relative; width:min(1280px,100%); margin:auto; padding:18px; }
        header { display:flex; align-items:center; gap:14px; margin-bottom:18px; }
        .back { display:grid; place-items:center; width:42px; height:42px; border:1px solid var(--line); border-radius:50%; color:var(--cyan); text-decoration:none; font-size:24px; }
        .brand { flex:1; }
        h1 { margin:0; font:700 clamp(1.25rem,3vw,1.7rem) Orbitron,sans-serif; letter-spacing:.12em; color:var(--cyan); text-shadow:0 0 18px rgba(0,240,255,.45); }
        .brand p { margin:3px 0 0; color:#8ea4b8; letter-spacing:.16em; font-size:.78rem; text-transform:uppercase; }
        .live { padding:7px 12px; border:1px solid rgba(255,53,211,.4); border-radius:999px; color:#ff89e6; font-weight:700; letter-spacing:.12em; }
        .layout { display:grid; grid-template-columns:minmax(0,1.65fr) minmax(280px,.75fr); gap:18px; align-items:start; }
        .card { background:#0b1120; border:1px solid var(--line); border-radius:18px; box-shadow:0 18px 60px rgba(0,0,0,.3); overflow:hidden; }
        .player { display:block; min-width:0; }
        /* Wadah video sengaja dibuat polos: tanpa radius, tanpa filter/backdrop-filter,
           dan tanpa overflow-hidden. Kombinasi itu membuat video tampil hitam
           (audio jalan, gambar tidak) di Chrome Android. */
        .screen { position:relative; width:100%; padding-top:56.25%; background:#000; }
        video { position:absolute; top:0; left:0; right:0; bottom:0; width:100%; height:100%; background:#000; display:block; }
        .empty { position:absolute; top:50%; left:50%; width:90%; transform:translate(-50%,-50%); text-align:center; color:#8192a4; pointer-events:none; }
        .diag { position:absolute; left:8px; top:8px; right:8px; z-index:4; padding:7px 9px; border-radius:8px; background:rgba(0,0,0,.72); color:#42ffab; font:600 11px/1.35 monospace; white-space:pre-wrap; word-wrap:break-word; }
        .diag[hidden] { display:none; }
        .warn { position:absolute; left:0; right:0; bottom:0; z-index:3; padding:7px 10px; background:rgba(0,0,0,.72); color:#ffd166; text-align:center; font:600 .82rem Rajdhani,sans-serif; }
        .warn[hidden] { display:none; }
        .empty b { display:block; margin-bottom:8px; color:#d7faff; font-size:1.1rem; }
        .empty.hidden { display:none; }
        .now { padding:16px 18px; display:flex; align-items:center; gap:14px; min-height:76px; margin-top:14px; }
        .now img { width:46px; height:46px; object-fit:contain; border-radius:10px; background:rgba(255,255,255,.06); }
        .now-text { min-width:0; }
        .now small { display:block; color:var(--green); text-transform:uppercase; letter-spacing:.12em; }
        .now h2 { margin:3px 0 0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-size:1.12rem; }
        aside { display:flex; flex-direction:column; min-height:0; max-height:calc(100vh - 104px); }
        .tools { padding:14px; border-bottom:1px solid var(--line); }
        input { width:100%; padding:12px 14px; border:1px solid var(--line); border-radius:11px; outline:none; background:rgba(0,0,0,.28); color:#fff; font:600 1rem Rajdhani,sans-serif; }
        input:focus { border-color:var(--cyan); box-shadow:0 0 0 3px rgba(0,240,255,.1); }
        .meta { margin:9px 2px 0; color:#8192a4; font-size:.86rem; }
        .toggle { display:flex; align-items:center; gap:8px; margin-top:9px; color:#91a3b4; font-size:.86rem; cursor:pointer; }
        .toggle input { width:auto; accent-color:var(--cyan); }
        .custom-tools { padding:14px; border-bottom:1px solid var(--line); }
        .custom-toggle { width:100%; display:flex; align-items:center; justify-content:space-between; padding:0; border:0; background:transparent; color:var(--cyan); cursor:pointer; font:700 .95rem Orbitron,sans-serif; letter-spacing:.06em; text-align:left; }
        .custom-toggle-icon { font:700 1.2rem Rajdhani,sans-serif; line-height:1; }
        .custom-panel { display:grid; gap:8px; margin-top:12px; }
        .custom-panel[hidden] { display:none; }
        .custom-panel input { padding:10px 12px; }
        .custom-advanced { border:1px dashed var(--line); border-radius:10px; padding:8px 10px; }
        .custom-advanced summary { cursor:pointer; color:#91a3b4; font-size:.84rem; }
        .custom-advanced input { margin-top:8px; }
        .custom-actions { display:flex; gap:8px; }
        .custom-btn { flex:1; padding:10px; border:1px solid var(--cyan); border-radius:10px; background:rgba(0,240,255,.12); color:var(--cyan); cursor:pointer; font:700 .9rem Rajdhani,sans-serif; letter-spacing:.04em; }
        .custom-btn:hover { background:rgba(0,240,255,.22); }
        .custom-btn.ghost { border-color:var(--line); background:transparent; color:#91a3b4; }
        .custom-btn.ghost:hover { color:var(--pink); border-color:rgba(255,53,211,.4); }
        .custom-status { color:var(--green); font-size:.84rem; min-height:1.1em; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .custom-status.error { color:#ff6b8a; }
        .list-tabs { display:flex; gap:6px; padding:8px 8px 0; }
        .list-tab { flex:1; padding:8px; border:1px solid var(--line); border-radius:9px; background:transparent; color:#91a3b4; cursor:pointer; font:600 .85rem Rajdhani,sans-serif; }
        .list-tab.active { color:var(--cyan); border-color:var(--cyan); background:rgba(0,240,255,.1); }
        aside.custom-active .toggle { display:none; }
        .custom-item { display:flex; align-items:center; gap:6px; }
        .custom-item .channel { flex:1; min-width:0; }
        .custom-item .del { flex:0 0 auto; width:30px; height:30px; border:1px solid transparent; border-radius:8px; background:transparent; color:var(--pink); cursor:pointer; font-size:1.1rem; line-height:1; }
        .custom-item .del:hover { border-color:rgba(255,53,211,.4); background:rgba(255,53,211,.1); }
        .channels { overflow:auto; padding:8px; scrollbar-color:var(--cyan) transparent; }
        .channel { width:100%; display:flex; align-items:center; gap:11px; padding:10px; border:1px solid transparent; border-radius:12px; color:#d8e7f2; background:transparent; text-align:left; cursor:pointer; font:600 1rem Rajdhani,sans-serif; }
        .channel:hover,.channel.active { background:rgba(0,240,255,.08); border-color:var(--line); }
        .channel.active { color:var(--cyan); }
        .channel img,.placeholder { width:42px; height:42px; flex:0 0 42px; border-radius:9px; object-fit:contain; background:rgba(255,255,255,.07); }
        .placeholder { display:grid; place-items:center; color:var(--pink); font:700 1rem Orbitron,sans-serif; }
        .channel span { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .message { padding:22px 12px; text-align:center; color:#91a3b4; }
        @media (max-width:800px) {
            .app { padding:10px; }
            .layout { grid-template-columns:1fr; gap:10px; }
            /* Jangan memakai position:sticky pada wadah video. Di Chrome Android
               video di dalam elemen sticky sering tampil hitam (suara jalan,
               gambar tidak). Pemutar tetap di atas karena urutan layout. */
            .player { padding:0; }
            .now { padding:10px 12px; min-height:64px; margin-top:10px; }
            .now img { width:38px; height:38px; }
            .now h2 { font-size:1rem; }
            aside { max-height:none; }
            .channels { max-height:54vh; }
            .live { font-size:.75rem; }
        }
    </style>
</head>
<body>
<div class="app">
    <header>
        <a class="back" href="login.html" aria-label="Kembali ke login">&#8249;</a>
        <div class="brand"><h1>EBE TV</h1><p>Live streaming player</p></div>
        <div class="live">● LIVE</div>
    </header>
    <main class="layout">
        <section class="player">
            <div class="screen">
                <video id="video" controls playsinline webkit-playsinline x5-playsinline x5-video-player-type="h5" preload="auto"></video>
                <div class="empty" id="empty"><b>Pilih saluran untuk mulai menonton</b>Daftar saluran atau menu Player URL IPTV tersedia di panel sebelah.</div>
                <div class="diag" id="diag" hidden></div>
                <div class="warn" id="videoWarn" hidden></div>
            </div>
            <div class="now card">
                <img id="nowLogo" alt="" hidden>
                <div class="now-text"><small>Sedang diputar</small><h2 id="nowName">Belum ada saluran dipilih</h2></div>
            </div>
        </section>
        <aside class="card">
            <div class="custom-tools">
                <button class="custom-toggle" id="customToggle" type="button" aria-expanded="false" aria-controls="customPanel">
                    <span>Player URL IPTV</span><span class="custom-toggle-icon">+</span>
                </button>
                <div class="custom-panel" id="customPanel" hidden>
                    <input id="customName" type="text" placeholder="Nama saluran" autocomplete="off">
                    <input id="customUrl" type="url" placeholder="Url (https://.../stream.m3u8)" autocomplete="off" >
                    <details class="custom-advanced">
                        <summary>Opsi lanjutan (User-Agent / Referer)</summary>
                        <input id="customUa" type="text" placeholder="User-Agent (opsional)" autocomplete="off">
                        <input id="customRef" type="text" placeholder="Referer (opsional, https://...)" autocomplete="off">
                    </details>
                    <div class="custom-actions">
                        <button class="custom-btn" id="customPlay" type="button">▶ Putar</button>
                        <button class="custom-btn ghost" id="customClear" type="button">Kosongkan</button>
                    </div>
                    <div class="custom-status" id="customStatus"></div>
                </div>
            </div>
            <div class="tools">
                <input id="search" type="search" placeholder="Cari saluran..." autocomplete="off">
                <div class="meta" id="meta">Memuat playlist...</div>
                <label class="toggle"><input type="checkbox" id="showAll"> Tampilkan semua saluran (termasuk offline)</label>
            </div>
            <div class="list-tabs">
                <button class="list-tab active" id="tabPlaylist" type="button">Daftar saluran</button>
                <button class="list-tab" id="tabCustom" type="button">URL tersimpan</button>
            </div>
            <div class="channels" id="channels"><div class="message">Mengambil daftar saluran...</div></div>
        </aside>
    </main>
</div>
<script>
    const video = document.getElementById('video');
    const list = document.getElementById('channels');
    const search = document.getElementById('search');
    const meta = document.getElementById('meta');
    const empty = document.getElementById('empty');
    const videoWarn = document.getElementById('videoWarn');
    const nowName = document.getElementById('nowName');
    const nowLogo = document.getElementById('nowLogo');
    let channels = [];
    let allChannels = [];
    let offlineUrls = new Set();
    let activeUrl = '';
    let hls = null;
    let mediaRecoveryAttempts = 0;
    let currentChannel = null;
    let currentSource = 'playlist';
    let activeToken = 0;
    let playbackStarted = false;
    let watchdogTimer = null;
    let autoSwitchCount = 0;
    let hlsNetworkRetries = 0;
    let engine = '';
    let nativeHlsSupport = false;
    let frameRetryUrl = '';
    let lastHlsError = '';
    let suppressVideoError = false;
    const CUSTOM_KEY = 'ebe-tv-custom-channels';
    const MODE_KEY = 'ebe-tv-custom-mode';
    const SOURCE_KEY = 'ebe-tv-custom-sources';
    const customToggle = document.getElementById('customToggle');
    const customPanel = document.getElementById('customPanel');
    const customName = document.getElementById('customName');
    const customUrl = document.getElementById('customUrl');
    const customUa = document.getElementById('customUa');
    const customRef = document.getElementById('customRef');
    const customStatus = document.getElementById('customStatus');
    const tabPlaylist = document.getElementById('tabPlaylist');
    const tabCustom = document.getElementById('tabCustom');
    let customChannels = [];
    let customSources = [];
    let customMode = false;
    try { customMode = localStorage.getItem(MODE_KEY) === '1'; } catch (error) { /* abaikan */ }

    function cleanUrl(value) {
        return value.replace(/&amp;/g, '&').replace(/&quot;/g, '"').replace(/&#39;/g, "'");
    }

    function splitInlineOptions(url) {
        const pipe = url.indexOf('|');
        if (pipe < 0) return { url, ua:'', ref:'' };
        let ua = '', ref = '';
        url.slice(pipe + 1).split('&').forEach(pair => {
            const eq = pair.indexOf('=');
            if (eq < 0) return;
            const key = pair.slice(0, eq).toLowerCase();
            const value = pair.slice(eq + 1);
            if (key === 'user-agent' || key === 'ua') ua = value;
            if (key === 'referrer' || key === 'referer' || key === 'ref') ref = value;
        });
        return { url: url.slice(0, pipe), ua, ref };
    }

    function parseM3U(text) {
        // Beberapa playlist tersalin sebagai satu baris tanpa newline.
        if (!/[\r\n]/.test(text)) {
            text = text.replace(/\s+(#EXT(?:INF|VLCOPT|M3U):)/g, '\n$1')
                       .replace(/(#EXTINF:[^,]*,[^#]*?)\s+(https?:\/\/)/g, '$1\n$2');
        }
        const rows = text.replace(/\r/g, '').split('\n');
        const result = [];
        let info = null;
        let opts = {};
        for (const raw of rows) {
            const line = raw.trim();
            if (line.startsWith('#EXTINF:')) {
                const comma = line.indexOf(',');
                const attrs = line.match(/([\w-]+)="([^"]*)"/g) || [];
                const data = {};
                attrs.forEach(pair => { const match = pair.match(/^([\w-]+)="([^"]*)"$/); if (match) data[match[1]] = match[2]; });
                info = { name:(comma >= 0 ? line.slice(comma + 1) : data['tvg-name']) || 'Tanpa nama', logo:data['tvg-logo'] || '', group:data['group-title'] || '' };
                opts = {};
            } else if (line.startsWith('#EXTVLCOPT:')) {
                const option = line.slice(11);
                const eq = option.indexOf('=');
                if (eq > 0) opts[option.slice(0, eq).toLowerCase()] = option.slice(eq + 1);
            } else if (line && !line.startsWith('#') && info) {
                const inline = splitInlineOptions(cleanUrl(line));
                result.push({ ...info, url:inline.url, ua:inline.ua || opts['http-user-agent'] || '', ref:inline.ref || opts['http-referrer'] || opts['http-referer'] || '' });
                info = null;
                opts = {};
            }
        }
        return result;
    }

    function safeLogo(img, fallback) {
        var onError = function () {
            img.hidden = true;
            if (fallback) fallback.hidden = false;
            img.removeEventListener('error', onError);
        };
        img.addEventListener('error', onError);
    }

    function render(filter = '') {
        const term = filter.trim().toLowerCase();
        while (list.firstChild) list.removeChild(list.firstChild);
        if (customMode) {
            const saved = customChannels.filter(c => c.name.toLowerCase().includes(term));
            if (!saved.length) { list.innerHTML = '<div class="message">Belum ada saluran kustom tersimpan.</div>'; return; }
            const customFragment = document.createDocumentFragment();
            saved.forEach(channel => {
                const row = document.createElement('div');
                row.className = 'custom-item';
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'channel' + (channel.url === activeUrl ? ' active' : '');
                button.title = channel.url;
                const fallback = document.createElement('span');
                fallback.className = 'placeholder';
                fallback.textContent = (channel.name.charAt(0) || 'C').toUpperCase();
                button.appendChild(fallback);
                const name = document.createElement('span'); name.textContent = channel.name; button.appendChild(name);
                button.addEventListener('click', () => manualPlay(channel, 'custom'));
                const del = document.createElement('button');
                del.type = 'button';
                del.className = 'del';
                del.textContent = '×';
                del.title = 'Hapus saluran kustom';
                del.setAttribute('aria-label', 'Hapus ' + channel.name);
                del.addEventListener('click', () => {
                    const index = customChannels.indexOf(channel);
                    if (index >= 0) customChannels.splice(index, 1);
                    saveCustomChannels();
                    setCustomMode(true);
                    setCustomStatus('Saluran kustom dihapus.');
                });
                row.appendChild(button);
                row.appendChild(del);
                customFragment.appendChild(row);
            });
            list.appendChild(customFragment);
            return;
        }
        const shown = channels.filter(c => (`${c.name} ${c.group}`).toLowerCase().includes(term));
        if (!shown.length) { list.innerHTML = '<div class="message">Saluran tidak ditemukan.</div>'; return; }
        const fragment = document.createDocumentFragment();
        shown.forEach(channel => {
            const button = document.createElement('button');
            button.className = 'channel' + (channel.url === activeUrl ? ' active' : '');
            button.type = 'button';
            const fallback = document.createElement('span');
            fallback.className = 'placeholder';
            fallback.textContent = channel.name.charAt(0).toUpperCase();
            if (channel.logo) {
                const image = document.createElement('img'); image.src = channel.logo; image.alt = '';
                fallback.hidden = true; safeLogo(image, fallback); button.appendChild(image);
            }
            button.appendChild(fallback);
            const name = document.createElement('span'); name.textContent = channel.name; button.appendChild(name);
            button.addEventListener('click', () => manualPlay(channel));
            fragment.appendChild(button);
        });
        list.appendChild(fragment);
    }

    function stopWatchdog() {
        clearTimeout(watchdogTimer);
        watchdogTimer = null;
    }

    function failPlayback(reason) {
        if (!currentChannel) return;
        const token = activeToken;
        stopWatchdog();
        setTimeout(() => {
            if (token !== activeToken || !currentChannel) return;
            const shown = currentSource === 'custom' ? customChannels : channels;
            if (!shown.length) {
                nowName.textContent = currentChannel.name + ' — ' + reason;
                if (currentSource === 'custom') setCustomStatus(reason, true);
                return;
            }
            if (autoSwitchCount >= shown.length) {
                nowName.textContent = 'Semua saluran gagal dimuat';
                if (currentSource === 'custom') setCustomStatus('Semua saluran gagal dimuat.', true);
                currentChannel = null;
                return;
            }
            let index = shown.findIndex(c => c.url === currentChannel.url && c.name === currentChannel.name);
            index = index < 0 ? 0 : (index + 1) % shown.length;
            const next = shown[index];
            autoSwitchCount++;
            const message = reason + ' → ' + next.name;
            play(next, currentSource);
            nowName.textContent = message;
            if (currentSource === 'custom') setCustomStatus(message);
        }, 250);
    }

    function armWatchdog(token) {
        stopWatchdog();
        watchdogTimer = setTimeout(() => {
            if (token === activeToken && !playbackStarted) failPlayback('stream tidak merespons');
        }, 12000);
    }

    function manualPlay(channel, source) {
        autoSwitchCount = 0;
        play(channel, source);
    }

    function stopEngine() {
        suppressVideoError = true;
        if (hls) { try { hls.destroy(); } catch (error) { /* abaikan */ } hls = null; }
        try { video.removeAttribute('src'); video.load(); } catch (error) { /* abaikan */ }
        setTimeout(() => { suppressVideoError = false; }, 250);
    }

    function startNative(url, token, channel) {
        engine = 'native';
        video.src = url;
        try { video.load(); } catch (error) { /* abaikan */ }
        video.play().catch(() => {});
        armWatchdog(token);
        armFrameCheck(token, channel, url);
    }

    function startHlsJs(url, token, channel) {
        engine = 'hls.js';
        hls = new Hls({
            enableWorker:true,
            lowLatencyMode:false,
            manifestLoadingTimeOut:20000,
            levelLoadingTimeOut:20000,
            fragLoadingTimeOut:25000,
            maxBufferLength:20
        });
        hls.loadSource(url); hls.attachMedia(video);
        armWatchdog(token);
        armFrameCheck(token, channel, url);
        hls.on(Hls.Events.MANIFEST_PARSED, () => video.play().catch(() => {}));
        hls.on(Hls.Events.ERROR, (_, data) => {
            lastHlsError = data.type + '/' + data.details + (data.fatal ? ' (fatal)' : '');
            if (!data.fatal || token !== activeToken) return;
            if (data.type === Hls.ErrorTypes.NETWORK_ERROR && hlsNetworkRetries < 2) {
                hlsNetworkRetries++;
                nowName.textContent = channel.name + ' — mencoba menyambung kembali...';
                setTimeout(() => { if (hls && token === activeToken) hls.startLoad(); }, 1200);
            } else if (data.type === Hls.ErrorTypes.MEDIA_ERROR && mediaRecoveryAttempts < 2) {
                mediaRecoveryAttempts++;
                nowName.textContent = channel.name + ' — memulihkan media...';
                hls.recoverMediaError();
            } else {
                failPlayback(data.type === Hls.ErrorTypes.NETWORK_ERROR ? 'jaringan stream gagal' : 'format stream tidak didukung');
            }
        });
    }

    // Audio sudah jalan tetapi gambar tidak muncul (videoWidth tetap 0)?
    // Coba mesin pemutar satunya satu kali untuk saluran ini.
    function armFrameCheck(token, channel, url) {
        const key = channel.url;
        const attempt = frameRetryUrl === key ? 2 : 1;
        setTimeout(() => {
            if (token !== activeToken || !currentChannel) return;
            if (video.videoWidth > 0) { videoWarn.hidden = true; return; }
            if (video.currentTime < 0.4) return;
            if (attempt === 1) {
                frameRetryUrl = key;
                if (engine === 'hls.js' && nativeHlsSupport) {
                    stopEngine();
                    startNative(url, token, channel);
                    return;
                }
                if (engine === 'native' && window.Hls && Hls.isSupported()) {
                    stopEngine();
                    startHlsJs(url, token, channel);
                    return;
                }
            }
            videoWarn.textContent = 'Video tidak tampil pada perangkat ini (hanya audio). Coba saluran lain atau tekan putar lagi.';
            videoWarn.hidden = false;
        }, 7000);
    }

    function play(channel, source = 'playlist') {
        if ((source === 'custom') !== customMode) setCustomMode(source === 'custom');
        activeToken++;
        const token = activeToken;
        currentChannel = channel;
        currentSource = source;
        playbackStarted = false;
        hlsNetworkRetries = 0;
        stopWatchdog();
        activeUrl = channel.url;
        empty.classList.add('hidden');
        videoWarn.hidden = true;
        nowName.textContent = channel.name;
        nowLogo.hidden = true;
        if (channel.logo) { nowLogo.src = channel.logo; nowLogo.hidden = false; nowLogo.onerror = () => { nowLogo.hidden = true; }; }
        stopEngine();
        mediaRecoveryAttempts = 0;
        lastHlsError = '';
        frameRetryUrl = '';
        const isHls = /\.m3u8(?:$|\?)/i.test(channel.url);        let proxiedUrl = 'stream-proxy.php?url=' + encodeURIComponent(channel.url);
        if (channel.ua) proxiedUrl += '&ua=' + encodeURIComponent(channel.ua);
        if (channel.ref) proxiedUrl += '&ref=' + encodeURIComponent(channel.ref);
        nativeHlsSupport = isHls && video.canPlayType('application/vnd.apple.mpegurl') !== '';

        // Diutamakan hls.js (MSE). Jalur ini paling konsisten di Android,
        // sedangkan pemutar HLS bawaan Chrome Android sering hanya
        // mengeluarkan audio tanpa gambar. Native HLS jadi cadangan saja.
        if (!isHls) {
            startNative(proxiedUrl, token, channel);
        } else if (window.Hls && Hls.isSupported()) {
            startHlsJs(proxiedUrl, token, channel);
        } else if (nativeHlsSupport) {
            startNative(proxiedUrl, token, channel);
        } else {
            nowName.textContent = channel.name + ' — browser tidak mendukung HLS';
            if (currentSource === 'custom') setCustomStatus('Browser tidak mendukung HLS.', true);
            return;
        }
        render(search.value);
    }

    search.addEventListener('input', () => render(search.value));

    // --- Menu Player URL IPTV ---
    function setCustomStatus(text, isError = false) {
        customStatus.textContent = text;
        customStatus.classList.toggle('error', isError);
    }

    function loadCustomChannels() {
        try {
            const raw = localStorage.getItem(CUSTOM_KEY);
            const parsed = raw ? JSON.parse(raw) : [];
            customChannels = Array.isArray(parsed)
                ? parsed.filter(c => c && typeof c.url === 'string' && /^https?:\/\//i.test(c.url))
                    .map(c => ({
                        name: String(c.name || 'Saluran Kustom'),
                        url: c.url,
                        ua: String(c.ua || ''),
                        ref: String(c.ref || '')
                    }))
                : [];
        } catch (error) { customChannels = []; }
        render(search.value);
    }

    function saveCustomChannels() {
        try { localStorage.setItem(CUSTOM_KEY, JSON.stringify(customChannels)); }
        catch (error) { /* penyimpanan lokal mungkin dinonaktifkan */ }
    }

    function setCustomMode(value) {
        customMode = value;
        try { localStorage.setItem(MODE_KEY, value ? '1' : '0'); } catch (error) { /* abaikan */ }
        document.querySelector('aside').classList.toggle('custom-active', value);
        tabPlaylist.classList.toggle('active', !value);
        tabCustom.classList.toggle('active', value);
        if (value) meta.textContent = customChannels.length + ' saluran kustom tersimpan';
        else {
            const showAll = document.getElementById('showAll').checked;
            meta.textContent = channels.length + ' saluran ' + (showAll ? 'tersedia (termasuk offline)' : 'aktif');
        }
        render(search.value);
    }

    function loadCustomSources() {
        try {
            const raw = localStorage.getItem(SOURCE_KEY);
            const parsed = raw ? JSON.parse(raw) : [];
            customSources = Array.isArray(parsed)
                ? parsed.filter(s => s && typeof s.url === 'string' && /^https?:\/\//i.test(s.url))
                    .map(s => ({ name:String(s.name || 'Playlist'), url:s.url, ua:String(s.ua || ''), ref:String(s.ref || '') }))
                : [];
        } catch (error) { customSources = []; }
    }

    function saveCustomSources() {
        try { localStorage.setItem(SOURCE_KEY, JSON.stringify(customSources)); }
        catch (error) { /* penyimpanan lokal mungkin dinonaktifkan */ }
    }

    async function fetchPlaylistText(channel) {
        let directError = '';
        try {
            const response = await fetch(channel.url, { cache:'no-store' });
            if (!response.ok) throw new Error('HTTP ' + response.status);
            const text = await response.text();
            if (!/^\s*#EXTM3U/.test(text)) throw new Error('bukan playlist M3U');
            return text;
        } catch (error) { directError = error.message; }
        let proxied = 'stream-proxy.php?url=' + encodeURIComponent(channel.url);
        if (channel.ua) proxied += '&ua=' + encodeURIComponent(channel.ua);
        if (channel.ref) proxied += '&ref=' + encodeURIComponent(channel.ref);
        const response = await fetch(proxied, { cache:'no-store' });
        if (!response.ok) throw new Error('HTTP ' + response.status + (directError ? ' (' + directError + ')' : ''));
        const text = await response.text();
        if (!/^\s*#EXTM3U/.test(text)) throw new Error('bukan playlist M3U');
        return text;
    }

    async function loadPlaylistUrl(channel, announce = true) {
        const text = await fetchPlaylistText(channel);
        const parsed = parseM3U(text);
        if (!parsed.length) throw new Error('playlist tidak memuat saluran');
        customChannels = parsed.slice(0, 1000).map(c => ({
            name:c.name, url:c.url, ua:c.ua || channel.ua, ref:c.ref || channel.ref,
            logo:c.logo || '', group:c.group || ''
        }));
        saveCustomChannels();
        const existing = customSources.findIndex(s => s.url === channel.url);
        if (existing >= 0) customSources.splice(existing, 1);
        customSources.unshift({ name:channel.name, url:channel.url, ua:channel.ua, ref:channel.ref });
        if (customSources.length > 10) customSources.length = 10;
        saveCustomSources();
        setCustomMode(true);
        const first = customChannels[0];
        if (announce && first) {
            // Langsung putar saluran pertama agar mengimpor playlist tidak terasa "gagal diputar".
            setCustomStatus('Memutar saluran pertama: ' + first.name + ' (' + customChannels.length + ' saluran dimuat)');
            manualPlay(first, 'custom');
        } else if (announce) {
            setCustomStatus('Playlist "' + channel.name + '" tidak memuat saluran.', true);
        }
        return parsed;
    }

    function addCustomChannel() {
        const inline = splitInlineOptions(cleanUrl(customUrl.value.trim()));
        const url = inline.url.trim();
        const isPlaylist = /\.m3u(?:$|\?)/i.test(url);
        const name = customName.value.trim() || (isPlaylist ? 'Playlist' : 'Saluran Kustom');
        const ua = inline.ua || customUa.value.trim();
        const ref = inline.ref || customRef.value.trim();
        let parsed = null;
        try { parsed = new URL(url); } catch (error) { /* ditangani di bawah */ }
        if (!parsed || !/^https?:$/i.test(parsed.protocol)) {
            setCustomStatus('Url tidak valid. Gunakan http:// atau https://', true);
            return;
        }
        const channel = { name, url, ua, ref, logo: '' };
        if (isPlaylist) {
            setCustomStatus('Memuat playlist...');
            loadPlaylistUrl(channel).catch(error => {
                setCustomStatus('Gagal memuat playlist: ' + error.message, true);
            });
            return;
        }
        const existing = customChannels.findIndex(c => c.url === url && c.name === name);
        if (existing >= 0) customChannels.splice(existing, 1);
        customChannels.unshift(channel);
        if (customChannels.length > 1000) customChannels.length = 1000;
        saveCustomChannels();
        customUrl.value = '';
        setCustomStatus('Memutar: ' + name);
        manualPlay(channel, 'custom');
    }

    customToggle.addEventListener('click', () => {
        const open = customPanel.hidden;
        customPanel.hidden = !open;
        customToggle.setAttribute('aria-expanded', String(open));
        customToggle.querySelector('.custom-toggle-icon').textContent = open ? '−' : '+';
    });
    document.getElementById('customPlay').addEventListener('click', addCustomChannel);
    document.getElementById('customClear').addEventListener('click', () => {
        customName.value = '';
        customUrl.value = '';
        customUa.value = '';
        customRef.value = '';
        customChannels = [];
        customSources = [];
        saveCustomChannels();
        saveCustomSources();
        activeUrl = '';
        render(search.value);
        if (customMode) meta.textContent = '0 saluran kustom tersimpan';
        setCustomStatus('Daftar saluran kustom dikosongkan.');
    });
    [customName, customUrl].forEach(input => input.addEventListener('keydown', event => {
        if (event.key === 'Enter') { event.preventDefault(); addCustomChannel(); }
    }));
    tabPlaylist.addEventListener('click', () => setCustomMode(false));
    tabCustom.addEventListener('click', () => setCustomMode(true));

    function applyChannelFilter() {
        const showAll = document.getElementById('showAll').checked;
        channels = showAll ? allChannels : allChannels.filter(c => !offlineUrls.has(c.url));
        if (!customMode) meta.textContent = channels.length + ' saluran ' + (showAll ? 'tersedia (termasuk offline)' : 'aktif');
        render(search.value);
    }

    async function loadOfflineList() {
        try {
            const response = await fetch('offline-channels.txt', { cache:'no-store' });
            if (!response.ok) return;
            const text = await response.text();
            offlineUrls = new Set(text.split(/\r?\n/).map(s => s.trim()).filter(s => s && !s.startsWith('#')));
        } catch (error) { /* daftar offline opsional */ }
    }

    document.getElementById('showAll').addEventListener('change', applyChannelFilter);

    video.addEventListener('playing', () => {
        playbackStarted = true;
        stopWatchdog();
        autoSwitchCount = 0;
    });
    video.addEventListener('error', () => {
        if (suppressVideoError) return;
        if (currentChannel) failPlayback('stream error');
    });

    loadCustomChannels();
    loadCustomSources();
    setCustomMode(customMode);

    // --- Panel diagnostik: buka index.php?diag=1 ---
    const diagEl = document.getElementById('diag');
    const diagOn = /[?&]diag=1/.test(location.search) || location.hash === '#diag';
    if (diagOn) diagEl.hidden = false;
    function diagBuffered() {
        try {
            if (!video.buffered || !video.buffered.length) return '-';
            const parts = [];
            for (let i = 0; i < video.buffered.length; i++) {
                parts.push(video.buffered.start(i).toFixed(1) + '-' + video.buffered.end(i).toFixed(1));
            }
            return parts.join(', ');
        } catch (error) { return '-'; }
    }
    function updateDiag() {
        if (!diagOn) return;
        let codec = '-';
        try {
            if (hls && hls.levels && hls.levels.length) {
                const lv = hls.levels[hls.currentLevel >= 0 ? hls.currentLevel : 0];
                codec = (lv.videoCodec || '?') + ' / ' + (lv.audioCodec || '?') + ' (' + (lv.width || 0) + 'x' + (lv.height || 0) + ')';
            }
        } catch (error) { /* abaikan */ }
        diagEl.textContent = [
            'engine    : ' + (engine || '-'),
            'hls.js    : ' + (window.Hls ? (window.Hls.version || 'ada') : 'TIDAK ADA') + ' | MSE: ' + (window.MediaSource ? 'ada' : 'TIDAK ADA'),
            'canPlay   : "' + video.canPlayType('application/vnd.apple.mpegurl') + '"',
            'codec     : ' + codec,
            'gambar    : ' + video.videoWidth + 'x' + video.videoHeight,
            'kotak     : ' + video.clientWidth + 'x' + video.clientHeight,
            'waktu     : ' + (video.currentTime || 0).toFixed(1) + 's | siap: ' + video.readyState,
            'buffer    : ' + diagBuffered(),
            'error     : ' + (video.error ? video.error.code : '-'),
            'hls error : ' + (lastHlsError || '-')
        ].join('\n');
    }
    setInterval(updateDiag, 1000);

    async function loadPlaylist() {
        const sources = [
            { url:'m3u-proxy.php', label:'server' },
            { url:'https://elforce.yn.lt/tv/elftv.m3u', label:'langsung' },
            { url:'arsip/umin/ebetv.m3u', label:'cadangan lokal' }
        ];
        const errors = [];
        await loadOfflineList();

        for (const source of sources) {
            try {
                const response = await fetch(source.url, { cache:'no-store' });
                if (!response.ok) throw new Error('HTTP ' + response.status);
                const text = await response.text();
                if (text.includes('#ERROR:')) throw new Error(text.match(/#ERROR:(.*)/)?.[1]?.trim() || 'gagal diambil');
                const parsed = parseM3U(text);
                if (!parsed.length) throw new Error('bukan playlist M3U');
                allChannels = parsed;
                applyChannelFilter();
                if (source.label === 'cadangan lokal') meta.textContent += ' (cadangan)';
                return;
            } catch (error) {
                errors.push(source.label + ': ' + error.message);
            }
        }

        throw new Error(errors.join(' • '));
    }

    loadPlaylist().catch(error => {
        meta.textContent = 'Playlist gagal dimuat';
        list.innerHTML = `<div class="message">${String(error.message).replace(/[<>&]/g, '')}</div>`;
    });
</script>
</body>
</html>
