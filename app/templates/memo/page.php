<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<?php
// URLから状態を直接取得
$current_action = $_GET['action'] ?? 'list';
$current_id = $_GET['id'] ?? null;

// 右上の表示用ユーザー判定
$display_user = $user ?? $_SESSION['user'] ?? 'guest';

// 判定ロジック：$display_user が 'guest' か空ならゲストモード
$isGuestMode = ($display_user === 'guest' || empty($display_user));

// URLに date=2026-05-04 があればそれを使う、なければ今日
//$targetDate = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
//$targetDate = $_GET['date'] ?? ($memo['create_date'] ?? date('Y-m-d'));
$targetDate = $memo['event_date'] ?? ($_GET['date'] ?? date('Y-m-d'));

// --- ストレージ計算用の補助 ---
$max_mb = 512;
$memos = $result['memos'] ?? [];
$current_usage_bytes = $currentUserUsage ?? 0;
$current_mb = round($current_usage_bytes / 1024 / 1024, 1);
$percent = ($max_mb > 0) ? min(100, round(($current_mb / $max_mb) * 100)) : 0;
?>

<style>
    /* 全体コンテナのベース調整 */
    .memo-container {
        box-sizing: border-box;
        padding: 20px;
        width: 100%;
        max-width: 1240px;
        margin: 16px auto;
        background: #0f172a;
        color: #e2e8f0;
        border: 1px solid #1e293b;
        border-radius: 12px;
    }

    body.dark-memo-theme {
        background-color: #0b1120;
        color: #e2e8f0;
    }

    .memo-container h2,
    .memo-container h4,
    .memo-container label {
        color: #f8fafc;
    }

    /* テーブルのレスポンシブ・フォント調整 */
    .memo-container table {
        font-size: 16px !important;
        width: 100% !important;
        table-layout: fixed;
        border-collapse: collapse;
    }

    .memo-container td,
    .memo-container th {
        padding: 15px 10px !important;
        word-wrap: break-word;
        overflow-wrap: break-word;
    }

    /* --- ピン留めボタンのスタイル --- */
    .pin-link {
        text-decoration: none;
        font-size: 1.4rem;
        margin-right: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        transition: all 0.2s ease;
        background: #f8f9fa;
        border: 1px solid #ddd;
    }

    .pin-active {
        background: #fff3cd !important;
        border: 2px solid #ffc107 !important;
        transform: scale(1.05);
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .row-pinned {
        background-color: #fffef0 !important;
    }

    /* 入力エリアのズーム防止・ダーク入力統一 */
    textarea {
        font-size: 16px !important;
        width: 100%;
        box-sizing: border-box;
        font-family: 'Consolas', 'Monaco', monospace;
    }

    .memo-container .search-input,
    .memo-container input[type="text"],
    .memo-container input[type="date"],
    .memo-container textarea {
        background: #1e293b !important;
        color: #f8fafc !important;
        border: 1px solid #334155 !important;
    }

    /* --- 画像表示・プレビュー関連 --- */
    .image-preview-container {
        position: relative;
        display: inline-block;
        margin: 15px auto;
        text-align: center;
    }

    .memo-image {
        width: 150px !important;
        height: 150px !important;
        object-fit: cover;
        border-radius: 8px;
        cursor: pointer;
        border: 1px solid #eee;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        transition: transform 0.2s;
        display: block;
    }

    .memo-image:hover {
        transform: scale(1.05);
    }

    /* 削除ボタン（×） */
    .delete-image-btn {
        position: absolute;
        top: -10px;
        right: -10px;
        width: 28px;
        height: 28px;
        background: #dc3545;
        color: white;
        border-radius: 50%;
        border: 2px solid white;
        font-size: 18px;
        font-weight: bold;
        line-height: 24px;
        cursor: pointer;
        text-align: center;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        z-index: 10;
        padding: 0;
    }

    /* モーダル（拡大表示） */
    #imageModal {
        display: none;
        position: fixed;
        z-index: 10000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.9);
        justify-content: center;
        align-items: center;
        cursor: zoom-out;
    }

    .modal-content {
        width: auto !important;
        height: auto !important;
        max-width: 95% !important;
        max-height: 95% !important;
        object-fit: contain !important;
        border: 2px solid #fff;
        border-radius: 4px;
        animation: zoom 0.2s ease-out;
    }

    @keyframes zoom {
        from {
            transform: scale(0.8);
            opacity: 0;
        }

        to {
            transform: scale(1);
            opacity: 1;
        }
    }

    /* ローディング等 */
    #upload-overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.7);
        z-index: 9999;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        color: #fff;
    }

    .spinner {
        width: 40px;
        height: 40px;
        border: 4px solid #f3f3f3;
        border-top: 4px solid #3498db;
        border-radius: 50%;
        animation: spin 1s linear infinite;
    }

    @keyframes spin {
        0% {
            transform: rotate(0deg);
        }

        100% {
            transform: rotate(360deg);
        }
    }

    /* --- ヘッダー＆ツールバー --- */
    .memo-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        border-bottom: 2px solid #007bff;
        margin-bottom: 16px;
        padding-bottom: 10px;
    }

    .memo-toolbar {
        margin-bottom: 16px;
        display: flex;
        gap: 8px;
        align-items: center;
        flex-wrap: wrap;
    }

    .toolbar-action-btn {
        text-decoration: none;
        padding: 9px 14px;
        border-radius: 6px;
        font-weight: bold;
        font-size: 0.85rem;
        white-space: nowrap;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .list-btn-dark {
        text-decoration: none;
        padding: 10px 18px;
        border: 1px solid #334155;
        border-radius: 6px;
        color: #e2e8f0;
        background: #1e293b;
        font-weight: bold;
        font-size: 0.9rem;
        white-space: nowrap;
    }

    .create-btn-green {
        color: #fff;
        background: #28a745;
        border: none;
    }

    .user-pill-dark {
        background: #1e293b;
        color: #93c5fd;
        border: 1px solid #334155;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 600;
        white-space: nowrap;
    }

    .view-switch-bar {
        display: flex;
        gap: 8px;
        background: #111827;
        border: 1px solid #1e293b;
        padding: 6px;
        border-radius: 10px;
    }

    .view-tab-btn {
        background: transparent;
        color: #94a3b8;
        border: none;
        padding: 7px 14px;
        border-radius: 8px;
        font-weight: 700;
        font-size: 0.85rem;
        cursor: pointer;
        white-space: nowrap;
    }

    .view-tab-btn.active {
        background: #2563eb;
        color: #ffffff;
    }

    /* --- 4列ボード表示＆カード --- */
    .board-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin-top: 12px;
    }

    .board-col {
        background: #111827;
        border: 1px solid #1e293b;
        border-radius: 12px;
        padding: 12px;
        min-height: 180px;
        min-width: 0;
    }

    .board-col.drag-over {
        border-color: #38bdf8;
        background: #172554;
    }

    .board-col-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 0.85rem;
        font-weight: 700;
        color: #f8fafc;
        margin-bottom: 10px;
    }

    .col-count {
        background: #1e293b;
        color: #94a3b8;
        font-size: 0.75rem;
        padding: 2px 8px;
        border-radius: 999px;
    }

    .memo-card {
        background: #1e293b;
        border: 1px solid #334155;
        border-radius: 10px;
        padding: 12px;
        margin-bottom: 10px;
        min-width: 0;
    }

    .memo-card[draggable="true"] {
        cursor: grab;
    }

    .memo-card.dragging {
        opacity: 0.8;
        cursor: grabbing;
        position: relative;
        z-index: 999;
        box-shadow: 0 10px 24px rgba(0, 0, 0, 0.5);
    }

    .memo-card.is-moving {
        opacity: 0.65;
        pointer-events: none;
    }

    .memo-card.is-pinned {
        border-color: #f59e0b;
        background: #1f2433;
    }

    /* ボード表示時のみカードドラッグのタッチ操作を有効化（リスト表示時は通常スクロール優先） */
    body:not(.view-mode-list) .memo-card {
        touch-action: none;
        user-select: none;
        -webkit-user-select: none;
        -webkit-touch-callout: none;
        cursor: grab;
    }

    .card-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 8px;
        min-width: 0;
    }

    .card-title {
        color: #f8fafc;
        font-weight: 700;
        font-size: 0.92rem;
        text-decoration: none;
        word-break: break-word;
        min-width: 0;
    }

    .pin-badge-btn {
        background: rgba(245, 158, 11, 0.18);
        color: #fbbf24;
        border: 1px solid rgba(245, 158, 11, 0.45);
        border-radius: 6px;
        padding: 2px 7px;
        font-size: 0.72rem;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
        flex: 0 0 auto;
    }

    .pin-sub-btn {
        text-decoration: none;
        font-size: 0.95rem;
        white-space: nowrap;
        flex: 0 0 auto;
    }

    .card-meta {
        color: #94a3b8;
        font-size: 0.75rem;
        margin-top: 6px;
    }

    /* --- ≡ リスト表示モード時（PC/タブレット） --- */
    body.view-mode-list .board-grid {
        grid-template-columns: 1fr !important;
        gap: 10px;
    }

    body.view-mode-list .board-col {
        padding: 10px 12px;
        min-height: auto;
    }

    body.view-mode-list .memo-card:not([style*="display: none"]) {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 8px 12px;
        margin-bottom: 6px;
    }

    body.view-mode-list .card-top {
        flex: 1 1 auto;
        min-width: 0;
        align-items: center;
    }

    body.view-mode-list .card-title {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    body.view-mode-list .card-meta {
        margin-top: 0;
        white-space: nowrap;
        flex: 0 0 auto;
    }

    /* --- ページネーション --- */
    .pagination-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
        margin-top: 12px;
        padding: 10px 12px;
        background: #111827;
        border: 1px solid #1e293b;
        border-radius: 10px;
        font-size: 0.85rem;
        color: #cbd5e1;
        flex-wrap: wrap;
    }

    /* --- ライトモード --- */
    body.light-memo-theme {
        background-color: #f1f5f9;
        color: #0f172a;
    }

    body.light-memo-theme .memo-container {
        background: #ffffff;
        color: #0f172a;
        border-color: #cbd5e1;
    }

    body.light-memo-theme .memo-container h2,
    body.light-memo-theme .memo-container h4,
    body.light-memo-theme .memo-container label {
        color: #0f172a;
    }

    body.light-memo-theme .memo-container .search-input,
    body.light-memo-theme .memo-container input[type="text"],
    body.light-memo-theme .memo-container input[type="date"],
    body.light-memo-theme .memo-container textarea {
        background: #ffffff !important;
        color: #0f172a !important;
        border: 1px solid #cbd5e1 !important;
    }

    body.light-memo-theme .list-btn-dark,
    body.light-memo-theme .user-pill-dark {
        background: #f8fafc;
        color: #0f172a;
        border-color: #cbd5e1;
    }

    body.light-memo-theme .view-switch-bar,
    body.light-memo-theme .board-col,
    body.light-memo-theme .pagination-bar {
        background: #f8fafc;
        border-color: #e2e8f0;
        color: #0f172a;
    }

    body.light-memo-theme .view-tab-btn {
        color: #475569;
    }

    body.light-memo-theme .view-tab-btn.active {
        background: #2563eb;
        color: #ffffff;
    }

    body.light-memo-theme .board-col-header,
    body.light-memo-theme .card-title {
        color: #0f172a;
    }

    body.light-memo-theme .col-count {
        background: #e2e8f0;
        color: #334155;
    }

    body.light-memo-theme .memo-card {
        background: #ffffff;
        border-color: #cbd5e1;
    }

    body.light-memo-theme .memo-card.is-pinned {
        background: #fffbeb;
        border-color: #f59e0b;
    }

    body.light-memo-theme .card-meta {
        color: #64748b;
    }

    body.light-memo-theme .page-btn {
        background: #ffffff;
        color: #0f172a;
        border-color: #cbd5e1;
    }

    body.light-memo-theme .page-btn.active {
        background: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
    }

    .pagination-controls {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
        max-width: 100%;
    }

    .page-ellipsis {
        color: #94a3b8;
        padding: 0 4px;
        user-select: none;
    }

    .page-btn {
        background: #1e293b;
        color: #e2e8f0;
        border: 1px solid #334155;
        border-radius: 6px;
        padding: 5px 10px;
        font-size: 0.8rem;
        font-weight: 700;
        cursor: pointer;
    }

    .page-btn.active {
        background: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
    }

    .page-btn:disabled {
        opacity: 0.4;
        cursor: not-allowed;
    }

    /* --- カメラ・ギャラリーボタン --- */
    .camera-upload-container input[type="file"],
    .file-upload-container input[type="file"] {
        display: none;
    }

    .camera-btn {
        display: inline-block;
        background-color: #4b4b4b;
        color: white;
        padding: 12px 24px;
        border-radius: 8px;
        cursor: pointer;
        font-weight: bold;
        font-size: 1rem;
        transition: background 0.3s, transform 0.1s;
        border: none;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        text-align: center;
    }

    .camera-btn:active {
        transform: translateY(2px);
        box-shadow: none;
        background-color: #333;
    }

    .camera-icon {
        margin-right: 8px;
        font-size: 1.2rem;
    }

    #file-name-preview {
        display: block;
        padding: 5px;
    }

    .gallery-btn {
        display: inline-block;
        background-color: #007bff;
        color: white;
        padding: 12px 24px;
        border-radius: 8px;
        cursor: pointer;
        font-weight: bold;
        font-size: 1rem;
        transition: all 0.3s;
        border: none;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        text-align: center;
        min-width: 200px;
    }

    .gallery-btn:hover {
        background-color: #0056b3;
    }

    .gallery-btn:active {
        transform: translateY(2px);
        box-shadow: none;
    }

    .gallery-icon {
        margin-right: 8px;
    }

    .file-name-label {
        font-size: 0.8rem;
        color: #666;
        margin-top: 5px;
        height: 1.2em;
    }

    @media screen and (min-width: 769px) {
        label[for="file-input"] {
            display: none !important;
        }
    }

    /* --- 検索窓 --- */
    .search-box-container {
        margin-bottom: 15px;
        position: relative;
    }

    .search-input {
        width: 100%;
        box-sizing: border-box;
        padding: 12px 16px 12px 40px;
        font-size: 16px;
        border: 1px solid #ccc;
        border-radius: 8px;
        box-shadow: inset 0 1px 3px rgba(0, 0, 0, 0.05);
        transition: border-color 0.2s, box-shadow 0.2s;
    }

    .search-input:focus {
        border-color: #007bff;
        box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.15);
        outline: none;
    }

    .search-icon {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: #888;
        font-size: 1.1rem;
        pointer-events: none;
    }

    /* --- タブレット・スマホ共通（900px以下） --- */
    @media (max-width: 900px) {
        .board-grid {
            grid-template-columns: 1fr !important;
        }
    }

    /* --- スマホ（640px以下） --- */
    @media (max-width: 640px) {
        .memo-container {
            padding: 12px 10px !important;
            border: none;
            box-shadow: none;
            margin: 0;
            overflow-x: hidden;
        }

        .memo-header h2 {
            font-size: 1.2rem;
        }

        .memo-toolbar {
            display: grid;
            grid-template-columns: 1fr;
            gap: 8px;
        }

        .memo-toolbar .create-btn-green {
            width: 100%;
            box-sizing: border-box;
        }

        .memo-toolbar .view-switch-bar {
            display: grid;
            grid-template-columns: 1fr 1fr;
            width: 100%;
            box-sizing: border-box;
        }

        .memo-toolbar .view-tab-btn {
            width: 100%;
            padding: 8px 6px;
            font-size: 0.82rem;
        }

        /* リスト表示時のカード内見切れ完全防止（非表示カードはそのまま隠す） */
        body.view-mode-list .memo-card:not([style*="display: none"]) {
            display: flex;
            flex-direction: column;
            align-items: stretch;
            gap: 6px;
            padding: 10px 12px;
            box-sizing: border-box;
            width: 100%;
            overflow: hidden;
        }

        body.view-mode-list .card-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            width: 100%;
            min-width: 0;
        }

        body.view-mode-list .card-title {
            flex: 1 1 auto;
            min-width: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            font-size: 0.9rem;
        }

        body.view-mode-list .pin-badge-btn,
        body.view-mode-list .pin-sub-btn {
            flex: 0 0 auto;
            white-space: nowrap;
        }

        body.view-mode-list .card-meta {
            display: block;
            width: 100%;
            margin-top: 0;
            font-size: 0.72rem;
            text-align: right;
            white-space: nowrap;
        }

        .pagination-bar {
            justify-content: center;
        }
    }
</style>
<script>
    window.switchMemoView = function (mode) {
        const normalizedMode = (mode === 'list') ? 'list' : 'board';
        const isList = (normalizedMode === 'list');

        document.body.classList.add('dark-memo-theme');
        document.body.classList.toggle('view-mode-list', isList);

        const listBtn = document.getElementById('btn-view-list');
        const boardBtn = document.getElementById('btn-view-board');
        if (listBtn) listBtn.classList.toggle('active', isList);
        if (boardBtn) boardBtn.classList.toggle('active', !isList);

        try {
            localStorage.setItem('rikemol_memo_view', normalizedMode);
        } catch (e) { }
    };

    function applyInitialMemoViewOnce() {
        if (document.body.dataset.memoViewInitialized === '1') return;
        document.body.dataset.memoViewInitialized = '1';

        let savedMode = null;
        try {
            savedMode = localStorage.getItem('rikemol_memo_view');
        } catch (e) { }

        const fallbackMode = (window.innerWidth <= 768) ? 'list' : 'board';
        window.switchMemoView(savedMode || fallbackMode);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', applyInitialMemoViewOnce, { once: true });
    } else {
        applyInitialMemoViewOnce();
    }

window.applyMemoTheme = function (theme) {
        const isLight = (theme === 'light');
        document.body.classList.toggle('light-memo-theme', isLight);
        document.body.classList.toggle('dark-memo-theme', !isLight);

        const btn = document.getElementById('btn-theme-toggle');
        if (btn) {
            btn.textContent = isLight ? '🌙 ダークモード' : '☀️ ライトモード';
        }

        try {
            localStorage.setItem('rikemol_memo_theme', isLight ? 'light' : 'dark');
        } catch (e) { }
    };

    window.toggleMemoTheme = function () {
        const nextTheme = document.body.classList.contains('light-memo-theme') ? 'dark' : 'light';
        window.applyMemoTheme(nextTheme);
    };

    window.addEventListener('load', () => {
        let savedMode = null;
        let savedTheme = 'dark';
        try {
            savedMode = localStorage.getItem('rikemol_memo_view');
            savedTheme = localStorage.getItem('rikemol_memo_theme') || 'dark';
        } catch (e) { }
        if (savedMode) {
            window.switchMemoView(savedMode);
        }
        window.applyMemoTheme(savedTheme);
    }, { once: true });F
</script>
<div id="upload-overlay">
    <div class="spinner"></div>
    <div style="margin-top:10px;">データを保存中...</div>
    <div class="progress-bar-wrap"
        style="width: 80%; max-width: 300px; background: #444; height: 12px; border-radius: 6px; overflow: hidden; margin: 15px 0;">
        <div id="overlay-progress-bar" style="width: 0%; height: 100%; background: #28a745; transition: width 0.3s;">
        </div>
    </div>
</div>

<div class="memo-container">
    <div class="memo-header">
        <h2 style="margin: 0;">📝 メモ管理</h2>
        <span class="user-pill-dark">
            User: <?= htmlspecialchars($display_user) ?>
        </span>
    </div>

    <div class="memo-toolbar">
        <?php if ($current_action !== 'new' && $current_action !== 'edit'): ?>
            <a href="index.php?page=memo&action=new" class="toolbar-action-btn create-btn-green">＋ 新規作成</a>
            <div class="view-switch-bar">
                <button type="button" id="btn-view-list" class="view-tab-btn" onclick="switchMemoView('list')">≡
                    リスト表示</button>
                <button type="button" id="btn-view-board" class="view-tab-btn active" onclick="switchMemoView('board')">▦
                    ボード表示</button>
            </div>
            <button type="button" id="btn-theme-toggle" class="list-btn-dark" onclick="toggleMemoTheme()">☀️ ライトモード</button>
        <?php endif; ?>
        <?php if ($display_user === 'guest'): ?>
            <form action="index.php?page=memo&action=set_guest_name" method="POST"
                style="margin-left: auto; display: flex; gap: 5px;">
                <input type="text" name="guest_name" value="<?= htmlspecialchars($_SESSION['guest_name'] ?? '') ?>"
                    placeholder="名前を入力" style="padding: 6px; border: 1px solid #ccc; border-radius: 4px; width: 120px;">
                <button type="submit"
                    style="padding: 6px 10px; background:#007bff; color:#fff; border:none; border-radius:4px; cursor:pointer;">適用</button>
            </form>
        <?php endif; ?>
    </div>

    <h4 id="download-warning" style="color:red;font-size:9px; display:none;">
        ※ダウンロード機能について、現在、スマホアプリとして「ホーム画面に追加」からアプリをインストールした場合は、デフォルトでは、PDF、Excelダウンロードができないです。スマホの設定から本アプリを選び、デフォルトで開くを選び、ブラウザ内を選択することでダウンロード可能です。
    </h4>
    <div style="margin-top: 30px; padding-top: 15px; border-top: 1px solid #eee;">
        <a href="index.php?page=home" style="text-decoration: none; color: #007bff; font-weight: bold;">🏠 ホーム画面へ戻る</a>
    </div>

    <?php if ($current_action === 'new' || $current_action === 'edit'): ?>
        <div style="margin-bottom: 14px;">
            <a href="index.php?page=memo&action=list"
                style="text-decoration: none; display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 6px; background: #1e293b; color: #e2e8f0; border: 1px solid #334155; font-size: 0.85rem; font-weight: bold;">
                ← メモ一覧へ戻る
            </a>
        </div>
        <form id="memo-form" method="post" action="index.php?page=memo" enctype="multipart/form-data">
            <input type="hidden" name="id" id="memo-id-input" value="<?= htmlspecialchars($current_id ?? '') ?>">
            <input type="hidden" name="image_path" value="<?= htmlspecialchars($memo['image_path'] ?? ''); ?>">
            <input type="hidden" name="id" id="memo-id-input" value="<?= htmlspecialchars($current_id ?? '') ?>">
            <?php
            // 安全に YYYY-MM-DD 形式に変換
            $formattedDate = "";
            if (!empty($targetDate)) {
                $formattedDate = date('Y-m-d', strtotime($targetDate));
            }
            ?>
            <div class="mb-3">
                <label class="form-label">予定日</label>
                <input type="date" name="event_date" id="event_date" value="<?= htmlspecialchars($formattedDate) ?>">
            </div>

            <div class="pin-status-area" style="margin-bottom: 15px;">
                <?php
                // 新規作成時は $memo 自体が null なので isset で判定
                $isPinned = (isset($memo['is_pinned']) && $memo['is_pinned'] == 1);
                $m_id = $memo['id'] ?? null;
                ?>
                <?php if ($m_id): ?>
                    <a href="index.php?page=memo&action=toggle_pin_from_edit&id=<?= htmlspecialchars($m_id) ?>"
                        class="pin-toggle-btn"
                        style="text-decoration: none; display: inline-flex; align-items: center; gap: 5px; padding: 5px 12px; border-radius: 4px; background-color: <?= $isPinned ? '#ffeeba' : '#f8f9fa' ?>; border: 1px solid <?= $isPinned ? '#ffe8a1' : '#ddd' ?>; color: #212529;"
                        title="<?= $isPinned ? 'ピン留めを外す' : 'ピン留めする' ?>">
                        <span style="font-size: 1.2rem;"><?= $isPinned ? '📌' : '📍' ?></span>
                        <span style="font-size: 0.9rem; font-weight: bold;"><?= $isPinned ? 'ピン留め中' : 'ピン留めする' ?></span>
                    </a>
                <?php else: ?>
                    <small style="color: #888;">※ピン留めは保存後に設定できます</small>
                <?php endif; ?>
            </div>

            <?php if ($isGuestMode): ?>
                <div
                    style="background: #fff5f5; padding: 12px; border: 1px solid #d9534f; border-radius: 5px; margin-bottom: 15px;">
                    <label style="color: #d9534f; font-weight: bold; font-size: 0.9rem;">⚠️ ゲストモード：保存時に署名が必要です</label>
                    <input type="text" name="guest_name" placeholder="お名前"
                        style="width: 100%; margin-top: 5px; padding: 8px; border: 1px solid #ccc;">
                </div>
            <?php endif; ?>

            <div
                style="background: #f9f9f9; padding: 15px; border-radius: 5px; margin-bottom: 15px; border: 1px solid #eee;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                    <span style="font-weight: bold; color: #555; font-size: 0.9rem;">本文内容</span>
                    <!-- ★ Google風の枠なしマイクアイコンボタン -->
                    <button type="button" id="memoMicBtn" onclick="toggleMemoSpeech()" title="音声入力"
                        style="background: transparent; border: none; padding: 6px; cursor: pointer; display: flex; align-items: center; justify-content: center; border-radius: 50%; transition: background 0.2s;">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#5f6368" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"></path>
                            <path d="M19 10v1a7 7 0 0 1-14 0v-1"></path>
                            <line x1="12" y1="19" x2="12" y2="23"></line>
                            <line x1="8" y1="23" x2="16" y2="23"></line>
                        </svg>
                    </button>
                </div>
                <textarea name="content" id="memo-content"
                    style="height: 400px; padding: 15px; border: 1px solid #ccc; border-radius: 5px; line-height: 1.6; resize: vertical;"
                    placeholder="内容を入力してください..."><?= htmlspecialchars($content ?? $memo['content'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
            </div>
            <script>
                let recognitionInstance = null;
                let isUserStopped = true;

                function toggleMemoSpeech() {
                    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;

                    if (!SpeechRecognition) {
                        alert("お使いのブラウザは音声認識に対応していません。Google Chrome等をご利用ください。");
                        return;
                    }

                    const textarea = document.querySelector('textarea');
                    const micBtn = document.getElementById('micBtn');
                    const micIconSvg = micBtn ? micBtn.querySelector('svg') : null;

                    if (!isUserStopped) {
                        isUserStopped = true;
                        if (recognitionInstance) {
                            recognitionInstance.stop();
                        }
                        resetButtonUI();
                        return;
                    }

                    isUserStopped = false;
                    const recognition = new SpeechRecognition();
                    recognitionInstance = recognition;

                    recognition.lang = 'ja-JP';
                    recognition.interimResults = true;
                    recognition.continuous = true;

                    // 既にテキストエリアにある文章をベースにする
                    let committedText = textarea.value;
                    if (committedText && !committedText.endsWith('\n') && !committedText.endsWith(' ')) {
                        committedText += '\n';
                    }

                    // スマホでの重複を防ぐため、前回処理した結果のインデックスを記憶する変数
                    let lastProcessedIndex = 0;

                    recognition.onstart = function () {
                        setRedButtonUI();
                    };

                    recognition.onresult = function (event) {
                        let interimTranscript = '';
                        let newFinalTranscript = '';

                        // スマホは results 全体が毎回新しく送られてくることがあるため、
                        // event.resultIndex から最後までを安全に処理する
                        for (let i = event.resultIndex; i < event.results.length; ++i) {
                            let transcript = event.results[i][0].transcript;
                            if (event.results[i].isFinal) {
                                newFinalTranscript += transcript;
                            } else {
                                interimTranscript += transcript;
                            }
                        }

                        // 新しく確定したテキストがある場合のみベースに追加
                        if (newFinalTranscript) {
                            committedText += newFinalTranscript + '\n';
                        }

                        // 確定済みテキスト ＋ 現在認識中の仮テキストを表示
                        textarea.value = committedText + interimTranscript;
                        textarea.dispatchEvent(new Event('input', { bubbles: true }));
                    };

                    recognition.onerror = function (event) {
                        console.error("音声認識エラー: ", event.error);
                    };

                    recognition.onend = function () {
                        if (!isUserStopped) {
                            try {
                                recognition.start();
                                return;
                            } catch (e) {
                                console.error("再起動エラー:", e);
                            }
                        }
                        resetButtonUI();
                    };

                    function setRedButtonUI() {
                        if (micBtn) micBtn.style.background = '#fce8e6';
                        if (micIconSvg) micIconSvg.setAttribute('stroke', '#ea4335');
                    }

                    function resetButtonUI() {
                        if (micBtn) micBtn.style.background = 'transparent';
                        if (micIconSvg) micIconSvg.setAttribute('stroke', '#5f6368');
                    }

                    try {
                        setRedButtonUI();
                        recognition.start();
                    } catch (e) {
                        console.error("起動失敗:", e);
                        resetButtonUI();
                    }
                }

                function startQuickSpeech() {
                    toggleMemoSpeech();
                }
            </script>

            <div style="margin-bottom: 15px; padding: 10px; border: 1px dashed #ccc; border-radius: 5px; background: #fff;">
                <p style="color: #d9534f; font-size: 0.9em; font-weight: bold;">
                    ※１ユーザの写真の保存容量は５１２メガとなります。
                </p>
                <label style="display: block; font-weight: bold; margin-bottom: 5px;">📸 写真を添付 (PDFにも反映されます)</label>
                <div class="file-upload-container" style="margin-top: 10px;">
                    <label for="file-input-gallery" class="gallery-btn">
                        <span class="gallery-icon">📁</span> ギャラリーから画像を選択
                        <!-- capture属性を外すことで、ライブラリ選択を優先させます -->
                        <input type="file" name="memo_image" id="file-input-gallery" accept="image/*">
                    </label>
                    <div id="gallery-name-preview" class="file-name-label"></div>
                </div>
                <br>
                <div class="camera-upload-container">
                    <label for="file-input" class="camera-btn">
                        <span class="camera-icon">📸</span> カメラを起動して撮影
                        <input type="file" name="memo_image" id="file-input" accept="image/*" capture="environment">
                    </label>
                    <div id="file-name-preview" style="font-size: 0.8rem; color: #666; margin-top: 5px;"></div>
                    <label for="ai-scan-input" class="camera-btn" <span class="camera-icon">📸</span> レシート分析GO
                        <input type="file" id="ai-scan-input" accept="image/*" capture="environment" style="display:none;">
                    </label>
                </div>
                <div style="width: 100%; background: #eee; height: 8px; border-radius: 4px; margin-top: 10px;">
                    <?php $p_val = $percent ?? 0; ?>
                    <div id="storage-progress-bar"
                        style="width: <?= (int) $p_val ?>%; background: #28a745; height: 100%; border-radius: 4px;"></div>
                </div>
                <small style="color: #666;">使用量: <?= $current_mb ?? 0 ?>MB / <?= $max_mb ?? 512 ?>MB</small>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <div style="display: flex; gap: 10px;">
                    <!-- 保存ボタン付近への実装例 -->
                    <?php if (isset($isGoogleAuthenticated) && $isGoogleAuthenticated === true): ?>
                        <div style="margin-bottom: 10px;">
                            <label>
                                <input type="checkbox" name="google_sync" value="1">
                                Googleカレンダーに同期
                            </label>
                        </div>
                    <?php endif; ?>
                    <button type="submit" id="save-btn" class="btn btn-primary">💾 保存して更新</button>
                    <button type="submit" name="pdf_export" formtarget="_blank"
                        style="padding: 12px 15px; background: #6c757d; color: #fff; border: none; border-radius: 5px; cursor: pointer;">PDF出力</button>
                    <button type="button" id="excel-btn-trigger" name="excel_download" formtarget="_blank"
                        style="padding: 12px 15px; background: #28a745; color: #fff; border: none; border-radius: 5px; cursor: pointer;">Excel出力</button>
                </div>
                <?php if (!empty($current_id)): ?>
                    <button type="submit" name="delete" onclick="return confirm('削除してもよろしいですか？')"
                        style="color: #dc3545; background: none; border: none; text-decoration: underline; cursor: pointer;">🗑️
                        削除</button>
                <?php endif; ?>
            </div>

            <?php if (!empty($memo['image_path'])): ?>
                <div class="image-preview-container" id="image-wrapper">
                    <?php
                    $owner = $memo['username'] ?? $display_user;
                    $safeFolder = (!preg_match('/^[a-zA-Z0-9\._-]+$/', $owner)) ? 'u_' . substr(md5($owner), 0, 12) : $owner;

                    // パス混入を防ぐため、現在のディレクトリ構造に合わせて調整してください
                    $projectRoot = "/sample"; // 本番環境に合わせて空文字 "" または "/test" に変更
                    $imgUrl = $projectRoot . "/app/data/user_memos/" . htmlspecialchars($safeFolder) . "/images/" . htmlspecialchars($memo['image_path']);
                    ?>
                    <button type="button" class="delete-image-btn" title="サーバーから物理削除"
                        onclick="deleteImageFromServer('<?= htmlspecialchars($current_id) ?>')">×</button>
                    <img src="<?= $imgUrl ?>" class="memo-image" title="クリックで拡大"
                        style="max-width: 200px; border-radius: 8px; cursor: pointer;">
                </div>
            <?php endif; ?>
        </form>
    <?php else: ?>
        <!-- 検索窓 -->
        <div class="search-box-container">
            <span class="search-icon">🔍</span>
            <input type="text" id="memo-search" class="search-input" placeholder="キーワードを入力してメモを絞り込み...">
        </div>
        <div style="background: #0f172a; border: 1px solid #1e293b; border-radius: 12px; padding: 12px; overflow: hidden;">
            <?php
            $pinnedList = [];
            $recentList = [];
            $ideaList = [];
            $generalList = [];

            $nowTs = time();
            $recentWindowSec = 48 * 3600;

            foreach (($memoList ?? []) as $m) {
                $plainTitle = strip_tags($m['display_title_html'] ?? '');

                $isRecentMemo = !empty($m['is_recent']);
                if (!$isRecentMemo) {
                    $dateCandidate = $m['time'] ?? $m['updated_at'] ?? $m['create_date'] ?? '';
                    if ($dateCandidate !== '') {
                        $ts = strtotime((string) $dateCandidate);
                        if ($ts !== false && ($nowTs - $ts) >= 0 && ($nowTs - $ts) <= $recentWindowSec) {
                            $isRecentMemo = true;
                        }
                    }
                }

                if (!empty($m['is_pinned'])) {
                    $pinnedList[] = $m;
                } elseif (preg_match('/(アイデア|構想|案|備忘|企画|#idea)/iu', $plainTitle)) {
                    $ideaList[] = $m;
                } elseif ($isRecentMemo) {
                    $recentList[] = $m;
                } else {
                    $generalList[] = $m;
                }
            }

            $boardCols = [
                ['key' => 'pinned', 'label' => '📌 ピン留め（固定中）', 'items' => $pinnedList, 'pinnedClass' => ' is-pinned'],
                ['key' => 'recent', 'label' => '🕒 最近のメモ', 'items' => $recentList, 'pinnedClass' => ''],
                ['key' => 'general', 'label' => '📁 一般メモ', 'items' => $generalList, 'pinnedClass' => ''],
                ['key' => 'idea', 'label' => '💡 アイデア・備忘録', 'items' => $ideaList, 'pinnedClass' => ''],
            ];
            ?>
            <div id="memo-board-view" class="board-grid">
                <?php foreach ($boardCols as $col):
                    $colKey = $col['key'];
                    ?>
                    <section class="board-col" data-col="<?= htmlspecialchars($colKey) ?>"
                        ondragover="handleBoardDragOver(event)" ondragleave="handleBoardDragLeave(event)"
                        ondrop="handleBoardDrop(event, '<?= htmlspecialchars($colKey) ?>')">
                        <div class="board-col-header">
                            <span><?= $col['label'] ?></span>
                            <span class="col-count"><?= count($col['items']) ?></span>
                        </div>
                        <?php foreach ($col['items'] as $m):
                            $mid = htmlspecialchars((string) $m['id']);
                            $titleHtml = $m['display_title_html'] ?? '無題のメモ';
                            ?>
                            <div class="memo-card<?= $col['pinnedClass'] ?>" draggable="true" data-id="<?= $mid ?>"
                                ondragstart="handleCardDragStart(event)" ondragend="handleCardDragEnd(event)">
                                <div class="card-top">
                                    <a href="index.php?page=memo&action=edit&id=<?= $mid ?>" class="card-title">
                                        <?= $titleHtml ?>
                                    </a>
                                    <?php if ($colKey === 'pinned'): ?>
                                        <a href="index.php?page=memo&action=toggle_pin&id=<?= $mid ?>" class="pin-badge-btn">★
                                            固定</a>
                                    <?php else: ?>
                                        <a href="index.php?page=memo&action=toggle_pin&id=<?= $mid ?>" class="pin-sub-btn"
                                            title="ピン留め">📍</a>
                                    <?php endif; ?>
                                </div>
                                <div class="card-meta"><?= htmlspecialchars($m['time'] ?? '') ?></div>
                            </div>
                        <?php endforeach; ?>
                    </section>
                <?php endforeach; ?>
            </div>
        </div>
        <div id="memo-pagination-bar" class="pagination-bar">
            <span id="memo-page-info">表示中: -</span>
            <div id="memo-page-buttons" class="pagination-controls"></div>
        </div>
    <?php endif; ?>

    <?php if (!empty($memo['id'])): ?>
        <input type="hidden" name="memo_id" value="<?= htmlspecialchars((string) $memo['id']) ?>">

        <div class="alert alert-info">
            <p>このメモを誰かに共有しますか？</p>
            <form action="index.php?page=generate_share_url" method="POST">
                <input type="hidden" name="memo_id" value="<?= htmlspecialchars((string) $memo['id']) ?>">
                <button type="submit" class="btn btn-sm btn-info">24H限定の共有URLを発行</button>
            </form>
        </div>
    <?php endif; ?>
    <!-- <?php if (!empty($memo['id'])): ?>
        <div class="alert alert-info">
            <p>このメモを誰かに共有しますか？</p>

            <form action="index.php?page=memo&action=generate_share_url" method="POST">
                <input type="hidden" name="memo_id" value="<?= htmlspecialchars((string) $memo['id']) ?>">

                <div class="mb-3">
                    <label for="share_duration" class="form-label small">有効期限を選択:</label>
                    <select name="share_duration" id="share_duration" class="form-select form-select-sm">
                        <option value="1h">1時間限定</option>
                        <option value="24h" selected>24時間限定</option>
                        <option value="permanent">無期限</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-sm btn-info">共有URLを発行</button>
            </form>
        </div>
    <?php endif; ?> -->

    <div style="margin-top: 30px; padding-top: 15px; border-top: 1px solid #eee;">
        <a href="index.php?page=home" style="text-decoration: none; color: #007bff; font-weight: bold;">🏠 ホーム画面へ戻る</a>
    </div>
</div>

<div id="imageModal" onclick="this.style.display='none'">
    <img class="modal-content" id="imgFull">
</div>

<script>
    /**
     * Excelボタンが押された時だけ、formtargetとactionをセットして強制送信する
     */
    const excelBtn = document.getElementById('excel-btn-trigger');
    if (excelBtn) {
        excelBtn.addEventListener('click', function () {
            const form = document.getElementById('memo-form');

            // 現在の設定をバックアップ
            const originalAction = form.action;
            const originalTarget = form.target;

            // Excel出力専用の設定を一時的にセット
            form.action = "index.php?page=memo&action=excel_download";
            form.target = "_blank";

            // 既存のフォームにあるJSバリデーション等を無視して強制送信
            // これにより、event.preventDefault() の影響を受けずにPHPへ飛びます
            HTMLFormElement.prototype.submit.call(form);

            // 送信後、元の「保存用」の設定に戻しておく
            setTimeout(() => {
                form.action = originalAction;
                form.target = originalTarget;
            }, 500);
        });
    }

    /**
     * サーバー側の物理ファイルとDBレコード(image_path)を即座に削除する
     */
    function deleteImageFromServer(memoId) {
        if (!memoId) return;
        if (!confirm('画像をサーバーから完全に削除しますか？')) return;
        const formData = new FormData();
        formData.append('id', memoId);
        fetch('index.php?page=memo&action=delete_image', {
            method: 'POST',
            body: formData
        })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    const wrapper = document.getElementById('image-wrapper');
                    if (wrapper) wrapper.remove();
                    alert('画像を削除しました。');
                } else {
                    alert('削除に失敗しました: ' + (data.message || 'Unknown error'));
                }
            });
    }

    document.addEventListener('DOMContentLoaded', function () {
        console.log("JS Loaded");

        // 要素の取得
        const memoContent = document.getElementById('memo-content');
        const form = document.getElementById('memo-form');
        const saveBtn = document.getElementById('save-btn');
        const overlay = document.getElementById('upload-overlay');
        const overlayBar = document.getElementById('overlay-progress-bar');
        const fileInput = document.getElementById('file-input-gallery');
        const cameraInput = document.getElementById('file-input'); // 修正: idを合わせました
        const searchInput = document.getElementById('memo-search');
        const listBody = document.getElementById('memo-list-body');
        const aiScanInput = document.getElementById('ai-scan-input');

        // 1. PWA警告表示
        const ua = navigator.userAgent.toLowerCase();
        const isMobile = /iphone|ipad|ipod|android/.test(ua);
        const isStandalone = window.navigator.standalone || window.matchMedia('(display-mode: standalone)').matches;
        if (isMobile && isStandalone && document.getElementById('download-warning')) {
            document.getElementById('download-warning').style.display = 'block';
        }

        // 2. 下書き復元
        const savedDraft = localStorage.getItem('draft_memo');
        if (savedDraft && memoContent && !memoContent.value) {
            memoContent.value = savedDraft;
        }

        // 3. 検索窓の処理
        if (searchInput) {
            const cards = document.querySelectorAll('.memo-card');
            searchInput.addEventListener('input', function (e) {
                const query = e.target.value.toLowerCase().trim();
                cards.forEach(card => {
                    const titleEl = card.querySelector('.card-title');
                    const metaEl = card.querySelector('.card-meta');
                    const text = ((titleEl ? titleEl.textContent : '') + ' ' + (metaEl ? metaEl.textContent : '')).toLowerCase();
                    card.style.display = (!query || text.includes(query)) ? '' : 'none';
                });

                document.querySelectorAll('.board-col').forEach(col => {
                    const visibleInCol = Array.from(col.querySelectorAll('.memo-card'))
                        .filter(c => c.style.display !== 'none').length;
                    const badge = col.querySelector('.col-count');
                    if (badge) badge.textContent = String(visibleInCol);
                });
            });
        }

        function switchMemoView(mode) {
            const isList = (mode === 'list');
            document.body.classList.toggle('view-mode-list', isList);
            document.getElementById('btn-view-list')?.classList.toggle('active', isList);
            document.getElementById('btn-view-board')?.classList.toggle('active', !isList);
            localStorage.setItem('rikemol_memo_view', mode);
        }

        document.addEventListener('DOMContentLoaded', () => {
            document.body.classList.add('dark-memo-theme');
            const savedMode = localStorage.getItem('rikemol_memo_view') || (window.innerWidth <= 768 ? 'list' : 'board');
            switchMemoView(savedMode);
        });

        let currentDraggedCard = null;

        function handleCardDragStart(e) {
            currentDraggedCard = e.currentTarget;
            currentDraggedCard.classList.add('dragging');
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', currentDraggedCard.dataset.id || '');
        }

        function handleCardDragEnd() {
            if (currentDraggedCard) currentDraggedCard.classList.remove('dragging');
            currentDraggedCard = null;
            document.querySelectorAll('.board-col.drag-over').forEach(el => el.classList.remove('drag-over'));
        }

        function handleBoardDragOver(e) {
            e.preventDefault();
            e.dataTransfer.dropEffect = 'move';
            e.currentTarget?.classList.add('drag-over');
        }

        function handleBoardDragLeave(e) {
            e.currentTarget?.classList.remove('drag-over');
        }

        function handleBoardDrop(e, targetCol) {
            e.preventDefault();
            const colEl = e.currentTarget;
            colEl?.classList.remove('drag-over');

            const memoId = e.dataTransfer.getData('text/plain') || currentDraggedCard?.dataset.id;
            const cardEl = document.querySelector(`.memo-card[data-id="${CSS.escape(memoId || '')}"]`);
            if (!memoId || !cardEl || !colEl) return;

            cardEl.classList.toggle('is-pinned', targetCol === 'pinned');
            colEl.appendChild(cardEl);
            refreshBoardCounts();

            if (targetCol === 'pinned') {
                const body = new FormData();
                body.append('id', memoId);
                body.append('column', targetCol);
                body.append('is_pinned', '1');

                fetch('index.php?page=memo&action=move_column', { method: 'POST', body })
                    .then(res => {
                        if (!res.ok) {
                            location.href = `index.php?page=memo&action=toggle_pin&id=${encodeURIComponent(memoId)}`;
                        }
                    })
                    .catch(() => {
                        location.href = `index.php?page=memo&action=toggle_pin&id=${encodeURIComponent(memoId)}`;
                    });
            }
        }

        function refreshBoardCounts() {
            document.querySelectorAll('.board-col').forEach(col => {
                const count = col.querySelectorAll('.memo-card').length;
                const badge = col.querySelector('.col-count');
                if (badge) badge.textContent = String(count);
            });
        }

        // 4. 内容変更時に保存
        if (memoContent) {
            memoContent.addEventListener('input', function (e) {
                localStorage.setItem('draft_memo', e.target.value);
            });
        }

        // 5. フォーム送信処理
        if (form && saveBtn) {
            form.addEventListener('submit', async function (e) {
                if (e.submitter && (e.submitter.name === 'pdf_export' || e.submitter.name === 'delete')) return;
                e.preventDefault();
                overlay.style.display = 'flex';
                saveBtn.disabled = true;

                let p = 0;
                const interval = setInterval(() => { if (p < 90) p += 5; if (overlayBar) overlayBar.style.width = p + '%'; }, 100);
                const formData = new FormData(form);

                if ((fileInput?.files?.length > 0) || (cameraInput?.files?.length > 0)) {
                    const file = (fileInput?.files?.[0]) || (cameraInput?.files?.[0]);
                    if (file.type.startsWith('image/')) {
                        try {
                            const resizedImageBlob = await resizeImage(file, 1200, 1200);
                            formData.set('memo_image', resizedImageBlob, 'resized_image.png');
                        } catch (err) { console.error(err); }
                    }
                }

                // 修正後の送信処理ブロック
                fetch(form.action, { method: 'POST', body: formData })
                    .then(async response => {
                        if (!response.ok) throw new Error('Network response was not ok');

                        // 1. バーを100%にする
                        clearInterval(interval);
                        if (overlayBar) overlayBar.style.width = '100%';

                        // 2. オーバーレイのテキストを書き換える
                        // overlay-overlay 内の 2番目の div (「データを保存中...」の部分) を対象にする
                        const loadingText = overlay.querySelector('div:nth-child(2)');
                        if (loadingText) {
                            loadingText.textContent = '保存しました！';
                            loadingText.style.color = '#28a745'; // 緑色にして成功感を出す
                            loadingText.style.fontWeight = 'bold';
                        }

                        // 3. 0.8秒待ってからリロード
                        localStorage.removeItem('draft_memo');
                        setTimeout(() => {
                            location.reload();
                        }, 800);
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('保存に失敗しました。');
                        overlay.style.display = 'none'; // エラー時は閉じる
                        saveBtn.disabled = false;
                    });
            });
        }

        // 7. 画像リサイズ & モーダル処理
        function resizeImage(file, maxWidth, maxHeight) {
            return new Promise((resolve) => {
                const reader = new FileReader();
                reader.readAsDataURL(file);
                reader.onload = function (event) {
                    const img = new Image();
                    img.src = event.target.result;
                    img.onload = function () {
                        let w = img.width, h = img.height;
                        if (w > h) { if (w > maxWidth) { h *= maxWidth / w; w = maxWidth; } }
                        else { if (h > maxHeight) { w *= maxHeight / h; h = maxHeight; } }
                        const canvas = document.createElement('canvas');
                        canvas.width = w; canvas.height = h;
                        canvas.getContext('2d').drawImage(img, 0, 0, w, h);
                        canvas.toBlob(resolve, 'image/png', 0.8);
                    };
                };
            });
        }

        const modal = document.getElementById('imageModal');
        document.querySelectorAll('.memo-image').forEach(img => {
            img.addEventListener('click', function () {
                document.getElementById('imgFull').src = this.src;
                modal.style.display = 'flex';
            });
        });
        window.addEventListener('keydown', (e) => { if (e.key === 'Escape') modal.style.display = 'none'; });
    });
</script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const aiScanInput = document.getElementById('ai-scan-input');
        const memoContent = document.getElementById('memo-content');

        if (memoContent) {
            memoContent.addEventListener('input', function (e) {
                localStorage.setItem('draft_memo', e.target.value);
            });
        }

        // 6. AIスキャン処理
        if (aiScanInput && memoContent) {
            aiScanInput.addEventListener('change', async function (e) {
                const file = e.target.files[0];
                if (!file) return;

                // 1. 解析開始：UIをロックして状態を表示
                const originalContent = memoContent.value;
                aiScanInput.disabled = true; // 連打防止
                memoContent.value = "【解析中... しばらくお待ちください】\n" + originalContent;

                const formData = new FormData();
                formData.append('receipt_image', file);

                try {
                    const response = await fetch('gemini_proxy.php', {
                        method: 'POST',
                        body: formData
                    });

                    // レスポンスをテキストとして取得
                    const resultText = await response.text();

                    // --- 429エラー（レート制限）の特別ハンドリング ---
                    if (response.status === 429) {
                        let waitSec = 30; // 30秒待機（無料枠の標準的な目安）
                        const countdownInterval = setInterval(() => {
                            memoContent.value = `【混雑中：あと ${waitSec} 秒で再試行可能】\n無料枠の上限に達しました。少し休ませてください。\n----------------\n\n${originalContent}`;
                            waitSec--;
                            if (waitSec < 0) {
                                clearInterval(countdownInterval);
                                memoContent.value = `【準備完了：再試行してください】\n----------------\n\n${originalContent}`;
                                aiScanInput.disabled = false;
                            }
                        }, 1000);
                        return; // ここで終了し、finallyでの解除をさせない
                    }

                    if (!response.ok) {
                        throw new Error(`サーバーエラー(HTTP ${response.status}): ${resultText}`);
                    }

                    // JSONパース
                    let data;
                    try {
                        data = JSON.parse(resultText);
                    } catch (parseError) {
                        throw new Error(`JSONパース失敗: ${resultText}`);
                    }

                    // Geminiからの応答チェック
                    if (data.candidates && data.candidates[0].content && data.candidates[0].content.parts[0].text) {
                        const aiText = data.candidates[0].content.parts[0].text;
                        // 成功：解析結果を挿入
                        memoContent.value = `--- 解析成功 ---\n${aiText}\n----------------\n\n${originalContent}`;
                    } else {
                        throw new Error("Geminiからの応答が空、またはエラー形式です: " + resultText);
                    }

                } catch (error) {
                    // 全てのエラーをテキストエリアに書き出す
                    console.error("Full Error:", error);
                    memoContent.value = `【デバッグ情報：解析に失敗しました】\n${error.message}\n----------------\n\n${originalContent}`;
                } finally {
                    // 429エラー以外の時は、すぐに入力をリセットして再開可能にする
                    // ※429の時はタイマー側で解除するため、ここでは条件分岐が必要な場合もありますが、
                    // シンプルに一度リセットする形にしています。
                    if (!aiScanInput.disabled || !memoContent.value.includes('混雑中')) {
                        aiScanInput.disabled = false;
                        aiScanInput.value = '';
                    }
                }
            });
        }
    });

    /**
     * セッションを維持したままファイルをダウンロードする関数
     */
    async function secureDownload(event, fileName) {
        const isPWA = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone;
        if (!isPWA) return; // PWAでなければ通常動作

        event.preventDefault();
        const url = event.currentTarget.href;
        const btn = event.currentTarget;
        const originalContent = btn.innerHTML;

        try {
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> 生成中...';
            btn.style.pointerEvents = 'none';

            // credentials: 'include' によりログインCookieを強制送信
            const response = await fetch(url, { credentials: 'include' });
            if (!response.ok) throw new Error('サーバーエラー');

            const blob = await response.blob();
            if (blob.size < 500) throw new Error('データが空です（セッション切れの可能性）');

            const blobUrl = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = blobUrl;
            a.download = fileName;
            document.body.appendChild(a);
            a.click();

            setTimeout(() => {
                document.body.removeChild(a);
                window.URL.revokeObjectURL(blobUrl);
            }, 1000);

        } catch (err) {
            alert('ダウンロードに失敗しました: ' + err.message);
        } finally {
            btn.innerHTML = originalContent;
            btn.style.pointerEvents = 'auto';
        }
    }

    // 既存のボタンにイベントを適用（Excel/PDF）
    document.querySelectorAll('a[href*="action=export"]').forEach(a => {
        a.addEventListener('click', (e) => secureDownload(e, 'memo_export.xlsx'));
    });
    document.querySelectorAll('a[href*="action=pdf"]').forEach(a => {
        a.addEventListener('click', (e) => secureDownload(e, 'memo.pdf'));
    });
</script>
<script>
    document.addEventListener('keydown', function (event) {
        // Ctrl + S または Command + S (Mac用) を検知
        if ((event.ctrlKey || event.metaKey) && event.key === 's') {
            event.preventDefault(); // ブラウザの標準保存ダイアログを抑制

            // 1. 保存ボタン（送信ボタン）を取得する
            // ※実際のボタンのidかclass、またはtype属性に合わせて指定してください
            const saveButton = document.getElementById('save-button') || document.querySelector('input[type="submit"]') || document.querySelector('button[type="submit"]');

            if (saveButton) {
                // 2. ボタンを擬似的にクリックして、既存の保存処理（ローカルストレージ削除など）を発火させる
                saveButton.click();
            } else {
                // ボタンが見つからない場合のフォールバックとして従来の処理を残す
                const form = document.getElementById('memo-form');
                if (form) {
                    form.submit();
                }
            }
        }
    });
    const MEMO_PAGE_SIZE = 10;
    let currentMemoPage = 1;

    function getMatchedCards() {
        const query = (document.getElementById('memo-search')?.value || '').toLowerCase().trim();
        return Array.from(document.querySelectorAll('.memo-card')).filter(card => {
            if (!query) return true;
            const titleEl = card.querySelector('.card-title');
            const metaEl = card.querySelector('.card-meta');
            const text = ((titleEl ? titleEl.textContent : '') + ' ' + (metaEl ? metaEl.textContent : '')).toLowerCase();
            return text.includes(query);
        });
    }

    function renderMemoPagination(page = 1) {
        const cols = Array.from(document.querySelectorAll('.board-col'));
        if (!cols.length) return;

        const query = (document.getElementById('memo-search')?.value || '').toLowerCase().trim();
        let maxColItems = 0;

        const colMatchedMap = new Map();
        cols.forEach(col => {
            const matched = Array.from(col.querySelectorAll('.memo-card')).filter(card => {
                if (!query) return true;
                const titleEl = card.querySelector('.card-title');
                const metaEl = card.querySelector('.card-meta');
                const text = ((titleEl ? titleEl.textContent : '') + ' ' + (metaEl ? metaEl.textContent : '')).toLowerCase();
                return text.includes(query);
            });
            colMatchedMap.set(col, matched);
            if (matched.length > maxColItems) maxColItems = matched.length;

            const badge = col.querySelector('.col-count');
            if (badge) badge.textContent = String(matched.length);
        });

        const totalPages = Math.max(1, Math.ceil(maxColItems / MEMO_PAGE_SIZE));
        currentMemoPage = Math.min(Math.max(1, page), totalPages);

        const startIdx = (currentMemoPage - 1) * MEMO_PAGE_SIZE;
        const endIdx = startIdx + MEMO_PAGE_SIZE;

        cols.forEach(col => {
            const allCards = Array.from(col.querySelectorAll('.memo-card'));
            const matchedSet = new Set(colMatchedMap.get(col) || []);
            const pageSlice = new Set((colMatchedMap.get(col) || []).slice(startIdx, endIdx));

            allCards.forEach(card => {
                card.style.display = (matchedSet.has(card) && pageSlice.has(card)) ? '' : 'none';
            });
        });

        const infoEl = document.getElementById('memo-page-info');
        if (infoEl) {
            infoEl.textContent = `ページ ${currentMemoPage} / ${totalPages}（各列 最大${MEMO_PAGE_SIZE}件表示）`;
        }

        const btnWrap = document.getElementById('memo-page-buttons');
        if (btnWrap) {
            btnWrap.innerHTML = '';

            const prevBtn = document.createElement('button');
            prevBtn.type = 'button';
            prevBtn.className = 'page-btn';
            prevBtn.textContent = '‹ 前へ';
            prevBtn.disabled = currentMemoPage <= 1;
            prevBtn.onclick = () => renderMemoPagination(currentMemoPage - 1);
            btnWrap.appendChild(prevBtn);

            const addPageBtn = (p, label = null) => {
                const numBtn = document.createElement('button');
                numBtn.type = 'button';
                numBtn.className = 'page-btn' + (p === currentMemoPage ? ' active' : '');
                numBtn.textContent = label ?? String(p);
                numBtn.onclick = () => {
                    renderMemoPagination(p);
                    document.getElementById('memo-board-view')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                };
                btnWrap.appendChild(numBtn);
            };

            const addEllipsis = () => {
                const dots = document.createElement('span');
                dots.className = 'page-ellipsis';
                dots.textContent = '…';
                btnWrap.appendChild(dots);
            };

            const delta = 2;
            const rangeStart = Math.max(2, currentMemoPage - delta);
            const rangeEnd = Math.min(totalPages - 1, currentMemoPage + delta);

            if (totalPages >= 1) {
                addPageBtn(1);
            }
            if (rangeStart > 2) {
                addEllipsis();
            }
            for (let p = rangeStart; p <= rangeEnd; p++) {
                addPageBtn(p);
            }
            if (rangeEnd < totalPages - 1) {
                addEllipsis();
            }
            if (totalPages > 1) {
                addPageBtn(totalPages);
            }

            const nextBtn = document.createElement('button');
            nextBtn.type = 'button';
            nextBtn.className = 'page-btn';
            nextBtn.textContent = '次へ ›';
            nextBtn.disabled = currentMemoPage >= totalPages;
            nextBtn.onclick = () => renderMemoPagination(currentMemoPage + 1);
            btnWrap.appendChild(nextBtn);
        }
    }

    function initMemoPagination() {
        const searchEl = document.getElementById('memo-search');
        if (searchEl && !searchEl.dataset.paginationBound) {
            searchEl.dataset.paginationBound = '1';
            searchEl.addEventListener('input', function () {
                renderMemoPagination(1);
            });
        }
        renderMemoPagination(1);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initMemoPagination);
    } else {
        initMemoPagination();
    }

    // PC・タブレット・スマホ共通のボードカード ドラッグ移動（Pointer Events）
    (function initUniversalBoardDrag() {
        let dragState = null;
        let suppressClickUntil = 0;

        function refreshBoardCounts() {
            document.querySelectorAll('.board-col').forEach(col => {
                const count = col.querySelectorAll('.memo-card').length;
                const badge = col.querySelector('.col-count');
                if (badge) badge.textContent = String(count);
            });
        }

        function isBoardDragEnabled() {
            return !document.body.classList.contains('view-mode-list');
        }

        function clearDragOverStyles() {
            document.querySelectorAll('.board-col.drag-over').forEach(el => el.classList.remove('drag-over'));
        }

        function findDropColumnAt(clientX, clientY) {
            const cols = Array.from(document.querySelectorAll('.board-col'));
            for (const col of cols) {
                const rect = col.getBoundingClientRect();
                if (
                    clientX >= rect.left &&
                    clientX <= rect.right &&
                    clientY >= rect.top &&
                    clientY <= rect.bottom
                ) {
                    return col;
                }
            }
            return null;
        }

        function commitCardMove(cardEl, targetColEl, originColEl, originNextEl, wasPinned) {
            const memoId = cardEl.dataset.id || '';
            const targetCol = targetColEl.dataset.col || '';
            if (!memoId || originColEl === targetColEl) return;

            if (targetCol === 'pinned') {
                cardEl.dataset.moving = '1';
                cardEl.classList.add('is-moving');
                cardEl.classList.add('is-pinned');
                targetColEl.appendChild(cardEl);
                refreshBoardCounts();

                const body = new FormData();
                body.append('id', memoId);
                body.append('column', targetCol);
                body.append('is_pinned', '1');

                fetch('index.php?page=memo&action=move_column', { method: 'POST', body })
                    .then(async res => {
                        if (!res.ok) throw new Error('HTTP ' + res.status);
                        const text = await res.text();
                        try {
                            const json = JSON.parse(text);
                            if (json && json.status === 'error') {
                                throw new Error(json.message || 'Server error');
                            }
                        } catch (_) {
                            // JSON以外の200系応答も成功扱い
                        }
                    })
                    .catch(err => {
                        console.error('move_column failed:', err);
                        cardEl.classList.toggle('is-pinned', wasPinned);
                        if (originColEl) {
                            if (originNextEl && originNextEl.parentNode === originColEl) {
                                originColEl.insertBefore(cardEl, originNextEl);
                            } else {
                                originColEl.appendChild(cardEl);
                            }
                        }
                        refreshBoardCounts();
                        alert('移動の保存に失敗したため元に戻しました。');
                    })
                    .finally(() => {
                        delete cardEl.dataset.moving;
                        cardEl.classList.remove('is-moving');
                        if (typeof renderMemoPagination === 'function') {
                            renderMemoPagination(currentMemoPage);
                        }
                    });
            } else {
                targetColEl.appendChild(cardEl);
                refreshBoardCounts();
                if (typeof renderMemoPagination === 'function') {
                    renderMemoPagination(currentMemoPage);
                }
            }
        }

        document.addEventListener('pointerdown', function (e) {
            if (!isBoardDragEnabled()) return;
            if (e.button !== undefined && e.button !== 0 && e.pointerType === 'mouse') return;

            const card = e.target.closest('.memo-card');
            if (!card || card.dataset.moving === '1') return;

            const originCol = card.closest('.board-col');
            if (!originCol) return;

            dragState = {
                pointerId: e.pointerId,
                card: card,
                originCol: originCol,
                originNext: card.nextElementSibling,
                wasPinned: card.classList.contains('is-pinned'),
                startX: e.clientX,
                startY: e.clientY,
                active: false,
                hoverCol: null
            };
        });

        document.addEventListener('pointermove', function (e) {
            if (!dragState || e.pointerId !== dragState.pointerId) return;

            const dx = e.clientX - dragState.startX;
            const dy = e.clientY - dragState.startY;
            const distance = Math.hypot(dx, dy);

            if (!dragState.active && distance >= 8) {
                dragState.active = true;
                dragState.card.classList.add('dragging');
                try {
                    dragState.card.setPointerCapture(e.pointerId);
                } catch (_) { }
            }

            if (!dragState.active) return;

            if (e.pointerType !== 'mouse') {
                e.preventDefault();
            }

            dragState.card.style.transform = `translate(${dx}px, ${dy}px)`;

            const overCol = findDropColumnAt(e.clientX, e.clientY);
            if (overCol !== dragState.hoverCol) {
                clearDragOverStyles();
                dragState.hoverCol = overCol;
                if (overCol) {
                    overCol.classList.add('drag-over');
                }
            }
        }, { passive: false });

        function finishPointerDrag(e, cancelled) {
            if (!dragState || e.pointerId !== dragState.pointerId) return;

            const state = dragState;
            dragState = null;

            state.card.classList.remove('dragging');
            state.card.style.transform = '';
            clearDragOverStyles();

            try {
                if (state.card.hasPointerCapture(e.pointerId)) {
                    state.card.releasePointerCapture(e.pointerId);
                }
            } catch (_) { }

            if (!state.active) return;

            suppressClickUntil = Date.now() + 350;

            if (!cancelled) {
                const dropCol = findDropColumnAt(e.clientX, e.clientY) || state.hoverCol;
                if (dropCol) {
                    commitCardMove(state.card, dropCol, state.originCol, state.originNext, state.wasPinned);
                }
            }
        }

        document.addEventListener('pointerup', function (e) {
            finishPointerDrag(e, false);
        });

        document.addEventListener('pointercancel', function (e) {
            finishPointerDrag(e, true);
        });

        document.addEventListener('click', function (e) {
            if (Date.now() < suppressClickUntil) {
                const link = e.target.closest('.memo-card a');
                if (link) {
                    e.preventDefault();
                    e.stopPropagation();
                }
            }
        }, true);
    })();
</script>