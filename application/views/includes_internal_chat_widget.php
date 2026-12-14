<?php
$icwUserId = (int) sessPenggunaId();
if ($icwUserId <= 0) {
    return;
}
$icwIsAdmin = isAdmin() ? 1 : 0;
?>
<style>
#icw-root {
    position: fixed;
    right: 20px;
    bottom: 20px;
    z-index: 1045;
    font-family: 'Inter', 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
    font-size: 13px;
    color: #1e293b;
}
#icw-root * { box-sizing: border-box; }

/* Floating Launcher Button */
#icw-launcher {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    padding: 11px 18px;
    border: none;
    border-radius: 999px;
    background: linear-gradient(135deg, #0f172a 0%, #1d4ed8 100%);
    color: #ffffff;
    font-weight: 600;
    font-size: 14px;
    letter-spacing: 0.2px;
    cursor: pointer;
    box-shadow: 0 10px 26px rgba(29, 78, 216, 0.35), 0 2px 6px rgba(15, 23, 42, 0.2);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
#icw-launcher:hover {
    transform: translateY(-2px);
    box-shadow: 0 14px 32px rgba(29, 78, 216, 0.45), 0 4px 10px rgba(15, 23, 42, 0.25);
}
#icw-launcher .icw-badge {
    display: none;
    min-width: 20px;
    height: 20px;
    padding: 0 6px;
    border-radius: 999px;
    background: #ef4444;
    color: #fff;
    font-size: 11px;
    font-weight: 700;
    line-height: 20px;
    text-align: center;
}
#icw-launcher .icw-badge.show { display: inline-block; }

/* Expanded Panel */
#icw-panel {
    display: none;
    flex-direction: column;
    width: 820px;
    height: 560px;
    max-width: calc(100vw - 28px);
    max-height: calc(100vh - 70px);
    background: #ffffff;
    border-radius: 16px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 24px 60px rgba(15, 23, 42, 0.24), 0 4px 16px rgba(15, 23, 42, 0.1);
    overflow: hidden;
    position: relative;
}
#icw-panel.open { display: flex; }
#icw-panel.icw-max {
    width: 94vw;
    height: 88vh;
    max-width: 1360px;
    max-height: 92vh;
}

/* Top Bar */
.icw-topbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 14px;
    background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);
    color: #fff;
    flex-shrink: 0;
}
.icw-topbar-title {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 700;
    font-size: 14px;
}
.icw-topbar-actions {
    display: flex;
    align-items: center;
    gap: 6px;
}
.icw-top-btn {
    border: none;
    background: rgba(255, 255, 255, 0.14);
    color: #fff;
    border-radius: 8px;
    padding: 5px 10px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: background 0.15s;
}
.icw-top-btn:hover { background: rgba(255, 255, 255, 0.26); }
.icw-top-btn.icw-btn-primary {
    background: #10b981;
    color: #fff;
}
.icw-top-btn.icw-btn-primary:hover { background: #059669; }

/* Main 2-Pane Body */
.icw-body {
    display: flex;
    flex: 1;
    min-height: 0;
    overflow: hidden;
}

/* Left Sidebar */
.icw-sidebar {
    width: 280px;
    flex-shrink: 0;
    border-right: 1px solid #e2e8f0;
    display: flex;
    flex-direction: column;
    background: #f8fafc;
}
.icw-tabs {
    display: flex;
    padding: 8px 8px 0;
    gap: 4px;
    border-bottom: 1px solid #e2e8f0;
    background: #fff;
}
.icw-tab {
    flex: 1;
    border: none;
    background: transparent;
    padding: 8px 6px;
    font-size: 12px;
    font-weight: 600;
    color: #64748b;
    border-bottom: 2px solid transparent;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
}
.icw-tab.active {
    color: #1d4ed8;
    border-bottom-color: #1d4ed8;
}
.icw-tab-badge {
    background: #ef4444;
    color: #fff;
    font-size: 10px;
    font-weight: 700;
    padding: 1px 5px;
    border-radius: 999px;
    display: none;
}
.icw-tab-badge.show { display: inline-block; }

.icw-sidebar-tools {
    padding: 8px;
    background: #fff;
    border-bottom: 1px solid #e2e8f0;
}
.icw-search-input {
    width: 100%;
    padding: 6px 10px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 12px;
    outline: none;
    background: #f8fafc;
}
.icw-search-input:focus {
    border-color: #2563eb;
    background: #fff;
}
.icw-status-pills {
    display: flex;
    gap: 4px;
    margin-top: 6px;
}
.icw-pill {
    flex: 1;
    border: 1px solid #cbd5e1;
    background: #fff;
    color: #475569;
    border-radius: 999px;
    padding: 3px 6px;
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
    text-align: center;
}
.icw-pill.active {
    background: #1d4ed8;
    border-color: #1d4ed8;
    color: #fff;
}

.icw-room-list {
    flex: 1;
    overflow-y: auto;
    padding: 6px;
}
.icw-room-item {
    display: flex;
    align-items: flex-start;
    gap: 9px;
    padding: 9px 10px;
    border-radius: 10px;
    cursor: pointer;
    transition: background 0.15s;
    margin-bottom: 3px;
}
.icw-room-item:hover { background: #e2e8f0; }
.icw-room-item.active {
    background: #dbeafe;
}
.icw-avatar {
    width: 34px;
    height: 34px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 12px;
    color: #fff;
    flex-shrink: 0;
}
.icw-avatar.div { background: linear-gradient(135deg, #2563eb, #1e40af); }
.icw-avatar.proj-ongoing { background: linear-gradient(135deg, #10b981, #047857); }
.icw-avatar.proj-finished { background: linear-gradient(135deg, #64748b, #475569); }

.icw-room-meta {
    flex: 1;
    min-width: 0;
}
.icw-room-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 4px;
}
.icw-room-name {
    font-weight: 600;
    font-size: 12.5px;
    color: #0f172a;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.icw-room-time {
    font-size: 10px;
    color: #64748b;
    flex-shrink: 0;
}
.icw-room-tags {
    display: flex;
    align-items: center;
    gap: 4px;
    margin-top: 2px;
    flex-wrap: wrap;
}
.icw-tag {
    font-size: 9.5px;
    font-weight: 600;
    padding: 1px 5px;
    border-radius: 4px;
    background: #e2e8f0;
    color: #334155;
}
.icw-tag.ongoing { background: #dcfce7; color: #166534; }
.icw-tag.finished { background: #e2e8f0; color: #475569; }
.icw-tag.ref { background: #fef3c7; color: #92400e; }

.icw-room-bottom {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
    margin-top: 3px;
}
.icw-room-preview {
    font-size: 11.5px;
    color: #64748b;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.icw-unread {
    min-width: 18px;
    height: 18px;
    padding: 0 5px;
    border-radius: 999px;
    background: #2563eb;
    color: #fff;
    font-size: 10px;
    font-weight: 700;
    line-height: 18px;
    text-align: center;
    flex-shrink: 0;
}

/* Right Main Pane */
.icw-main {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    background: #f1f5f9;
    position: relative;
}
.icw-empty-state {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    padding: 24px;
    color: #64748b;
}
.icw-empty-state i {
    font-size: 38px;
    color: #94a3b8;
    margin-bottom: 10px;
}

.icw-chat-header {
    display: none;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 10px 14px;
    background: #ffffff;
    border-bottom: 1px solid #e2e8f0;
    flex-shrink: 0;
}
.icw-chat-header.show { display: flex; }
.icw-chat-header-info {
    min-width: 0;
    flex: 1;
}
.icw-chat-title {
    font-weight: 700;
    font-size: 13.5px;
    color: #0f172a;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.icw-chat-sub {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 11px;
    color: #64748b;
    margin-top: 2px;
    flex-wrap: wrap;
}
.icw-ref-link {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 1px 6px;
    border-radius: 4px;
    background: #eff6ff;
    color: #1d4ed8 !important;
    font-weight: 600;
    text-decoration: none !important;
    font-size: 11px;
}
.icw-ref-link:hover { background: #dbeafe; }

.icw-chat-header-actions {
    display: flex;
    align-items: center;
    gap: 5px;
    flex-shrink: 0;
}
.icw-hdr-btn {
    border: 1px solid #cbd5e1;
    background: #fff;
    color: #334155;
    border-radius: 7px;
    padding: 5px 8px;
    font-size: 11.5px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}
.icw-hdr-btn:hover { background: #f1f5f9; }
.icw-hdr-btn.btn-finish { border-color: #10b981; color: #047857; background: #ecfdf5; }
.icw-hdr-btn.btn-reopen { border-color: #2563eb; color: #1d4ed8; background: #eff6ff; }

/* Finished Banner */
.icw-finished-banner {
    display: none;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 7px 12px;
    background: #fef3c7;
    color: #92400e;
    font-size: 11.5px;
    border-bottom: 1px solid #fde68a;
}
.icw-finished-banner.show { display: flex; }

/* Messages Area */
.icw-messages {
    display: none;
    flex: 1;
    overflow-y: auto;
    padding: 12px 14px;
    flex-direction: column;
    gap: 8px;
}
.icw-messages.show { display: flex; }

.icw-sys-msg {
    align-self: center;
    background: #e2e8f0;
    color: #475569;
    font-size: 11px;
    padding: 3px 10px;
    border-radius: 999px;
    max-width: 90%;
    text-align: center;
}
.icw-msg-row {
    display: flex;
    flex-direction: column;
    max-width: 82%;
    position: relative;
}
.icw-msg-row.mine { align-self: flex-end; align-items: flex-end; }
.icw-msg-row.other { align-self: flex-start; align-items: flex-start; }

.icw-msg-sender {
    font-size: 11px;
    font-weight: 600;
    color: #475569;
    margin-bottom: 2px;
    padding: 0 4px;
}
.icw-bubble-wrap {
    display: flex;
    align-items: center;
    gap: 4px;
}
.icw-msg-row.mine .icw-bubble-wrap { flex-direction: row-reverse; }

.icw-bubble {
    padding: 8px 11px;
    border-radius: 12px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05);
    word-break: break-word;
    line-height: 1.42;
    transition: box-shadow 0.25s, background 0.25s;
}
.icw-msg-row.mine .icw-bubble {
    background: #dbeafe;
    border-color: #bfdbfe;
    color: #0f172a;
}
.icw-msg-row.icw-highlight .icw-bubble {
    box-shadow: 0 0 0 3px #f59e0b;
    background: #fef9c3;
}

.icw-msg-actions {
    opacity: 0;
    display: flex;
    gap: 3px;
    transition: opacity 0.15s;
}
.icw-msg-row:hover .icw-msg-actions { opacity: 1; }
.icw-act-btn {
    width: 24px;
    height: 24px;
    border-radius: 6px;
    border: 1px solid #cbd5e1;
    background: #fff;
    color: #475569;
    font-size: 11px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
.icw-act-btn:hover { background: #1d4ed8; color: #fff; border-color: #1d4ed8; }

.icw-forwarded-label {
    font-size: 10.5px;
    font-style: italic;
    color: #64748b;
    margin-bottom: 4px;
    display: flex;
    align-items: center;
    gap: 4px;
}
.icw-reply-quote {
    background: rgba(15, 23, 42, 0.06);
    border-left: 3px solid #2563eb;
    border-radius: 6px;
    padding: 4px 8px;
    margin-bottom: 6px;
    cursor: pointer;
    font-size: 11.5px;
}
.icw-reply-quote-sender {
    font-weight: 700;
    color: #1d4ed8;
    font-size: 11px;
}
.icw-reply-quote-text {
    color: #475569;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 280px;
}
.icw-msg-text {
    white-space: pre-wrap;
    font-size: 13px;
}
.icw-mention-chip {
    background: rgba(37, 99, 235, 0.14);
    color: #1d4ed8;
    font-weight: 600;
    padding: 0 4px;
    border-radius: 4px;
}
.icw-deleted-msg {
    font-style: italic;
    color: #64748b;
    font-size: 12px;
}
.icw-edited-tag {
    font-style: italic;
    margin-right: 4px;
    color: #64748b;
}
.icw-msg-time {
    font-size: 10px;
    color: #64748b;
    margin-top: 3px;
    text-align: right;
}

/* @Mention Autocomplete Popup */
.icw-composer-wrap {
    position: relative;
}
.icw-mention-popup {
    display: none;
    position: absolute;
    left: 10px;
    right: 10px;
    bottom: 100%;
    margin-bottom: 4px;
    max-height: 180px;
    overflow-y: auto;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    box-shadow: 0 10px 28px rgba(15, 23, 42, 0.18);
    z-index: 25;
}
.icw-mention-popup.show { display: block; }
.icw-mention-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 7px 10px;
    cursor: pointer;
    border-bottom: 1px solid #f1f5f9;
    font-size: 12px;
}
.icw-mention-item:hover, .icw-mention-item.active {
    background: #eff6ff;
    color: #1d4ed8;
}
.icw-edit-bar {
    display: none;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 6px 12px;
    background: #fef3c7;
    border-bottom: 1px solid #fde68a;
    font-size: 11.5px;
    color: #92400e;
}
.icw-edit-bar.show { display: flex; }

/* Ephemeral 24h Photo */
.icw-photo-bar {
    display: none;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 7px 12px;
    background: #f0fdf4;
    border-bottom: 1px solid #bbf7d0;
    font-size: 11.5px;
}
.icw-photo-bar.show { display: flex; }
.icw-photo-bar-left {
    display: flex;
    align-items: center;
    gap: 8px;
    min-width: 0;
}
.icw-photo-bar-thumb {
    width: 40px;
    height: 40px;
    border-radius: 6px;
    object-fit: cover;
    border: 1px solid #cbd5e1;
    flex-shrink: 0;
}
.icw-photo-wrap {
    margin-top: 6px;
    max-width: 280px;
}
.icw-photo-img {
    display: block;
    max-width: 100%;
    max-height: 220px;
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    cursor: pointer;
    object-fit: cover;
    background: #e2e8f0;
}
.icw-photo-note {
    font-size: 10px;
    color: #64748b;
    margin-top: 3px;
}
.icw-photo-expired {
    margin-top: 5px;
    padding: 5px 8px;
    border-radius: 7px;
    background: rgba(15, 23, 42, 0.06);
    color: #64748b;
    font-size: 11px;
    font-style: italic;
}

/* Google Drive Preview Card */
.icw-gdrive-card {
    margin-top: 6px;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    background: #f8fafc;
    overflow: hidden;
    max-width: 310px;
}
.icw-gdrive-thumb-wrap {
    width: 100%;
    max-height: 165px;
    overflow: hidden;
    background: #e2e8f0;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
}
.icw-gdrive-thumb {
    width: 100%;
    height: auto;
    max-height: 165px;
    object-fit: cover;
    display: block;
}
.icw-gdrive-body {
    padding: 8px 10px;
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.icw-gdrive-head {
    display: flex;
    align-items: center;
    gap: 8px;
}
.icw-gdrive-icon {
    width: 30px;
    height: 30px;
    border-radius: 7px;
    background: #e0f2fe;
    color: #0369a1;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    flex-shrink: 0;
}
.icw-gdrive-icon.folder { background: #fef3c7; color: #b45309; }
.icw-gdrive-icon.sheet { background: #dcfce7; color: #15803d; }
.icw-gdrive-icon.slide { background: #ffedd5; color: #c2410c; }
.icw-gdrive-title {
    font-weight: 600;
    font-size: 12px;
    color: #0f172a;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.icw-gdrive-kind {
    font-size: 10.5px;
    color: #64748b;
}
.icw-gdrive-btns {
    display: flex;
    gap: 6px;
}
.icw-gdrive-btn {
    flex: 1;
    border: 1px solid #cbd5e1;
    background: #fff;
    color: #1e293b !important;
    text-decoration: none !important;
    border-radius: 6px;
    padding: 4px 8px;
    font-size: 11px;
    font-weight: 600;
    text-align: center;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 4px;
}
.icw-gdrive-btn:hover { background: #eff6ff; border-color: #93c5fd; color: #1d4ed8 !important; }

/* Composer */
.icw-composer-wrap {
    display: none;
    flex-direction: column;
    background: #ffffff;
    border-top: 1px solid #e2e8f0;
    flex-shrink: 0;
}
.icw-composer-wrap.show { display: flex; }

.icw-reply-bar {
    display: none;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 6px 12px;
    background: #eff6ff;
    border-bottom: 1px solid #dbeafe;
    font-size: 11.5px;
}
.icw-reply-bar.show { display: flex; }

.icw-gdrive-bar {
    display: none;
    flex-direction: column;
    gap: 5px;
    padding: 8px 12px;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
}
.icw-gdrive-bar.show { display: flex; }
.icw-gdrive-bar input {
    width: 100%;
    padding: 5px 8px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    font-size: 12px;
}

.icw-composer {
    display: flex;
    align-items: flex-end;
    gap: 6px;
    padding: 8px 10px;
}
.icw-icon-btn {
    width: 36px;
    height: 36px;
    border-radius: 9px;
    border: 1px solid #cbd5e1;
    background: #f8fafc;
    color: #334155;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-size: 15px;
}
.icw-icon-btn:hover, .icw-icon-btn.active {
    background: #eff6ff;
    border-color: #2563eb;
    color: #1d4ed8;
}
.icw-input-msg {
    flex: 1;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    padding: 8px 10px;
    font-size: 13px;
    resize: none;
    max-height: 96px;
    min-height: 36px;
    line-height: 1.35;
    outline: none;
}
.icw-input-msg:focus { border-color: #2563eb; }
.icw-send-btn {
    height: 36px;
    padding: 0 14px;
    border: none;
    border-radius: 9px;
    background: #2563eb;
    color: #fff;
    font-weight: 600;
    font-size: 12.5px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    flex-shrink: 0;
}
.icw-send-btn:hover { background: #1d4ed8; }
.icw-send-btn:disabled { opacity: 0.6; cursor: not-allowed; }

/* Info Drawer */
.icw-drawer {
    display: none;
    position: absolute;
    top: 0;
    right: 0;
    bottom: 0;
    width: 280px;
    max-width: 100%;
    background: #fff;
    border-left: 1px solid #cbd5e1;
    box-shadow: -8px 0 24px rgba(15, 23, 42, 0.12);
    z-index: 15;
    flex-direction: column;
}
.icw-drawer.open { display: flex; }
.icw-drawer-head {
    padding: 10px 12px;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-weight: 700;
}
.icw-drawer-body {
    flex: 1;
    overflow-y: auto;
    padding: 10px 12px;
}

/* Overlays / Modals inside Panel */
.icw-overlay {
    display: none;
    position: absolute;
    inset: 0;
    background: rgba(15, 23, 42, 0.55);
    z-index: 30;
    align-items: center;
    justify-content: center;
    padding: 14px;
}
.icw-overlay.open { display: flex; }
.icw-modal {
    width: 100%;
    max-width: 500px;
    max-height: 92%;
    background: #fff;
    border-radius: 14px;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    box-shadow: 0 20px 50px rgba(15, 23, 42, 0.3);
}
.icw-modal.icw-modal-lg { max-width: 92%; height: 90%; }
.icw-modal-head {
    padding: 11px 14px;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-weight: 700;
    font-size: 13.5px;
}
.icw-modal-body {
    padding: 12px 14px;
    overflow-y: auto;
    flex: 1;
}
.icw-modal-foot {
    padding: 10px 14px;
    border-top: 1px solid #e2e8f0;
    display: flex;
    justify-content: flex-end;
    gap: 8px;
}
.icw-field { margin-bottom: 10px; }
.icw-field label {
    display: block;
    font-size: 11.5px;
    font-weight: 600;
    color: #334155;
    margin-bottom: 4px;
}
.icw-field input[type="text"],
.icw-field select,
.icw-field textarea {
    width: 100%;
    padding: 7px 9px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 12.5px;
    outline: none;
}
.icw-field input:focus, .icw-field select:focus, .icw-field textarea:focus {
    border-color: #2563eb;
}
.icw-check-list {
    max-height: 155px;
    overflow-y: auto;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    padding: 4px;
    background: #f8fafc;
}
.icw-check-item {
    display: flex;
    align-items: center;
    gap: 7px;
    padding: 5px 7px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 12px;
}
.icw-check-item:hover { background: #e2e8f0; }
.icw-ref-results {
    max-height: 130px;
    overflow-y: auto;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    margin-top: 4px;
    background: #fff;
}
.icw-ref-opt {
    padding: 6px 9px;
    font-size: 12px;
    cursor: pointer;
    border-bottom: 1px solid #f1f5f9;
}
.icw-ref-opt:hover { background: #eff6ff; color: #1d4ed8; }
.icw-btn-sec {
    border: 1px solid #cbd5e1;
    background: #fff;
    color: #334155;
    border-radius: 8px;
    padding: 6px 12px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}
.icw-btn-pri {
    border: none;
    background: #2563eb;
    color: #fff;
    border-radius: 8px;
    padding: 6px 14px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}
.icw-btn-pri:hover { background: #1d4ed8; }

@media (max-width: 720px) {
    #icw-root { right: 10px; bottom: 10px; }
    #icw-panel { width: calc(100vw - 20px); height: calc(100vh - 60px); }
    .icw-sidebar { width: 100%; }
    #icw-panel.icw-mobile-chat .icw-sidebar { display: none; }
    #icw-panel:not(.icw-mobile-chat) .icw-main { display: none; }
}
</style>

<div id="icw-root" data-user-id="<?= $icwUserId ?>" data-is-admin="<?= $icwIsAdmin ?>">
    <!-- Collapsed Floating Button -->
    <button type="button" id="icw-launcher" title="Buka Internal Chat">
        <i class="fas fa-comments"></i>
        <span>Chat</span>
        <span class="icw-badge" id="icw-badge">0</span>
    </button>

    <!-- Expanded Chat Panel -->
    <div id="icw-panel" aria-label="Internal Chat Panel">
        <div class="icw-topbar">
            <div class="icw-topbar-title">
                <i class="fas fa-comments"></i>
                <span>Internal Chat Office</span>
            </div>
            <div class="icw-topbar-actions">
                <button type="button" class="icw-top-btn icw-btn-primary" id="icw-btn-open-case">
                    <i class="fas fa-plus"></i> Open Case
                </button>
                <button type="button" class="icw-top-btn" id="icw-btn-open-div" title="Buat Grup Divisi Baru">
                    <i class="fas fa-users"></i> + Grup Divisi
                </button>
                <?php if ($icwIsAdmin): ?>
                <button type="button" class="icw-top-btn" id="icw-btn-links" title="Tautkan Akun Jabatan & Pribadi">
                    <i class="fas fa-link"></i> Akun
                </button>
                <?php endif; ?>
                <button type="button" class="icw-top-btn" id="icw-btn-max" title="Perbesar / Perkecil">
                    <i class="fas fa-expand-alt"></i>
                </button>
                <button type="button" class="icw-top-btn" id="icw-btn-min" title="Tutup">
                    <i class="fas fa-minus"></i>
                </button>
            </div>
        </div>

        <div class="icw-body">
            <!-- Left Sidebar -->
            <div class="icw-sidebar">
                <div class="icw-tabs">
                    <button type="button" class="icw-tab active" data-tab="project">
                        <i class="fas fa-briefcase"></i> Case / Project
                        <span class="icw-tab-badge" id="icw-tab-badge-project">0</span>
                    </button>
                    <button type="button" class="icw-tab" data-tab="division">
                        <i class="fas fa-building"></i> Divisi
                        <span class="icw-tab-badge" id="icw-tab-badge-division">0</span>
                    </button>
                </div>
                <div class="icw-sidebar-tools">
                    <input type="text" class="icw-search-input" id="icw-room-search" placeholder="Cari room / customer / PO...">
                    <div class="icw-status-pills" id="icw-status-pills">
                        <button type="button" class="icw-pill active" data-status="ongoing">On-going</button>
                        <button type="button" class="icw-pill" data-status="finished">Finish</button>
                        <button type="button" class="icw-pill" data-status="">Semua</button>
                    </div>
                </div>
                <div class="icw-room-list" id="icw-room-list"></div>
            </div>

            <!-- Right Main Chat Pane -->
            <div class="icw-main">
                <div class="icw-empty-state" id="icw-empty-state">
                    <i class="far fa-comments"></i>
                    <div style="font-weight:700;color:#334155;margin-bottom:4px;">Pilih Room Chat</div>
                    <div style="font-size:12px;max-width:280px;">Pilih grup divisi atau case project di sebelah kiri, atau klik <strong>+ Open Case</strong> untuk membuat room baru.</div>
                </div>

                <div class="icw-chat-header" id="icw-chat-header">
                    <button type="button" class="icw-hdr-btn d-md-none" id="icw-btn-back-list" title="Kembali"><i class="fas fa-arrow-left"></i></button>
                    <div class="icw-chat-header-info">
                        <div class="icw-chat-title" id="icw-active-title"></div>
                        <div class="icw-chat-sub" id="icw-active-sub"></div>
                    </div>
                    <div class="icw-chat-header-actions">
                        <button type="button" class="icw-hdr-btn" id="icw-btn-toggle-status" style="display:none;"></button>
                        <button type="button" class="icw-hdr-btn" id="icw-btn-info" title="Anggota & File GDrive">
                            <i class="fas fa-info-circle"></i> Info
                        </button>
                    </div>
                </div>

                <div class="icw-finished-banner" id="icw-finished-banner">
                    <span><i class="fas fa-archive"></i> Case berstatus <strong>Selesai</strong>. History tetap tersimpan.</span>
                    <button type="button" class="icw-hdr-btn btn-reopen" id="icw-btn-banner-reopen" style="padding:3px 8px;font-size:11px;">Buka Lagi</button>
                </div>

                <div class="icw-messages" id="icw-messages"></div>

                <div class="icw-composer-wrap" id="icw-composer-wrap">
                    <div class="icw-mention-popup" id="icw-mention-popup"></div>

                    <div class="icw-edit-bar" id="icw-edit-bar">
                        <div style="min-width:0;">
                            <div style="font-weight:700;"><i class="fas fa-pen"></i> Mengedit Pesan (maks. 1 jam)</div>
                            <div style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:360px;" id="icw-edit-bar-text"></div>
                        </div>
                        <button type="button" class="icw-act-btn" id="icw-edit-cancel" title="Batal Edit"><i class="fas fa-times"></i></button>
                    </div>

                    <div class="icw-reply-bar" id="icw-reply-bar">
                        <div style="min-width:0;">
                            <div style="font-weight:700;color:#1d4ed8;" id="icw-reply-bar-sender"></div>
                            <div style="color:#475569;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:360px;" id="icw-reply-bar-text"></div>
                        </div>
                        <button type="button" class="icw-act-btn" id="icw-reply-cancel" title="Batal Balas"><i class="fas fa-times"></i></button>
                    </div>

                    <div class="icw-gdrive-bar" id="icw-gdrive-bar">
                        <div style="display:flex;justify-content:space-between;align-items:center;font-size:11.5px;font-weight:600;color:#0369a1;">
                            <span><i class="fab fa-google-drive"></i> Lampirkan Link Google Drive</span>
                            <button type="button" class="icw-act-btn" id="icw-gdrive-cancel" title="Tutup"><i class="fas fa-times"></i></button>
                        </div>
                        <input type="text" id="icw-gdrive-url" placeholder="Tempel link https://drive.google.com/... atau docs.google.com/...">
                        <input type="text" id="icw-gdrive-title" placeholder="Keterangan / Nama File (opsional, misal: Penawaran RSUD Damai.pdf)">
                    </div>

                    <div class="icw-photo-bar" id="icw-photo-bar">
                        <div class="icw-photo-bar-left">
                            <img class="icw-photo-bar-thumb" id="icw-photo-bar-thumb" src="" alt="Preview">
                            <div style="min-width:0;">
                                <div style="font-weight:600;color:#166534;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:260px;" id="icw-photo-bar-name"></div>
                                <div style="font-size:10.5px;color:#15803d;"><i class="far fa-clock"></i> Foto otomatis terhapus setelah 24 jam</div>
                            </div>
                        </div>
                        <button type="button" class="icw-act-btn" id="icw-photo-cancel" title="Batal Foto"><i class="fas fa-times"></i></button>
                    </div>

                    <div class="icw-composer">
                        <input type="file" id="icw-photo-input" accept="image/jpeg,image/png,image/gif,image/webp" style="display:none;">
                        <button type="button" class="icw-icon-btn" id="icw-btn-photo" title="Kirim Foto (atau Ctrl+V paste foto — bertahan 24 jam)">
                            <i class="fas fa-image"></i>
                        </button>
                        <button type="button" class="icw-icon-btn" id="icw-btn-gdrive" title="Lampirkan Link Google Drive">
                            <i class="fab fa-google-drive"></i>
                        </button>
                        <textarea class="icw-input-msg" id="icw-input-msg" rows="1" placeholder="Tulis pesan, @tag, atau Ctrl+V paste foto..."></textarea>
                        <button type="button" class="icw-send-btn" id="icw-btn-send">
                            <i class="fas fa-paper-plane"></i> Kirim
                        </button>
                    </div>
                </div>

                <!-- Info & Files Drawer -->
                <div class="icw-drawer" id="icw-drawer">
                    <div class="icw-drawer-head">
                        <span>Info Room</span>
                        <button type="button" class="icw-act-btn" id="icw-drawer-close"><i class="fas fa-times"></i></button>
                    </div>
                    <div class="icw-tabs" style="padding-top:4px;">
                        <button type="button" class="icw-tab active" data-dtab="members">Anggota</button>
                        <button type="button" class="icw-tab" data-dtab="files">File GDrive</button>
                    </div>
                    <div class="icw-drawer-body" id="icw-drawer-body"></div>
                </div>
            </div>
        </div>

        <!-- Modal: Create Room (Open Case / Division) -->
        <div class="icw-overlay" id="icw-modal-create">
            <div class="icw-modal">
                <div class="icw-modal-head">
                    <span id="icw-create-heading"><i class="fas fa-plus-circle text-primary"></i> Open Case / Project Room</span>
                    <button type="button" class="icw-act-btn icw-close-overlay"><i class="fas fa-times"></i></button>
                </div>
                <div class="icw-modal-body">
                    <input type="hidden" id="icw-c-type" value="project">
                    <input type="hidden" id="icw-c-ref-id" value="">
                    <input type="hidden" id="icw-c-ref-label" value="">
                    <input type="hidden" id="icw-c-ref-url" value="">

                    <div id="icw-c-ref-section">
                        <div class="icw-field">
                            <label>Tarik Data Referensi (Opsional)</label>
                            <select id="icw-c-ref-type">
                                <option value="manual">Manual (Tanpa Referensi)</option>
                                <option value="task_proyek">Task &amp; Proyek</option>
                                <option value="purchase_order">Purchase Order (PO)</option>
                                <option value="pelanggan">Pelanggan / Rumah Sakit</option>
                                <option value="funnel">Funnel / Marketing Pipeline</option>
                                <option value="tiket">Tiket / Helpdesk</option>
                            </select>
                        </div>
                        <div class="icw-field" id="icw-c-ref-search-wrap" style="display:none;">
                            <label>Cari Data Referensi</label>
                            <input type="text" id="icw-c-ref-search" placeholder="Ketik nama customer, kode PO, judul task...">
                            <div class="icw-ref-results" id="icw-c-ref-results"></div>
                            <div id="icw-c-ref-picked" style="display:none;margin-top:5px;padding:5px 8px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:6px;font-size:11.5px;color:#1d4ed8;"></div>
                        </div>
                    </div>

                    <div class="icw-field">
                        <label>Judul Room <span style="color:#ef4444;">*</span></label>
                        <input type="text" id="icw-c-title" placeholder="Contoh: RSUD Damai Sejahtera - Penjualan Alat">
                    </div>

                    <div class="icw-field">
                        <label>Deskripsi Singkat (Opsional)</label>
                        <textarea id="icw-c-desc" rows="2" placeholder="Catatan singkat tentang case / tujuan room ini..."></textarea>
                    </div>

                    <div class="icw-field">
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">
                            <label style="margin:0;">Tambahkan Anggota (<span id="icw-c-member-count">0</span> dipilih)</label>
                            <button type="button" class="icw-btn-sec" id="icw-c-select-visible" style="padding:2px 7px;font-size:10.5px;">Pilih Semua Tampil</button>
                        </div>
                        <input type="text" id="icw-c-user-search" placeholder="Cari nama / jabatan / divisi karyawan..." style="margin-bottom:5px;">
                        <div class="icw-check-list" id="icw-c-user-list"></div>
                    </div>
                </div>
                <div class="icw-modal-foot">
                    <button type="button" class="icw-btn-sec icw-close-overlay">Batal</button>
                    <button type="button" class="icw-btn-pri" id="icw-c-submit">Buat Room</button>
                </div>
            </div>
        </div>

        <!-- Modal: Forward Message -->
        <div class="icw-overlay" id="icw-modal-forward">
            <div class="icw-modal">
                <div class="icw-modal-head">
                    <span><i class="fas fa-share text-primary"></i> Teruskan Pesan</span>
                    <button type="button" class="icw-act-btn icw-close-overlay"><i class="fas fa-times"></i></button>
                </div>
                <div class="icw-modal-body">
                    <div id="icw-fwd-preview" style="padding:8px 10px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;font-size:12px;margin-bottom:10px;color:#334155;"></div>
                    <div class="icw-field">
                        <label>Pilih Room Tujuan</label>
                        <input type="text" id="icw-fwd-search" placeholder="Cari room..." style="margin-bottom:5px;">
                        <div class="icw-check-list" id="icw-fwd-list" style="max-height:220px;"></div>
                    </div>
                </div>
                <div class="icw-modal-foot">
                    <button type="button" class="icw-btn-sec icw-close-overlay">Batal</button>
                    <button type="button" class="icw-btn-pri" id="icw-fwd-submit">Teruskan</button>
                </div>
            </div>
        </div>

        <!-- Modal: Link Akun Jabatan & Pribadi (Admin Only) -->
        <div class="icw-overlay" id="icw-modal-links">
            <div class="icw-modal">
                <div class="icw-modal-head">
                    <span><i class="fas fa-link text-primary"></i> Tautkan Akun Jabatan &amp; Pribadi</span>
                    <button type="button" class="icw-act-btn icw-close-overlay"><i class="fas fa-times"></i></button>
                </div>
                <div class="icw-modal-body">
                    <div style="font-size:11.5px;color:#475569;margin-bottom:10px;background:#eff6ff;padding:8px 10px;border-radius:8px;border:1px solid #bfdbfe;">
                        Akun yang ditautkan akan <strong>menyatu sebagai 1 orang</strong> di Internal Chat (room, unread, @tag WA, dan pemilihan anggota jadi sama).
                    </div>
                    <div class="icw-field">
                        <label>Akun Jabatan (misal: GA, Direktur, HRD, Finance)</label>
                        <select id="icw-link-jabatan"></select>
                    </div>
                    <div class="icw-field">
                        <label>Akun Pribadi (misal: Novemby Ardiansyah Putra)</label>
                        <select id="icw-link-pribadi"></select>
                    </div>
                    <button type="button" class="icw-btn-pri" id="icw-link-save" style="width:100%;margin-bottom:12px;">
                        <i class="fas fa-plus"></i> Tautkan Pasangan Akun
                    </button>
                    <div style="font-size:11px;font-weight:700;color:#64748b;margin-bottom:6px;">DAFTAR AKUN TERTAUT</div>
                    <div id="icw-link-list" style="max-height:190px;overflow-y:auto;"></div>
                </div>
                <div class="icw-modal-foot">
                    <button type="button" class="icw-btn-sec icw-close-overlay">Tutup</button>
                </div>
            </div>
        </div>

        <!-- Modal: Lightbox Foto Sementara -->
        <div class="icw-overlay" id="icw-modal-img">
            <div class="icw-modal icw-modal-lg">
                <div class="icw-modal-head">
                    <span><i class="fas fa-image text-primary"></i> Preview Foto (Bertahan 24 Jam)</span>
                    <button type="button" class="icw-act-btn icw-close-overlay"><i class="fas fa-times"></i></button>
                </div>
                <div class="icw-modal-body" style="display:flex;align-items:center;justify-content:center;background:#0f172a;padding:12px;">
                    <img id="icw-lightbox-img" src="" alt="Foto" style="max-width:100%;max-height:100%;border-radius:8px;object-fit:contain;">
                </div>
            </div>
        </div>

        <!-- Modal: Google Drive Preview -->
        <div class="icw-overlay" id="icw-modal-preview">
            <div class="icw-modal icw-modal-lg">
                <div class="icw-modal-head">
                    <span id="icw-prev-title" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:75%;">Preview Google Drive</span>
                    <div style="display:flex;gap:6px;align-items:center;">
                        <a href="#" target="_blank" rel="noopener noreferrer" id="icw-prev-ext" class="icw-btn-sec" style="text-decoration:none;padding:4px 9px;font-size:11.5px;">
                            <i class="fas fa-external-link-alt"></i> Buka di GDrive
                        </a>
                        <button type="button" class="icw-act-btn icw-close-overlay"><i class="fas fa-times"></i></button>
                    </div>
                </div>
                <div class="icw-modal-body" style="padding:0;background:#0f172a;">
                    <iframe id="icw-prev-iframe" src="about:blank" style="width:100%;height:100%;border:none;" allow="autoplay"></iframe>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    if (window.__icwInitialized) return;
    window.__icwInitialized = true;

    var BASE = (document.querySelector('base') && document.querySelector('base').href) || (window.location.origin + '/');
    if (BASE.slice(-1) !== '/') BASE += '/';
    var API = BASE + 'internal_chat/';

    var root = document.getElementById('icw-root');
    if (!root) return;
    var MY_ID = parseInt(root.getAttribute('data-user-id') || '0', 10);
    var IS_ADMIN = root.getAttribute('data-is-admin') === '1';

    var state = {
        isOpen: false,
        activeTab: 'project',
        statusFilter: 'ongoing',
        myLinkedIds: [MY_ID],
        serverOffsetSec: 0,
        rooms: [],
        activeRoomId: 0,
        activeRoom: null,
        roomMembers: [],
        canManage: false,
        messages: [],
        lastMsgId: 0,
        replyTo: null,
        editingMsg: null,
        pendingPhotoFile: null,
        pendingPhotoUrl: '',
        pendingMentions: [],
        mentionMatches: [],
        mentionActiveIdx: 0,
        mentionStartPos: -1,
        forwardMsg: null,
        allUsers: null,
        drawerTab: 'members',
        drawerData: null,
        pollMsgTimer: null,
        pollRoomTimer: null,
        pollBadgeTimer: null
    };

    function isMySender(senderId) {
        return state.myLinkedIds.indexOf(parseInt(senderId, 10)) !== -1;
    }

    function canModifyMsg(m) {
        if (!m || parseInt(m.is_system || 0, 10) === 1 || parseInt(m.is_deleted || 0, 10) === 1) return false;
        if (!isMySender(m.sender_id)) return false;
        if (!m.created_at) return false;
        var createdMs = Date.parse(String(m.created_at).replace(' ', 'T'));
        if (isNaN(createdMs)) return false;
        var nowSec = Math.floor(Date.now() / 1000) + state.serverOffsetSec;
        return (nowSec - Math.floor(createdMs / 1000)) <= 3600;
    }

    function esc(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function fmtTime(dt) {
        if (!dt) return '';
        var s = String(dt).replace(' ', 'T');
        var d = new Date(s);
        if (isNaN(d.getTime())) return String(dt).slice(11, 16);
        var now = new Date();
        var hh = ('0' + d.getHours()).slice(-2);
        var mm = ('0' + d.getMinutes()).slice(-2);
        if (d.toDateString() === now.toDateString()) return hh + ':' + mm;
        return ('0' + d.getDate()).slice(-2) + '/' + ('0' + (d.getMonth() + 1)).slice(-2) + ' ' + hh + ':' + mm;
    }

    function initials(name) {
        var parts = String(name || '?').trim().split(/\s+/);
        return ((parts[0] || '')[0] + (parts[1] ? parts[1][0] : '')).toUpperCase() || '?';
    }

    function refTypeBadge(rt) {
        var map = {
            task_proyek: 'Proyek',
            purchase_order: 'PO',
            pelanggan: 'Pelanggan',
            funnel: 'Funnel',
            tiket: 'Tiket'
        };
        return map[rt] || '';
    }

    function linkify(text) {
        var safe = esc(text);
        safe = safe.replace(/(https?:\/\/[^\s<]+)/g, function(url) {
            return '<a href="' + url + '" target="_blank" rel="noopener noreferrer" style="color:#1d4ed8;text-decoration:underline;">' + url + '</a>';
        });
        safe = safe.replace(/(^|\s)(@[A-Za-z0-9._-]+(?:\s+[A-Za-z0-9._-]+)?)/g, function(full, sp, tag) {
            return sp + '<span class="icw-mention-chip">' + tag + '</span>';
        });
        return safe;
    }

    function gdriveEmbedUrl(kind, fileId) {
        if (!fileId) return '';
        if (kind === 'doc') return 'https://docs.google.com/document/d/' + encodeURIComponent(fileId) + '/preview';
        if (kind === 'sheet') return 'https://docs.google.com/spreadsheets/d/' + encodeURIComponent(fileId) + '/preview';
        if (kind === 'slide') return 'https://docs.google.com/presentation/d/' + encodeURIComponent(fileId) + '/preview';
        if (kind === 'file') return 'https://drive.google.com/file/d/' + encodeURIComponent(fileId) + '/preview';
        return '';
    }

    function renderPhotoBlock(m) {
        var isExp = false;
        if (m.image_expires_at) {
            var expMs = Date.parse(String(m.image_expires_at).replace(' ', 'T'));
            var nowMs = Date.now() + (state.serverOffsetSec * 1000);
            if (!isNaN(expMs) && nowMs >= expMs) isExp = true;
        }
        if (m.image_path && !isExp) {
            var imgSrc = BASE + String(m.image_path).replace(/^\/+/, '');
            return '<div class="icw-photo-wrap">' +
                '<img class="icw-photo-img icw-open-lightbox" src="' + esc(imgSrc) + '" alt="Foto" onerror="this.parentNode.innerHTML=\'<div class=icw-photo-expired><i class=far\\ fa-clock></i> Foto telah dihapus otomatis (&gt; 24 jam)</div>\'">' +
                '<div class="icw-photo-note"><i class="far fa-clock"></i> Foto sementara • otomatis terhapus 24 jam</div>' +
            '</div>';
        }
        if (m.image_expires_at) {
            return '<div class="icw-photo-expired"><i class="far fa-clock"></i> Foto telah dihapus otomatis (&gt; 24 jam)</div>';
        }
        return '';
    }

    function renderGdriveCard(m) {
        if (!m.gdrive_url) return '';
        var kind = m.gdrive_kind || 'link';
        var fileId = m.gdrive_file_id || '';
        var title = m.gdrive_title || (kind === 'folder' ? 'Folder Google Drive' : 'Lampiran Google Drive');
        var kindLabelMap = {
            folder: 'Google Drive Folder',
            doc: 'Google Docs',
            sheet: 'Google Sheets',
            slide: 'Google Slides',
            file: 'Google Drive File',
            link: 'Google Drive Link'
        };
        var iconMap = {
            folder: 'fas fa-folder',
            doc: 'fas fa-file-word',
            sheet: 'fas fa-file-excel',
            slide: 'fas fa-file-powerpoint',
            file: 'fab fa-google-drive',
            link: 'fab fa-google-drive'
        };
        var previewUrl = gdriveEmbedUrl(kind, fileId);
        var thumbHtml = '';
        if (fileId && kind === 'file') {
            var thumbSrc = 'https://drive.google.com/thumbnail?id=' + encodeURIComponent(fileId) + '&sz=w400';
            thumbHtml = '<div class="icw-gdrive-thumb-wrap icw-do-preview" data-url="' + esc(previewUrl) + '" data-ext="' + esc(m.gdrive_url) + '" data-title="' + esc(title) + '">' +
                '<img class="icw-gdrive-thumb" src="' + thumbSrc + '" alt="Preview" onerror="this.parentNode.style.display=\'none\'">' +
                '</div>';
        }
        var prevBtn = previewUrl
            ? '<button type="button" class="icw-gdrive-btn icw-do-preview" data-url="' + esc(previewUrl) + '" data-ext="' + esc(m.gdrive_url) + '" data-title="' + esc(title) + '"><i class="fas fa-eye"></i> Preview</button>'
            : '';

        return '<div class="icw-gdrive-card">' +
            thumbHtml +
            '<div class="icw-gdrive-body">' +
                '<div class="icw-gdrive-head">' +
                    '<div class="icw-gdrive-icon ' + esc(kind) + '"><i class="' + (iconMap[kind] || 'fab fa-google-drive') + '"></i></div>' +
                    '<div style="min-width:0;flex:1;">' +
                        '<div class="icw-gdrive-title" title="' + esc(title) + '">' + esc(title) + '</div>' +
                        '<div class="icw-gdrive-kind">' + (kindLabelMap[kind] || 'Google Drive') + '</div>' +
                    '</div>' +
                '</div>' +
                '<div class="icw-gdrive-btns">' +
                    prevBtn +
                    '<a class="icw-gdrive-btn" href="' + esc(m.gdrive_url) + '" target="_blank" rel="noopener noreferrer"><i class="fas fa-external-link-alt"></i> Buka GDrive</a>' +
                '</div>' +
            '</div>' +
        '</div>';
    }

    function updateBadge(total) {
        var n = parseInt(total || 0, 10);
        var $b = $('#icw-badge');
        if (n > 0) {
            $b.text(n > 99 ? '99+' : n).addClass('show');
        } else {
            $b.text('0').removeClass('show');
        }
    }

    function fetchUnreadBadge() {
        if (document.visibilityState === 'hidden') return;
        $.getJSON(API + 'unread_count', function(res) {
            if (res && res.status === 'ok') updateBadge(res.total_unread);
        });
    }

    function loadRooms(silent) {
        $.getJSON(API + 'rooms', function(res) {
            if (!res || res.status !== 'ok') return;
            if (res.me && Array.isArray(res.me.linked_ids) && res.me.linked_ids.length) {
                state.myLinkedIds = res.me.linked_ids.map(function(x) { return parseInt(x, 10); });
            }
            state.rooms = res.rooms || [];
            updateBadge(res.total_unread);
            renderRoomList();
        });
    }

    function renderRoomList() {
        var q = ($('#icw-room-search').val() || '').trim().toLowerCase();
        var projUnread = 0, divUnread = 0;
        state.rooms.forEach(function(r) {
            var u = parseInt(r.unread_count || 0, 10);
            if (r.room_type === 'division') divUnread += u;
            else projUnread += u;
        });

        $('#icw-tab-badge-project').text(projUnread > 99 ? '99+' : projUnread).toggleClass('show', projUnread > 0);
        $('#icw-tab-badge-division').text(divUnread > 99 ? '99+' : divUnread).toggleClass('show', divUnread > 0);
        $('#icw-status-pills').toggle(state.activeTab === 'project');

        var filtered = state.rooms.filter(function(r) {
            if (r.room_type !== state.activeTab) return false;
            if (state.activeTab === 'project' && state.statusFilter && r.status !== state.statusFilter) return false;
            if (q) {
                var hay = ((r.title || '') + ' ' + (r.ref_label || '') + ' ' + (r.last_message_preview || '')).toLowerCase();
                if (hay.indexOf(q) === -1) return false;
            }
            return true;
        });

        var $list = $('#icw-room-list');
        if (!filtered.length) {
            $list.html('<div style="text-align:center;padding:24px 12px;color:#94a3b8;font-size:12px;">Belum ada room pada tab ini.</div>');
            return;
        }

        var html = filtered.map(function(r) {
            var isActive = parseInt(r.id, 10) === state.activeRoomId;
            var avCls = r.room_type === 'division' ? 'div' : (r.status === 'finished' ? 'proj-finished' : 'proj-ongoing');
            var tags = '';
            if (r.room_type === 'project') {
                tags += r.status === 'finished'
                    ? '<span class="icw-tag finished">Finish</span>'
                    : '<span class="icw-tag ongoing">On-going</span>';
            }
            var rb = refTypeBadge(r.ref_type);
            if (rb) tags += '<span class="icw-tag ref">' + esc(rb) + '</span>';
            var u = parseInt(r.unread_count || 0, 10);
            var uHtml = u > 0 ? '<span class="icw-unread">' + (u > 99 ? '99+' : u) + '</span>' : '';

            return '<div class="icw-room-item ' + (isActive ? 'active' : '') + '" data-room-id="' + r.id + '">' +
                '<div class="icw-avatar ' + avCls + '">' + esc(initials(r.title)) + '</div>' +
                '<div class="icw-room-meta">' +
                    '<div class="icw-room-top">' +
                        '<div class="icw-room-name" title="' + esc(r.title) + '">' + esc(r.title) + '</div>' +
                        '<div class="icw-room-time">' + esc(fmtTime(r.last_message_at || r.created_at)) + '</div>' +
                    '</div>' +
                    (tags ? '<div class="icw-room-tags">' + tags + '</div>' : '') +
                    '<div class="icw-room-bottom">' +
                        '<div class="icw-room-preview">' + esc(r.last_message_preview || 'Belum ada pesan') + '</div>' +
                        uHtml +
                    '</div>' +
                '</div>' +
            '</div>';
        }).join('');
        $list.html(html);
    }

    function selectRoom(roomId) {
        roomId = parseInt(roomId, 10);
        if (!roomId) return;
        state.activeRoomId = roomId;
        state.messages = [];
        state.lastMsgId = 0;
        state.pendingMentions = [];
        cancelReply();
        cancelEdit();
        clearPendingPhoto();
        hideMentionPopup();
        closeDrawer();

        $('#icw-panel').addClass('icw-mobile-chat');
        $('#icw-empty-state').hide();
        $('#icw-chat-header, #icw-messages, #icw-composer-wrap').addClass('show');
        $('#icw-messages').html('<div style="text-align:center;padding:24px;color:#94a3b8;">Memuat percakapan...</div>');

        renderRoomList();
        fetchMessages(true);
    }

    function renderActiveRoomHeader(room) {
        if (!room) return;
        state.activeRoom = room;
        $('#icw-active-title').text(room.title || '');

        var subParts = [];
        subParts.push(room.room_type === 'division' ? 'Division Room' : ('Project Case • ' + (room.status === 'finished' ? 'Finish' : 'On-going')));
        if (room.ref_label) {
            if (room.ref_url) {
                subParts.push('<a class="icw-ref-link" href="' + esc(BASE + room.ref_url.replace(/^\/+/, '')) + '" target="_blank"><i class="fas fa-link"></i> ' + esc(room.ref_label) + '</a>');
            } else {
                subParts.push('<span class="icw-tag ref">' + esc(room.ref_label) + '</span>');
            }
        }
        $('#icw-active-sub').html(subParts.join(' '));

        var $stBtn = $('#icw-btn-toggle-status');
        if (room.room_type === 'project') {
            if (room.status === 'finished') {
                $stBtn.show().removeClass('btn-finish').addClass('btn-reopen').html('<i class="fas fa-redo"></i> Buka Lagi');
                $('#icw-finished-banner').addClass('show');
            } else {
                $stBtn.show().removeClass('btn-reopen').addClass('btn-finish').html('<i class="fas fa-check"></i> Selesai');
                $('#icw-finished-banner').removeClass('show');
            }
        } else {
            $stBtn.hide();
            $('#icw-finished-banner').removeClass('show');
        }
    }

    function renderMessageItem(m) {
        if (parseInt(m.is_system || 0, 10) === 1) {
            return '<div class="icw-sys-msg" id="icw-msg-' + m.id + '">' + esc(m.message) + ' • ' + esc(fmtTime(m.created_at)) + '</div>';
        }
        var isMine = isMySender(m.sender_id);
        var isDeleted = parseInt(m.is_deleted || 0, 10) === 1;

        if (isDeleted) {
            return '<div class="icw-msg-row ' + (isMine ? 'mine' : 'other') + '" id="icw-msg-' + m.id + '" data-msg-id="' + m.id + '">' +
                (!isMine ? '<div class="icw-msg-sender">' + esc(m.sender_name || 'User') + '</div>' : '') +
                '<div class="icw-bubble-wrap">' +
                    '<div class="icw-bubble">' +
                        '<div class="icw-deleted-msg"><i class="fas fa-ban"></i> Pesan ini telah dihapus</div>' +
                        '<div class="icw-msg-time">' + esc(fmtTime(m.created_at)) + '</div>' +
                    '</div>' +
                '</div>' +
            '</div>';
        }

        var fwdHtml = m.forwarded_from_id ? '<div class="icw-forwarded-label"><i class="fas fa-share"></i> Diteruskan</div>' : '';
        var replyHtml = '';
        if (m.reply_to_id) {
            var rTxt = parseInt(m.reply_is_deleted || 0, 10) === 1
                ? 'Pesan telah dihapus'
                : (m.reply_message || (m.reply_gdrive_url ? ('[GDrive] ' + (m.reply_gdrive_title || 'Lampiran')) : 'Pesan'));
            replyHtml = '<div class="icw-reply-quote" data-jump-id="' + m.reply_to_id + '">' +
                '<div class="icw-reply-quote-sender">' + esc(m.reply_sender_name || 'Pengguna') + '</div>' +
                '<div class="icw-reply-quote-text">' + esc(rTxt) + '</div>' +
            '</div>';
        }
        var textHtml = m.message ? '<div class="icw-msg-text">' + linkify(m.message) + '</div>' : '';
        var photoHtml = renderPhotoBlock(m);
        var driveHtml = renderGdriveCard(m);
        var editedHtml = m.edited_at ? '<span class="icw-edited-tag">diedit</span>' : '';
        var canMod = canModifyMsg(m);
        var modBtns = canMod
            ? '<button type="button" class="icw-act-btn icw-do-edit" data-msg-id="' + m.id + '" title="Edit (maks. 1 jam)"><i class="fas fa-pen"></i></button>' +
              '<button type="button" class="icw-act-btn icw-do-delete" data-msg-id="' + m.id + '" title="Hapus (maks. 1 jam)"><i class="fas fa-trash"></i></button>'
            : '';

        return '<div class="icw-msg-row ' + (isMine ? 'mine' : 'other') + '" id="icw-msg-' + m.id + '" data-msg-id="' + m.id + '">' +
            (!isMine ? '<div class="icw-msg-sender">' + esc(m.sender_name || 'User') + '</div>' : '') +
            '<div class="icw-bubble-wrap">' +
                '<div class="icw-bubble">' +
                    fwdHtml +
                    replyHtml +
                    textHtml +
                    photoHtml +
                    driveHtml +
                    '<div class="icw-msg-time">' + editedHtml + esc(fmtTime(m.created_at)) + '</div>' +
                '</div>' +
                '<div class="icw-msg-actions">' +
                    '<button type="button" class="icw-act-btn icw-do-reply" data-msg-id="' + m.id + '" title="Balas"><i class="fas fa-reply"></i></button>' +
                    '<button type="button" class="icw-act-btn icw-do-forward" data-msg-id="' + m.id + '" title="Teruskan"><i class="fas fa-share"></i></button>' +
                    modBtns +
                '</div>' +
            '</div>' +
        '</div>';
    }

    function fetchMessages(isInitial) {
        if (!state.activeRoomId) return;
        var rid = state.activeRoomId;
        var afterId = isInitial ? 0 : state.lastMsgId;
        $.getJSON(API + 'messages/' + rid + '?after_id=' + afterId, function(res) {
            if (!res || res.status !== 'ok' || state.activeRoomId !== rid) return;
            if (res.me && Array.isArray(res.me.linked_ids) && res.me.linked_ids.length) {
                state.myLinkedIds = res.me.linked_ids.map(function(x) { return parseInt(x, 10); });
            }
            if (res.server_now) {
                state.serverOffsetSec = parseInt(res.server_now, 10) - Math.floor(Date.now() / 1000);
            }
            if (Array.isArray(res.members)) {
                state.roomMembers = res.members;
            }
            state.canManage = !!res.can_manage;
            renderActiveRoomHeader(res.room);
            updateBadge(res.total_unread);

            var $box = $('#icw-messages');
            var nearBottom = ($box[0].scrollHeight - $box.scrollTop() - $box.outerHeight()) < 90;
            var incoming = res.messages || [];

            if (isInitial) {
                state.messages = incoming;
                if (!incoming.length) {
                    $box.html('<div class="icw-sys-msg">Belum ada pesan. Mulai percakapan sekarang.</div>');
                } else {
                    $box.html(incoming.map(renderMessageItem).join(''));
                    state.lastMsgId = parseInt(incoming[incoming.length - 1].id, 10);
                }
                $box.scrollTop($box[0].scrollHeight);
                // Clear unread count locally for active room
                state.rooms.forEach(function(r) { if (parseInt(r.id, 10) === rid) r.unread_count = 0; });
                renderRoomList();
            } else if (incoming.length) {
                if (state.messages.length === 0) $box.empty();
                incoming.forEach(function(m) {
                    if ($('#icw-msg-' + m.id).length === 0) {
                        state.messages.push(m);
                        $box.append(renderMessageItem(m));
                    }
                    var mid = parseInt(m.id, 10);
                    if (mid > state.lastMsgId) state.lastMsgId = mid;
                });
                if (nearBottom) $box.scrollTop($box[0].scrollHeight);
            }
        });
    }

    function findMessage(msgId) {
        msgId = parseInt(msgId, 10);
        for (var i = 0; i < state.messages.length; i++) {
            if (parseInt(state.messages[i].id, 10) === msgId) return state.messages[i];
        }
        return null;
    }

    function setReply(msg) {
        if (!msg) return;
        cancelEdit();
        state.replyTo = msg;
        $('#icw-reply-bar-sender').text('Membalas ' + (msg.sender_name || 'Pengguna'));
        $('#icw-reply-bar-text').text(msg.message || ('[GDrive] ' + (msg.gdrive_title || msg.gdrive_url || 'Lampiran')));
        $('#icw-reply-bar').addClass('show');
        $('#icw-input-msg').focus();
    }

    function cancelReply() {
        state.replyTo = null;
        $('#icw-reply-bar').removeClass('show');
    }

    function setEdit(msg) {
        if (!msg || !canModifyMsg(msg)) {
            alert('Pesan hanya dapat diedit maksimal 1 jam setelah dikirim.');
            return;
        }
        cancelReply();
        state.editingMsg = msg;
        $('#icw-edit-bar-text').text(msg.message || '');
        $('#icw-edit-bar').addClass('show');
        $('#icw-input-msg').val(msg.message || '').focus();
        $('#icw-btn-send').html('<i class="fas fa-check"></i> Simpan');
    }

    function cancelEdit() {
        state.editingMsg = null;
        $('#icw-edit-bar').removeClass('show');
        $('#icw-btn-send').html('<i class="fas fa-paper-plane"></i> Kirim');
    }

    function replaceLocalMessage(updatedMsg) {
        if (!updatedMsg) return;
        for (var i = 0; i < state.messages.length; i++) {
            if (parseInt(state.messages[i].id, 10) === parseInt(updatedMsg.id, 10)) {
                state.messages[i] = updatedMsg;
                break;
            }
        }
        var $el = $('#icw-msg-' + updatedMsg.id);
        if ($el.length) {
            $el.replaceWith(renderMessageItem(updatedMsg));
        }
    }

    function deleteMessage(msg) {
        if (!msg || !canModifyMsg(msg)) {
            alert('Pesan hanya dapat dihapus maksimal 1 jam setelah dikirim.');
            return;
        }
        if (!confirm('Hapus pesan ini? (Maksimal 1 jam setelah dikirim)')) return;
        $.post(API + 'delete_message', { message_id: msg.id }, function(res) {
            if (!res || res.status !== 'ok') {
                alert((res && res.msg) || 'Gagal menghapus pesan.');
                return;
            }
            if (state.editingMsg && parseInt(state.editingMsg.id, 10) === parseInt(msg.id, 10)) {
                cancelEdit();
                $('#icw-input-msg').val('');
            }
            replaceLocalMessage(res.message);
            loadRooms(true);
        }, 'json').fail(function(xhr) {
            alert((xhr.responseJSON && xhr.responseJSON.msg) || 'Gagal menghapus pesan.');
        });
    }

    // @Mention Autocomplete
    function hideMentionPopup() {
        state.mentionMatches = [];
        state.mentionStartPos = -1;
        state.mentionActiveIdx = 0;
        $('#icw-mention-popup').removeClass('show').empty();
    }

    function renderMentionPopup() {
        var $pop = $('#icw-mention-popup');
        if (!state.mentionMatches.length) {
            hideMentionPopup();
            return;
        }
        var html = state.mentionMatches.map(function(mem, idx) {
            return '<div class="icw-mention-item ' + (idx === state.mentionActiveIdx ? 'active' : '') + '" data-idx="' + idx + '">' +
                '<span><strong>@' + esc(mem.nama) + '</strong></span>' +
                '<span style="font-size:10.5px;color:#64748b;">' + esc(mem.nama_divisi || mem.jabatan || '') + '</span>' +
            '</div>';
        }).join('');
        $pop.html(html).addClass('show');
    }

    function checkMentionTrigger() {
        var el = document.getElementById('icw-input-msg');
        if (!el || state.editingMsg) { hideMentionPopup(); return; }
        var pos = el.selectionStart || 0;
        var before = (el.value || '').slice(0, pos);
        var match = before.match(/(?:^|\s)@([^\s@]{0,30})$/);
        if (!match) {
            hideMentionPopup();
            return;
        }
        var query = (match[1] || '').toLowerCase();
        state.mentionStartPos = pos - match[1].length - 1;
        state.mentionMatches = (state.roomMembers || []).filter(function(mem) {
            var uid = parseInt(mem.pengguna_id, 10);
            if (isMySender(uid)) return false;
            var linked = mem.linked_ids || [];
            for (var i = 0; i < linked.length; i++) {
                if (isMySender(linked[i])) return false;
            }
            if (!query) return true;
            var hay = ((mem.nama || '') + ' ' + (mem.jabatan || '') + ' ' + (mem.nama_divisi || '')).toLowerCase();
            return hay.indexOf(query) !== -1;
        }).slice(0, 8);
        state.mentionActiveIdx = 0;
        renderMentionPopup();
    }

    function pickMention(idx) {
        var mem = state.mentionMatches[idx];
        var el = document.getElementById('icw-input-msg');
        if (!mem || !el || state.mentionStartPos < 0) return;
        var cleanName = String(mem.nama || '').replace(/\s*\([^)]*\)\s*/g, '').trim() || mem.nama;
        var tagText = '@' + cleanName + ' ';
        var val = el.value || '';
        var pos = el.selectionStart || val.length;
        el.value = val.slice(0, state.mentionStartPos) + tagText + val.slice(pos);
        var newPos = state.mentionStartPos + tagText.length;
        el.setSelectionRange(newPos, newPos);
        el.focus();

        state.pendingMentions.push({
            id: parseInt(mem.pengguna_id, 10),
            tag: '@' + cleanName
        });
        hideMentionPopup();
    }

    function setPendingPhoto(file) {
        if (!file) return;
        if (!/^image\/(jpeg|png|gif|webp)$/i.test(file.type || '')) {
            alert('Format foto hanya mendukung JPG, PNG, GIF, atau WEBP.');
            return;
        }
        if (file.size > 5 * 1024 * 1024) {
            alert('Ukuran foto maksimal 5 MB.');
            return;
        }
        clearPendingPhoto();
        state.pendingPhotoFile = file;
        state.pendingPhotoUrl = URL.createObjectURL(file);
        var kb = Math.max(1, Math.round(file.size / 1024));
        var name = file.name || ('paste_' + Date.now() + '.png');
        $('#icw-photo-bar-thumb').attr('src', state.pendingPhotoUrl);
        $('#icw-photo-bar-name').text(name + ' (' + kb + ' KB)');
        $('#icw-photo-bar').addClass('show');
        $('#icw-btn-photo').addClass('active');
        $('#icw-input-msg').focus();
    }

    function clearPendingPhoto() {
        if (state.pendingPhotoUrl) {
            try { URL.revokeObjectURL(state.pendingPhotoUrl); } catch (e) {}
        }
        state.pendingPhotoFile = null;
        state.pendingPhotoUrl = '';
        $('#icw-photo-input').val('');
        $('#icw-photo-bar').removeClass('show');
        $('#icw-btn-photo').removeClass('active');
    }

    function sendMessage() {
        if (!state.activeRoomId) return;
        var msg = ($('#icw-input-msg').val() || '').trim();

        // Mode Edit Pesan
        if (state.editingMsg) {
            var editId = state.editingMsg.id;
            var $ebtn = $('#icw-btn-send').prop('disabled', true);
            $.post(API + 'edit_message', {
                message_id: editId,
                message: msg
            }, function(res) {
                $ebtn.prop('disabled', false);
                if (!res || res.status !== 'ok') {
                    alert((res && res.msg) || 'Gagal mengedit pesan.');
                    return;
                }
                $('#icw-input-msg').val('');
                cancelEdit();
                replaceLocalMessage(res.message);
                loadRooms(true);
            }, 'json').fail(function(xhr) {
                $ebtn.prop('disabled', false);
                alert((xhr.responseJSON && xhr.responseJSON.msg) || 'Gagal mengedit pesan.');
            });
            return;
        }

        var gUrl = ($('#icw-gdrive-url').val() || '').trim();
        var gTitle = ($('#icw-gdrive-title').val() || '').trim();
        var hasPhoto = !!state.pendingPhotoFile;
        if (!msg && !gUrl && !hasPhoto) return;

        // Kumpulkan mention_ids yang tag-nya masih ada di teks
        var mentionMap = {};
        state.pendingMentions.forEach(function(pm) {
            if (pm && pm.id && msg.toLowerCase().indexOf(pm.tag.toLowerCase()) !== -1) {
                mentionMap[pm.id] = pm.id;
            }
        });
        var mentionIds = Object.keys(mentionMap);

        var $btn = $('#icw-btn-send');
        $btn.prop('disabled', true);

        var fd = new FormData();
        fd.append('room_id', String(state.activeRoomId));
        fd.append('message', msg);
        fd.append('gdrive_url', gUrl);
        fd.append('gdrive_title', gTitle);
        fd.append('reply_to_id', state.replyTo ? String(state.replyTo.id) : '');
        mentionIds.forEach(function(mid) { fd.append('mention_ids[]', mid); });
        if (hasPhoto) {
            fd.append('image', state.pendingPhotoFile, state.pendingPhotoFile.name || 'paste.png');
        }

        $.ajax({
            url: API + 'send_message',
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            dataType: 'json'
        }).done(function(res) {
            $btn.prop('disabled', false);
            if (!res || res.status !== 'ok') {
                alert((res && res.msg) || 'Gagal mengirim pesan.');
                return;
            }
            $('#icw-input-msg').val('');
            $('#icw-gdrive-url').val('');
            $('#icw-gdrive-title').val('');
            $('#icw-gdrive-bar').removeClass('show');
            $('#icw-btn-gdrive').removeClass('active');
            clearPendingPhoto();
            state.pendingMentions = [];
            hideMentionPopup();
            cancelReply();

            if (res.server_now) {
                state.serverOffsetSec = parseInt(res.server_now, 10) - Math.floor(Date.now() / 1000);
            }
            if (res.message) {
                var $box = $('#icw-messages');
                if (state.messages.length === 0) $box.empty();
                if ($('#icw-msg-' + res.message.id).length === 0) {
                    state.messages.push(res.message);
                    $box.append(renderMessageItem(res.message));
                }
                state.lastMsgId = Math.max(state.lastMsgId, parseInt(res.message.id, 10));
                $box.scrollTop($box[0].scrollHeight);
            }
            loadRooms(true);
        }).fail(function(xhr) {
            $btn.prop('disabled', false);
            var m = (xhr.responseJSON && xhr.responseJSON.msg) || 'Gagal mengirim pesan.';
            alert(m);
        });
    }

    function toggleRoomStatus() {
        if (!state.activeRoom || state.activeRoom.room_type !== 'project') return;
        var nextStatus = state.activeRoom.status === 'finished' ? 'ongoing' : 'finished';
        $.post(API + 'update_status', {
            room_id: state.activeRoomId,
            status: nextStatus
        }, function(res) {
            if (res && res.status === 'ok') {
                renderActiveRoomHeader(res.room);
                fetchMessages(false);
                loadRooms(true);
            }
        }, 'json');
    }

    // Drawer: Info / Members / GDrive Files
    function openDrawer() {
        if (!state.activeRoomId) return;
        $('#icw-drawer').addClass('open');
        $('#icw-drawer-body').html('<div style="color:#94a3b8;text-align:center;padding:20px;">Memuat info...</div>');
        $.getJSON(API + 'room_detail/' + state.activeRoomId, function(res) {
            if (!res || res.status !== 'ok') return;
            state.drawerData = res;
            renderDrawerContent();
        });
    }

    function closeDrawer() {
        $('#icw-drawer').removeClass('open');
    }

    function renderDrawerContent() {
        var d = state.drawerData;
        if (!d) return;
        var $body = $('#icw-drawer-body');
        if (state.drawerTab === 'members') {
            var renameBox = '';
            if (d.can_manage && d.room) {
                renameBox = '<div style="margin-bottom:10px;padding-bottom:10px;border-bottom:1px solid #e2e8f0;">' +
                    '<div style="font-size:11px;font-weight:700;color:#64748b;margin-bottom:4px;">NAMA ROOM (SAMAKAN DGN GRUP WA)</div>' +
                    '<input type="text" id="icw-rename-title" class="icw-search-input" value="' + esc(d.room.title || '') + '" style="margin-bottom:5px;">' +
                    '<button type="button" class="icw-btn-sec" id="icw-rename-save" style="width:100%;font-size:11px;padding:4px 8px;"><i class="fas fa-save"></i> Simpan Nama Room</button>' +
                '</div>';
            }
            var addBox = '<div style="margin-bottom:10px;padding-bottom:8px;border-bottom:1px solid #e2e8f0;">' +
                '<button type="button" class="icw-btn-pri" id="icw-btn-add-member-toggle" style="width:100%;font-size:11.5px;"><i class="fas fa-user-plus"></i> Tambah Anggota</button>' +
                '<div id="icw-add-member-box" style="display:none;margin-top:8px;">' +
                    '<input type="text" id="icw-add-member-search" class="icw-search-input" placeholder="Cari karyawan...">' +
                    '<div id="icw-add-member-list" class="icw-check-list" style="margin-top:5px;max-height:130px;"></div>' +
                    '<button type="button" class="icw-btn-pri" id="icw-add-member-save" style="width:100%;margin-top:5px;font-size:11.5px;">Simpan Anggota</button>' +
                '</div>' +
            '</div>';

            var listHtml = (d.members || []).map(function(mem) {
                var canRem = d.can_manage && !isMySender(mem.pengguna_id);
                return '<div style="display:flex;align-items:center;justify-content:space-between;padding:6px 0;border-bottom:1px solid #f1f5f9;">' +
                    '<div style="min-width:0;">' +
                        '<div style="font-weight:600;font-size:12px;">' + esc(mem.nama) + (mem.role === 'owner' ? ' <span class="icw-tag ongoing">Pembuat</span>' : '') + '</div>' +
                        '<div style="font-size:10.5px;color:#64748b;">' + esc((mem.jabatan || '') + (mem.nama_divisi ? ' • ' + mem.nama_divisi : '')) + '</div>' +
                    '</div>' +
                    (canRem ? '<button type="button" class="icw-act-btn icw-remove-member" data-uid="' + mem.pengguna_id + '" title="Keluarkan"><i class="fas fa-times"></i></button>' : '') +
                '</div>';
            }).join('');
            var delRoomBox = '';
            if (d.can_manage && d.room) {
                delRoomBox = '<div style="margin-top:14px;padding-top:10px;border-top:1px solid #fecaca;">' +
                    '<button type="button" id="icw-btn-delete-room" style="width:100%;border:1px solid #ef4444;background:#fef2f2;color:#b91c1c;border-radius:8px;padding:6px 10px;font-size:11.5px;font-weight:600;cursor:pointer;">' +
                        '<i class="fas fa-trash-alt"></i> Hapus Grup Ini' +
                    '</button>' +
                '</div>';
            }
            $body.html(renameBox + addBox + '<div style="font-size:11px;font-weight:700;color:#64748b;margin-bottom:4px;">ANGGOTA (' + (d.members || []).length + ')</div>' + listHtml + delRoomBox);
        } else {
            var files = d.gdrive_files || [];
            if (!files.length) {
                $body.html('<div style="text-align:center;color:#94a3b8;padding:24px 8px;font-size:12px;">Belum ada link Google Drive di room ini.</div>');
                return;
            }
            var fHtml = files.map(function(f) {
                var pUrl = gdriveEmbedUrl(f.gdrive_kind, f.gdrive_file_id);
                var t = f.gdrive_title || (f.gdrive_kind === 'folder' ? 'Folder Google Drive' : 'File Google Drive');
                return '<div style="padding:8px;border:1px solid #e2e8f0;border-radius:8px;margin-bottom:7px;background:#f8fafc;">' +
                    '<div style="font-weight:600;font-size:12px;word-break:break-word;">' + esc(t) + '</div>' +
                    '<div style="font-size:10.5px;color:#64748b;margin:2px 0 6px;">' + esc(f.sender_name || '') + ' • ' + esc(fmtTime(f.created_at)) + '</div>' +
                    '<div class="icw-gdrive-btns">' +
                        (pUrl ? '<button type="button" class="icw-gdrive-btn icw-do-preview" data-url="' + esc(pUrl) + '" data-ext="' + esc(f.gdrive_url) + '" data-title="' + esc(t) + '"><i class="fas fa-eye"></i> Preview</button>' : '') +
                        '<a class="icw-gdrive-btn" href="' + esc(f.gdrive_url) + '" target="_blank" rel="noopener noreferrer"><i class="fas fa-external-link-alt"></i> Buka</a>' +
                    '</div>' +
                '</div>';
            }).join('');
            $body.html(fHtml);
        }
    }

    function ensureUsersLoaded(cb) {
        if (state.allUsers) {
            cb(state.allUsers);
            return;
        }
        $.getJSON(API + 'users', function(res) {
            state.allUsers = (res && res.users) ? res.users : [];
            cb(state.allUsers);
        });
    }

    function renderUserCheckboxes($container, users, filterText, selectedSet, excludeSet) {
        var q = (filterText || '').trim().toLowerCase();
        var filtered = users.filter(function(u) {
            var uid = parseInt(u.pengguna_id, 10);
            if (isMySender(uid)) return false;
            var linked = u.linked_ids || [];
            for (var i = 0; i < linked.length; i++) {
                if (isMySender(linked[i])) return false;
            }
            if (excludeSet && excludeSet[uid]) return false;
            if (!q) return true;
            var hay = ((u.nama || '') + ' ' + (u.jabatan || '') + ' ' + (u.nama_divisi || '')).toLowerCase();
            return hay.indexOf(q) !== -1;
        });
        if (!filtered.length) {
            $container.html('<div style="padding:10px;text-align:center;color:#94a3b8;font-size:11.5px;">Karyawan tidak ditemukan.</div>');
            return;
        }
        var html = filtered.slice(0, 120).map(function(u) {
            var uid = parseInt(u.pengguna_id, 10);
            var chk = selectedSet && selectedSet[uid] ? 'checked' : '';
            return '<label class="icw-check-item">' +
                '<input type="checkbox" value="' + uid + '" ' + chk + '>' +
                '<span><strong>' + esc(u.nama) + '</strong>' + (u.nama_divisi ? ' <span style="color:#64748b;">(' + esc(u.nama_divisi) + ')</span>' : '') + '</span>' +
            '</label>';
        }).join('');
        $container.html(html);
    }

    // Create Room Modal Logic
    var createSelectedUsers = {};
    function openCreateModal(roomType) {
        createSelectedUsers = {};
        $('#icw-c-type').val(roomType);
        $('#icw-c-title, #icw-c-desc, #icw-c-ref-search, #icw-c-user-search').val('');
        $('#icw-c-ref-id, #icw-c-ref-label, #icw-c-ref-url').val('');
        $('#icw-c-ref-type').val('manual');
        $('#icw-c-ref-search-wrap, #icw-c-ref-picked').hide();
        $('#icw-c-ref-results').empty();
        $('#icw-c-member-count').text('0');

        if (roomType === 'division') {
            $('#icw-create-heading').html('<i class="fas fa-users text-primary"></i> Buat Division Room Baru');
            $('#icw-c-ref-section').hide();
        } else {
            $('#icw-create-heading').html('<i class="fas fa-plus-circle text-primary"></i> Open Case / Project Room');
            $('#icw-c-ref-section').show();
        }

        $('#icw-modal-create').addClass('open');
        ensureUsersLoaded(function(users) {
            renderUserCheckboxes($('#icw-c-user-list'), users, '', createSelectedUsers);
        });
    }

    var refSearchTimer = null;
    function runRefSearch() {
        var rt = $('#icw-c-ref-type').val();
        var q = ($('#icw-c-ref-search').val() || '').trim();
        if (!rt || rt === 'manual') return;
        $('#icw-c-ref-results').html('<div style="padding:8px;color:#94a3b8;font-size:11.5px;">Mencari...</div>');
        $.getJSON(API + 'search_references?type=' + encodeURIComponent(rt) + '&q=' + encodeURIComponent(q), function(res) {
            var items = (res && res.items) ? res.items : [];
            if (!items.length) {
                $('#icw-c-ref-results').html('<div style="padding:8px;color:#94a3b8;font-size:11.5px;">Data tidak ditemukan.</div>');
                return;
            }
            var html = items.map(function(it, idx) {
                return '<div class="icw-ref-opt" data-idx="' + idx + '">' + esc(it.label) + '</div>';
            }).join('');
            $('#icw-c-ref-results').data('items', items).html(html);
        });
    }

    function submitCreateRoom(forceCreate) {
        var title = ($('#icw-c-title').val() || '').trim();
        if (!title) {
            alert('Judul room wajib diisi.');
            return;
        }
        var memberIds = Object.keys(createSelectedUsers);
        var $btn = $('#icw-c-submit');
        $btn.prop('disabled', true);

        $.post(API + 'create_room', {
            room_type: $('#icw-c-type').val(),
            title: title,
            description: ($('#icw-c-desc').val() || '').trim(),
            ref_type: $('#icw-c-ref-type').val(),
            ref_id: $('#icw-c-ref-id').val(),
            ref_label: $('#icw-c-ref-label').val(),
            ref_url: $('#icw-c-ref-url').val(),
            member_ids: memberIds,
            force_create: forceCreate ? 1 : 0
        }, function(res) {
            $btn.prop('disabled', false);
            if (!res) return;
            if (res.status === 'exists' && res.existing_room) {
                if (confirm(res.msg + '\n\nKlik OK untuk membuka room yang sudah ada, atau Cancel untuk tetap membuat room baru.')) {
                    $('#icw-modal-create').removeClass('open');
                    state.activeTab = 'project';
                    state.statusFilter = '';
                    loadRooms(true);
                    selectRoom(res.existing_room.id);
                } else {
                    submitCreateRoom(true);
                }
                return;
            }
            if (res.status !== 'ok') {
                alert(res.msg || 'Gagal membuat room.');
                return;
            }
            $('#icw-modal-create').removeClass('open');
            state.activeTab = ($('#icw-c-type').val() === 'division') ? 'division' : 'project';
            state.statusFilter = 'ongoing';
            $('.icw-tab').removeClass('active');
            $('.icw-tab[data-tab="' + state.activeTab + '"]').addClass('active');
            $('.icw-pill').removeClass('active');
            $('.icw-pill[data-status="ongoing"]').addClass('active');
            loadRooms(true);
            selectRoom(res.room_id);
        }, 'json').fail(function(xhr) {
            $btn.prop('disabled', false);
            alert((xhr.responseJSON && xhr.responseJSON.msg) || 'Gagal membuat room.');
        });
    }

    // Forward Modal
    function openForwardModal(msg) {
        if (!msg) return;
        state.forwardMsg = msg;
        var prev = msg.message || ('[GDrive] ' + (msg.gdrive_title || msg.gdrive_url || 'Lampiran'));
        $('#icw-fwd-preview').html('<strong>Pesan:</strong> ' + esc(prev.slice(0, 180)));
        $('#icw-fwd-search').val('');
        renderForwardRoomList('');
        $('#icw-modal-forward').addClass('open');
    }

    function renderForwardRoomList(q) {
        q = (q || '').trim().toLowerCase();
        var list = state.rooms.filter(function(r) {
            if (!q) return true;
            return (r.title || '').toLowerCase().indexOf(q) !== -1;
        });
        var html = list.map(function(r) {
            return '<label class="icw-check-item">' +
                '<input type="checkbox" value="' + r.id + '">' +
                '<span><strong>' + esc(r.title) + '</strong> <span style="color:#64748b;font-size:11px;">(' + (r.room_type === 'division' ? 'Divisi' : 'Case') + ')</span></span>' +
            '</label>';
        }).join('');
        $('#icw-fwd-list').html(html || '<div style="padding:10px;text-align:center;color:#94a3b8;">Tidak ada room.</div>');
    }

    // Panel Open/Close & Polling Lifecycle
    function startOpenPolling() {
        stopOpenPolling();
        state.pollMsgTimer = setInterval(function() {
            if (state.isOpen && state.activeRoomId && document.visibilityState !== 'hidden') {
                fetchMessages(false);
            }
        }, 4000);
        state.pollRoomTimer = setInterval(function() {
            if (state.isOpen && document.visibilityState !== 'hidden') {
                loadRooms(true);
            }
        }, 12000);
    }

    function stopOpenPolling() {
        if (state.pollMsgTimer) { clearInterval(state.pollMsgTimer); state.pollMsgTimer = null; }
        if (state.pollRoomTimer) { clearInterval(state.pollRoomTimer); state.pollRoomTimer = null; }
    }

    function openPanel() {
        state.isOpen = true;
        $('#icw-launcher').hide();
        $('#icw-panel').addClass('open');
        loadRooms(false);
        startOpenPolling();
    }

    function closePanel() {
        state.isOpen = false;
        $('#icw-panel').removeClass('open icw-max');
        $('#icw-launcher').show();
        stopOpenPolling();
    }

    // Event Bindings
    $('#icw-launcher').on('click', openPanel);
    $('#icw-btn-min').on('click', closePanel);
    $('#icw-btn-max').on('click', function() {
        $('#icw-panel').toggleClass('icw-max');
    });
    $('#icw-btn-back-list').on('click', function() {
        $('#icw-panel').removeClass('icw-mobile-chat');
    });

    // Tabs & Filters
    $('#icw-root').on('click', '.icw-sidebar .icw-tab', function() {
        state.activeTab = $(this).data('tab');
        $('.icw-sidebar .icw-tab').removeClass('active');
        $(this).addClass('active');
        renderRoomList();
    });
    $('#icw-root').on('click', '.icw-pill', function() {
        state.statusFilter = $(this).data('status');
        $('.icw-pill').removeClass('active');
        $(this).addClass('active');
        renderRoomList();
    });
    $('#icw-room-search').on('input', renderRoomList);
    $('#icw-room-list').on('click', '.icw-room-item', function() {
        selectRoom($(this).data('room-id'));
    });

    // Composer & @Mention
    $('#icw-btn-send').on('click', sendMessage);
    $('#icw-input-msg').on('input keyup click', function(e) {
        if (e.type === 'keyup' && (e.key === 'ArrowDown' || e.key === 'ArrowUp' || e.key === 'Enter' || e.key === 'Escape')) return;
        checkMentionTrigger();
    });
    $('#icw-input-msg').on('keydown', function(e) {
        if ($('#icw-mention-popup').hasClass('show') && state.mentionMatches.length) {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                state.mentionActiveIdx = (state.mentionActiveIdx + 1) % state.mentionMatches.length;
                renderMentionPopup();
                return;
            }
            if (e.key === 'ArrowUp') {
                e.preventDefault();
                state.mentionActiveIdx = (state.mentionActiveIdx - 1 + state.mentionMatches.length) % state.mentionMatches.length;
                renderMentionPopup();
                return;
            }
            if (e.key === 'Enter' || e.key === 'Tab') {
                e.preventDefault();
                pickMention(state.mentionActiveIdx);
                return;
            }
            if (e.key === 'Escape') {
                e.preventDefault();
                hideMentionPopup();
                return;
            }
        }
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    });
    $('#icw-mention-popup').on('mousedown', '.icw-mention-item', function(e) {
        e.preventDefault();
        pickMention(parseInt($(this).data('idx'), 10));
    });
    $('#icw-btn-photo').on('click', function() {
        if (state.editingMsg) return;
        $('#icw-photo-input').trigger('click');
    });
    $('#icw-photo-input').on('change', function() {
        if (this.files && this.files[0]) {
            setPendingPhoto(this.files[0]);
        }
    });
    $('#icw-photo-cancel').on('click', clearPendingPhoto);
    $('#icw-input-msg').on('paste', function(e) {
        if (state.editingMsg) return;
        var oe = e.originalEvent || e;
        var cd = oe.clipboardData || window.clipboardData;
        if (!cd || !cd.items) return;
        for (var i = 0; i < cd.items.length; i++) {
            var item = cd.items[i];
            if (item && item.type && item.type.indexOf('image/') === 0) {
                var file = item.getAsFile();
                if (file) {
                    e.preventDefault();
                    setPendingPhoto(file);
                    return;
                }
            }
        }
    });
    $('#icw-root').on('click', '.icw-open-lightbox', function() {
        var src = $(this).attr('src');
        if (!src) return;
        $('#icw-lightbox-img').attr('src', src);
        $('#icw-modal-img').addClass('open');
    });
    $('#icw-btn-gdrive').on('click', function() {
        $('#icw-gdrive-bar').toggleClass('show');
        $(this).toggleClass('active');
        if ($('#icw-gdrive-bar').hasClass('show')) $('#icw-gdrive-url').focus();
    });
    $('#icw-gdrive-cancel').on('click', function() {
        $('#icw-gdrive-bar').removeClass('show');
        $('#icw-btn-gdrive').removeClass('active');
    });
    $('#icw-reply-cancel').on('click', cancelReply);
    $('#icw-edit-cancel').on('click', function() {
        cancelEdit();
        $('#icw-input-msg').val('');
    });

    // Message Actions: Reply, Forward, Edit, Delete, Jump to Reply, Preview GDrive
    $('#icw-messages').on('click', '.icw-do-reply', function() {
        setReply(findMessage($(this).data('msg-id')));
    });
    $('#icw-messages').on('click', '.icw-do-forward', function() {
        openForwardModal(findMessage($(this).data('msg-id')));
    });
    $('#icw-messages').on('click', '.icw-do-edit', function() {
        setEdit(findMessage($(this).data('msg-id')));
    });
    $('#icw-messages').on('click', '.icw-do-delete', function() {
        deleteMessage(findMessage($(this).data('msg-id')));
    });
    $('#icw-messages').on('click', '.icw-reply-quote', function() {
        var jumpId = $(this).data('jump-id');
        var $target = $('#icw-msg-' + jumpId);
        if ($target.length) {
            $target[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
            $target.addClass('icw-highlight');
            setTimeout(function() { $target.removeClass('icw-highlight'); }, 1500);
        }
    });
    $('#icw-root').on('click', '.icw-do-preview', function() {
        var pUrl = $(this).data('url');
        var extUrl = $(this).data('ext');
        var title = $(this).data('title') || 'Preview Google Drive';
        if (!pUrl) return;
        $('#icw-prev-title').text(title);
        $('#icw-prev-ext').attr('href', extUrl || pUrl);
        $('#icw-prev-iframe').attr('src', pUrl);
        $('#icw-modal-preview').addClass('open');
    });

    // Status & Info Drawer
    $('#icw-btn-toggle-status, #icw-btn-banner-reopen').on('click', toggleRoomStatus);
    $('#icw-btn-info').on('click', function() {
        if ($('#icw-drawer').hasClass('open')) closeDrawer();
        else openDrawer();
    });
    $('#icw-drawer-close').on('click', closeDrawer);
    $('#icw-drawer').on('click', '.icw-tab', function() {
        state.drawerTab = $(this).data('dtab');
        $('#icw-drawer .icw-tab').removeClass('active');
        $(this).addClass('active');
        renderDrawerContent();
    });

    var drawerAddSelected = {};
    $('#icw-drawer-body').on('click', '#icw-btn-add-member-toggle', function() {
        var $box = $('#icw-add-member-box');
        $box.toggle();
        if ($box.is(':visible')) {
            drawerAddSelected = {};
            var existingMap = {};
            ((state.drawerData && state.drawerData.members) || []).forEach(function(m) {
                existingMap[parseInt(m.pengguna_id, 10)] = true;
            });
            ensureUsersLoaded(function(users) {
                renderUserCheckboxes($('#icw-add-member-list'), users, '', drawerAddSelected, existingMap);
            });
        }
    });
    $('#icw-drawer-body').on('input', '#icw-add-member-search', function() {
        var q = $(this).val();
        var existingMap = {};
        ((state.drawerData && state.drawerData.members) || []).forEach(function(m) {
            existingMap[parseInt(m.pengguna_id, 10)] = true;
        });
        ensureUsersLoaded(function(users) {
            renderUserCheckboxes($('#icw-add-member-list'), users, q, drawerAddSelected, existingMap);
        });
    });
    $('#icw-drawer-body').on('change', '#icw-add-member-list input[type="checkbox"]', function() {
        var uid = parseInt(this.value, 10);
        if (this.checked) drawerAddSelected[uid] = true;
        else delete drawerAddSelected[uid];
    });
    $('#icw-drawer-body').on('click', '#icw-rename-save', function() {
        var newTitle = ($('#icw-rename-title').val() || '').trim();
        if (!newTitle) return;
        $.post(API + 'update_room', {
            room_id: state.activeRoomId,
            title: newTitle,
            description: (state.drawerData && state.drawerData.room && state.drawerData.room.description) || ''
        }, function(res) {
            if (res && res.status === 'ok') {
                renderActiveRoomHeader(res.room);
                loadRooms(true);
                fetchMessages(false);
                openDrawer();
            } else {
                alert((res && res.msg) || 'Gagal mengubah nama room.');
            }
        }, 'json');
    });
    $('#icw-drawer-body').on('click', '#icw-add-member-save', function() {
        var ids = Object.keys(drawerAddSelected);
        if (!ids.length) return;
        $.post(API + 'add_members', { room_id: state.activeRoomId, member_ids: ids }, function(res) {
            if (res && res.status === 'ok') {
                if (Array.isArray(res.members)) state.roomMembers = res.members;
                openDrawer();
                fetchMessages(false);
            }
        }, 'json');
    });
    $('#icw-drawer-body').on('click', '.icw-remove-member', function() {
        var uid = $(this).data('uid');
        if (!confirm('Keluarkan anggota ini dari room?')) return;
        $.post(API + 'remove_member', { room_id: state.activeRoomId, pengguna_id: uid }, function(res) {
            if (res && res.status === 'ok') {
                if (Array.isArray(res.members)) state.roomMembers = res.members;
                openDrawer();
                fetchMessages(false);
            }
        }, 'json');
    });
    $('#icw-drawer-body').on('click', '#icw-btn-delete-room', function() {
        var roomTitle = (state.activeRoom && state.activeRoom.title) || 'grup ini';
        var note = (state.activeRoom && state.activeRoom.room_type === 'project')
            ? '\n\n(Tips: jika project hanya selesai, sebaiknya gunakan tombol Selesai agar history tetap tersimpan.)'
            : '';
        if (!confirm('Yakin ingin menghapus grup "' + roomTitle + '" untuk semua anggota?' + note)) return;
        $.post(API + 'delete_room', { room_id: state.activeRoomId }, function(res) {
            if (res && res.status === 'ok') {
                closeDrawer();
                state.activeRoomId = 0;
                state.activeRoom = null;
                state.messages = [];
                state.lastMsgId = 0;
                $('#icw-chat-header, #icw-messages, #icw-composer-wrap, #icw-finished-banner').removeClass('show');
                $('#icw-panel').removeClass('icw-mobile-chat');
                $('#icw-empty-state').show();
                loadRooms(true);
            } else {
                alert((res && res.msg) || 'Gagal menghapus grup.');
            }
        }, 'json').fail(function(xhr) {
            alert((xhr.responseJSON && xhr.responseJSON.msg) || 'Gagal menghapus grup.');
        });
    });

    // Admin: Account Links Modal (Akun Jabatan <-> Akun Pribadi)
    function loadAccountLinksModal() {
        $('#icw-link-list').html('<div style="color:#94a3b8;text-align:center;padding:12px;">Memuat...</div>');
        $.getJSON(API + 'account_links', function(res) {
            if (!res || res.status !== 'ok') return;
            var users = res.users || [];
            var opts = '<option value="">-- Pilih Akun --</option>' + users.map(function(u) {
                return '<option value="' + u.pengguna_id + '">' + esc(u.nama) + (u.jabatan ? ' — ' + esc(u.jabatan) : '') + ' (ID:' + u.pengguna_id + ')</option>';
            }).join('');
            $('#icw-link-jabatan').html(opts);
            $('#icw-link-pribadi').html(opts);
            renderAccountLinkList(res.links || []);
        });
    }

    function renderAccountLinkList(links) {
        if (!links.length) {
            $('#icw-link-list').html('<div style="color:#94a3b8;text-align:center;padding:12px;font-size:12px;">Belum ada tautan akun.</div>');
            return;
        }
        var html = links.map(function(l) {
            return '<div style="display:flex;align-items:center;justify-content:space-between;padding:6px 8px;border:1px solid #e2e8f0;border-radius:8px;margin-bottom:5px;background:#f8fafc;">' +
                '<div style="font-size:12px;">' +
                    '<strong>' + esc(l.jabatan_nama || ('ID:' + l.jabatan_pengguna_id)) + '</strong>' +
                    ' <i class="fas fa-exchange-alt" style="color:#2563eb;margin:0 4px;"></i> ' +
                    '<strong>' + esc(l.pribadi_nama || ('ID:' + l.pribadi_pengguna_id)) + '</strong>' +
                '</div>' +
                '<button type="button" class="icw-act-btn icw-del-link" data-id="' + l.id + '" title="Lepas Tautan"><i class="fas fa-trash"></i></button>' +
            '</div>';
        }).join('');
        $('#icw-link-list').html(html);
    }

    $('#icw-btn-links').on('click', function() {
        $('#icw-modal-links').addClass('open');
        loadAccountLinksModal();
    });
    $('#icw-link-save').on('click', function() {
        var jabId = $('#icw-link-jabatan').val();
        var priId = $('#icw-link-pribadi').val();
        if (!jabId || !priId || jabId === priId) {
            alert('Pilih dua akun yang berbeda (Akun Jabatan dan Akun Pribadi).');
            return;
        }
        $.post(API + 'save_account_link', { jabatan_pengguna_id: jabId, pribadi_pengguna_id: priId }, function(res) {
            if (res && res.status === 'ok') {
                state.allUsers = null; // refresh unified user list
                renderAccountLinkList(res.links || []);
                loadRooms(true);
            } else {
                alert((res && res.msg) || 'Gagal menautkan akun.');
            }
        }, 'json');
    });
    $('#icw-link-list').on('click', '.icw-del-link', function() {
        var id = $(this).data('id');
        if (!confirm('Lepas tautan pasangan akun ini?')) return;
        $.post(API + 'delete_account_link', { id: id }, function(res) {
            if (res && res.status === 'ok') {
                state.allUsers = null;
                renderAccountLinkList(res.links || []);
                loadRooms(true);
            }
        }, 'json');
    });

    // Create Room Modal Events
    $('#icw-btn-open-case').on('click', function() { openCreateModal('project'); });
    $('#icw-btn-open-div').on('click', function() { openCreateModal('division'); });
    $('#icw-c-ref-type').on('change', function() {
        var val = $(this).val();
        $('#icw-c-ref-id, #icw-c-ref-label, #icw-c-ref-url').val('');
        $('#icw-c-ref-picked').hide();
        if (val === 'manual') {
            $('#icw-c-ref-search-wrap').hide();
        } else {
            $('#icw-c-ref-search-wrap').show();
            $('#icw-c-ref-search').val('');
            runRefSearch();
        }
    });
    $('#icw-c-ref-search').on('input', function() {
        clearTimeout(refSearchTimer);
        refSearchTimer = setTimeout(runRefSearch, 250);
    });
    $('#icw-c-ref-results').on('click', '.icw-ref-opt', function() {
        var items = $('#icw-c-ref-results').data('items') || [];
        var it = items[parseInt($(this).data('idx'), 10)];
        if (!it) return;
        $('#icw-c-ref-id').val(it.id || '');
        $('#icw-c-ref-label').val(it.label || '');
        $('#icw-c-ref-url').val(it.ref_url || '');
        $('#icw-c-ref-picked').html('<i class="fas fa-check-circle"></i> Terpilih: <strong>' + esc(it.label) + '</strong>').show();
        if (!$('#icw-c-title').val().trim()) {
            $('#icw-c-title').val(it.suggested_title || it.label || '');
        }
        (it.suggested_members || []).forEach(function(uid) {
            uid = parseInt(uid, 10);
            if (uid > 0 && uid !== MY_ID) createSelectedUsers[uid] = true;
        });
        $('#icw-c-member-count').text(Object.keys(createSelectedUsers).length);
        ensureUsersLoaded(function(users) {
            renderUserCheckboxes($('#icw-c-user-list'), users, $('#icw-c-user-search').val(), createSelectedUsers);
        });
    });
    $('#icw-c-user-search').on('input', function() {
        var q = $(this).val();
        ensureUsersLoaded(function(users) {
            renderUserCheckboxes($('#icw-c-user-list'), users, q, createSelectedUsers);
        });
    });
    $('#icw-c-user-list').on('change', 'input[type="checkbox"]', function() {
        var uid = parseInt(this.value, 10);
        if (this.checked) createSelectedUsers[uid] = true;
        else delete createSelectedUsers[uid];
        $('#icw-c-member-count').text(Object.keys(createSelectedUsers).length);
    });
    $('#icw-c-select-visible').on('click', function() {
        $('#icw-c-user-list input[type="checkbox"]').each(function() {
            this.checked = true;
            createSelectedUsers[parseInt(this.value, 10)] = true;
        });
        $('#icw-c-member-count').text(Object.keys(createSelectedUsers).length);
    });
    $('#icw-c-submit').on('click', function() { submitCreateRoom(false); });

    // Forward Modal Events
    $('#icw-fwd-search').on('input', function() {
        renderForwardRoomList($(this).val());
    });
    $('#icw-fwd-submit').on('click', function() {
        if (!state.forwardMsg) return;
        var ids = [];
        $('#icw-fwd-list input[type="checkbox"]:checked').each(function() { ids.push(this.value); });
        if (!ids.length) {
            alert('Pilih minimal satu room tujuan.');
            return;
        }
        var $btn = $(this).prop('disabled', true);
        $.post(API + 'forward_message', {
            message_id: state.forwardMsg.id,
            target_room_ids: ids
        }, function(res) {
            $btn.prop('disabled', false);
            if (res && res.status === 'ok') {
                $('#icw-modal-forward').removeClass('open');
                loadRooms(true);
                if (ids.indexOf(String(state.activeRoomId)) !== -1) fetchMessages(false);
            } else {
                alert((res && res.msg) || 'Gagal meneruskan pesan.');
            }
        }, 'json').fail(function() {
            $btn.prop('disabled', false);
            alert('Gagal meneruskan pesan.');
        });
    });

    // Close Overlays
    $('#icw-root').on('click', '.icw-close-overlay', function() {
        var $ov = $(this).closest('.icw-overlay');
        $ov.removeClass('open');
        if ($ov.attr('id') === 'icw-modal-preview') {
            $('#icw-prev-iframe').attr('src', 'about:blank');
        }
    });

    // Initial lightweight badge polling when collapsed
    fetchUnreadBadge();
    state.pollBadgeTimer = setInterval(function() {
        if (!state.isOpen) fetchUnreadBadge();
    }, 15000);
})();
</script>
