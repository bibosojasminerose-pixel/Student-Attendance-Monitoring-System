<?php
// load_html5_qrcode.php
// Fetches html5-qrcode library from multiple CDNs and caches to js/html5-qrcode.min.js
header('Content-Type: application/javascript; charset=UTF-8');
$local = __DIR__ . '/js/html5-qrcode.min.js';
$cdns = [
    'https://unpkg.com/html5-qrcode@2.3.8/minified/html5-qrcode.min.js',
    'https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/minified/html5-qrcode.min.js'
];

// If cached file exists and is recent (1 day) serve it
if (file_exists($local) && (time() - filemtime($local) < 86400)) {
    readfile($local);
    exit;
}

$ctx = stream_context_create(['http' => ['timeout' => 10]]);
foreach ($cdns as $cdn) {
    $code = @file_get_contents($cdn, false, $ctx);
    if ($code !== false) {
        @mkdir(dirname($local), 0755, true);
        @file_put_contents($local, $code);
        echo $code;
        exit;
    }
}

// final fallback: serve local file if present, else emit helpful message
if (file_exists($local)) {
    readfile($local);
    exit;
}

echo "console.error('Unable to load html5-qrcode from CDNs and no local copy available.');\n";
echo "document.body.insertAdjacentHTML('afterbegin', '<div style=\"background:#ffdcdc;padding:12px;border:1px solid #cc8888;margin:12px;\">Camera QR library not available. Please download html5-qrcode.min.js into /js/ or ensure the server can reach the CDNs.</div>');\n";
echo "window.Html5Qrcode = undefined;\n";
?>