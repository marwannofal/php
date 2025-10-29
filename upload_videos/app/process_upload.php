<?php
require_once __DIR__ . "/db.php";
require_once __DIR__ . "/auth.php";
require_login();

$user_id = current_user_id();

// only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: /dashboard.php");
    exit;
}

// 1. title
$title = trim($_POST['title'] ?? '');
if ($title === '') {
    die("Title is required");
}

// 2. file validation
if (
    !isset($_FILES['video_file']) ||
    $_FILES['video_file']['error'] !== UPLOAD_ERR_OK
) {
    die("Video upload failed");
}

$uploadDir = __DIR__ . "/uploads";
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0775, true);
}

$origName = basename($_FILES['video_file']['name']);
$ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

if (!in_array($ext, ['mp4','mov','m4v'])) {
    die("Only MP4/MOV/M4V is allowed.");
}

// create unique filename inside /uploads
$destName = uniqid("vid_", true) . "." . $ext;
$destPath = $uploadDir . "/" . $destName;

if (!move_uploaded_file($_FILES['video_file']['tmp_name'], $destPath)) {
    die("Failed to save file.");
}

// save DB row
$filePathForWeb = "/upload_videos/uploads/" . $destName; // this path must be reachable by browser
$stmt = $pdo->prepare("INSERT INTO videos (title, file_path, uploaded_by, created_at)
                       VALUES (?, ?, ?, NOW())");
$stmt->execute([$title, $filePathForWeb, $user_id]);

$videoId = $pdo->lastInsertId();

/*
    Create a static HTML player page for this video at /var/www/player/{id}

    This is what will load inside the iframe.
    We’ll:
    - use <video controls>
    - hide download control via controlsList="nodownload noplaybackrate"
    - disable right click and common save shortcuts
    - fullscreen allowed
*/

$baseTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
$escapedSrc = htmlspecialchars($filePathForWeb, ENT_QUOTES, 'UTF-8');

$playerHtml = '<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>'.$baseTitle.'</title>
<style>
    html, body {
        margin:0;
        height:100%;
        background:#000;
        font-family: system-ui, -apple-system, BlinkMacSystemFont, "Inter", Roboto, "Segoe UI", sans-serif;
        color:#fff;
        display:flex;
        align-items:center;
        justify-content:center;
    }
    .wrap {
        width:100%;
        max-width:900px;
        aspect-ratio:16/9;
        background:#000;
        display:flex;
        align-items:center;
        justify-content:center;
        position:relative;
    }
    video {
        width:100%;
        height:100%;
        background:#000;
        outline:none;
        border:none;
    }
    /* optional tiny watermark bottom center */
    .wm {
        position:absolute;
        left:0;
        right:0;
        bottom:8px;
        text-align:center;
        font-size:12px;
        line-height:1;
        color:rgba(255,255,255,0.6);
        user-select:none;
        pointer-events:none;
    }
</style>
</head>
<body>

<div class="wrap">
    <video
        src="'.$escapedSrc.'"
        controls
        playsinline
        preload="metadata"
        controlsList="nodownload noplaybackrate"
        oncontextmenu="return false;"
    ></video>

    <div class="wm">Protected • ID '.$videoId.'</div>
</div>

<script>
// Block right click anywhere (belt + suspenders)
document.addEventListener("contextmenu", e => {
    e.preventDefault();
}, { capture:true });

// Stop some common save / devtools keys
document.addEventListener("keydown", e => {
    // Ctrl+S / Cmd+S
    if ((e.ctrlKey || e.metaKey) && (e.key === "s" || e.key === "S")) {
        e.preventDefault();
    }

    // Ctrl+U (view source)
    if (e.ctrlKey && !e.shiftKey && (e.key === "u" || e.key === "U")) {
        e.preventDefault();
    }

    // F12, Ctrl+Shift+I/C/J
    if (
        e.key === "F12" ||
        (e.ctrlKey && e.shiftKey && ["i","I","c","C","j","J"].includes(e.key))
    ) {
        e.preventDefault();
    }
});
</script>

</body>
</html>';

$playerDir = "/var/www/player";
if (!is_dir($playerDir)) {
    mkdir($playerDir, 0775, true);
}

// write /var/www/player/{id}
$playerFile = $playerDir . "/" . $videoId;
file_put_contents($playerFile, $playerHtml);

// optional: chown to www-data if you want nginx/apache perms later
@chown($playerFile, 'www-data');
@chgrp($playerFile, 'www-data');

// back to dashboard
header("Location: /dashboard.php");
exit;
