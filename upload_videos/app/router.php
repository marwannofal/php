<?php
// router.php
//
// Run with:
// php -c /etc/php/8.3/cli/php.ini -S 0.0.0.0:8000 router.php
//
// Routes we handle here:
//   /player/{id}  -> HTML player page
//   /stream/{id}  -> raw MP4 bytes (Range support)
//   /dashboard.php, /process_upload.php, etc.
// Anything else that is an actual file on disk (uploads/*.mp4, css, etc) is served by
// the built-in server with `return false`.

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$fullPath = __DIR__ . $uri;

// 0) Let built-in server serve real files directly (css, js, uploads/* if hit directly, etc)
if (php_sapi_name() === 'cli-server') {
    if (is_file($fullPath)) {
        return false;
    }
}

require_once __DIR__ . '/db.php'; // we need $pdo for most routes

/* ============================================================
   ROUTE: /stream/{id}
   Streams the actual video bytes with Range support
   ============================================================ */
if (preg_match('#^/stream/(\d+)$#', $uri, $m)) {
    $videoId = (int)$m[1];

    // get file_path from DB
    $stmt = $pdo->prepare("
        SELECT file_path
        FROM videos
        WHERE id = ?
        LIMIT 1
    ");
    $stmt->execute([$videoId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo "Video not found";
        exit;
    }

    // file_path in DB might look like:
    //   "uploads/vid_xxx.mp4"
    // or   "/upload_videos/uploads/vid_xxx.mp4"
    // Normalize to absolute disk path.
    $stored = $row['file_path'];

    // Remove leading slash just in case
    $storedTrim = ltrim($stored, '/');

    // If it already contains "upload_videos/", strip that so we always base
    // from current project directory (__DIR__)
    // ex: "upload_videos/uploads/vid_xxx.mp4" -> "uploads/vid_xxx.mp4"
    $parts = explode('/', $storedTrim);
    $uploadsIndex = array_search('uploads', $parts);
    if ($uploadsIndex !== false) {
        $normalizedSubpath = implode('/', array_slice($parts, $uploadsIndex)); // "uploads/vid_xxx.mp4"
    } else {
        $normalizedSubpath = $storedTrim; // fallback
    }

    $absFile = __DIR__ . '/' . $normalizedSubpath;

    if (!is_file($absFile)) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo "File missing on disk: " . htmlspecialchars($absFile);
        exit;
    }

    // ---- Range streaming ----
    $size = filesize($absFile);
    $start = 0;
    $end   = $size - 1;
    $code  = 200;

    if (isset($_SERVER['HTTP_RANGE'])) {
        if (preg_match('/bytes=(\d*)-(\d*)/', $_SERVER['HTTP_RANGE'], $rm)) {
            if ($rm[1] !== '') $start = (int)$rm[1];
            if ($rm[2] !== '') $end   = (int)$rm[2];
            if ($end > $size - 1) $end = $size - 1;
            if ($start > $end || $start > $size - 1) {
                header("HTTP/1.1 416 Requested Range Not Satisfiable");
                header("Content-Range: bytes */$size");
                exit;
            }
            $code = 206;
        }
    }

    $length = $end - $start + 1;

    if ($code === 206) {
        header("HTTP/1.1 206 Partial Content");
        header("Content-Range: bytes $start-$end/$size");
    } else {
        header("HTTP/1.1 200 OK");
    }

    header("Content-Type: video/mp4");
    header("Content-Length: $length");
    header("Accept-Ranges: bytes");
    header("Cache-Control: no-store");

    $fp = fopen($absFile, 'rb');
    fseek($fp, $start);
    $bytesLeft = $length;
    $chunk = 8192;
    while ($bytesLeft > 0 && !feof($fp)) {
        if ($bytesLeft < $chunk) {
            $chunk = $bytesLeft;
        }
        $buf = fread($fp, $chunk);
        echo $buf;
        $bytesLeft -= strlen($buf);
        @ob_flush();
        flush();
    }
    fclose($fp);
    exit;
}

/* ============================================================
   ROUTE: /player/{id}
   Renders the video player HTML page
   ============================================================ */
if (preg_match('#^/player/(\d+)$#', $uri, $m)) {
    $videoId = (int)$m[1];

    $stmt = $pdo->prepare("
        SELECT id
        FROM videos
        WHERE id = ?
        LIMIT 1
    ");
    $stmt->execute([$videoId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo "Player page not found";
        exit;
    }

    // We will not expose /uploads/... directly anymore.
    // Instead we point <video> to /stream/{id}
    $videoSrc = "/stream/" . $videoId;

    header('Content-Type: text/html; charset=utf-8');
?>
    <!doctype html>
    <html>

    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width,initial-scale=1" />
        <title>Player #<?= htmlspecialchars($videoId) ?></title>

        <style>
            /* make the iframe content itself act like 100% x 100% box */
            html,
            body {
                margin: 0;
                padding: 0;
                width: 100%;
                height: 100%;
                background: #000;
                color: #fff;
                font-family: system-ui, -apple-system, BlinkMacSystemFont, "Inter", Roboto, "Segoe UI", sans-serif;
                -webkit-font-smoothing: antialiased;
                overflow: hidden;
                /* no scrollbars in iframe */
            }

            /* this is the container for the video */
            .player-shell {
                position: relative;
                width: 100%;
                height: 100%;
                background: #000;
                overflow: hidden;
                /* just in case */
                display: flex;
                align-items: center;
                justify-content: center;
            }

            /* actual video element */
            video {
                width: 100%;
                height: 100%;
                background: #000;
                object-fit: contain;
                /* keep aspect ratio, add black bars if needed */
                display: block;
                outline: none;
            }

            /* watermark */
            .wm {
                position: absolute;
                right: 10px;
                bottom: 10px;
                font-size: 11px;
                font-weight: 500;
                color: rgba(255, 255, 255, .6);
                text-shadow: 0 0 6px rgba(0, 0, 0, .8);
                user-select: none;
                pointer-events: none;
                font-family: system-ui, sans-serif;
            }
        </style>
    </head>

    <!-- block normal save -->

    <body oncontextmenu="return false;">
        <div class="player-shell">
            <video
                id="v"
                src="<?= htmlspecialchars($videoSrc) ?>"
                controls
                playsinline
                preload="metadata"
                controlsList="nodownload noplaybackrate"></video>

            <div class="wm">© Protected ID <?= htmlspecialchars($videoId) ?></div>
        </div>

        <script>
            // block context menu + common save/devtools hotkeys
            document.addEventListener('contextmenu', e => {
                e.preventDefault();
            }, {
                capture: true
            });

            document.addEventListener('keydown', e => {
                // Ctrl/Cmd+S, Ctrl/Cmd+P, Ctrl+U
                if ((e.ctrlKey || e.metaKey) && ['s', 'S', 'p', 'P', 'u', 'U'].includes(e.key)) {
                    e.preventDefault();
                }
                // F12, Ctrl+Shift+I / J / C
                if (
                    e.key === 'F12' ||
                    (e.ctrlKey && e.shiftKey && ['I', 'i', 'C', 'c', 'J', 'j'].includes(e.key))
                ) {
                    e.preventDefault();
                }
            });
        </script>

    </body>

    </html>
<?php
    exit;
}

/* ============================================================
   APP ROUTES (/dashboard.php, /process_upload.php, etc)
   ============================================================ */

if ($uri === '/' || $uri === '/index.php') {
    require __DIR__ . '/index.php';
    exit;
}

if ($uri === '/dashboard.php') {
    require __DIR__ . '/dashboard.php';
    exit;
}

if ($uri === '/process_upload.php') {
    require __DIR__ . '/process_upload.php';
    exit;
}

if ($uri === '/logout.php') {
    require __DIR__ . '/logout.php';
    exit;
}

/* ============================================================
   FALLBACK 404
   ============================================================ */
http_response_code(404);
header('Content-Type: text/plain; charset=utf-8');
echo "404 Not Found (router)\nRequested: $uri\n";
