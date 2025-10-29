<?php
require_once __DIR__ . "/db.php";
require_once __DIR__ . "/auth.php";
require_login();

$user_id = current_user_id();

// pagination calc
$per_page = 5;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $per_page;

// total count for this user
$stmtCount = $pdo->prepare("SELECT COUNT(*) AS c FROM videos WHERE uploaded_by = ?");
$stmtCount->execute([$user_id]);
$totalVideos = (int)$stmtCount->fetchColumn();

$totalPages = max(1, ceil($totalVideos / $per_page));

// fetch paginated list
$stmt = $pdo->prepare("
    SELECT id, title, created_at
    FROM videos
    WHERE uploaded_by = ?
    ORDER BY created_at DESC
    LIMIT $per_page OFFSET $offset
");
$stmt->execute([$user_id]);
$videos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// helper: build iframe src
function player_src($id)
{
    // adjust IP/domain here
    return "/player/" . $id;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Dashboard • Video Portal</title>

    <style>
        :root {
            /* LIGHT THEME */
            --bg-page: #F5EFE6;
            --bg-grad-1: rgba(109, 148, 197, 0.18);
            --bg-grad-2: rgba(203, 220, 235, 0.45);

            --panel-bg: #E8DFCA;
            --panel-border: rgba(0, 0, 0, 0.07);

            --text-main: #1a1a1a;
            --text-dim: #5a5a5a;

            --accent-main: #6D94C5;
            --accent-main-text: #ffffff;
            --accent-soft-bg: #CBDCEB;

            --input-bg: #fff;
            --input-border: rgba(0, 0, 0, 0.15);

            --radius-lg: 16px;
            --radius-md: 8px;
            --radius-xl: 20px;

            --shadow-card: 0 20px 60px rgba(0, 0, 0, .08), 0 4px 16px rgba(0, 0, 0, .06);
            --shadow-head: 0 10px 30px rgba(0, 0, 0, .08), 0 2px 8px rgba(0, 0, 0, .05);

            --focus-ring: 0 0 0 4px rgba(109, 148, 197, .25);

            --logout-bg: #fff;
            --logout-border: rgba(0, 0, 0, 0.12);
            --logout-hover-bg: #CBDCEB;
            --logout-shadow: 0 6px 16px rgba(0, 0, 0, .08);
            --logout-shadow-hover: 0 10px 24px rgba(0, 0, 0, .1);

            --card-inner-bg: #fff;
            --card-inner-border: rgba(0, 0, 0, 0.07);

            --button-shadow:
                0 16px 32px rgba(109, 148, 197, .35),
                0 4px 12px rgba(0, 0, 0, .15);
            --button-shadow-hover:
                0 22px 40px rgba(109, 148, 197, .45),
                0 6px 16px rgba(0, 0, 0, .18);

            --upload-zone-bg: rgba(255, 255, 255, 0.05);
            --upload-zone-border: rgba(255, 255, 255, 0.3);
            --upload-zone-hover-bg: rgba(109, 148, 197, .07);
            --upload-zone-hover-border: var(--accent-main);

            --row-bg: rgba(0, 0, 0, 0.05);
            --row-border: rgba(0, 0, 0, 0.08);

            --modal-backdrop: rgba(0, 0, 0, .6);
            --modal-bg: #fff;
            --modal-border: rgba(0, 0, 0, .1);

            --code-bg: #0f172a;
            --code-text: #CBDCEB;
            --code-border: rgba(203, 220, 235, .3);

            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Inter", Roboto, "Segoe UI", sans-serif;
            color-scheme: light;
        }

        body.dark {
            --bg-page: #0f172a;
            --bg-grad-1: rgba(109, 148, 197, 0.18);
            --bg-grad-2: rgba(203, 220, 235, 0.08);

            --panel-bg: #1e2535;
            --panel-border: rgba(255, 255, 255, 0.07);

            --text-main: #f5f6fa;
            --text-dim: #9ca9c9;

            --accent-main: #6D94C5;
            --accent-main-text: #ffffff;
            --accent-soft-bg: rgba(203, 220, 235, 0.08);

            --input-bg: #0f172a;
            --input-border: rgba(255, 255, 255, 0.18);

            --shadow-card: 0 30px 80px rgba(0, 0, 0, .9), 0 6px 20px rgba(0, 0, 0, .6);
            --shadow-head: 0 30px 60px rgba(0, 0, 0, .9), 0 4px 16px rgba(0, 0, 0, .7);

            --logout-bg: #1e2535;
            --logout-border: rgba(255, 255, 255, 0.12);
            --logout-hover-bg: rgba(203, 220, 235, 0.08);
            --logout-shadow: 0 10px 24px rgba(0, 0, 0, .8);
            --logout-shadow-hover: 0 14px 32px rgba(0, 0, 0, .9);

            --card-inner-bg: #0f172a;
            --card-inner-border: rgba(255, 255, 255, 0.07);

            --button-shadow:
                0 20px 40px rgba(109, 148, 197, .4),
                0 6px 16px rgba(0, 0, 0, .8);
            --button-shadow-hover:
                0 28px 50px rgba(109, 148, 197, .5),
                0 10px 24px rgba(0, 0, 0, .9);

            --upload-zone-bg: rgba(15, 23, 42, .4);
            --upload-zone-border: rgba(203, 220, 235, .2);
            --upload-zone-hover-bg: rgba(109, 148, 197, .15);
            --upload-zone-hover-border: var(--accent-main);

            --row-bg: rgba(255, 255, 255, 0.03);
            --row-border: rgba(255, 255, 255, 0.07);

            --modal-backdrop: rgba(0, 0, 0, .6);
            --modal-bg: #1e2535;
            --modal-border: rgba(255, 255, 255, 0.07);

            --code-bg: #0f172a;
            --code-text: #CBDCEB;
            --code-border: rgba(203, 220, 235, .3);

            color-scheme: dark;
        }

        * {
            box-sizing: border-box;
            -webkit-font-smoothing: antialiased;
        }

        body {
            background:
                radial-gradient(circle at 20% 20%, var(--bg-grad-1) 0%, transparent 60%),
                radial-gradient(circle at 80% 10%, var(--bg-grad-2) 0%, transparent 60%),
                var(--bg-page);
            background-attachment: fixed;
            margin: 0;
            min-height: 100vh;
            color: var(--text-main);
            display: flex;
            flex-direction: column;
        }

        header.topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem 1.5rem;
            border-bottom: 1px solid var(--panel-border);
            background: rgba(255, 255, 255, 0.06);
            backdrop-filter: blur(12px) saturate(140%);
            box-shadow: var(--shadow-head);
            position: relative;
            z-index: 10;
        }

        body.dark header.topbar {
            background: rgba(15, 23, 42, 0.6);
        }

        .brand-left {
            display: flex;
            align-items: center;
            gap: .75rem;
        }

        .mini-logo {
            width: 32px;
            height: 32px;
            border-radius: 10px;
            background: var(--accent-main);
            color: var(--accent-main-text);
            font-size: .7rem;
            font-weight: 600;
            display: grid;
            place-items: center;
            box-shadow: 0 10px 24px rgba(109, 148, 197, .4);
        }

        .brand-block-title {
            font-size: .9rem;
            line-height: 1.2;
            font-weight: 600;
            color: var(--text-main);
            letter-spacing: -0.03em;
        }

        .brand-block-sub {
            font-size: .7rem;
            line-height: 1.2;
            color: var(--text-dim);
            font-weight: 400;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: .5rem;
        }

        .theme-toggle {
            background: var(--panel-bg);
            border: 1px solid var(--panel-border);
            border-radius: 999px;
            font-size: .75rem;
            line-height: 1;
            color: var(--text-main);
            cursor: pointer;
            box-shadow: var(--shadow-card);
            padding: .5rem .75rem;
            display: flex;
            align-items: center;
            gap: .4rem;
            user-select: none;
        }

        .theme-toggle .mode-label {
            font-weight: 500;
            color: var(--text-main);
        }

        .logout-btn {
            appearance: none;
            background: var(--logout-bg);
            color: var(--text-main);
            border: 1px solid var(--logout-border);
            border-radius: var(--radius-md);
            padding: .5rem .8rem;
            font-size: .8rem;
            font-weight: 500;
            line-height: 1.2;
            text-decoration: none;
            cursor: pointer;
            box-shadow: var(--logout-shadow);
            transition: all .15s ease;
        }

        .logout-btn:hover {
            background: var(--logout-hover-bg);
            box-shadow: var(--logout-shadow-hover);
        }

        main.page {
            width: 100%;
            max-width: 1200px;
            margin: 2rem auto 4rem;
            padding: 0 1.5rem;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }

        @media(max-width:900px) {
            main.page {
                grid-template-columns: 1fr;
            }
        }

        section.panel {
            background: var(--panel-bg);
            border: 1px solid var(--panel-border);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            box-shadow: var(--shadow-card);
            color: var(--text-main);
            display: flex;
            flex-direction: column;
            min-height: 400px;
        }

        section.panel h2 {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 0 0 1rem;
            font-size: 1rem;
            font-weight: 600;
            color: var(--text-main);
            letter-spacing: -0.03em;
        }

        section.panel .panel-count {
            font-size: .7rem;
            font-weight: 400;
            color: var(--text-dim);
        }

        /* Drag & Drop upload card */
        .upload-card {
            background: var(--card-inner-bg);
            border: 1px solid var(--card-inner-border);
            border-radius: var(--radius-md);
            padding: 1rem;
            box-shadow: 0 16px 40px rgba(0, 0, 0, .08), 0 4px 12px rgba(0, 0, 0, .05);
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        body.dark .upload-card {
            box-shadow: 0 30px 60px rgba(0, 0, 0, .9), 0 8px 24px rgba(0, 0, 0, .8);
        }

        label {
            font-size: .75rem;
            font-weight: 500;
            color: var(--text-main);
        }

        .text-input {
            width: 100%;
            background: var(--input-bg);
            border: 1px solid var(--input-border);
            border-radius: var(--radius-md);
            padding: .6rem .7rem;
            color: var(--text-main);
            font-size: .85rem;
            line-height: 1.4;
            outline: none;
            transition: box-shadow .15s ease, border .15s ease, background .15s ease, color .15s ease;
        }

        .text-input:focus {
            border-color: var(--accent-main);
            box-shadow: var(--focus-ring);
        }

        .drop-zone {
            background: var(--upload-zone-bg);
            border: 2px dashed var(--upload-zone-border);
            border-radius: var(--radius-md);
            padding: 1rem;
            text-align: center;
            font-size: .8rem;
            line-height: 1.4;
            color: var(--text-dim);
            cursor: pointer;
            transition: all .15s ease;
        }

        .drop-zone.dragover {
            background: var(--upload-zone-hover-bg);
            border-color: var(--upload-zone-hover-border);
            color: var(--text-main);
        }

        .drop-zone strong {
            color: var(--accent-main);
            font-weight: 600;
        }

        .file-name-preview {
            font-size: .7rem;
            color: var(--text-dim);
            margin-top: .5rem;
            word-break: break-all;
            text-align: center;
        }

        .upload-btn {
            background: var(--accent-main);
            border: 0;
            border-radius: var(--radius-md);
            color: var(--accent-main-text);
            font-weight: 600;
            font-size: .9rem;
            line-height: 1.2;
            padding: .75rem .75rem;
            cursor: pointer;
            width: 100%;
            box-shadow: var(--button-shadow);
            transition: all .15s ease;
        }

        .upload-btn:hover {
            transform: translateY(-1px) scale(1.01);
            box-shadow: var(--button-shadow-hover);
        }

        .helper-hint {
            font-size: .7rem;
            line-height: 1.4;
            color: var(--text-dim);
            text-align: left;
        }

        /* Video list */
        .video-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            flex: 1;
            min-height: 0;
        }

        .video-row {
            background: var(--row-bg);
            border: 1px solid var(--row-border);
            border-radius: var(--radius-md);
            padding: 1rem;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: flex-start;
            gap: .75rem;
        }

        .video-info {
            min-width: 0;
        }

        .video-title {
            color: var(--text-main);
            font-size: .9rem;
            font-weight: 600;
            line-height: 1.3;
            word-break: break-word;
        }

        .video-meta {
            font-size: .7rem;
            color: var(--text-dim);
            line-height: 1.3;
        }

        .iframe-btn {
            background: var(--accent-main);
            color: var(--accent-main-text);
            border: 0;
            border-radius: var(--radius-md);
            font-size: .8rem;
            line-height: 1.2;
            font-weight: 600;
            padding: .6rem .75rem;
            cursor: pointer;
            box-shadow: var(--button-shadow);
            transition: all .15s ease;
            white-space: nowrap;
        }

        .iframe-btn:hover {
            transform: translateY(-1px) scale(1.01);
            box-shadow: var(--button-shadow-hover);
        }

        /* pagination */
        .pagination {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: .75rem;
            color: var(--text-dim);
            margin-top: auto;
            padding-top: 1rem;
            border-top: 1px solid var(--panel-border);
        }

        .pager-btn {
            appearance: none;
            background: var(--logout-bg);
            color: var(--text-main);
            border: 1px solid var(--logout-border);
            border-radius: var(--radius-md);
            padding: .4rem .6rem;
            font-size: .75rem;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            line-height: 1.2;
            box-shadow: var(--logout-shadow);
            transition: all .15s ease;
        }

        .pager-btn[disabled] {
            opacity: .4;
            cursor: not-allowed;
        }

        .pager-btn:not([disabled]):hover {
            background: var(--logout-hover-bg);
            box-shadow: var(--logout-shadow-hover);
        }

        /* Modal */
        /* ===== MODAL (fixed) ===== */
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: var(--modal-backdrop);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            z-index: 1000;
        }

        .modal-overlay.active {
            display: flex;
        }

        .modal {
            background: var(--modal-bg);
            border: 1px solid var(--modal-border);
            border-radius: var(--radius-xl);
            box-shadow: 0 50px 140px rgba(0, 0, 0, .6);
            max-width: 500px;
            width: 100%;
            color: var(--text-main);
            display: flex;
            flex-direction: column;
            padding: 1rem 1rem 1.25rem;
            position: relative;
            animation: pop .16s ease-out;
        }

        @keyframes pop {
            0% {
                transform: scale(.96) translateY(8px);
                opacity: 0
            }

            100% {
                transform: scale(1) translateY(0);
                opacity: 1
            }
        }

        .modal-header {
            font-size: .9rem;
            font-weight: 600;
            color: var(--text-main);
            margin-bottom: .75rem;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }

        .modal-close {
            background: transparent;
            border: 0;
            color: var(--text-dim);
            cursor: pointer;
            font-size: 1rem;
            line-height: 1;
            padding: .25rem .5rem;
            border-radius: var(--radius-md);
        }

        .modal-close:hover {
            background: rgba(255, 255, 255, .08);
            color: var(--text-main);
        }

        .code-block {
            background: var(--code-bg);
            border: 1px solid var(--code-border);
            border-radius: var(--radius-md);
            padding: 1rem;
            font-family: monospace;
            font-size: .75rem;
            line-height: 1.4;
            color: var(--code-text);

            /* layout behavior */
            white-space: pre-wrap;
            /* keep newlines */
            word-break: break-word;
            /* wrap long attributes nicely */
            max-width: 100%;
            width: 100%;
            box-sizing: border-box;

            /* no scrollbars, just expand */
            overflow: visible;
        }


        .copy-btn {
            background: var(--accent-main);
            border: 0;
            border-radius: var(--radius-md);
            color: var(--accent-main-text);
            font-size: .8rem;
            font-weight: 600;
            line-height: 1.2;
            padding: .5rem .75rem;
            cursor: pointer;
            box-shadow: var(--button-shadow);
            transition: all .15s ease;
            margin-top: .75rem;
            align-self: flex-end;
        }

        .copy-btn:hover {
            transform: translateY(-1px) scale(1.01);
            box-shadow: var(--button-shadow-hover);
        }
    </style>
</head>

<body>

    <header class="topbar">
        <div class="brand-left">
            <div class="mini-logo">VID</div>
            <div>
                <div class="brand-block-title">Video Portal</div>
                <div class="brand-block-sub">Dashboard</div>
            </div>
        </div>

        <div class="header-right">
            <div class="theme-toggle" id="themeToggle">
                <span class="mode-emoji" id="modeEmoji">🌙</span>
                <span class="mode-label" id="modeLabel">Dark</span>
            </div>

            <a class="logout-btn" href="/logout.php">Log out</a>
        </div>
    </header>

    <main class="page">
        <!-- LEFT: upload -->
        <section class="panel">
            <h2>
                <span>Upload new video</span>
            </h2>

            <div class="upload-card">
                <form
                    class="upload-form"
                    action="process_upload.php"
                    method="POST"
                    enctype="multipart/form-data"
                    id="uploadForm">
                    <div>
                        <label for="title">Title</label>
                        <input class="text-input" type="text" id="title" name="title"
                            placeholder="Lesson 5 • Tutorial" required />
                    </div>
                    <br>
                    <div class="drop-zone" id="dropZone">
                        <div><strong>Drag & drop</strong> your .mp4 here</div>
                        <div>or click to browse</div>
                        <input
                            style="display:none"
                            type="file"
                            id="video_file"
                            name="video_file"
                            accept="video/mp4"
                            required />
                        <div class="file-name-preview" id="filePreview">No file chosen</div>
                    </div>
                    <br>
                    <button type="submit" class="upload-btn">Upload video</button>
                </form>

                <div class="helper-hint">
                    After upload you'll get an iframe you can paste anywhere.
                </div>
            </div>
        </section>

        <!-- RIGHT: list -->
        <section class="panel">
            <h2>
                <span>Your videos</span>
                <span class="panel-count"><?php echo htmlspecialchars($totalVideos); ?> total</span>
            </h2>

            <div class="video-list" id="videoList">
                <?php foreach ($videos as $v): ?>
                    <div class="video-row">
                        <div class="video-info">
                            <div class="video-title"><?php echo htmlspecialchars($v['title']); ?></div>
                            <div class="video-meta">
                                ID #<?php echo (int)$v['id']; ?> •
                                <?php echo htmlspecialchars($v['created_at']); ?>
                            </div>
                        </div>

                        <button
                            class="iframe-btn"
                            data-videoid="<?php echo (int)$v['id']; ?>">
                            Generate iframe
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="pagination">
                <div>
                    Page <?php echo $page; ?> / <?php echo $totalPages; ?>
                </div>
                <div style="display:flex; gap:.5rem;">
                    <a
                        class="pager-btn"
                        <?php if ($page <= 1): ?>
                        disabled
                        <?php else: ?>
                        href="?page=<?php echo $page - 1; ?>"
                        <?php endif; ?>>Prev</a>

                    <a
                        class="pager-btn"
                        <?php if ($page >= $totalPages): ?>
                        disabled
                        <?php else: ?>
                        href="?page=<?php echo $page + 1; ?>"
                        <?php endif; ?>>Next</a>
                </div>
            </div>
        </section>
    </main>

    <div class="modal-overlay" id="modalOverlay">
        <div class="modal" id="embedModal">
            <div class="modal-header">
                <span>Embed code</span>
                <button class="modal-close" id="closeModalBtn">&times;</button>
            </div>

            <pre id="embedCode" class="code-block"></pre>

            <button class="copy-btn" id="copyBtn">Copy</button>
        </div>
    </div>

    <script>
        // THEME TOGGLE
        const bodyEl = document.body;
        const toggleEl = document.getElementById('themeToggle');
        const modeEmoji = document.getElementById('modeEmoji');
        const modeLabel = document.getElementById('modeLabel');

        if (localStorage.getItem('theme') === 'dark') {
            bodyEl.classList.add('dark');
            modeEmoji.textContent = '☀️';
            modeLabel.textContent = 'Light';
        }

        toggleEl?.addEventListener('click', () => {
            bodyEl.classList.toggle('dark');
            const darkNow = bodyEl.classList.contains('dark');
            modeEmoji.textContent = darkNow ? '☀️' : '🌙';
            modeLabel.textContent = darkNow ? 'Light' : 'Dark';
            localStorage.setItem('theme', darkNow ? 'dark' : 'light');
        });

        // DRAG & DROP
        const dropZone = document.getElementById('dropZone');
        const fileInput = document.getElementById('video_file');
        const filePreview = document.getElementById('filePreview');

        dropZone.addEventListener('click', () => fileInput.click());
        dropZone.addEventListener('dragover', e => {
            e.preventDefault();
            dropZone.classList.add('dragover');
        });
        dropZone.addEventListener('dragleave', e => {
            e.preventDefault();
            dropZone.classList.remove('dragover');
        });
        dropZone.addEventListener('drop', e => {
            e.preventDefault();
            dropZone.classList.remove('dragover');
            if (e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                fileInput.files = e.dataTransfer.files;
                filePreview.textContent = e.dataTransfer.files[0].name;
            }
        });
        fileInput.addEventListener('change', () => {
            filePreview.textContent = fileInput.files?.[0]?.name || "No file chosen";
        });

        // ===== MODAL / IFRAME CODE =====

        const modalOverlay = document.getElementById('modalOverlay');
        const embedCodeEl = document.getElementById('embedCode');
        const closeModalBtn = document.getElementById('closeModalBtn');
        const copyBtn = document.getElementById('copyBtn');

        function openEmbedModal(videoId) {
            // safety: make sure we actually got something
            if (!videoId) {
                console.warn('No videoId provided to openEmbedModal');
            }

            const iframeHtml =
            `<iframe src="http://0.0.0.0:8000/player/${videoId}"
                    width="800"
                    height="450"
                    style="border:0; aspect-ratio:16/9; width:100%; max-width:900px;"
                    allowfullscreen
                    allow="encrypted-media"
                    sandbox="allow-scripts allow-same-origin allow-presentation"
                    referrerpolicy="no-referrer">
            </iframe>`;


            // put the string in the <pre>
            embedCodeEl.textContent = iframeHtml;

            // show modal
            modalOverlay.classList.add('active');
        }

        function closeEmbedModal() {
            modalOverlay.classList.remove('active');
        }

        // connect each "Generate iframe" button
        document.querySelectorAll('.iframe-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const vid = btn.dataset.videoid; // <-- THIS is the id
                openEmbedModal(vid);
            });
        });

        // close modal with X
        closeModalBtn.addEventListener('click', closeEmbedModal);

        // close if clicking the dark background (but not inside the card)
        modalOverlay.addEventListener('click', e => {
            if (e.target === modalOverlay) {
                closeEmbedModal();
            }
        });

        // copy button logic
        copyBtn.addEventListener('click', async () => {
            const code = embedCodeEl.textContent;
            const old = copyBtn.textContent;

            async function flash(msg) {
                copyBtn.textContent = msg;
                copyBtn.disabled = true;
                setTimeout(() => {
                    copyBtn.textContent = old;
                    copyBtn.disabled = false;
                }, 1200);
            }

            try {
                await navigator.clipboard.writeText(code);
                flash('Copied!');
            } catch {
                // fallback
                const tmp = document.createElement('textarea');
                tmp.value = code;
                tmp.style.position = 'fixed';
                tmp.style.left = '-9999px';
                document.body.appendChild(tmp);
                tmp.select();
                tmp.setSelectionRange(0, 99999);
                const ok = document.execCommand('copy');
                document.body.removeChild(tmp);
                flash(ok ? 'Copied!' : 'Failed');
            }
        });
    </script>
</body>

</html>