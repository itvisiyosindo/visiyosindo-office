<?php
$icwUserId = (int) sessPenggunaId();
if ($icwUserId <= 0) {
    return;
}
$icwIsAdmin = isAdmin() ? 1 : 0;
$icwSessionNameNorm = strtolower(preg_replace('/\s+/', '', (string) $this->session->userdata('nama')));
$icwCanPurge = ($icwIsAdmin === 1 || $icwUserId === 1 || strpos($icwSessionNameNorm, 'dimaschandra') !== false) ? 1 : 0;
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
    width: 880px;
    height: 600px;
    max-width: calc(100vw - 28px);
    max-height: calc(100vh - 56px);
    background: #ffffff;
    border-radius: 16px;
    border: 1px solid #cbd5e1;
    box-shadow: 0 24px 60px rgba(15, 23, 42, 0.24), 0 4px 16px rgba(15, 23, 42, 0.1);
    overflow: hidden;
    position: relative;
}
#icw-panel.open { display: flex; }
#icw-root.icw-fullscreen {
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    z-index: 1060;
}
#icw-panel.icw-max {
    width: 100vw;
    height: 100vh;
    height: 100dvh;
    max-width: 100vw;
    max-height: 100dvh;
    border-radius: 0;
    border: none;
    box-shadow: none;
}
#icw-panel.icw-max .icw-sidebar {
    width: 310px;
}
/* Hide standalone-only controls outside /internal_chat/app so .icw-top-btn/.icw-mm-item cannot override */
body:not(.icw-standalone-app) .icw-standalone-only { display: none !important; }
body.icw-standalone-app .icw-standalone-only { display: inline-flex; }
body.icw-standalone-app .icw-non-standalone-only,
body.icw-standalone-app #icw-launcher,
body.icw-standalone-app #icw-btn-open-app,
body.icw-standalone-app #icw-btn-max,
body.icw-standalone-app #icw-btn-min { display: none !important; }
body.icw-standalone-app #icw-root {
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    z-index: 1060;
}
body.icw-standalone-app #icw-panel {
    display: flex !important;
    width: 100%;
    height: 100%;
    max-width: 100%;
    max-height: 100%;
    border-radius: 0;
    border: none;
    box-shadow: none;
}
@media (min-width: 769px) {
    body.icw-standalone-app #icw-panel .icw-sidebar { width: 320px; }
}
#icw-panel ::-webkit-scrollbar { width: 5px; height: 5px; }
#icw-panel ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 999px; }
#icw-panel ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
#icw-panel ::-webkit-scrollbar-track { background: transparent; }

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
    white-space: nowrap;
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
    width: 294px;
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
    overflow: hidden;
}
.icw-avatar.has-img { background: #e2e8f0; border: 1px solid #cbd5e1; }
.icw-avatar img { width: 100%; height: 100%; object-fit: cover; display: block; }
.icw-avatar.icw-avatar-hdr { width: 32px; height: 32px; border-radius: 9px; cursor: pointer; }
.icw-avatar.icw-avatar-lg { width: 68px; height: 68px; border-radius: 16px; font-size: 22px; margin: 0 auto 8px; }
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
    background: #eef2f7;
    position: relative;
}
.icw-messages-stage {
    position: relative;
    flex: 1;
    min-height: 0;
    display: none;
    flex-direction: column;
    overflow: hidden;
}
.icw-messages-stage.show { display: flex; }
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
    padding: 8px 12px;
    border-radius: 14px 14px 14px 4px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06);
    word-break: break-word;
    line-height: 1.45;
    transition: box-shadow 0.25s, background 0.25s;
    max-width: 100%;
}
.icw-msg-row.mine .icw-bubble {
    border-radius: 14px 14px 4px 14px;
    background: #dbeafe;
    border-color: #bfdbfe;
    color: #0f172a;
}
.icw-msg-row.icw-bot-msg .icw-bubble {
    background: #f8faff;
    border-color: #bfdbfe;
    border-left: 3px solid #2563eb;
}
.icw-msg-row.icw-highlight .icw-bubble {
    box-shadow: 0 0 0 3px #f59e0b;
    background: #fef9c3;
}

.icw-msg-actions {
    opacity: 0;
    pointer-events: none;
    display: flex;
    gap: 3px;
    transition: opacity 0.15s;
    flex-shrink: 0;
}
.icw-msg-row:hover .icw-msg-actions,
.icw-msg-row.icw-actions-open .icw-msg-actions {
    opacity: 1;
    pointer-events: auto;
}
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
.icw-list-block {
    margin: 2px 0;
}
.icw-li {
    display: flex;
    align-items: flex-start;
    gap: 6px;
}
.icw-li-m {
    flex: 0 0 auto;
    min-width: 14px;
    font-weight: 600;
}
.icw-li-b {
    flex: 1 1 auto;
    min-width: 0;
}
.icw-msg-link {
    color: #1d4ed8 !important;
    text-decoration: underline !important;
    font-weight: 500;
    word-break: break-all;
    cursor: pointer;
}
.icw-msg-link:hover {
    color: #1e40af !important;
    background: rgba(37, 99, 235, 0.08);
    border-radius: 3px;
}
.icw-mention-chip {
    background: rgba(37, 99, 235, 0.14);
    color: #1d4ed8;
    font-weight: 600;
    padding: 0 4px;
    border-radius: 4px;
}
.icw-mention-chip.icw-mention-all {
    background: #fef3c7;
    color: #b45309;
    border: 1px solid #fde68a;
    font-weight: 700;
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
.icw-msg-row.icw-msg-sending .icw-bubble { opacity: 0.78; }
.icw-msg-row.icw-msg-sending .icw-msg-actions { display: none !important; }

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
    margin-top: 2px;
    max-width: 280px;
}
.icw-photo-wrap + .icw-msg-text,
.icw-pdf-card + .icw-msg-text,
.icw-photo-expired + .icw-msg-text {
    margin-top: 6px;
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
    margin-top: 4px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}
.icw-photo-dl {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 10.5px;
    font-weight: 600;
    color: #1d4ed8;
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    border-radius: 6px;
    padding: 2px 7px;
    text-decoration: none;
    flex-shrink: 0;
}
.icw-photo-dl:hover {
    background: #dbeafe;
    color: #1e40af;
    text-decoration: none;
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
.icw-pdf-card {
    margin-top: 6px;
    max-width: 300px;
    border: 1px solid #fecaca;
    background: #fef2f2;
    border-radius: 10px;
    padding: 8px 10px;
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.icw-pdf-top {
    display: flex;
    align-items: center;
    gap: 8px;
    min-width: 0;
}
.icw-pdf-ico {
    width: 34px;
    height: 34px;
    border-radius: 8px;
    background: #dc2626;
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    flex-shrink: 0;
}
.icw-pdf-info {
    min-width: 0;
    flex: 1;
}
.icw-pdf-name {
    font-size: 12px;
    font-weight: 700;
    color: #7f1d1d;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.icw-pdf-meta {
    font-size: 10px;
    color: #991b1b;
    margin-top: 1px;
}
.icw-pdf-actions {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
}
.icw-photo-bar-pdf {
    width: 36px;
    height: 36px;
    border-radius: 6px;
    background: #dc2626;
    color: #ffffff;
    display: none;
    align-items: center;
    justify-content: center;
    font-size: 17px;
    flex-shrink: 0;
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

.icw-typing-bar {
    display: none;
    align-items: center;
    gap: 7px;
    padding: 4px 12px;
    font-size: 11.5px;
    font-weight: 500;
    color: #059669;
    background: rgba(16, 185, 129, 0.08);
    border-bottom: 1px solid rgba(16, 185, 129, 0.18);
}
.icw-typing-bar.show { display: flex; }
.icw-typing-dots {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    flex-shrink: 0;
}
.icw-typing-dots span {
    width: 5px;
    height: 5px;
    border-radius: 50%;
    background: #10b981;
    animation: icwTypingBounce 1.2s infinite ease-in-out;
}
.icw-typing-dots span:nth-child(2) { animation-delay: 0.16s; }
.icw-typing-dots span:nth-child(3) { animation-delay: 0.32s; }
@keyframes icwTypingBounce {
    0%, 80%, 100% { transform: translateY(0); opacity: 0.4; }
    40% { transform: translateY(-3px); opacity: 1; }
}
.icw-typing-sub {
    color: #059669 !important;
    font-weight: 600;
    font-style: italic;
}
.icw-room-preview.is-typing {
    color: #059669 !important;
    font-weight: 600;
    font-style: italic;
}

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

/* Quick Filters, Pin Room, Mention Badge & Global Search */
.icw-search-row {
    display: flex;
    gap: 5px;
    align-items: center;
}
.icw-search-mode-btn {
    border: 1px solid #cbd5e1;
    background: #fff;
    color: #475569;
    border-radius: 8px;
    padding: 5px 8px;
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
    flex-shrink: 0;
    white-space: nowrap;
}
.icw-search-mode-btn.active {
    background: #1d4ed8;
    border-color: #1d4ed8;
    color: #fff;
}
.icw-quick-filters {
    display: flex;
    gap: 4px;
    margin-top: 6px;
}
.icw-qchip {
    flex: 1;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    color: #475569;
    border-radius: 7px;
    padding: 3px 5px;
    font-size: 10.5px;
    font-weight: 600;
    cursor: pointer;
    text-align: center;
    white-space: nowrap;
}
.icw-qchip.active {
    background: #eff6ff;
    border-color: #2563eb;
    color: #1d4ed8;
}
.icw-room-item { position: relative; }
.icw-pin-room-btn {
    border: none;
    background: transparent;
    color: #94a3b8;
    font-size: 11px;
    cursor: pointer;
    padding: 2px 4px;
    border-radius: 4px;
    opacity: 0;
    transition: opacity 0.15s, color 0.15s;
}
.icw-room-item:hover .icw-pin-room-btn,
.icw-pin-room-btn.pinned {
    opacity: 1;
}
.icw-pin-room-btn.pinned { color: #f59e0b; }
.icw-pin-room-btn:hover { background: rgba(15, 23, 42, 0.08); color: #1d4ed8; }
.icw-mention-badge {
    min-width: 18px;
    height: 18px;
    padding: 0 5px;
    border-radius: 999px;
    background: #ef4444;
    color: #fff;
    font-size: 10px;
    font-weight: 700;
    line-height: 18px;
    text-align: center;
    flex-shrink: 0;
}
.icw-muted-ico {
    font-size: 10px;
    color: #94a3b8;
    margin-left: 3px;
}
.icw-gsearch-item {
    padding: 8px 10px;
    border-radius: 9px;
    border: 1px solid #e2e8f0;
    background: #fff;
    margin-bottom: 6px;
    cursor: pointer;
    transition: background 0.15s;
}
.icw-gsearch-item:hover { background: #eff6ff; border-color: #93c5fd; }

/* Pinned Messages Banner */
.icw-pinned-bar {
    display: none;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 6px 12px;
    background: #fffbeb;
    border-bottom: 1px solid #fde68a;
    font-size: 11.5px;
    color: #92400e;
    position: relative;
    flex-shrink: 0;
}
.icw-pinned-bar.show { display: flex; }
.icw-pinned-main {
    display: flex;
    align-items: center;
    gap: 7px;
    min-width: 0;
    flex: 1;
    cursor: pointer;
}
.icw-pinned-text {
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.icw-pinned-dropdown {
    display: none;
    position: absolute;
    left: 8px;
    right: 8px;
    top: 100%;
    margin-top: 4px;
    max-height: 220px;
    overflow-y: auto;
    background: #fff;
    border: 1px solid #fde68a;
    border-radius: 10px;
    box-shadow: 0 10px 26px rgba(15, 23, 42, 0.16);
    z-index: 20;
    padding: 6px;
}
.icw-pinned-dropdown.open { display: block; }
.icw-pinned-drop-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
    padding: 6px 8px;
    border-radius: 7px;
    border-bottom: 1px solid #f1f5f9;
    cursor: pointer;
    color: #1e293b;
}
.icw-pinned-drop-item:hover { background: #fffbeb; }

/* In-Room Search Bar */
.icw-inroom-search {
    display: none;
    flex-direction: column;
    padding: 6px 12px;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    position: relative;
    flex-shrink: 0;
}
.icw-inroom-search.show { display: flex; }
.icw-inroom-results {
    display: none;
    max-height: 185px;
    overflow-y: auto;
    margin-top: 5px;
    background: #fff;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
}
.icw-inroom-results.show { display: block; }
.icw-inroom-res-item {
    padding: 6px 9px;
    border-bottom: 1px solid #f1f5f9;
    cursor: pointer;
    font-size: 11.5px;
}
.icw-inroom-res-item:hover { background: #eff6ff; }
.icw-search-hl {
    background: #dcfce7;
    color: #15803d;
    font-weight: 700;
    padding: 0 2px;
    border-radius: 3px;
}
.icw-inroom-row {
    display: flex;
    gap: 6px;
    align-items: center;
}
.icw-inroom-cal-btn {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #334155;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    flex-shrink: 0;
    font-size: 13.5px;
    position: relative;
}
.icw-inroom-cal-btn:hover { background: #eff6ff; color: #1d4ed8; border-color: #93c5fd; }
.icw-inroom-cal-btn.active { background: #2563eb; color: #ffffff; border-color: #2563eb; }
.icw-inroom-date-chip {
    display: none;
    align-items: center;
    gap: 5px;
    margin-top: 5px;
    align-self: flex-start;
    padding: 2px 8px;
    border-radius: 999px;
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    color: #1d4ed8;
    font-size: 11px;
    font-weight: 600;
}
.icw-inroom-date-chip.show { display: inline-flex; }
.icw-inroom-date-chip button {
    border: none;
    background: transparent;
    color: #1d4ed8;
    cursor: pointer;
    padding: 0 2px;
    font-size: 11px;
    line-height: 1;
}
.icw-cal-pop {
    display: none;
    position: absolute;
    top: 42px;
    left: 12px;
    width: 268px;
    max-width: calc(100% - 24px);
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 12px;
    box-shadow: 0 12px 30px rgba(15, 23, 42, 0.22);
    padding: 10px 12px 10px;
    z-index: 65;
    user-select: none;
}
.icw-cal-pop.open { display: block; }
.icw-cal-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 8px;
}
.icw-cal-month {
    font-size: 13px;
    font-weight: 700;
    color: #0f172a;
}
.icw-cal-nav {
    display: flex;
    gap: 4px;
}
.icw-cal-nav button {
    width: 26px;
    height: 26px;
    border-radius: 6px;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    color: #334155;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
}
.icw-cal-nav button:hover:not(:disabled) { background: #eff6ff; color: #1d4ed8; border-color: #93c5fd; }
.icw-cal-nav button:disabled { opacity: 0.35; cursor: not-allowed; }
.icw-cal-wds {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    text-align: center;
    font-size: 10.5px;
    font-weight: 600;
    color: #64748b;
    margin-bottom: 4px;
}
.icw-cal-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 2px;
}
.icw-cal-day {
    height: 32px;
    border: none;
    background: transparent;
    border-radius: 50%;
    font-size: 12px;
    font-weight: 600;
    color: #0f172a;
    cursor: pointer;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    position: relative;
    padding: 0;
}
.icw-cal-day:hover:not(:disabled) { background: #eff6ff; color: #1d4ed8; }
.icw-cal-day.other,
.icw-cal-day.future {
    color: #cbd5e1;
    font-weight: 400;
    cursor: default;
}
.icw-cal-day.today {
    background: #0f172a;
    color: #ffffff;
}
.icw-cal-day.selected {
    background: #2563eb;
    color: #ffffff;
}
.icw-cal-day.has-msg::after {
    content: '';
    width: 4px;
    height: 4px;
    border-radius: 50%;
    background: #10b981;
    position: absolute;
    bottom: 3px;
}
.icw-cal-day.today.has-msg::after,
.icw-cal-day.selected.has-msg::after {
    background: #ffffff;
}
.icw-cal-foot {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-top: 8px;
    padding-top: 7px;
    border-top: 1px solid #f1f5f9;
    font-size: 10.5px;
}
.icw-cal-foot-btn {
    border: none;
    background: transparent;
    color: #2563eb;
    font-weight: 600;
    cursor: pointer;
    padding: 2px 4px;
    font-size: 11px;
}
.icw-cal-foot-btn:hover { text-decoration: underline; }

/* Load Older History Bar */
.icw-load-older-bar {
    align-self: center;
    margin-bottom: 4px;
}
.icw-unread-divider {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    margin: 8px 0 6px;
    width: 100%;
}
.icw-unread-divider::before,
.icw-unread-divider::after {
    content: '';
    flex: 1;
    height: 1px;
    background: rgba(37, 99, 235, 0.25);
}
.icw-unread-divider span {
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
    border-radius: 999px;
    padding: 3px 12px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}
.icw-load-older-btn {
    border: 1px solid #cbd5e1;
    background: #fff;
    color: #1d4ed8;
    border-radius: 999px;
    padding: 4px 12px;
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.08);
}
.icw-load-older-btn:hover { background: #eff6ff; }

/* Floating @ Mention Jump & Scroll Bottom Buttons */
.icw-float-stack {
    position: absolute;
    right: 14px;
    bottom: 14px;
    display: flex;
    flex-direction: column;
    gap: 8px;
    z-index: 12;
    pointer-events: none;
}
.icw-float-circle {
    pointer-events: auto;
    display: none;
    width: 38px;
    height: 38px;
    border-radius: 999px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #1d4ed8;
    font-weight: 800;
    font-size: 15px;
    cursor: pointer;
    align-items: center;
    justify-content: center;
    box-shadow: 0 6px 18px rgba(15, 23, 42, 0.18);
    position: relative;
    transition: transform 0.15s, background 0.15s;
}
.icw-float-circle.show { display: inline-flex; }
.icw-float-circle:hover { transform: scale(1.06); background: #eff6ff; }
.icw-float-circle.icw-float-mention {
    background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
    color: #ffffff;
    border-color: #1d4ed8;
}
.icw-float-badge {
    position: absolute;
    top: -6px;
    right: -4px;
    min-width: 18px;
    height: 18px;
    padding: 0 5px;
    border-radius: 999px;
    background: #ef4444;
    color: #fff;
    font-size: 10px;
    font-weight: 700;
    line-height: 18px;
    text-align: center;
    border: 2px solid #fff;
}

/* Quick Reactions & Read Receipts */
.icw-reactions-row {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
    margin-top: 4px;
}
.icw-rx-pill {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    padding: 2px 7px;
    border-radius: 999px;
    border: 1px solid #cbd5e1;
    background: #fff;
    font-size: 11px;
    cursor: pointer;
    color: #334155;
    line-height: 1.3;
}
.icw-rx-pill.mine {
    background: #dbeafe;
    border-color: #3b82f6;
    color: #1d4ed8;
    font-weight: 700;
}
.icw-rx-pill:hover { border-color: #2563eb; }
.icw-rx-picker {
    position: absolute;
    bottom: 100%;
    margin-bottom: 4px;
    background: #fff;
    border: 1px solid #cbd5e1;
    border-radius: 999px;
    padding: 3px 6px;
    display: flex;
    gap: 2px;
    box-shadow: 0 6px 18px rgba(15, 23, 42, 0.16);
    z-index: 18;
}
.icw-msg-row.mine .icw-rx-picker { right: 0; }
.icw-msg-row.other .icw-rx-picker { left: 0; }
.icw-rx-opt {
    border: none;
    background: transparent;
    font-size: 15px;
    padding: 2px 4px;
    border-radius: 6px;
    cursor: pointer;
    line-height: 1;
}
.icw-rx-opt:hover { background: #eff6ff; transform: scale(1.18); }
.icw-read-receipt {
    display: inline-flex;
    align-items: center;
    gap: 2px;
    margin-left: 5px;
    cursor: pointer;
    color: #64748b;
    font-weight: 600;
}
.icw-read-receipt.all-read { color: #2563eb; }
.icw-read-receipt:hover { text-decoration: underline; }
.icw-pin-tag {
    color: #d97706;
    margin-right: 4px;
    font-size: 10px;
}
.icw-star-tag {
    color: #f59e0b;
    margin-right: 4px;
    font-size: 10px;
}
.icw-starred-item {
    padding: 9px 10px;
    border: 1px solid #e2e8f0;
    border-left: 3px solid #f59e0b;
    border-radius: 9px;
    background: #fffbeb;
    margin-bottom: 8px;
    cursor: pointer;
}
.icw-starred-item:hover { background: #fef3c7; }

/* Smart Card (/po, /stok, /task, /izin) */
.icw-smart-card {
    margin-top: 6px;
    border: 1px solid #cbd5e1;
    border-left: 4px solid #2563eb;
    border-radius: 9px;
    background: #ffffff;
    padding: 8px 10px;
    max-width: 320px;
    font-size: 12px;
}
.icw-smart-card.type-po { border-left-color: #2563eb; }
.icw-smart-card.type-pomasuk { border-left-color: #0284c7; }
.icw-smart-card.type-stok { border-left-color: #10b981; }
.icw-smart-card.type-tracking { border-left-color: #0f766e; }
.icw-smart-card.type-task { border-left-color: #8b5cf6; }
.icw-smart-card.type-izin { border-left-color: #f59e0b; }
.icw-smart-card.type-visilab { border-left-color: #06b6d4; }
.icw-smart-card.type-tiket { border-left-color: #ef4444; }
.icw-smart-card.type-training { border-left-color: #ec4899; }
.icw-smart-card.type-funnel { border-left-color: #6366f1; }
.icw-smart-card.type-pelanggan { border-left-color: #14b8a6; }
.icw-smart-card.type-karyawan { border-left-color: #22c55e; }
.icw-smart-card.type-kompetitor { border-left-color: #f97316; }
.icw-smart-card.type-forecast { border-left-color: #7c3aed; }
#icw-slash-popup { max-height: 245px; }
.icw-card-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
    margin-bottom: 4px;
}
.icw-card-kind {
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    color: #475569;
}
.icw-card-badge {
    font-size: 10px;
    font-weight: 700;
    padding: 1px 6px;
    border-radius: 999px;
    background: #e0f2fe;
    color: #0369a1;
}
.icw-card-badge.success { background: #dcfce7; color: #166534; }
.icw-card-badge.warning { background: #fef3c7; color: #92400e; }
.icw-card-badge.danger { background: #fee2e2; color: #b91c1c; }
.icw-card-badge.secondary { background: #e2e8f0; color: #475569; }
.icw-card-title { font-weight: 700; color: #0f172a; margin-bottom: 2px; }
.icw-card-sub { font-size: 11px; color: #64748b; margin-bottom: 5px; }
.icw-card-meta {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 4px 8px;
    padding: 5px 0;
    border-top: 1px dashed #e2e8f0;
    font-size: 11px;
}
.icw-card-meta-lbl { color: #64748b; font-size: 10px; }
.icw-card-meta-val { color: #1e293b; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.icw-card-bar {
    display: none;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 6px 12px;
    background: #f5f3ff;
    border-bottom: 1px solid #ddd6fe;
    font-size: 11.5px;
    color: #5b21b6;
}
.icw-card-bar.show { display: flex; }

/* Mini Poll & Checklist Card */
.icw-poll-card {
    margin-top: 6px;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    background: #ffffff;
    padding: 9px 11px;
    min-width: 240px;
    max-width: 320px;
}
.icw-poll-head {
    font-weight: 700;
    font-size: 12.5px;
    color: #0f172a;
    margin-bottom: 6px;
    display: flex;
    align-items: flex-start;
    gap: 6px;
}
.icw-poll-opt {
    position: relative;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    padding: 6px 9px;
    margin-bottom: 5px;
    cursor: pointer;
    overflow: hidden;
    background: #f8fafc;
    font-size: 12px;
}
.icw-poll-opt.voted { border-color: #2563eb; background: #eff6ff; }
.icw-poll-bar-fill {
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    background: rgba(37, 99, 235, 0.14);
    pointer-events: none;
    transition: width 0.25s;
}
.icw-poll-opt-inner {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
}
.icw-poll-foot {
    font-size: 10.5px;
    color: #64748b;
    margin-top: 4px;
    display: flex;
    justify-content: space-between;
}
.icw-chk-row {
    display: flex;
    align-items: flex-start;
    gap: 7px;
    padding: 4px 2px;
    border-bottom: 1px solid #f1f5f9;
    font-size: 12px;
    cursor: pointer;
}
.icw-chk-row.done .icw-chk-txt {
    text-decoration: line-through;
    color: #94a3b8;
}
.icw-chk-add-row {
    display: flex;
    gap: 4px;
    margin-top: 6px;
}
.icw-chk-add-row input {
    flex: 1;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    padding: 3px 7px;
    font-size: 11.5px;
}

/* Drag & Drop Photo Overlay */
.icw-drop-overlay {
    display: none;
    position: absolute;
    inset: 8px;
    background: rgba(239, 246, 255, 0.94);
    border: 2px dashed #2563eb;
    border-radius: 12px;
    z-index: 28;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    gap: 6px;
    color: #1d4ed8;
    font-weight: 700;
    pointer-events: none;
}
.icw-drop-overlay.show { display: flex; }

.icw-mobile-only { display: none; }
.icw-mobile-more-menu {
    display: none;
    position: absolute;
    top: calc(48px + env(safe-area-inset-top, 0px));
    right: 10px;
    width: 220px;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 12px;
    box-shadow: 0 12px 32px rgba(15, 23, 42, 0.25);
    padding: 6px;
    z-index: 80;
    color: #0f172a;
}
.icw-mobile-more-menu.open { display: block; }
.icw-mm-item {
    width: 100%;
    border: none;
    background: transparent;
    color: #1e293b;
    padding: 9px 10px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 10px;
    text-align: left;
    text-decoration: none;
    cursor: pointer;
}
.icw-mm-item:hover, .icw-mm-item:active { background: #f1f5f9; color: #0f172a; text-decoration: none; }
.icw-mm-item i { width: 18px; text-align: center; color: #475569; font-size: 14px; }
.icw-mm-font-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 7px 10px;
    font-size: 12.5px;
    font-weight: 600;
    color: #334155;
    border-top: 1px solid #f1f5f9;
    border-bottom: 1px solid #f1f5f9;
    margin: 4px 0;
}
.icw-mm-font-btns {
    display: inline-flex;
    align-items: center;
    gap: 4px;
}
.icw-mm-font-btns button {
    border: 1px solid #cbd5e1;
    background: #f8fafc;
    color: #0f172a;
    border-radius: 6px;
    padding: 3px 8px;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
}
.icw-attach-tray {
    display: none;
    grid-template-columns: repeat(3, 1fr);
    gap: 10px;
    padding: 12px 14px;
    background: #f8fafc;
    border-top: 1px solid #e2e8f0;
}
.icw-attach-tray.open { display: grid; }
.icw-attach-tile {
    border: none;
    background: transparent;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 5px;
    cursor: pointer;
    padding: 4px 2px;
    color: #334155;
    font-size: 11px;
    font-weight: 600;
}
.icw-attach-ico {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ffffff;
    font-size: 17px;
    box-shadow: 0 3px 10px rgba(15, 23, 42, 0.14);
}

#icw-panel.icw-is-mobile .icw-mobile-only { display: inline-flex; }
#icw-panel.icw-is-mobile .icw-desktop-tool { display: none !important; }
#icw-panel.icw-is-mobile .icw-sidebar { width: 100% !important; max-width: 100% !important; border-right: none !important; }
#icw-panel.icw-is-mobile.icw-mobile-chat .icw-topbar { display: none !important; }
#icw-panel.icw-is-mobile.icw-mobile-chat .icw-sidebar { display: none !important; }
#icw-panel.icw-is-mobile:not(.icw-mobile-chat) .icw-main { display: none !important; }
#icw-panel.icw-is-mobile.icw-mobile-chat .icw-main { display: flex !important; width: 100% !important; }
#icw-panel.icw-is-mobile #icw-btn-max { display: none !important; }
#icw-panel.icw-is-mobile .icw-topbar {
    padding: calc(10px + env(safe-area-inset-top, 0px)) 12px 10px;
}
#icw-panel.icw-is-mobile .icw-chat-header {
    padding: calc(8px + env(safe-area-inset-top, 0px)) 10px 8px;
}
#icw-panel.icw-is-mobile .icw-composer {
    padding: 7px 8px calc(8px + env(safe-area-inset-bottom, 0px));
    gap: 6px;
    align-items: flex-end;
}
#icw-panel.icw-is-mobile .icw-input-msg {
    border-radius: 20px;
    padding: 8px 13px;
    font-size: 15px;
    min-height: 38px;
}
#icw-panel.icw-is-mobile .icw-send-btn {
    width: 38px;
    height: 38px;
    padding: 0;
    border-radius: 50%;
    justify-content: center;
    flex-shrink: 0;
}
#icw-panel.icw-is-mobile .icw-send-btn .icw-btn-lbl-sm,
#icw-panel.icw-is-mobile .icw-top-btn .icw-btn-lbl-sm,
#icw-panel.icw-is-mobile .icw-hdr-btn .icw-btn-lbl-sm { display: none; }
#icw-panel.icw-is-mobile #icw-btn-attach-mobile {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    font-size: 16px;
    flex-shrink: 0;
}
#icw-panel.icw-is-mobile .icw-pdf-card,
#icw-panel.icw-is-mobile .icw-photo-wrap,
#icw-panel.icw-is-mobile .icw-smart-card,
#icw-panel.icw-is-mobile .icw-poll-card,
#icw-panel.icw-is-mobile .icw-gdrive-card {
    max-width: 100%;
    min-width: 0;
}
#icw-panel.icw-is-mobile .icw-photo-bar-left,
#icw-panel.icw-is-mobile .icw-reply-bar > div,
#icw-panel.icw-is-mobile .icw-edit-bar > div,
#icw-panel.icw-is-mobile .icw-card-bar > div {
    min-width: 0;
    flex: 1;
}
#icw-panel.icw-is-mobile #icw-photo-bar-name,
#icw-panel.icw-is-mobile #icw-reply-bar-text,
#icw-panel.icw-is-mobile #icw-edit-bar-text,
#icw-panel.icw-is-mobile #icw-card-bar-sub {
    max-width: 100% !important;
}

@media (max-width: 768px) {
    .icw-mobile-only { display: inline-flex; }
    .icw-desktop-tool { display: none !important; }
    #icw-panel.icw-mobile-chat .icw-topbar { display: none !important; }
    #icw-root { right: 12px; bottom: 14px; }
    #icw-root.icw-panel-open {
        inset: 0;
        right: 0;
        bottom: 0;
        left: 0;
        top: 0;
        z-index: 1090;
    }
    #icw-launcher {
        padding: 10px 15px;
        font-size: 13.5px;
    }
    #icw-panel,
    #icw-panel.icw-max {
        width: 100vw;
        height: 100vh;
        height: 100dvh;
        max-width: 100vw;
        max-height: 100dvh;
        border-radius: 0;
        border: none;
        box-shadow: none;
    }
    .icw-topbar {
        padding: 10px 10px;
        gap: 6px;
    }
    .icw-topbar-title {
        font-size: 13.5px;
        min-width: 0;
    }
    .icw-topbar-title span {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .icw-topbar-actions { gap: 4px; flex-shrink: 0; }
    .icw-top-btn {
        padding: 6px 8px;
        min-height: 32px;
        min-width: 32px;
        justify-content: center;
    }
    .icw-top-btn .icw-btn-lbl-sm { display: none; }
    #icw-btn-max { display: none !important; }

    body.icw-standalone-app #icw-panel .icw-sidebar,
    #icw-panel.icw-max .icw-sidebar,
    #icw-panel .icw-sidebar { width: 100% !important; max-width: 100% !important; border-right: none !important; }
    #icw-panel.icw-mobile-chat .icw-sidebar { display: none !important; }
    #icw-panel:not(.icw-mobile-chat) .icw-main { display: none !important; }
    #icw-panel.icw-mobile-chat .icw-main { display: flex !important; width: 100% !important; }

    .icw-room-item { padding: 11px 10px; }
    .icw-pin-room-btn { opacity: 0.7; }

    .icw-chat-header { padding: 8px 10px; gap: 6px; }
    .icw-chat-title { font-size: 13.5px; }
    .icw-chat-header-actions { gap: 4px; }
    .icw-hdr-btn { padding: 6px 8px; min-height: 32px; font-size: 11.5px; }
    .icw-hdr-btn .icw-btn-lbl-sm { display: none; }

    .icw-messages { padding: 10px 10px 14px; gap: 9px; }
    .icw-msg-row { max-width: 90%; }
    .icw-bubble-wrap {
        flex-direction: column !important;
        align-items: flex-start;
        gap: 4px;
    }
    .icw-msg-row.mine .icw-bubble-wrap { align-items: flex-end; }
    .icw-msg-actions {
        display: none;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 999px;
        padding: 3px 6px;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.14);
        opacity: 1;
        pointer-events: auto;
    }
    .icw-msg-row.icw-actions-open .icw-msg-actions { display: flex; }
    .icw-act-btn { width: 28px; height: 28px; font-size: 12px; border-radius: 999px; }

    .icw-smart-card,
    .icw-poll-card,
    .icw-gdrive-card,
    .icw-photo-wrap {
        min-width: 0;
        max-width: 100%;
    }
    .icw-card-meta { grid-template-columns: 1fr; }
    .icw-reply-quote-text { max-width: 68vw; }

    .icw-composer {
        padding: 7px 8px calc(7px + env(safe-area-inset-bottom, 0px));
        gap: 5px;
    }
    .icw-icon-btn { width: 34px; height: 34px; font-size: 14px; border-radius: 8px; }
    .icw-input-msg {
        font-size: 15px;
        padding: 7px 10px;
        min-height: 34px;
    }
    .icw-send-btn {
        height: 34px;
        padding: 0 11px;
        border-radius: 8px;
    }
    .icw-send-btn .icw-btn-lbl-sm { display: none; }

    .icw-drawer { width: 100%; border-left: none; }
    .icw-overlay { padding: 8px; }
    .icw-modal,
    .icw-modal.icw-modal-lg {
        max-width: 100%;
        max-height: 94dvh;
        height: auto;
        border-radius: 12px;
    }
    .icw-modal.icw-modal-lg { height: 92dvh; }
    .icw-float-stack { right: 12px; bottom: 12px; }
    .icw-float-circle { width: 40px; height: 40px; }
}

@media (max-width: 420px) {
    .icw-topbar-title span { max-width: 96px; }
    .icw-qchip { font-size: 10px; padding: 4px 3px; }
    .icw-search-mode-btn .icw-btn-lbl-sm { display: none; }
    .icw-composer { gap: 4px; padding-left: 6px; padding-right: 6px; }
    .icw-icon-btn { width: 30px; height: 32px; font-size: 13px; }
    .icw-font-val { display: none; }
}

/* Kontrol Ukuran Font & Tema Warna Per Pengguna */
#icw-panel {
    --icw-fs: 13px;
    --icw-chat-bg: #eef2f7;
    --icw-chat-bg-fg: #475569;
    --icw-sys-bg: #e2e8f0;
    --icw-mine-bg: #dbeafe;
    --icw-mine-fg: #0f172a;
    --icw-mine-muted: #475569;
    --icw-mine-link: #1d4ed8;
    --icw-mine-quote-bg: rgba(15, 23, 42, 0.06);
    --icw-other-bg: #ffffff;
    --icw-other-fg: #1e293b;
    --icw-other-muted: #64748b;
    --icw-other-link: #1d4ed8;
    --icw-other-quote-bg: rgba(15, 23, 42, 0.06);
    --icw-side-bg: #f8fafc;
    --icw-side-fg: #1e293b;
    --icw-side-muted: #64748b;
    --icw-side-border: #e2e8f0;
    --icw-side-ctrl: #ffffff;
    --icw-side-hover: rgba(15, 23, 42, 0.06);
    --icw-side-active: #dbeafe;
    --icw-hdr-bg: #ffffff;
    --icw-hdr-fg: #0f172a;
    --icw-hdr-muted: #64748b;
    --icw-hdr-border: #e2e8f0;
    --icw-hdr-btn: #f8fafc;
    --icw-comp-bg: #ffffff;
    --icw-comp-fg: #1e293b;
    --icw-comp-muted: #64748b;
    --icw-comp-border: #cbd5e1;
    --icw-comp-input: #f8fafc;
}
#icw-panel .icw-sidebar {
    background: var(--icw-side-bg);
    border-right-color: var(--icw-side-border);
    color: var(--icw-side-fg);
}
#icw-panel .icw-sidebar .icw-tabs {
    background: var(--icw-side-bg);
    border-bottom-color: var(--icw-side-border);
}
#icw-panel .icw-sidebar .icw-tab { color: var(--icw-side-muted); }
#icw-panel .icw-sidebar .icw-tab.active { color: #2563eb; border-bottom-color: #2563eb; }
#icw-panel .icw-sidebar-tools {
    background: var(--icw-side-bg);
    border-bottom-color: var(--icw-side-border);
}
#icw-panel .icw-sidebar .icw-search-input,
#icw-panel .icw-sidebar .icw-search-input:focus {
    background: var(--icw-side-ctrl);
    color: var(--icw-side-fg);
    border-color: var(--icw-side-border);
}
#icw-panel .icw-sidebar .icw-search-input:focus { border-color: #2563eb; }
#icw-panel .icw-sidebar .icw-search-input::placeholder { color: var(--icw-side-muted); }
#icw-panel .icw-sidebar .icw-search-mode-btn:not(.active),
#icw-panel .icw-sidebar .icw-qchip:not(.active),
#icw-panel .icw-sidebar .icw-pill:not(.active) {
    background: var(--icw-side-ctrl);
    color: var(--icw-side-fg);
    border-color: var(--icw-side-border);
}
#icw-panel .icw-sidebar .icw-qchip.active {
    background: var(--icw-side-active);
    border-color: #2563eb;
    color: var(--icw-side-fg);
}
#icw-panel .icw-room-item { color: var(--icw-side-fg); }
#icw-panel .icw-room-item:hover { background: var(--icw-side-hover); }
#icw-panel .icw-room-item.active { background: var(--icw-side-active); }
#icw-panel .icw-room-name { color: var(--icw-side-fg); }
#icw-panel .icw-room-preview,
#icw-panel .icw-room-time,
#icw-panel .icw-pin-room-btn:not(.pinned) { color: var(--icw-side-muted); }

#icw-panel .icw-chat-header {
    background: var(--icw-hdr-bg);
    border-bottom-color: var(--icw-hdr-border);
    color: var(--icw-hdr-fg);
}
#icw-panel .icw-chat-title { color: var(--icw-hdr-fg); }
#icw-panel .icw-chat-sub { color: var(--icw-hdr-muted); }
#icw-panel .icw-hdr-btn:not(.btn-finish):not(.btn-reopen) {
    background: var(--icw-hdr-btn);
    color: var(--icw-hdr-fg);
    border-color: var(--icw-hdr-border);
}

#icw-panel .icw-composer-wrap {
    background: var(--icw-comp-bg);
    border-top-color: var(--icw-comp-border);
}
#icw-panel .icw-composer { background: var(--icw-comp-bg); }
#icw-panel .icw-input-msg {
    background: var(--icw-comp-input);
    color: var(--icw-comp-fg);
    border-color: var(--icw-comp-border);
}
#icw-panel .icw-input-msg::placeholder { color: var(--icw-comp-muted); }
#icw-panel .icw-composer .icw-icon-btn:not(.active) {
    background: var(--icw-comp-input);
    color: var(--icw-comp-fg);
    border-color: var(--icw-comp-border);
}

#icw-panel .icw-messages-stage,
#icw-panel .icw-messages { background: var(--icw-chat-bg); }
#icw-panel .icw-msg-sender { color: var(--icw-chat-bg-fg); }
#icw-panel .icw-sys-msg { background: var(--icw-sys-bg); color: var(--icw-chat-bg-fg); }
#icw-panel .icw-msg-row.other:not(.icw-highlight) .icw-bubble {
    background: var(--icw-other-bg);
    color: var(--icw-other-fg);
    border-color: rgba(15, 23, 42, 0.14);
}
#icw-panel .icw-msg-row.other .icw-reply-quote { background: var(--icw-other-quote-bg); }
#icw-panel .icw-msg-row.other .icw-reply-quote-sender { color: var(--icw-other-link); }
#icw-panel .icw-msg-row.other .icw-msg-time,
#icw-panel .icw-msg-row.other .icw-edited-tag,
#icw-panel .icw-msg-row.other .icw-forwarded-label,
#icw-panel .icw-msg-row.other .icw-reply-quote-text { color: var(--icw-other-muted); }
#icw-panel .icw-msg-row.other .icw-msg-link { color: var(--icw-other-link) !important; }
#icw-panel .icw-msg-row.mine:not(.icw-highlight) .icw-bubble {
    background: var(--icw-mine-bg);
    color: var(--icw-mine-fg);
    border-color: rgba(15, 23, 42, 0.14);
}
#icw-panel .icw-msg-row.mine .icw-reply-quote { background: var(--icw-mine-quote-bg); }
#icw-panel .icw-msg-row.mine .icw-reply-quote-sender { color: var(--icw-mine-link); }
#icw-panel .icw-msg-row.mine .icw-msg-time,
#icw-panel .icw-msg-row.mine .icw-edited-tag,
#icw-panel .icw-msg-row.mine .icw-forwarded-label,
#icw-panel .icw-msg-row.mine .icw-reply-quote-text { color: var(--icw-mine-muted); }
#icw-panel .icw-msg-row.mine .icw-msg-link { color: var(--icw-mine-link) !important; }

/* Gaya Bubble Chat Lucu (Personal) */
#icw-panel[data-bubble-style="pill"] .icw-msg-row.other .icw-bubble,
#icw-panel[data-bubble-style="pill"] #icw-th-pv-other {
    border-radius: 22px 22px 22px 6px;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.10);
}
#icw-panel[data-bubble-style="pill"] .icw-msg-row.mine .icw-bubble,
#icw-panel[data-bubble-style="pill"] #icw-th-pv-mine {
    border-radius: 22px 22px 6px 22px;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.10);
}
#icw-panel[data-bubble-style="comic"] .icw-msg-row.other .icw-bubble,
#icw-panel[data-bubble-style="comic"] #icw-th-pv-other {
    border-radius: 16px 16px 16px 4px;
    border: 2px solid #0f172a !important;
    box-shadow: 3px 3px 0 #0f172a;
}
#icw-panel[data-bubble-style="comic"] .icw-msg-row.mine .icw-bubble,
#icw-panel[data-bubble-style="comic"] #icw-th-pv-mine {
    border-radius: 16px 16px 4px 16px;
    border: 2px solid #0f172a !important;
    box-shadow: -3px 3px 0 #0f172a;
}
#icw-panel[data-bubble-style="cat"] .icw-bubble,
#icw-panel[data-bubble-style="cat"] .icw-theme-pv-bub {
    position: relative;
    border-radius: 18px;
    margin-top: 7px;
}
#icw-panel[data-bubble-style="cat"] .icw-bubble::before,
#icw-panel[data-bubble-style="cat"] .icw-bubble::after,
#icw-panel[data-bubble-style="cat"] .icw-theme-pv-bub::before,
#icw-panel[data-bubble-style="cat"] .icw-theme-pv-bub::after {
    content: '';
    position: absolute;
    top: -8px;
    width: 0;
    height: 0;
    border-left: 7px solid transparent;
    border-right: 7px solid transparent;
    border-bottom: 10px solid var(--icw-other-bg);
    pointer-events: none;
}
#icw-panel[data-bubble-style="cat"] .icw-bubble::before,
#icw-panel[data-bubble-style="cat"] .icw-theme-pv-bub::before { left: 10px; transform: rotate(-12deg); }
#icw-panel[data-bubble-style="cat"] .icw-bubble::after,
#icw-panel[data-bubble-style="cat"] .icw-theme-pv-bub::after { right: 10px; transform: rotate(12deg); }
#icw-panel[data-bubble-style="cat"] .icw-msg-row.mine .icw-bubble::before,
#icw-panel[data-bubble-style="cat"] .icw-msg-row.mine .icw-bubble::after,
#icw-panel[data-bubble-style="cat"] #icw-th-pv-mine::before,
#icw-panel[data-bubble-style="cat"] #icw-th-pv-mine::after {
    border-bottom-color: var(--icw-mine-bg);
}
#icw-panel[data-bubble-style="bear"] .icw-bubble,
#icw-panel[data-bubble-style="bear"] .icw-theme-pv-bub {
    position: relative;
    border-radius: 20px;
    margin-top: 6px;
}
#icw-panel[data-bubble-style="bear"] .icw-bubble::before,
#icw-panel[data-bubble-style="bear"] .icw-bubble::after,
#icw-panel[data-bubble-style="bear"] .icw-theme-pv-bub::before,
#icw-panel[data-bubble-style="bear"] .icw-theme-pv-bub::after {
    content: '';
    position: absolute;
    top: -6px;
    width: 13px;
    height: 13px;
    border-radius: 50%;
    background: var(--icw-other-bg);
    border: 1px solid rgba(15, 23, 42, 0.14);
    border-bottom-color: transparent;
    pointer-events: none;
}
#icw-panel[data-bubble-style="bear"] .icw-bubble::before,
#icw-panel[data-bubble-style="bear"] .icw-theme-pv-bub::before { left: 10px; }
#icw-panel[data-bubble-style="bear"] .icw-bubble::after,
#icw-panel[data-bubble-style="bear"] .icw-theme-pv-bub::after { right: 10px; }
#icw-panel[data-bubble-style="bear"] .icw-msg-row.mine .icw-bubble::before,
#icw-panel[data-bubble-style="bear"] .icw-msg-row.mine .icw-bubble::after,
#icw-panel[data-bubble-style="bear"] #icw-th-pv-mine::before,
#icw-panel[data-bubble-style="bear"] #icw-th-pv-mine::after {
    background: var(--icw-mine-bg);
}
#icw-panel[data-bubble-style="stitch"] .icw-msg-row.other .icw-bubble,
#icw-panel[data-bubble-style="stitch"] #icw-th-pv-other {
    border-radius: 4px 18px 18px 18px;
    border: 2px dashed var(--icw-other-muted) !important;
    box-shadow: 0 3px 8px rgba(15, 23, 42, 0.08);
}
#icw-panel[data-bubble-style="stitch"] .icw-msg-row.mine .icw-bubble,
#icw-panel[data-bubble-style="stitch"] #icw-th-pv-mine {
    border-radius: 18px 4px 18px 18px;
    border: 2px dashed var(--icw-mine-muted) !important;
    box-shadow: 0 3px 8px rgba(15, 23, 42, 0.08);
}
.icw-theme-preset.active { border-color: #2563eb; background: #dbeafe; color: #1d4ed8; }

/* #2 Keputusan Final, #3 Thread, #4 Pengingat, #7 Konfirmasi Wajib */
.icw-decision-ribbon {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    background: #dcfce7;
    color: #166534;
    border: 1px solid #86efac;
    border-radius: 999px;
    padding: 2px 8px;
    font-size: 10px;
    font-weight: 700;
    margin-bottom: 5px;
}
.icw-msg-row.icw-is-decision .icw-bubble {
    border-left: 3.5px solid #16a34a !important;
}
.icw-thread-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    margin-top: 4px;
    padding: 3px 9px;
    border-radius: 999px;
    border: 1px solid #bfdbfe;
    background: #eff6ff;
    color: #1d4ed8;
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
}
.icw-thread-pill:hover { background: #dbeafe; }
.icw-ack-bar {
    display: none;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 5px 10px;
    background: #fef3c7;
    border-top: 1px solid #fcd34d;
    color: #92400e;
    font-size: 11.5px;
    font-weight: 600;
}
.icw-ack-bar.show { display: flex; }
.icw-ack-box {
    margin-top: 7px;
    padding-top: 6px;
    border-top: 1px dashed rgba(15, 23, 42, 0.16);
}
.icw-ack-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
    font-size: 10.5px;
    font-weight: 700;
    margin-bottom: 5px;
}
.icw-ack-btns {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
}
.icw-ack-btn {
    border: 1px solid #cbd5e1;
    background: rgba(255, 255, 255, 0.85);
    color: #334155;
    border-radius: 999px;
    padding: 3px 8px;
    font-size: 10.5px;
    font-weight: 600;
    cursor: pointer;
}
.icw-ack-btn:hover { border-color: #2563eb; color: #1d4ed8; }
.icw-ack-btn.active-paham { background: #16a34a; border-color: #16a34a; color: #fff; }
.icw-ack-btn.active-setuju { background: #2563eb; border-color: #2563eb; color: #fff; }
.icw-ack-btn.active-diskusi { background: #d97706; border-color: #d97706; color: #fff; }
.icw-ack-progress {
    font-size: 10.5px;
    color: #2563eb;
    cursor: pointer;
    text-decoration: underline;
    background: none;
    border: none;
    padding: 0;
    font-weight: 600;
}
.icw-thread-root-card {
    background: #f8fafc;
    border: 1px solid #cbd5e1;
    border-left: 4px solid #2563eb;
    border-radius: 9px;
    padding: 9px 11px;
    margin-bottom: 10px;
}
.icw-thread-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.icw-thread-item {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    padding: 7px 10px;
}
.icw-thread-item.mine { background: #eff6ff; border-color: #bfdbfe; }
.icw-thread-item.icw-thread-highlight { background: #fef9c3; border-color: #f59e0b; transition: background 0.4s ease; }
.icw-rem-presets { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 10px; }
.icw-rem-preset {
    border: 1px solid #cbd5e1;
    background: #fff;
    color: #334155;
    border-radius: 999px;
    padding: 4px 10px;
    font-size: 11.5px;
    font-weight: 600;
    cursor: pointer;
}
.icw-rem-preset.active { background: #2563eb; border-color: #2563eb; color: #fff; }

/* WhatsApp-style Right-Click / Long-Press Context Menu */
.icw-ctx-wrap {
    display: none;
    position: fixed;
    z-index: 2147483640;
    flex-direction: column;
    align-items: flex-start;
    gap: 6px;
    user-select: none;
    animation: icwCtxPop 0.14s ease-out;
}
.icw-ctx-wrap.open { display: flex; }
.icw-ctx-wrap.align-right { align-items: flex-end; }
@keyframes icwCtxPop {
    from { opacity: 0; transform: scale(0.95); }
    to   { opacity: 1; transform: scale(1); }
}
.icw-ctx-emojis {
    display: flex;
    align-items: center;
    gap: 4px;
    padding: 5px 8px;
    background: #1e293b;
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 999px;
    box-shadow: 0 10px 26px rgba(15, 23, 42, 0.35);
}
.icw-ctx-emoji-btn {
    border: none;
    background: transparent;
    font-size: 19px;
    line-height: 1;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: transform 0.12s ease, background 0.12s ease;
}
.icw-ctx-emoji-btn:hover { background: rgba(255, 255, 255, 0.14); transform: scale(1.22); }
.icw-ctx-card {
    min-width: 205px;
    max-width: 245px;
    background: #1e293b;
    color: #f1f5f9;
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 12px;
    padding: 6px 0;
    box-shadow: 0 14px 36px rgba(15, 23, 42, 0.42);
}
.icw-ctx-item {
    width: 100%;
    border: none;
    background: transparent;
    color: #f1f5f9;
    padding: 8px 14px;
    font-size: 12.5px;
    font-weight: 500;
    text-align: left;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 11px;
    text-decoration: none;
}
.icw-ctx-item i { width: 16px; text-align: center; color: #94a3b8; font-size: 13px; }
.icw-ctx-item:hover { background: rgba(255, 255, 255, 0.10); color: #fff; text-decoration: none; }
.icw-ctx-item:hover i { color: #fff; }
.icw-ctx-item.danger { color: #fca5a5; }
.icw-ctx-item.danger i { color: #f87171; }
.icw-ctx-item.danger:hover { background: rgba(239, 68, 68, 0.18); color: #fecaca; }
.icw-ctx-sep { height: 1px; background: rgba(255, 255, 255, 0.10); margin: 4px 0; }
.icw-mini-toast {
    position: fixed;
    left: 50%;
    bottom: 28px;
    transform: translateX(-50%) translateY(16px);
    background: #0f172a;
    color: #fff;
    padding: 7px 15px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 600;
    box-shadow: 0 8px 24px rgba(15, 23, 42, 0.35);
    z-index: 2147483645;
    opacity: 0;
    pointer-events: none;
    transition: opacity 0.18s ease, transform 0.18s ease;
}
.icw-mini-toast.show { opacity: 1; transform: translateX(-50%) translateY(0); }
.icw-theme-presets {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-bottom: 12px;
}
.icw-theme-preset {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    border: 1px solid #cbd5e1;
    background: #fff;
    color: #334155;
    border-radius: 999px;
    padding: 4px 10px;
    font-size: 11.5px;
    font-weight: 600;
    cursor: pointer;
}
.icw-theme-preset:hover { border-color: #2563eb; background: #eff6ff; color: #1d4ed8; }
.icw-theme-dots { display: inline-flex; gap: 2px; }
.icw-theme-dots i { width: 10px; height: 10px; border-radius: 50%; border: 1px solid rgba(15,23,42,0.2); display: inline-block; }
.icw-theme-preview {
    border-radius: 10px;
    padding: 10px 12px;
    border: 1px solid #cbd5e1;
    display: flex;
    flex-direction: column;
    gap: 6px;
    margin-bottom: 12px;
}
.icw-theme-pv-bub {
    padding: 6px 10px;
    border-radius: 10px;
    font-size: 12px;
    max-width: 78%;
    border: 1px solid rgba(15, 23, 42, 0.12);
}
.icw-theme-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 8px;
}
.icw-theme-pick {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 5px;
    padding: 8px 6px;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    background: #f8fafc;
    font-size: 11px;
    font-weight: 600;
    color: #334155;
    text-align: center;
}
.icw-theme-pick input[type="color"] {
    width: 42px;
    height: 30px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    padding: 2px;
    background: #fff;
    cursor: pointer;
}
.icw-font-ctrl {
    display: inline-flex;
    align-items: center;
    background: rgba(255, 255, 255, 0.14);
    border: 1px solid rgba(255, 255, 255, 0.24);
    border-radius: 7px;
    overflow: hidden;
    flex-shrink: 0;
}
.icw-font-btn, .icw-font-val {
    border: none;
    background: transparent;
    color: #fff;
    height: 26px;
    padding: 0 6px;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
    line-height: 1;
}
.icw-font-val {
    font-size: 10.5px;
    font-weight: 600;
    opacity: 0.9;
    border-left: 1px solid rgba(255, 255, 255, 0.18);
    border-right: 1px solid rgba(255, 255, 255, 0.18);
    min-width: 26px;
}
.icw-font-btn:hover, .icw-font-val:hover { background: rgba(255, 255, 255, 0.22); }
.icw-font-btn:disabled { opacity: 0.4; cursor: not-allowed; }
#icw-panel .icw-msg-text,
#icw-panel .icw-input,
#icw-panel .icw-input-msg { font-size: var(--icw-fs, 13px); }
#icw-panel .icw-chat-title { font-size: calc(var(--icw-fs, 13px) + 0.5px); }
#icw-panel .icw-room-name,
#icw-panel .icw-card-title,
#icw-panel .icw-poll-q { font-size: calc(var(--icw-fs, 13px) - 0.5px); }
#icw-panel .icw-card-sub,
#icw-panel .icw-poll-opt,
#icw-panel .icw-chk-row { font-size: calc(var(--icw-fs, 13px) - 1px); }
#icw-panel .icw-room-preview,
#icw-panel .icw-reply-quote { font-size: calc(var(--icw-fs, 13px) - 1.5px); }
#icw-panel .icw-msg-sender,
#icw-panel .icw-reply-quote-sender,
#icw-panel .icw-sys-msg { font-size: calc(var(--icw-fs, 13px) - 2px); }

/* Skala & Proporsi Mobile (Smartphone / PWA) ala WhatsApp — ditaruh terakhir agar tidak tertimpa */
#icw-panel.icw-is-mobile .icw-topbar {
    padding: calc(12px + env(safe-area-inset-top, 0px)) 14px 12px;
}
#icw-panel.icw-is-mobile .icw-topbar-title {
    font-size: 18px;
    font-weight: 700;
}
#icw-panel.icw-is-mobile .icw-topbar-title span {
    max-width: none;
}
#icw-panel.icw-is-mobile .icw-top-btn {
    width: 38px;
    height: 38px;
    padding: 0;
    font-size: 16px;
    border-radius: 10px;
    justify-content: center;
}
#icw-panel.icw-is-mobile .icw-sidebar {
    flex: 1 1 auto;
    height: 100%;
    min-height: 0;
}
#icw-panel.icw-is-mobile .icw-tabs {
    padding: 4px 10px 0;
}
#icw-panel.icw-is-mobile .icw-tab {
    padding: 13px 8px;
    font-size: 15px;
    gap: 6px;
}
#icw-panel.icw-is-mobile .icw-tab-badge {
    font-size: 12px;
    padding: 2px 7px;
}
#icw-panel.icw-is-mobile .icw-sidebar-tools {
    padding: 10px 12px;
}
#icw-panel.icw-is-mobile .icw-search-input {
    font-size: 15.5px;
    padding: 10px 14px;
    border-radius: 22px;
}
#icw-panel.icw-is-mobile .icw-search-mode-btn {
    padding: 9px 13px;
    font-size: 13.5px;
    border-radius: 22px;
}
#icw-panel.icw-is-mobile .icw-quick-filters,
#icw-panel.icw-is-mobile .icw-status-pills {
    margin-top: 9px;
    gap: 6px;
}
#icw-panel.icw-is-mobile .icw-qchip,
#icw-panel.icw-is-mobile .icw-pill {
    font-size: 13px;
    padding: 7px 11px;
    border-radius: 999px;
}
#icw-panel.icw-is-mobile .icw-room-list {
    padding: 0;
}
#icw-panel.icw-is-mobile .icw-room-item {
    padding: 14px 15px;
    gap: 14px;
    align-items: center;
    border-radius: 0;
    margin-bottom: 0;
    border-bottom: 1px solid rgba(148, 163, 184, 0.24);
}
#icw-panel.icw-is-mobile .icw-room-item .icw-avatar {
    width: 46px;
    height: 46px;
    border-radius: 50%;
    font-size: 16px;
}
#icw-panel.icw-is-mobile .icw-room-name {
    font-size: 15.5px !important;
    font-weight: 600;
    line-height: 1.3;
}
#icw-panel.icw-is-mobile .icw-room-preview {
    font-size: 13.5px !important;
    line-height: 1.35;
}
#icw-panel.icw-is-mobile .icw-room-time {
    font-size: 12px;
}
#icw-panel.icw-is-mobile .icw-room-bottom {
    margin-top: 3px;
}
#icw-panel.icw-is-mobile .icw-unread {
    min-width: 22px;
    height: 22px;
    line-height: 22px;
    font-size: 11.5px;
    padding: 0 6px;
}
#icw-panel.icw-is-mobile .icw-tag {
    font-size: 11px;
    padding: 2px 7px;
}
#icw-panel.icw-is-mobile .icw-pin-room-btn:not(.pinned) {
    display: none;
}
#icw-panel.icw-is-mobile .icw-avatar.icw-avatar-hdr {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    font-size: 14px;
}
#icw-panel.icw-is-mobile .icw-chat-title {
    font-size: 15.5px !important;
}
#icw-panel.icw-is-mobile .icw-chat-sub {
    font-size: 12px;
}
#icw-panel.icw-is-mobile .icw-msg-row {
    max-width: 88%;
}
#icw-panel.icw-is-mobile .icw-bubble-wrap {
    flex-direction: column !important;
    align-items: flex-start;
    gap: 4px;
}
#icw-panel.icw-is-mobile .icw-msg-row.mine .icw-bubble-wrap {
    align-items: flex-end;
}
#icw-panel.icw-is-mobile .icw-msg-actions {
    display: none;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 999px;
    padding: 3px 6px;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.14);
    opacity: 1;
    pointer-events: auto;
}
#icw-panel.icw-is-mobile .icw-msg-row.icw-actions-open .icw-msg-actions {
    display: flex;
}
#icw-panel.icw-is-mobile .icw-msg-text {
    font-size: 14.5px !important;
    line-height: 1.45;
}
#icw-panel.icw-is-mobile .icw-msg-sender {
    font-size: 12.5px !important;
}
#icw-panel.icw-is-mobile .icw-msg-time {
    font-size: 11px;
}
#icw-panel.icw-is-mobile .icw-drawer {
    width: 100% !important;
    max-width: 100% !important;
    border-left: none !important;
}
#icw-panel.icw-is-mobile .icw-overlay {
    padding: 10px;
}
#icw-panel.icw-is-mobile .icw-modal,
#icw-panel.icw-is-mobile .icw-modal.icw-modal-lg {
    max-width: 100%;
    max-height: 92%;
    border-radius: 12px;
}
#icw-root.icw-desktop-site-fix {
    right: auto !important;
    bottom: auto !important;
    transform-origin: 0 0 !important;
}

@media (max-width: 768px) {
    #icw-panel .icw-topbar-title { font-size: 18px; }
    #icw-panel .icw-tab { padding: 13px 8px; font-size: 15px; }
    #icw-panel .icw-search-input { font-size: 15.5px; padding: 10px 14px; border-radius: 22px; }
    #icw-panel .icw-qchip,
    #icw-panel .icw-pill { font-size: 13px; padding: 7px 11px; }
    #icw-panel .icw-room-list { padding: 0; }
    #icw-panel .icw-room-item { padding: 14px 15px; gap: 14px; align-items: center; border-radius: 0; margin-bottom: 0; border-bottom: 1px solid rgba(148, 163, 184, 0.24); }
    #icw-panel .icw-room-item .icw-avatar { width: 52px; height: 52px; border-radius: 50%; font-size: 18px; }
    #icw-panel .icw-room-name { font-size: 16.5px !important; font-weight: 600; line-height: 1.3; }
    #icw-panel .icw-room-preview { font-size: 14px !important; line-height: 1.35; }
    #icw-panel .icw-room-time { font-size: 12.5px; }
    #icw-panel .icw-unread { min-width: 24px; height: 24px; line-height: 24px; font-size: 12px; padding: 0 7px; }
    #icw-panel .icw-chat-title { font-size: 16.5px !important; }
    #icw-panel .icw-msg-text { font-size: 15.5px !important; line-height: 1.45; }
}
</style>

<div id="icw-root" data-user-id="<?= $icwUserId ?>" data-is-admin="<?= $icwIsAdmin ?>" data-can-purge="<?= $icwCanPurge ?>">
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
                <button type="button" class="icw-top-btn icw-btn-primary" id="icw-btn-open-case" title="Open Case / Project Room Baru">
                    <i class="fas fa-plus"></i> <span class="icw-btn-lbl-sm">Open Case</span>
                </button>
                <button type="button" class="icw-top-btn icw-desktop-tool" id="icw-btn-open-div" title="Buat Grup Divisi Baru">
                    <i class="fas fa-users"></i> <span class="icw-btn-lbl-sm">+ Divisi</span>
                </button>
                <?php if ($icwIsAdmin): ?>
                <button type="button" class="icw-top-btn icw-desktop-tool" id="icw-btn-links" title="Tautkan Akun Jabatan & Pribadi">
                    <i class="fas fa-link"></i> <span class="icw-btn-lbl-sm">Akun</span>
                </button>
                <?php endif; ?>
                <div class="icw-font-ctrl icw-desktop-tool" title="Atur ukuran huruf chat">
                    <button type="button" class="icw-font-btn" id="icw-btn-font-dec" title="Perkecil huruf">A-</button>
                    <button type="button" class="icw-font-val" id="icw-btn-font-reset" title="Klik untuk reset ke normal (13px)">13</button>
                    <button type="button" class="icw-font-btn" id="icw-btn-font-inc" title="Perbesar huruf">A+</button>
                </div>
                <button type="button" class="icw-top-btn" id="icw-btn-starred" title="Pesan Berbintang Saya">
                    <i class="fas fa-star" style="color:#fbbf24;"></i>
                </button>
                <button type="button" class="icw-top-btn icw-desktop-tool" id="icw-btn-theme" title="Atur Warna Chat &amp; Background">
                    <i class="fas fa-palette"></i>
                </button>
                <button type="button" class="icw-top-btn icw-desktop-tool" id="icw-btn-notif" title="Notifikasi Desktop & Suara">
                    <i class="fas fa-bell"></i>
                </button>
                <a href="<?= base_url('internal_chat/app') ?>" target="_blank" rel="noopener" class="icw-top-btn icw-desktop-tool" id="icw-btn-open-app" title="Buka / Install Aplikasi Chat VYM (PWA)" style="text-decoration:none;background:#059669;border-color:#10b981;">
                    <i class="fas fa-download"></i> <span class="icw-btn-lbl-sm">Install App</span>
                </a>
                <button type="button" class="icw-top-btn icw-standalone-only" id="icw-btn-install-pwa" title="Install Chat VYM ke HP / Laptop" style="background:#059669;border-color:#10b981;">
                    <i class="fas fa-download"></i> <span class="icw-btn-lbl-sm">Install App</span>
                </button>
                <a href="<?= base_url('dashboard') ?>" class="icw-top-btn icw-standalone-only icw-desktop-tool" id="icw-btn-back-office" title="Buka Dashboard Office" style="text-decoration:none;">
                    <i class="fas fa-th-large"></i> <span class="icw-btn-lbl-sm">Office</span>
                </a>
                <button type="button" class="icw-top-btn icw-mobile-only" id="icw-mobile-more-btn" title="Menu Lainnya">
                    <i class="fas fa-ellipsis-v"></i>
                </button>
                <button type="button" class="icw-top-btn" id="icw-btn-max" title="Full Layar">
                    <i class="fas fa-expand-alt"></i>
                </button>
                <button type="button" class="icw-top-btn" id="icw-btn-min" title="Tutup">
                    <i class="fas fa-minus"></i>
                </button>
            </div>
        </div>

        <!-- Dropdown Menu Mobile (⋮) agar topbar HP selalu rapi -->
        <div class="icw-mobile-more-menu" id="icw-mobile-more-menu">
            <button type="button" class="icw-mm-item" data-mm-act="new-div"><i class="fas fa-users"></i><span>Buat Grup Divisi</span></button>
            <?php if ($icwIsAdmin): ?>
            <button type="button" class="icw-mm-item" data-mm-act="links"><i class="fas fa-link"></i><span>Tautkan Akun</span></button>
            <?php endif; ?>
            <div class="icw-mm-font-row">
                <span><i class="fas fa-text-height" style="width:18px;text-align:center;color:#475569;margin-right:8px;"></i>Huruf</span>
                <div class="icw-mm-font-btns">
                    <button type="button" data-mm-act="font-dec">A-</button>
                    <button type="button" data-mm-act="font-reset" id="icw-mm-font-val">13</button>
                    <button type="button" data-mm-act="font-inc">A+</button>
                </div>
            </div>
            <button type="button" class="icw-mm-item" data-mm-act="theme"><i class="fas fa-palette"></i><span>Warna &amp; Gaya Chat</span></button>
            <button type="button" class="icw-mm-item" data-mm-act="notif"><i class="fas fa-bell"></i><span id="icw-mm-notif-lbl">Notifikasi &amp; Suara</span></button>
            <a href="<?= base_url('internal_chat/app') ?>" class="icw-mm-item icw-non-standalone-only"><i class="fas fa-download"></i><span>Install Aplikasi Chat</span></a>
            <a href="<?= base_url('dashboard') ?>" class="icw-mm-item icw-standalone-only"><i class="fas fa-th-large"></i><span>Buka Office VYM</span></a>
        </div>

        <div id="icw-update-banner" style="display:none;align-items:center;justify-content:space-between;gap:8px;padding:6px 12px;background:#eff6ff;border-bottom:1px solid #bfdbfe;font-size:11.5px;color:#1d4ed8;flex-shrink:0;">
            <span><i class="fas fa-sync-alt"></i> Pembaruan fitur Chat tersedia. Muat ulang agar tampilan terbaru aktif.</span>
            <button type="button" class="icw-btn-pri" id="icw-btn-reload-ui" style="padding:3px 10px;font-size:11px;">Muat Ulang</button>
        </div>

        <div id="icw-notif-perm-bar" style="display:none;align-items:center;justify-content:space-between;gap:8px;padding:7px 12px;background:#ecfdf5;border-bottom:1px solid #a7f3d0;font-size:12px;color:#065f46;flex-shrink:0;">
            <span style="min-width:0;"><i class="fas fa-bell" style="margin-right:4px;"></i> Aktifkan notifikasi agar pesan baru muncul di atas &amp; bisa dibalas langsung.</span>
            <div style="display:flex;align-items:center;gap:5px;flex-shrink:0;">
                <button type="button" class="icw-btn-pri" id="icw-btn-enable-notif" style="background:#059669;border-color:#059669;padding:4px 10px;font-size:11.5px;">Aktifkan</button>
                <button type="button" class="icw-act-btn" id="icw-btn-dismiss-notif" title="Nanti saja"><i class="fas fa-times"></i></button>
            </div>
        </div>

        <div class="icw-body">
            <!-- Left Sidebar -->
            <div class="icw-sidebar">
                <div class="icw-tabs">
                    <button type="button" class="icw-tab active" data-tab="division">
                        <i class="fas fa-building"></i> Divisi
                        <span class="icw-tab-badge" id="icw-tab-badge-division">0</span>
                    </button>
                    <button type="button" class="icw-tab" data-tab="project">
                        <i class="fas fa-briefcase"></i> Case / Project
                        <span class="icw-tab-badge" id="icw-tab-badge-project">0</span>
                    </button>
                </div>
                <div class="icw-sidebar-tools">
                    <div class="icw-search-row">
                        <input type="text" class="icw-search-input" id="icw-room-search" placeholder="Cari room / customer / PO...">
                        <button type="button" class="icw-search-mode-btn" id="icw-btn-global-search" title="Cari isi pesan di semua room">
                            <i class="fas fa-search"></i> <span class="icw-btn-lbl-sm">Pesan</span>
                        </button>
                    </div>
                    <div class="icw-quick-filters" id="icw-quick-filters">
                        <button type="button" class="icw-qchip active" data-qfilter="all">Semua</button>
                        <button type="button" class="icw-qchip" data-qfilter="unread">Belum Dibaca <span id="icw-qf-unread-cnt"></span></button>
                        <button type="button" class="icw-qchip" data-qfilter="mention">@Tag Saya <span id="icw-qf-mention-cnt"></span></button>
                    </div>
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
                    <button type="button" class="icw-hdr-btn icw-mobile-only" id="icw-btn-back-list" title="Kembali ke Daftar Room"><i class="fas fa-arrow-left"></i></button>
                    <div id="icw-active-avatar" title="Info & Foto Profil Grup" style="flex-shrink:0;"></div>
                    <div class="icw-chat-header-info">
                        <div class="icw-chat-title" id="icw-active-title"></div>
                        <div class="icw-chat-sub" id="icw-active-sub"></div>
                    </div>
                    <div class="icw-chat-header-actions">
                        <button type="button" class="icw-hdr-btn" id="icw-btn-inroom-search" title="Cari Pesan di Room Ini">
                            <i class="fas fa-search"></i>
                        </button>
                        <button type="button" class="icw-hdr-btn" id="icw-btn-mute-room" title="Bisukan / Aktifkan Notifikasi Room">
                            <i class="fas fa-bell"></i>
                        </button>
                        <button type="button" class="icw-hdr-btn" id="icw-btn-toggle-status" style="display:none;"></button>
                        <button type="button" class="icw-hdr-btn" id="icw-btn-info" title="Anggota & File GDrive">
                            <i class="fas fa-info-circle"></i> <span class="icw-btn-lbl-sm">Info</span>
                        </button>
                    </div>
                </div>

                <div class="icw-pinned-bar" id="icw-pinned-bar">
                    <div class="icw-pinned-main" id="icw-pinned-main" title="Klik untuk loncat ke pesan disematkan">
                        <i class="fas fa-thumbtack" style="color:#d97706;flex-shrink:0;"></i>
                        <div style="min-width:0;flex:1;">
                            <div style="font-size:10px;font-weight:700;color:#b45309;" id="icw-pinned-label">Pesan Disematkan</div>
                            <div class="icw-pinned-text" id="icw-pinned-text"></div>
                        </div>
                    </div>
                    <button type="button" class="icw-act-btn" id="icw-pinned-list-btn" title="Lihat semua pesan disematkan" style="display:none;">
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    <div class="icw-pinned-dropdown" id="icw-pinned-dropdown"></div>
                </div>

                <div class="icw-inroom-search" id="icw-inroom-search">
                    <div class="icw-inroom-row">
                        <button type="button" class="icw-inroom-cal-btn" id="icw-inroom-cal-btn" title="Cari berdasarkan Tanggal (Kalender)">
                            <i class="far fa-calendar-alt"></i>
                        </button>
                        <input type="text" class="icw-search-input" id="icw-inroom-search-input" placeholder="Cari pesan di room ini atau pilih tanggal di kalender...">
                        <button type="button" class="icw-act-btn" id="icw-inroom-search-close" title="Tutup Pencarian"><i class="fas fa-times"></i></button>
                    </div>
                    <div class="icw-inroom-date-chip" id="icw-inroom-date-chip">
                        <i class="far fa-calendar-check"></i>
                        <span id="icw-inroom-date-label"></span>
                        <button type="button" id="icw-inroom-date-clear" title="Hapus Filter Tanggal"><i class="fas fa-times"></i></button>
                    </div>
                    <div class="icw-cal-pop" id="icw-inroom-cal-pop">
                        <div class="icw-cal-head">
                            <span class="icw-cal-month" id="icw-cal-month-label"></span>
                            <div class="icw-cal-nav">
                                <button type="button" id="icw-cal-prev" title="Bulan Sebelumnya"><i class="fas fa-chevron-left"></i></button>
                                <button type="button" id="icw-cal-next" title="Bulan Berikutnya"><i class="fas fa-chevron-right"></i></button>
                            </div>
                        </div>
                        <div class="icw-cal-wds">
                            <span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
                        </div>
                        <div class="icw-cal-grid" id="icw-cal-grid"></div>
                        <div class="icw-cal-foot">
                            <span style="color:#64748b;display:inline-flex;align-items:center;gap:4px;"><span style="width:6px;height:6px;border-radius:50%;background:#10b981;display:inline-block;"></span> Ada chat</span>
                            <div style="display:flex;gap:8px;">
                                <button type="button" class="icw-cal-foot-btn" id="icw-cal-clear" style="display:none;color:#dc2626;">Reset</button>
                                <button type="button" class="icw-cal-foot-btn" id="icw-cal-today">Hari Ini</button>
                            </div>
                        </div>
                    </div>
                    <div class="icw-inroom-results" id="icw-inroom-results"></div>
                </div>

                <div class="icw-finished-banner" id="icw-finished-banner">
                    <span><i class="fas fa-archive"></i> Case berstatus <strong>Selesai</strong>. History tetap tersimpan.</span>
                    <div style="display:flex;gap:5px;flex-shrink:0;">
                        <button type="button" class="icw-hdr-btn" id="icw-btn-banner-minutes" style="padding:3px 8px;font-size:11px;" title="Cetak / Ekspor Notulen PDF"><i class="fas fa-file-alt"></i> Notulen</button>
                        <button type="button" class="icw-hdr-btn btn-reopen" id="icw-btn-banner-reopen" style="padding:3px 8px;font-size:11px;">Buka Lagi</button>
                    </div>
                </div>

                <div class="icw-messages-stage" id="icw-messages-stage">
                    <div class="icw-messages" id="icw-messages"></div>

                    <!-- Floating @ Mention Jump & Scroll Bottom Buttons -->
                    <div class="icw-float-stack">
                        <button type="button" class="icw-float-circle icw-float-mention" id="icw-btn-jump-mention" title="Loncat ke pesan yang men-tag Anda">
                            <span>@</span>
                            <span class="icw-float-badge" id="icw-jump-mention-cnt">0</span>
                        </button>
                        <button type="button" class="icw-float-circle" id="icw-btn-jump-bottom" title="Ke pesan terbaru">
                            <i class="fas fa-chevron-down"></i>
                        </button>
                    </div>
                </div>

                <!-- Drag & Drop Photo / PDF Overlay -->
                <div class="icw-drop-overlay" id="icw-drop-overlay">
                    <i class="fas fa-cloud-upload-alt" style="font-size:32px;"></i>
                    <div>Lepas foto atau PDF di sini untuk melampirkan</div>
                    <div style="font-size:11px;font-weight:500;color:#475569;">Foto dikompres &lt; 100 KB • PDF maks. 10 MB • bertahan 30 hari</div>
                </div>

                <div class="icw-composer-wrap" id="icw-composer-wrap">
                    <div class="icw-mention-popup" id="icw-mention-popup"></div>
                    <div class="icw-mention-popup" id="icw-slash-popup"></div>

                    <div class="icw-typing-bar" id="icw-typing-bar">
                        <span class="icw-typing-dots"><span></span><span></span><span></span></span>
                        <span id="icw-typing-text" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"></span>
                    </div>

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

                    <div class="icw-card-bar" id="icw-card-bar">
                        <div style="min-width:0;">
                            <div style="font-weight:700;" id="icw-card-bar-title"></div>
                            <div style="font-size:10.5px;color:#6d28d9;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:340px;" id="icw-card-bar-sub"></div>
                        </div>
                        <button type="button" class="icw-act-btn" id="icw-card-cancel" title="Hapus Smart Card"><i class="fas fa-times"></i></button>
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
                            <div class="icw-photo-bar-pdf" id="icw-photo-bar-pdf-icon"><i class="fas fa-file-pdf"></i></div>
                            <div style="min-width:0;">
                                <div style="font-weight:600;color:#166534;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:260px;" id="icw-photo-bar-name"></div>
                                <div style="font-size:10.5px;color:#15803d;" id="icw-photo-bar-sub"><i class="far fa-clock"></i> Otomatis dikompres &lt; 100 KB • bertahan 30 hari</div>
                            </div>
                        </div>
                        <button type="button" class="icw-act-btn" id="icw-photo-cancel" title="Batal Lampiran"><i class="fas fa-times"></i></button>
                    </div>

                    <div class="icw-ack-bar" id="icw-ack-bar">
                        <span><i class="fas fa-user-check"></i> Mode <strong>Konfirmasi Wajib</strong> aktif — anggota dapat menekan Paham / Setuju / Butuh Diskusi</span>
                        <button type="button" class="icw-act-btn" id="icw-ack-cancel" title="Nonaktifkan Konfirmasi Wajib"><i class="fas fa-times"></i></button>
                    </div>

                    <!-- Mobile Attachment Grid (+ ala WhatsApp) -->
                    <div class="icw-attach-tray" id="icw-attach-tray">
                        <button type="button" class="icw-attach-tile" data-attach-act="photo">
                            <span class="icw-attach-ico" style="background:#2563eb;"><i class="fas fa-image"></i></span>
                            <span>Foto</span>
                        </button>
                        <button type="button" class="icw-attach-tile" data-attach-act="pdf">
                            <span class="icw-attach-ico" style="background:#dc2626;"><i class="fas fa-file-pdf"></i></span>
                            <span>Dokumen PDF</span>
                        </button>
                        <button type="button" class="icw-attach-tile" data-attach-act="gdrive">
                            <span class="icw-attach-ico" style="background:#16a34a;"><i class="fab fa-google-drive"></i></span>
                            <span>Google Drive</span>
                        </button>
                        <button type="button" class="icw-attach-tile" data-attach-act="poll">
                            <span class="icw-attach-ico" style="background:#7c3aed;"><i class="fas fa-poll"></i></span>
                            <span>Polling / List</span>
                        </button>
                        <button type="button" class="icw-attach-tile" data-attach-act="ack">
                            <span class="icw-attach-ico" style="background:#0d9488;"><i class="fas fa-user-check"></i></span>
                            <span>Konfirmasi</span>
                        </button>
                        <button type="button" class="icw-attach-tile" data-attach-act="slash">
                            <span class="icw-attach-ico" style="background:#d97706;font-weight:800;font-size:19px;">/</span>
                            <span>Smart Card</span>
                        </button>
                    </div>

                    <div class="icw-composer">
                        <input type="file" id="icw-photo-input" accept="image/jpeg,image/png,image/gif,image/webp,application/pdf,.pdf" style="display:none;">
                        <input type="file" id="icw-pdf-input" accept="application/pdf,.pdf" style="display:none;">
                        <button type="button" class="icw-icon-btn icw-mobile-only" id="icw-btn-attach-mobile" title="Lampirkan Foto, PDF, Drive, Polling, atau Smart Card">
                            <i class="fas fa-plus"></i>
                        </button>
                        <button type="button" class="icw-icon-btn icw-desktop-tool" id="icw-btn-photo" title="Kirim Foto (Klik, Drag & Drop, atau Ctrl+V — kompres otomatis)">
                            <i class="fas fa-image"></i>
                        </button>
                        <button type="button" class="icw-icon-btn icw-desktop-tool" id="icw-btn-pdf" title="Kirim Dokumen PDF (maks. 10 MB — bertahan 30 hari)">
                            <i class="fas fa-file-pdf"></i>
                        </button>
                        <button type="button" class="icw-icon-btn icw-desktop-tool" id="icw-btn-gdrive" title="Lampirkan Link Google Drive">
                            <i class="fab fa-google-drive"></i>
                        </button>
                        <button type="button" class="icw-icon-btn icw-desktop-tool" id="icw-btn-poll" title="Buat Mini Polling atau Checklist">
                            <i class="fas fa-poll"></i>
                        </button>
                        <button type="button" class="icw-icon-btn icw-desktop-tool" id="icw-btn-ack-toggle" title="Minta Konfirmasi Anggota (Paham / Setuju / Butuh Diskusi)">
                            <i class="fas fa-user-check"></i>
                        </button>
                        <button type="button" class="icw-icon-btn icw-desktop-tool" id="icw-btn-slash" title="Sisipkan Smart Card (/po, /stok, /tracking, /tiket, /pelanggan, dll.)" style="font-weight:800;font-size:15px;">
                            /
                        </button>
                        <textarea class="icw-input-msg" id="icw-input-msg" rows="1" enterkeyhint="enter" placeholder="Tulis pesan, @tag / @semua, atau ketik / untuk Smart Card..."></textarea>
                        <button type="button" class="icw-send-btn" id="icw-btn-send" title="Kirim Pesan">
                            <i class="fas fa-paper-plane"></i> <span class="icw-btn-lbl-sm">Kirim</span>
                        </button>
                    </div>
                </div>

                <!-- Info & Files Drawer -->
                <div class="icw-drawer" id="icw-drawer">
                    <div class="icw-drawer-head">
                        <span>Info Room</span>
                        <div style="display:flex;gap:5px;align-items:center;">
                            <button type="button" class="icw-btn-sec" id="icw-btn-export-minutes" style="font-size:10.5px;padding:3px 7px;" title="Cetak / Ekspor Notulen PDF"><i class="fas fa-file-alt"></i> Notulen</button>
                            <button type="button" class="icw-act-btn" id="icw-drawer-close"><i class="fas fa-times"></i></button>
                        </div>
                    </div>
                    <div class="icw-tabs" style="padding-top:4px;">
                        <button type="button" class="icw-tab active" data-dtab="members" style="font-size:11px;padding:7px 2px;">Anggota</button>
                        <button type="button" class="icw-tab" data-dtab="decisions" style="font-size:11px;padding:7px 2px;">Keputusan</button>
                        <button type="button" class="icw-tab" data-dtab="reminders" style="font-size:11px;padding:7px 2px;">Pengingat</button>
                        <button type="button" class="icw-tab" data-dtab="files" style="font-size:11px;padding:7px 2px;">GDrive</button>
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
                                <option value="tracking_perizinan">Tracking Perizinan (AKL/AKD/ISO)</option>
                                <option value="request_fitur_it">Minta Fitur ke IT</option>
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
                        <div id="icw-c-bob-note" style="margin-bottom:6px;padding:6px 8px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:6px;font-size:11px;color:#1d4ed8;">
                            <i class="fas fa-user-shield"></i> Direktur (<strong>Bob Ariyos</strong>) otomatis bergabung di setiap Open Case.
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

        <!-- Modal: Pesan Berbintang -->
        <div class="icw-overlay" id="icw-modal-starred">
            <div class="icw-modal" style="max-width:480px;height:78%;">
                <div class="icw-modal-head">
                    <span><i class="fas fa-star" style="color:#f59e0b;"></i> Pesan Berbintang</span>
                    <button type="button" class="icw-act-btn icw-close-overlay"><i class="fas fa-times"></i></button>
                </div>
                <div style="display:flex;gap:6px;padding:8px 14px;border-bottom:1px solid #e2e8f0;background:#f8fafc;">
                    <button type="button" class="icw-btn-pri icw-starred-tab" data-scope="all" style="font-size:11.5px;padding:4px 10px;">Semua Room</button>
                    <button type="button" class="icw-btn-sec icw-starred-tab" data-scope="room" id="icw-starred-tab-room" style="font-size:11.5px;padding:4px 10px;">Room Ini</button>
                </div>
                <div class="icw-modal-body" id="icw-starred-list" style="overflow-y:auto;"></div>
                <div class="icw-modal-foot">
                    <button type="button" class="icw-btn-sec icw-close-overlay">Tutup</button>
                </div>
            </div>
        </div>

        <!-- Modal: Lightbox Foto Sementara -->
        <div class="icw-overlay" id="icw-modal-img">
            <div class="icw-modal icw-modal-lg">
                <div class="icw-modal-head">
                    <span><i class="fas fa-image text-primary"></i> Preview Foto (Bertahan 30 Hari)</span>
                    <div style="display:flex;gap:6px;align-items:center;">
                        <a href="#" id="icw-lightbox-download" class="icw-btn-sec" download style="text-decoration:none;padding:4px 9px;font-size:11.5px;">
                            <i class="fas fa-download"></i> Download
                        </a>
                        <button type="button" class="icw-act-btn icw-close-overlay"><i class="fas fa-times"></i></button>
                    </div>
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

        <!-- Modal: Read Receipts (Dibaca oleh siapa) -->
        <div class="icw-overlay" id="icw-modal-reads">
            <div class="icw-modal" style="max-width:400px;">
                <div class="icw-modal-head">
                    <span><i class="fas fa-check-double text-primary"></i> Info Pembaca Pesan</span>
                    <button type="button" class="icw-act-btn icw-close-overlay"><i class="fas fa-times"></i></button>
                </div>
                <div class="icw-modal-body" id="icw-reads-body"></div>
                <div class="icw-modal-foot">
                    <button type="button" class="icw-btn-sec icw-close-overlay">Tutup</button>
                </div>
            </div>
        </div>

        <!-- Modal: Buat Mini Polling atau Checklist -->
        <div class="icw-overlay" id="icw-modal-poll">
            <div class="icw-modal" style="max-width:460px;">
                <div class="icw-modal-head">
                    <span><i class="fas fa-poll text-primary"></i> Buat Polling / Checklist</span>
                    <button type="button" class="icw-act-btn icw-close-overlay"><i class="fas fa-times"></i></button>
                </div>
                <div class="icw-tabs" style="padding-top:4px;">
                    <button type="button" class="icw-tab active" data-ptab="poll"><i class="fas fa-poll-h"></i> Mini Polling</button>
                    <button type="button" class="icw-tab" data-ptab="checklist"><i class="fas fa-tasks"></i> Checklist</button>
                </div>
                <div class="icw-modal-body">
                    <div id="icw-poll-form-pane">
                        <div class="icw-field">
                            <label>Pertanyaan Polling <span style="color:#ef4444;">*</span></label>
                            <input type="text" id="icw-poll-question" placeholder="Contoh: Jadwal meeting koordinasi besok jam berapa?">
                        </div>
                        <div class="icw-field">
                            <label>Opsi Jawaban (minimal 2, maks. 8)</label>
                            <div id="icw-poll-options-list"></div>
                            <button type="button" class="icw-btn-sec" id="icw-poll-add-opt" style="margin-top:5px;font-size:11px;padding:4px 9px;">
                                <i class="fas fa-plus"></i> Tambah Opsi
                            </button>
                        </div>
                        <label style="display:flex;align-items:center;gap:6px;font-size:12px;cursor:pointer;">
                            <input type="checkbox" id="icw-poll-multi"> Izinkan memilih lebih dari 1 opsi
                        </label>
                    </div>
                    <div id="icw-chk-form-pane" style="display:none;">
                        <div class="icw-field">
                            <label>Judul Checklist <span style="color:#ef4444;">*</span></label>
                            <input type="text" id="icw-chk-title" placeholder="Contoh: Kelengkapan Berkas Pengiriman RSUD">
                        </div>
                        <div class="icw-field">
                            <label>Daftar Item Tugas</label>
                            <div id="icw-chk-items-list"></div>
                            <button type="button" class="icw-btn-sec" id="icw-chk-add-row" style="margin-top:5px;font-size:11px;padding:4px 9px;">
                                <i class="fas fa-plus"></i> Tambah Item
                            </button>
                        </div>
                    </div>
                </div>
                <div class="icw-modal-foot">
                    <button type="button" class="icw-btn-sec icw-close-overlay">Batal</button>
                    <button type="button" class="icw-btn-pri" id="icw-poll-submit">Kirim ke Room</button>
                </div>
            </div>
        </div>

        <!-- Modal: Atur Warna Chat & Background -->
        <div class="icw-overlay" id="icw-modal-theme">
            <div class="icw-modal" style="max-width:440px;">
                <div class="icw-modal-head">
                    <span><i class="fas fa-palette text-primary"></i> Warna Tampilan Chat</span>
                    <button type="button" class="icw-act-btn icw-close-overlay"><i class="fas fa-times"></i></button>
                </div>
                <div class="icw-modal-body">
                    <div id="icw-th-preview" style="display:flex;border:1px solid #cbd5e1;border-radius:10px;overflow:hidden;margin-bottom:12px;min-height:112px;">
                        <div id="icw-th-pv-side" style="width:34%;padding:8px;border-right:1px solid rgba(15,23,42,0.12);font-size:10.5px;display:flex;flex-direction:column;gap:5px;">
                            <div style="font-weight:700;">Daftar Room</div>
                            <div id="icw-th-pv-side-act" style="padding:4px 6px;border-radius:6px;font-weight:600;">Teknisi VYM</div>
                            <div style="opacity:0.75;padding:0 6px;">Visilab</div>
                        </div>
                        <div style="flex:1;display:flex;flex-direction:column;min-width:0;">
                            <div id="icw-th-pv-hdr" style="padding:6px 10px;font-size:11px;font-weight:700;border-bottom:1px solid rgba(15,23,42,0.1);">TEKNISI MEDIKAL</div>
                            <div id="icw-th-pv-bg" style="flex:1;padding:8px 10px;display:flex;flex-direction:column;gap:6px;">
                                <div class="icw-theme-pv-bub" id="icw-th-pv-other" style="align-self:flex-start;">Contoh pesan orang</div>
                                <div class="icw-theme-pv-bub" id="icw-th-pv-mine" style="align-self:flex-end;">Contoh pesan kita 👍</div>
                            </div>
                            <div id="icw-th-pv-comp" style="padding:6px 10px;font-size:10.5px;border-top:1px solid rgba(15,23,42,0.1);opacity:0.9;">Tulis pesan...</div>
                        </div>
                    </div>
                    <div style="font-size:11px;font-weight:700;color:#64748b;margin-bottom:6px;">PRESET NYAMAN DI MATA</div>
                    <div class="icw-theme-presets" id="icw-th-presets"></div>
                    <div style="font-size:11px;font-weight:700;color:#64748b;margin-bottom:6px;">GAYA BUBBLE CHAT</div>
                    <div class="icw-theme-presets" id="icw-th-bubbles"></div>
                    <div style="font-size:11px;font-weight:700;color:#64748b;margin-bottom:6px;">PILIH WARNA BEBAS</div>
                    <div class="icw-theme-grid">
                        <label class="icw-theme-pick">
                            <span>Background</span>
                            <input type="color" id="icw-th-bg" value="#eef2f7">
                        </label>
                        <label class="icw-theme-pick">
                            <span>Chat Kita</span>
                            <input type="color" id="icw-th-mine" value="#dbeafe">
                        </label>
                        <label class="icw-theme-pick">
                            <span>Chat Orang</span>
                            <input type="color" id="icw-th-other" value="#ffffff">
                        </label>
                        <label class="icw-theme-pick">
                            <span>Sidebar</span>
                            <input type="color" id="icw-th-sidebar" value="#f8fafc">
                        </label>
                        <label class="icw-theme-pick">
                            <span>Header Chat</span>
                            <input type="color" id="icw-th-header" value="#ffffff">
                        </label>
                        <label class="icw-theme-pick">
                            <span>Area Ketik</span>
                            <input type="color" id="icw-th-composer" value="#ffffff">
                        </label>
                    </div>
                </div>
                <div class="icw-modal-foot" style="justify-content:space-between;">
                    <button type="button" class="icw-btn-sec" id="icw-th-reset"><i class="fas fa-undo"></i> Reset Default</button>
                    <button type="button" class="icw-btn-pri icw-close-overlay">Selesai</button>
                </div>
            </div>
        </div>

        <!-- Modal: #3 Mini-Thread Diskusi -->
        <div class="icw-overlay" id="icw-modal-thread">
            <div class="icw-modal" style="max-width:520px;height:84%;">
                <div class="icw-modal-head">
                    <span><i class="fas fa-comments text-primary"></i> Thread Diskusi <span id="icw-thread-cnt" style="font-weight:500;color:#64748b;font-size:12px;"></span></span>
                    <button type="button" class="icw-act-btn icw-close-overlay"><i class="fas fa-times"></i></button>
                </div>
                <div class="icw-modal-body" id="icw-thread-body"></div>
                <div class="icw-modal-foot" style="position:relative;gap:6px;align-items:flex-end;">
                    <div class="icw-mention-popup" id="icw-thread-mention-popup"></div>
                    <textarea id="icw-thread-input" rows="1" enterkeyhint="enter" placeholder="Tulis balasan di thread ini... (ketik @tag / @semua)" style="flex:1;padding:7px 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:12.5px;resize:none;max-height:90px;outline:none;"></textarea>
                    <button type="button" class="icw-btn-pri" id="icw-thread-send"><i class="fas fa-paper-plane"></i> Kirim</button>
                </div>
            </div>
        </div>

        <!-- Modal: #4 Pengingat Follow-Up Pesan -->
        <div class="icw-overlay" id="icw-modal-reminder">
            <div class="icw-modal" style="max-width:420px;">
                <div class="icw-modal-head">
                    <span><i class="far fa-bell text-primary"></i> Jadwalkan Pengingat Follow-Up</span>
                    <button type="button" class="icw-act-btn icw-close-overlay"><i class="fas fa-times"></i></button>
                </div>
                <div class="icw-modal-body">
                    <div id="icw-rem-snippet" style="font-size:11.5px;color:#475569;background:#f8fafc;border-left:3px solid #2563eb;padding:6px 9px;border-radius:6px;margin-bottom:10px;max-height:54px;overflow:hidden;"></div>
                    <div class="icw-field">
                        <label>Ingatkan Siapa (PIC)</label>
                        <select id="icw-rem-target"></select>
                    </div>
                    <div class="icw-field">
                        <label>Kapan Diingatkan?</label>
                        <div class="icw-rem-presets" id="icw-rem-presets">
                            <button type="button" class="icw-rem-preset" data-preset="30m">30 Menit</button>
                            <button type="button" class="icw-rem-preset active" data-preset="1h">1 Jam</button>
                            <button type="button" class="icw-rem-preset" data-preset="3h">3 Jam</button>
                            <button type="button" class="icw-rem-preset" data-preset="tomorrow_9">Besok 09:00</button>
                            <button type="button" class="icw-rem-preset" data-preset="custom">Pilih Tanggal</button>
                        </div>
                        <input type="datetime-local" id="icw-rem-custom" style="display:none;width:100%;padding:6px 9px;border:1px solid #cbd5e1;border-radius:8px;font-size:12px;">
                    </div>
                    <div class="icw-field">
                        <label>Catatan Follow-Up (Opsional)</label>
                        <input type="text" id="icw-rem-note" placeholder="Contoh: Cek kembali konfirmasi harga ke RSUD">
                    </div>
                </div>
                <div class="icw-modal-foot">
                    <button type="button" class="icw-btn-sec icw-close-overlay">Batal</button>
                    <button type="button" class="icw-btn-pri" id="icw-rem-submit"><i class="far fa-clock"></i> Simpan Pengingat</button>
                </div>
            </div>
        </div>

        <!-- Modal: #6 Selesaikan Case & Ringkasan Notulen -->
        <div class="icw-overlay" id="icw-modal-finish">
            <div class="icw-modal" style="max-width:450px;">
                <div class="icw-modal-head">
                    <span><i class="fas fa-check-circle text-success"></i> Selesaikan Case &amp; Ringkasan</span>
                    <button type="button" class="icw-act-btn icw-close-overlay"><i class="fas fa-times"></i></button>
                </div>
                <div class="icw-modal-body">
                    <div id="icw-finish-stats" style="display:grid;grid-template-columns:repeat(3,1fr);gap:6px;margin-bottom:10px;text-align:center;"></div>
                    <div class="icw-field">
                        <label>Kesimpulan / Hasil Akhir Case (Opsional, masuk ke Notulen)</label>
                        <textarea id="icw-finish-summary" rows="3" placeholder="Contoh: Pengiriman selesai diterima RSUD, dokumen BAST sudah diarsip di GDrive."></textarea>
                    </div>
                    <label style="display:flex;align-items:center;gap:6px;font-size:12px;cursor:pointer;">
                        <input type="checkbox" id="icw-finish-open-minutes" checked> Buka Notulen Siap Cetak / PDF setelah selesai
                    </label>
                </div>
                <div class="icw-modal-foot">
                    <button type="button" class="icw-btn-sec icw-close-overlay">Batal</button>
                    <button type="button" class="icw-btn-pri" id="icw-finish-submit" style="background:#059669;"><i class="fas fa-check"></i> Tandai Selesai</button>
                </div>
            </div>
        </div>

        <!-- Modal: #7 Detail Konfirmasi Anggota -->
        <div class="icw-overlay" id="icw-modal-ack">
            <div class="icw-modal" style="max-width:400px;">
                <div class="icw-modal-head">
                    <span><i class="fas fa-user-check text-primary"></i> Status Konfirmasi Anggota</span>
                    <button type="button" class="icw-act-btn icw-close-overlay"><i class="fas fa-times"></i></button>
                </div>
                <div class="icw-modal-body" id="icw-ack-detail-body"></div>
                <div class="icw-modal-foot">
                    <button type="button" class="icw-btn-sec icw-close-overlay">Tutup</button>
                </div>
            </div>
        </div>
    </div>
    <!-- WhatsApp-style Right-Click / Long-Press Context Menu -->
    <div class="icw-ctx-wrap" id="icw-ctx-menu" role="menu"></div>
    <div class="icw-mini-toast" id="icw-mini-toast"></div>
</div>

<script>
(function() {
    if (window.__icwInitialized) return;
    window.__icwInitialized = true;

    var BASE = (document.querySelector('base') && document.querySelector('base').href) || (window.location.origin + '/');
    if (BASE.slice(-1) !== '/') BASE += '/';
    var API = BASE + 'internal_chat/';
    var CHAT_UI_VERSION = 2;

    var root = document.getElementById('icw-root');
    if (!root) return;
    var MY_ID = parseInt(root.getAttribute('data-user-id') || '0', 10);
    var IS_ADMIN = root.getAttribute('data-is-admin') === '1';
    var CAN_PURGE = root.getAttribute('data-can-purge') === '1';

    var QUICK_EMOJIS = ['👍', '✅', '👀', '🙏', '🔥', '❤️'];
    var SLASH_DEFS = [
        { cmd: 'po',         label: '/po',         icon: 'fas fa-file-invoice',     desc: 'Status PO Supplier & approval TTD' },
        { cmd: 'pomasuk',    label: '/pomasuk',    icon: 'fas fa-file-contract',    desc: 'PO Masuk Customer & status proses' },
        { cmd: 'stok',       label: '/stok',       icon: 'fas fa-boxes',            desc: 'Live Stok Barang & siap jual gudang' },
        { cmd: 'tracking',   label: '/tracking',   icon: 'fas fa-shipping-fast',    desc: 'Tracking PO Impor & Domestik' },
        { cmd: 'task',       label: '/task',       icon: 'fas fa-tasks',            desc: 'Progres & deadline Task Proyek' },
        { cmd: 'izin',       label: '/izin',       icon: 'fas fa-clipboard-check',  desc: 'Tracking Dokumen Perizinan (AKL/AKD/ISO)' },
        { cmd: 'visilab',    label: '/visilab',    icon: 'fas fa-flask',            desc: 'Perizinan Alat & Kalibrasi Visilab' },
        { cmd: 'tiket',      label: '/tiket',      icon: 'fas fa-ticket-alt',       desc: 'Tiket Helpdesk / Layanan Teknisi' },
        { cmd: 'training',   label: '/training',   icon: 'fas fa-chalkboard-teacher', desc: 'Jadwal & status Training Teknisi' },
        { cmd: 'funnel',     label: '/funnel',     icon: 'fas fa-filter',           desc: 'Marketing Funnel / Pipeline' },
        { cmd: 'pelanggan',  label: '/pelanggan',  icon: 'fas fa-hospital',         desc: 'Info Pelanggan / Rumah Sakit & CP' },
        { cmd: 'karyawan',   label: '/karyawan',   icon: 'fas fa-id-badge',         desc: 'Kontak, Jabatan & No. WA Karyawan' },
        { cmd: 'kompetitor', label: '/kompetitor', icon: 'fas fa-balance-scale',    desc: 'Database Produk & Harga Kompetitor' },
        { cmd: 'forecast',   label: '/forecast',   icon: 'fas fa-chart-line',       desc: 'Data PO Forecast & PO Supplier terkait' }
    ];

    function lsGet(key, fallback) {
        try {
            var v = localStorage.getItem(key);
            return v === null ? fallback : v;
        } catch (e) { return fallback; }
    }
    function lsSet(key, val) {
        try { localStorage.setItem(key, String(val)); } catch (e) {}
    }
    function ssGetJson(key) {
        try {
            var raw = sessionStorage.getItem(key);
            return raw ? JSON.parse(raw) : null;
        } catch (e) { return null; }
    }
    function ssSetJson(key, obj) {
        try { sessionStorage.setItem(key, JSON.stringify(obj)); } catch (e) {}
    }
    var ROOMS_CACHE_KEY = 'icw_rooms_cache_' + MY_ID;
    var ROOM_MSG_CACHE_PREFIX = 'icw_room_cache_' + MY_ID + '_';
    var ROOM_CACHE_ORDER_KEY = 'icw_room_cache_order_' + MY_ID;
    var MAX_PERSISTED_ROOM_CACHES = 6;

    function getRoomCache(rid) {
        rid = parseInt(rid, 10);
        if (!rid) return null;
        if (state.roomCache && state.roomCache[rid]) return state.roomCache[rid];
        var saved = ssGetJson(ROOM_MSG_CACHE_PREFIX + rid);
        if (saved && Array.isArray(saved.messages)) {
            if (!state.roomCache) state.roomCache = {};
            state.roomCache[rid] = saved;
            return saved;
        }
        return null;
    }

    function saveRoomCache(rid) {
        rid = parseInt(rid || state.activeRoomId, 10);
        if (!rid || rid !== state.activeRoomId || state.hasMoreNewer) return;
        // Simpan maksimal 50 pesan terbaru agar sessionStorage tetap ringan dan cepat dibaca
        var msgs = (state.messages || []).filter(function(m) { return m && !m._optimistic; });
        var trimmed = msgs.length > 50 ? msgs.slice(-50) : msgs.slice();
        var oldestId = trimmed.length ? parseInt(trimmed[0].id, 10) : 0;
        var lastId = trimmed.length ? parseInt(trimmed[trimmed.length - 1].id, 10) : 0;
        var entry = {
            ts: Date.now(),
            room: state.activeRoom || null,
            messages: trimmed,
            oldestMsgId: oldestId,
            lastMsgId: lastId,
            hasMoreOlder: !!(state.hasMoreOlder || msgs.length > 50),
            syncToken: state.syncToken || '',
            roomMembers: state.roomMembers || [],
            pinnedMessages: state.pinnedMessages || [],
            readStates: state.readStates || [],
            allowedSlashCommands: state.allowedSlashCommands || [],
            sharedSlashCommands: state.sharedSlashCommands || [],
            canManage: !!state.canManage,
            allMentionIds: state.allMentionIds || []
        };
        if (!state.roomCache) state.roomCache = {};
        state.roomCache[rid] = entry;
        ssSetJson(ROOM_MSG_CACHE_PREFIX + rid, entry);
        // Batasi jumlah room tersimpan di sessionStorage agar tidak memenuhi kuota browser
        var order = ssGetJson(ROOM_CACHE_ORDER_KEY);
        if (!Array.isArray(order)) order = [];
        order = order.filter(function(id) { return parseInt(id, 10) !== rid; });
        order.push(rid);
        while (order.length > MAX_PERSISTED_ROOM_CACHES) {
            var evictId = order.shift();
            try { sessionStorage.removeItem(ROOM_MSG_CACHE_PREFIX + evictId); } catch (e) {}
        }
        ssSetJson(ROOM_CACHE_ORDER_KEY, order);
    }

    var state = {
        isOpen: false,
        activeTab: 'division',
        userPickedTab: false,
        statusFilter: 'ongoing',
        quickFilter: 'all',
        globalSearchMode: false,
        myLinkedIds: [MY_ID],
        serverOffsetSec: 0,
        rooms: [],
        roomCache: {},
        activeRoomId: 0,
        activeRoom: null,
        roomMembers: [],
        canManage: false,
        messages: [],
        oldestMsgId: 0,
        lastMsgId: 0,
        hasMoreOlder: false,
        hasMoreNewer: false,
        loadingOlder: false,
        syncToken: '',
        pinnedMessages: [],
        pinnedIdx: 0,
        readStates: [],
        typingUsers: [],
        typingByRoom: {},
        activeRoomSubHtml: '',
        typingPingLastAt: 0,
        typingPingRoomId: 0,
        typingStopTimer: null,
        unvisitedMentionIds: [],
        allMentionIds: [],
        replyTo: null,
        editingMsg: null,
        pendingPhotoFile: null,
        pendingPhotoUrl: '',
        pendingCard: null,
        pendingRequireAck: false,
        activeThreadRootId: 0,
        threadPendingMentions: [],
        threadPendingMentionAll: false,
        threadMentionMatches: [],
        threadMentionActiveIdx: 0,
        threadMentionStartPos: -1,
        reminderMsgId: 0,
        reminderPreset: '1h',
        pendingMentions: [],
        pendingMentionAll: false,
        mentionMatches: [],
        mentionActiveIdx: 0,
        mentionStartPos: -1,
        slashCmd: '',
        slashMatches: [],
        slashActiveIdx: 0,
        slashStartPos: -1,
        allowedSlashCommands: IS_ADMIN ? SLASH_DEFS.map(function(d) { return d.cmd; }) : ['task', 'karyawan'],
        sharedSlashCommands: [],
        pollTab: 'poll',
        forwardMsg: null,
        allUsers: null,
        drawerTab: 'members',
        drawerData: null,
        notifEnabled: lsGet('icw_notif_enabled', '1') === '1',
        lastNotifiedMsgId: parseInt(lsGet('icw_last_notif_id', '0'), 10) || 0,
        fontSize: Math.min(22, Math.max(10, parseInt(lsGet('icw_font_size_' + MY_ID, '13'), 10) || 13)),
        pollMsgTimer: null,
        pollRoomTimer: null,
        pollBadgeTimer: null,
        isSending: false,
        pollMsgBusy: false,
        pollMsgBusySince: 0,
        pollRoomBusy: false,
        pollRoomBusySince: 0,
        pollBadgeBusy: false
    };

    function playNotifSound(isMention) {
        if (!state.notifEnabled) return;
        try {
            var AC = window.AudioContext || window.webkitAudioContext;
            if (!AC) return;
            var ctx = new AC();
            var now = ctx.currentTime;
            var freqs = isMention ? [784, 1046.5, 1318.5] : [659.25, 880];
            freqs.forEach(function(freq, i) {
                var osc = ctx.createOscillator();
                var gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(freq, now + i * 0.09);
                gain.gain.setValueAtTime(0.0001, now + i * 0.09);
                gain.gain.exponentialRampToValueAtTime(0.11, now + i * 0.09 + 0.02);
                gain.gain.exponentialRampToValueAtTime(0.0001, now + i * 0.09 + 0.22);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start(now + i * 0.09);
                osc.stop(now + i * 0.09 + 0.24);
            });
            setTimeout(function() { try { ctx.close(); } catch (e) {} }, 700);
        } catch (e) {}
    }

    function refreshNotifPermBanner() {
        var $bar = $('#icw-notif-perm-bar');
        if (!$bar.length) return;
        var canAsk = ('Notification' in window) && Notification.permission === 'default' && state.notifEnabled && lsGet('icw_notif_perm_dismissed', '0') !== '1';
        $bar.css('display', canAsk ? 'flex' : 'none');
    }

    function requestBrowserNotifPermission(showConfirm) {
        if (!('Notification' in window)) return;
        var handled = false;
        var onResult = function(perm) {
            if (handled) return;
            handled = true;
            refreshNotifPermBanner();
            updateNotifButtonUI();
            if (perm === 'granted' && showConfirm) {
                showDesktopNotification({
                    id: state.lastNotifiedMsgId + 1,
                    room_id: -1,
                    room_title: 'Chat Internal VYM',
                    sender_name: 'Notifikasi Aktif',
                    preview: 'Pesan baru akan muncul di atas & bisa dibalas langsung.'
                });
            }
        };
        try {
            var p = Notification.requestPermission(onResult);
            if (p && typeof p.then === 'function') {
                p.then(onResult);
            }
        } catch (e) {}
    }

    function updateNotifButtonUI() {
        var $b = $('#icw-btn-notif');
        var perm = ('Notification' in window) ? Notification.permission : 'unsupported';
        if (state.notifEnabled && perm === 'granted') {
            $b.html('<i class="fas fa-bell"></i>').attr('title', 'Notifikasi & Suara: AKTIF (klik untuk matikan)').css('background', 'rgba(16,185,129,0.28)');
            $('#icw-mm-notif-lbl').text('Notifikasi: AKTIF');
        } else if (state.notifEnabled && perm === 'default') {
            $b.html('<i class="fas fa-bell"></i>').attr('title', 'Klik untuk mengizinkan Notifikasi HP / Desktop').css('background', 'rgba(245,158,11,0.35)');
            $('#icw-mm-notif-lbl').text('Izinkan Notifikasi...');
        } else {
            $b.html('<i class="fas fa-bell-slash"></i>').attr('title', perm === 'denied' ? 'Notifikasi diblokir di pengaturan browser/HP' : 'Notifikasi: NONAKTIF (klik untuk aktifkan)').css('background', 'rgba(255,255,255,0.14)');
            $('#icw-mm-notif-lbl').text(perm === 'denied' ? 'Notifikasi: DIBLOKIR' : 'Notifikasi: NONAKTIF');
        }
        refreshNotifPermBanner();
    }

    function showDesktopNotification(notif) {
        if (!state.notifEnabled || !notif || notif.is_muted) return;
        var mid = parseInt(notif.id || 0, 10);
        if (!mid || mid <= state.lastNotifiedMsgId) return;
        state.lastNotifiedMsgId = mid;
        lsSet('icw_last_notif_id', mid);

        // Jangan bunyikan jika user sedang aktif membuka room tersebut dan tab aktif
        if (state.isOpen && state.activeRoomId === parseInt(notif.room_id, 10) && document.visibilityState === 'visible') {
            return;
        }
        playNotifSound(!!notif.is_mention);

        if ('Notification' in window && Notification.permission === 'granted') {
            var title = (notif.is_mention ? '[@Tag Anda] ' : '') + (notif.room_title || 'Internal Chat');
            var body = (notif.sender_name || 'Rekan') + ': ' + (notif.preview || 'Pesan baru');
            var targetUrl = BASE + 'internal_chat/app?chat_room=' + encodeURIComponent(notif.room_id) + '&chat_msg=' + encodeURIComponent(mid);
            var fallbackNative = function() {
                try {
                    var n = new Notification(title, {
                        body: body,
                        icon: BASE + 'assets/img/chat_icon_192.png',
                        tag: 'icw-room-' + notif.room_id,
                        renotify: true
                    });
                    n.onclick = function() {
                        try { window.focus(); } catch (e) {}
                        openRoomAtMessage(parseInt(notif.room_id, 10), mid, notif.room_type);
                        n.close();
                    };
                } catch (e) {}
            };

            if ('serviceWorker' in navigator && navigator.serviceWorker.getRegistration) {
                navigator.serviceWorker.getRegistration(BASE + 'internal_chat/').then(function(reg) {
                    if (!reg) return navigator.serviceWorker.getRegistration();
                    return reg;
                }).then(function(reg) {
                    if (reg && reg.showNotification) {
                        var opts = {
                            body: body,
                            icon: BASE + 'assets/img/chat_icon_192.png',
                            badge: BASE + 'assets/img/chat_icon_192.png',
                            tag: 'icw-room-' + notif.room_id,
                            renotify: true,
                            data: {
                                room_id: parseInt(notif.room_id, 10),
                                msg_id: mid,
                                room_type: notif.room_type || '',
                                url: targetUrl
                            },
                            actions: [
                                { action: 'reply', type: 'text', title: 'Balas', placeholder: 'Tulis balasan...' },
                                { action: 'open', title: 'Buka Chat' }
                            ]
                        };
                        return reg.showNotification(title, opts).catch(function() {
                            delete opts.actions;
                            return reg.showNotification(title, opts).catch(fallbackNative);
                        });
                    }
                    fallbackNative();
                }).catch(fallbackNative);
            } else {
                fallbackNative();
            }
        }
    }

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
            tiket: 'Tiket',
            tracking_perizinan: 'Perizinan',
            request_fitur_it: 'Fitur IT'
        };
        return map[rt] || '';
    }

    function renderSmartCard(m) {
        var c = m.card;
        if (!c || !c.title) return '';
        var typeLabels = {
            po: 'PO Supplier',
            pomasuk: 'PO Masuk',
            stok: 'Stok Gudang',
            tracking: 'Tracking PO',
            task: 'Task & Proyek',
            izin: 'Tracking Perizinan',
            visilab: 'Visilab',
            tiket: 'Tiket Helpdesk',
            training: 'Training Teknisi',
            funnel: 'Marketing Funnel',
            pelanggan: 'Pelanggan / RS',
            karyawan: 'Kontak Karyawan',
            kompetitor: 'Kompetitor',
            forecast: 'PO Forecast'
        };
        var typeIcons = {
            po: 'fas fa-file-invoice',
            pomasuk: 'fas fa-file-contract',
            stok: 'fas fa-boxes',
            tracking: 'fas fa-shipping-fast',
            task: 'fas fa-tasks',
            izin: 'fas fa-clipboard-check',
            visilab: 'fas fa-flask',
            tiket: 'fas fa-ticket-alt',
            training: 'fas fa-chalkboard-teacher',
            funnel: 'fas fa-filter',
            pelanggan: 'fas fa-hospital',
            karyawan: 'fas fa-id-badge',
            kompetitor: 'fas fa-balance-scale',
            forecast: 'fas fa-chart-line'
        };
        var t = c.type || 'po';
        var metaHtml = '';
        if (Array.isArray(c.meta) && c.meta.length) {
            metaHtml = '<div class="icw-card-meta">' + c.meta.map(function(it) {
                return '<div><div class="icw-card-meta-lbl">' + esc(it.label) + '</div><div class="icw-card-meta-val" title="' + esc(it.value) + '">' + esc(it.value) + '</div></div>';
            }).join('') + '</div>';
        }
        var linkHtml = c.url
            ? '<a class="icw-gdrive-btn" style="margin-top:5px;width:100%;" href="' + esc(BASE + String(c.url).replace(/^\/+/, '')) + '" target="_blank" rel="noopener noreferrer"><i class="fas fa-external-link-alt"></i> Buka Detail ' + esc(typeLabels[t] || '') + '</a>'
            : '';
        return '<div class="icw-smart-card type-' + esc(t) + '">' +
            '<div class="icw-card-top">' +
                '<span class="icw-card-kind"><i class="' + (typeIcons[t] || 'fas fa-cube') + '"></i> ' + esc(typeLabels[t] || t) + (c.code ? ' • ' + esc(c.code) : '') + '</span>' +
                (c.status ? '<span class="icw-card-badge ' + esc(c.badge || 'info') + '">' + esc(c.status) + '</span>' : '') +
            '</div>' +
            '<div class="icw-card-title">' + esc(c.title) + '</div>' +
            (c.subtitle ? '<div class="icw-card-sub">' + esc(c.subtitle) + '</div>' : '') +
            metaHtml +
            linkHtml +
        '</div>';
    }

    function renderPollOrChecklist(m) {
        var p = m.poll;
        if (!p || !p.kind) return '';
        if (p.kind === 'poll') {
            var total = parseInt(p.total_votes || 0, 10);
            var votersTotal = parseInt(p.total_voters || 0, 10);
            var optsHtml = (p.options || []).map(function(opt) {
                var v = parseInt(opt.votes || 0, 10);
                var pct = total > 0 ? Math.round((v / total) * 100) : 0;
                var votersTip = (opt.voters && opt.voters.length) ? ('Pemilih: ' + opt.voters.join(', ')) : 'Belum ada pemilih';
                return '<div class="icw-poll-opt icw-do-vote ' + (opt.voted_by_me ? 'voted' : '') + '" data-msg-id="' + m.id + '" data-opt-id="' + opt.id + '" title="' + esc(votersTip) + '">' +
                    '<div class="icw-poll-bar-fill" style="width:' + pct + '%;"></div>' +
                    '<div class="icw-poll-opt-inner">' +
                        '<span>' + (opt.voted_by_me ? '<i class="fas fa-check-circle" style="color:#2563eb;margin-right:4px;"></i>' : '<i class="far fa-circle" style="color:#94a3b8;margin-right:4px;"></i>') + esc(opt.text) + '</span>' +
                        '<span style="font-weight:700;font-size:11px;color:#1e293b;flex-shrink:0;">' + v + ' (' + pct + '%)</span>' +
                    '</div>' +
                '</div>';
            }).join('');
            return '<div class="icw-poll-card">' +
                '<div class="icw-poll-head"><i class="fas fa-poll-h" style="color:#2563eb;margin-top:2px;"></i><span>' + esc(p.question) + '</span></div>' +
                optsHtml +
                '<div class="icw-poll-foot"><span>' + (p.multi ? 'Boleh pilih banyak' : 'Pilih 1 opsi') + '</span><span>' + votersTotal + ' pemilih • ' + total + ' suara</span></div>' +
            '</div>';
        }
        if (p.kind === 'checklist') {
            var items = p.items || [];
            var doneCnt = items.filter(function(it) { return !!it.done; }).length;
            var pct = items.length ? Math.round((doneCnt / items.length) * 100) : 0;
            var rowsHtml = items.map(function(it) {
                var byInfo = (it.done && it.done_by_name) ? (' <span style="font-size:10px;color:#64748b;">(' + esc(it.done_by_name) + ')</span>') : '';
                return '<div class="icw-chk-row icw-do-toggle-chk ' + (it.done ? 'done' : '') + '" data-msg-id="' + m.id + '" data-item-id="' + it.id + '">' +
                    '<input type="checkbox" ' + (it.done ? 'checked' : '') + ' style="margin-top:2px;pointer-events:none;">' +
                    '<span class="icw-chk-txt" style="flex:1;">' + esc(it.text) + byInfo + '</span>' +
                '</div>';
            }).join('');
            return '<div class="icw-poll-card">' +
                '<div class="icw-poll-head"><i class="fas fa-tasks" style="color:#10b981;margin-top:2px;"></i><span>' + esc(p.title) + '</span></div>' +
                '<div style="height:5px;border-radius:999px;background:#e2e8f0;overflow:hidden;margin-bottom:6px;"><div style="height:100%;width:' + pct + '%;background:#10b981;transition:width 0.25s;"></div></div>' +
                rowsHtml +
                '<div class="icw-chk-add-row">' +
                    '<input type="text" class="icw-chk-new-input" data-msg-id="' + m.id + '" placeholder="+ Tambah item checklist...">' +
                    '<button type="button" class="icw-btn-sec icw-do-add-chk" data-msg-id="' + m.id + '" style="padding:2px 8px;font-size:11px;">+</button>' +
                '</div>' +
                '<div class="icw-poll-foot"><span>Checklist Room</span><span>' + doneCnt + '/' + items.length + ' selesai (' + pct + '%)</span></div>' +
            '</div>';
        }
        return '';
    }

    function renderReactionsBlock(m) {
        var rx = m.reactions || [];
        if (!rx.length) return '';
        return '<div class="icw-reactions-row">' + rx.map(function(r) {
            var tip = (r.users && r.users.length) ? r.users.join(', ') : '';
            return '<button type="button" class="icw-rx-pill icw-do-react ' + (r.reacted_by_me ? 'mine' : '') + '" data-msg-id="' + m.id + '" data-emoji="' + esc(r.emoji) + '" title="' + esc(tip) + '">' +
                '<span>' + esc(r.emoji) + '</span><span>' + parseInt(r.count || 0, 10) + '</span>' +
            '</button>';
        }).join('') + '</div>';
    }

    function computeReadStats(msgId, senderId) {
        var mid = parseInt(msgId, 10);
        var readBy = [];
        var unreadBy = [];
        (state.readStates || []).forEach(function(rs) {
            var linked = rs.linked_ids || [parseInt(rs.pengguna_id, 10)];
            if (linked.indexOf(parseInt(senderId, 10)) !== -1) return; // abaikan pengirim sendiri
            if (parseInt(rs.last_read_message_id || 0, 10) >= mid) {
                readBy.push(rs);
            } else {
                unreadBy.push(rs);
            }
        });
        return { readBy: readBy, unreadBy: unreadBy, total: readBy.length + unreadBy.length };
    }

    function renderReadReceiptHtml(m) {
        if (!isMySender(m.sender_id) || parseInt(m.is_deleted || 0, 10) === 1 || parseInt(m.is_system || 0, 10) === 1) return '';
        var st = computeReadStats(m.id, m.sender_id);
        if (st.total <= 0) return '';
        var allRead = st.readBy.length >= st.total;
        var namesPreview = st.readBy.slice(0, 6).map(function(x) { return x.nama; }).join(', ');
        var tip = st.readBy.length > 0 ? ('Dibaca oleh: ' + namesPreview + (st.readBy.length > 6 ? '...' : '') + ' (klik untuk detail)') : 'Belum dibaca anggota lain (klik untuk detail)';
        return '<span class="icw-read-receipt icw-open-reads ' + (allRead ? 'all-read' : '') + '" data-msg-id="' + m.id + '" title="' + esc(tip) + '">' +
            '<i class="fas ' + (st.readBy.length > 0 ? 'fa-check-double' : 'fa-check') + '"></i> ' + st.readBy.length + '/' + st.total +
        '</span>';
    }

    function refreshVisibleReadReceipts() {
        $('#icw-messages .icw-msg-row.mine').each(function() {
            var mid = parseInt($(this).data('msg-id'), 10);
            var m = findMessage(mid);
            if (!m) return;
            var $time = $(this).find('.icw-msg-time').first();
            $time.find('.icw-read-receipt').remove();
            var html = renderReadReceiptHtml(m);
            if (html) $time.append(html);
        });
    }

    function linkify(text) {
        var safe = esc(text);
        var linkPlaceholders = [];
        // Deteksi URL penuh (http/https), www.*, maupun domain umum (kompatibel semua browser/iOS tanpa lookbehind)
        var urlRe = /(^|[\s(])((?:https?:\/\/|www\.)[^\s<>"']+|(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+(?:com|id|co\.id|org|net|io|gov|edu|ac\.id|or\.id|my\.id|app|dev|me|ly|gl|gg)(?:\/[^\s<>"']*)?)/gi;
        safe = safe.replace(urlRe, function(full, prefix, match) {
            var trail = '';
            var clean = match;
            while (clean.length > 0 && /[.,;:!?)]$/.test(clean)) {
                if (clean.slice(-1) === ')' && (clean.match(/\(/g) || []).length >= (clean.match(/\)/g) || []).length) {
                    break;
                }
                trail = clean.slice(-1) + trail;
                clean = clean.slice(0, -1);
            }
            if (!clean) return full;
            var href = /^https?:\/\//i.test(clean) ? clean : ('https://' + clean);
            var token = '@@ICWLINK' + linkPlaceholders.length + '@@';
            linkPlaceholders.push('<a class="icw-msg-link" href="' + href + '" target="_blank" rel="noopener noreferrer">' + clean + '</a>');
            return prefix + token + trail;
        });
        safe = safe.replace(/(^|[\s(])(@(?:semua|all))(?=$|[\s.,!?:;)])/gi, function(full, sp, tag) {
            return sp + '<span class="icw-mention-chip icw-mention-all">' + tag + '</span>';
        });
        safe = safe.replace(/(^|\s)(@(?!(?:semua|all)(?=$|[\s.,!?:;)]))[A-Za-z0-9._-]+(?:\s+[A-Za-z0-9._-]+)?)/gi, function(full, sp, tag) {
            return sp + '<span class="icw-mention-chip">' + tag + '</span>';
        });
        // Format teks tebal ala WhatsApp (*judul*) agar notifikasi sistem yang dicerminkan tampil rapi
        safe = safe.replace(/\*([^*\n]{1,160})\*/g, '<strong>$1</strong>');
        linkPlaceholders.forEach(function(anchor, idx) {
            safe = safe.replace('@@ICWLINK' + idx + '@@', anchor);
        });
        // Format daftar bullet (- / * / •) & bernomor (1. / 1) / 1 ) rapi seperti WhatsApp
        if (/(?:^|\n)[ \t]*(?:[-*•]|\d{1,2}[.)]?)[ \t]+\S/.test(safe)) {
            var lines = safe.split('\n');
            var out = [];
            var listBuf = [];
            var flushList = function() {
                if (!listBuf.length) return;
                out.push('<div class="icw-list-block">' + listBuf.join('') + '</div>');
                listBuf = [];
            };
            for (var li = 0; li < lines.length; li++) {
                var ln = lines[li];
                var bm = ln.match(/^([ \t]*)([-*•])[ \t]+(.+)$/);
                var nm = !bm ? ln.match(/^([ \t]*)(\d+[.)])[ \t]+(.+)$/) : null;
                var bareNm = (!bm && !nm) ? ln.match(/^([ \t]*)(\d{1,2})[ \t]+(.+)$/) : null;
                // Angka tanpa titik ("1 teks") hanya dianggap list jika berurutan dengan baris sebelum/sesudahnya
                if (bareNm) {
                    var prevIsList = listBuf.length > 0;
                    var nextLn = (li + 1 < lines.length) ? lines[li + 1] : '';
                    var nextIsNum = /^[ \t]*\d{1,2}[.)]?[ \t]+\S/.test(nextLn);
                    if (!prevIsList && !nextIsNum) bareNm = null;
                }
                if (bm || nm || bareNm) {
                    var mark = bm ? '•' : (nm ? nm[2] : (bareNm[2] + '.'));
                    var body = bm ? bm[3] : (nm ? nm[3] : bareNm[3]);
                    listBuf.push('<div class="icw-li"><span class="icw-li-m">' + mark + '</span><span class="icw-li-b">' + body + '</span></div>');
                } else {
                    flushList();
                    out.push(ln);
                }
            }
            flushList();
            var htmlOut = '';
            for (var oi = 0; oi < out.length; oi++) {
                var part = out[oi];
                var isBlk = part.indexOf('<div class="icw-list-block">') === 0;
                if (oi > 0 && !isBlk && out[oi - 1].indexOf('<div class="icw-list-block">') !== 0) {
                    htmlOut += '\n';
                }
                htmlOut += part;
            }
            safe = htmlOut;
        }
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

    function isPdfPath(path) {
        return /\.pdf$/i.test(String(path || '').trim());
    }

    function extractPdfFileName(path, msgId) {
        var base = String(path || '').replace(/\\/g, '/').split('/').pop() || '';
        var m = base.match(/^ic_\d{8}_\d{6}_[a-f0-9]+__(.+\.pdf)$/i);
        if (m && m[1]) return m[1];
        return base || ('dokumen_' + (msgId || '') + '.pdf');
    }

    function checkChatUiVersion(res) {
        if (res && res.ui_version && parseInt(res.ui_version, 10) > CHAT_UI_VERSION) {
            $('#icw-update-banner').css('display', 'flex');
        }
    }

    function renderPhotoBlock(m) {
        var isExp = false;
        var remainLabel = 'Bertahan 30 hari';
        if (typeof m.image_is_expired === 'boolean') {
            isExp = m.image_is_expired;
            if (!isExp && typeof m.image_remaining_sec === 'number' && m.image_remaining_sec > 0) {
                var srvSec = m.image_remaining_sec;
                remainLabel = srvSec >= 86400
                    ? ('Sisa ' + Math.ceil(srvSec / 86400) + ' hari')
                    : ('Sisa ' + Math.max(1, Math.ceil(srvSec / 3600)) + ' jam');
            }
        } else if (m.image_expires_at) {
            var expMs = Date.parse(String(m.image_expires_at).replace(' ', 'T'));
            var nowMs = Date.now() + (state.serverOffsetSec * 1000);
            if (!isNaN(expMs)) {
                var diffSec = Math.floor((expMs - nowMs) / 1000);
                if (diffSec <= 0) {
                    isExp = true;
                } else if (diffSec >= 86400) {
                    remainLabel = 'Sisa ' + Math.ceil(diffSec / 86400) + ' hari';
                } else {
                    remainLabel = 'Sisa ' + Math.max(1, Math.ceil(diffSec / 3600)) + ' jam';
                }
            }
        }
        if (m.image_path && !isExp) {
            var imgSrc = BASE + String(m.image_path).replace(/^\/+/, '');
            var dlUrl = m.id ? (API + 'download_image/' + m.id) : imgSrc;
            if (isPdfPath(m.image_path)) {
                var pdfName = extractPdfFileName(m.image_path, m.id);
                var viewUrl = m.id ? (API + 'download_image/' + m.id + '?inline=1') : imgSrc;
                return '<div class="icw-pdf-card">' +
                    '<div class="icw-pdf-top">' +
                        '<div class="icw-pdf-ico"><i class="fas fa-file-pdf"></i></div>' +
                        '<div class="icw-pdf-info">' +
                            '<div class="icw-pdf-name" title="' + esc(pdfName) + '">' + esc(pdfName) + '</div>' +
                            '<div class="icw-pdf-meta"><i class="far fa-clock"></i> Dokumen PDF • ' + esc(remainLabel) + '</div>' +
                        '</div>' +
                    '</div>' +
                    '<div class="icw-pdf-actions">' +
                        '<a class="icw-photo-dl" href="' + esc(viewUrl) + '" target="_blank" rel="noopener noreferrer" title="Lihat PDF di tab baru"><i class="fas fa-eye"></i> Lihat PDF</a>' +
                        '<a class="icw-photo-dl" href="' + esc(dlUrl) + '" download="' + esc(pdfName) + '" title="Download PDF"><i class="fas fa-download"></i> Download</a>' +
                    '</div>' +
                '</div>';
            }
            return '<div class="icw-photo-wrap">' +
                '<img class="icw-photo-img icw-open-lightbox" src="' + esc(imgSrc) + '" data-dl-url="' + esc(dlUrl) + '" alt="Foto" onerror="this.parentNode.innerHTML=\'<div class=icw-photo-expired><i class=far\\ fa-clock></i> Foto telah dihapus otomatis (&gt; 30 hari)</div>\'">' +
                '<div class="icw-photo-note">' +
                    '<span><i class="far fa-clock"></i> ' + esc(remainLabel) + '</span>' +
                    '<a class="icw-photo-dl" href="' + esc(dlUrl) + '" download title="Download foto"><i class="fas fa-download"></i> Download</a>' +
                '</div>' +
            '</div>';
        }
        if (m.image_expires_at) {
            var expLbl = isPdfPath(m.image_path) ? 'Dokumen PDF' : 'Lampiran (foto/PDF)';
            return '<div class="icw-photo-expired"><i class="far fa-clock"></i> ' + expLbl + ' telah dihapus otomatis (&gt; 30 hari)</div>';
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
        // Angka notif di ikon aplikasi PWA (Android, Windows, macOS, iOS 16.4+)
        try {
            if (n > 0 && typeof navigator.setAppBadge === 'function') {
                navigator.setAppBadge(n).catch(function() {});
            } else if (n <= 0 && typeof navigator.clearAppBadge === 'function') {
                navigator.clearAppBadge().catch(function() {});
            }
        } catch (e) {}
        if (document.body.classList.contains('icw-standalone-app')) {
            document.title = (n > 0 ? ('(' + (n > 99 ? '99+' : n) + ') ') : '') + 'Chat Internal VYM';
        }
    }

    var BADGE_POLL_TS_KEY = 'icw_badge_last_poll_ts';
    function fetchUnreadBadge(force) {
        if (state.pollBadgeBusy) return;
        if (state.isOpen && document.visibilityState === 'visible') return;
        if (!force) {
            var now = Date.now();
            var gap = document.hidden ? 60000 : 20000;
            try {
                var sharedTs = parseInt(localStorage.getItem(BADGE_POLL_TS_KEY) || '0', 10) || 0;
                if (now - sharedTs < gap) return;
                localStorage.setItem(BADGE_POLL_TS_KEY, String(now));
            } catch (e) {
                if (document.hidden) return;
            }
        }
        state.pollBadgeBusy = true;
        $.ajax({
            url: API + 'unread_count',
            cache: false,
            dataType: 'json',
            timeout: 10000
        }).done(function(res) {
            if (!res || res.status !== 'ok') return;
            updateBadge(res.total_unread);
            if (res.latest_notif) {
                showDesktopNotification(res.latest_notif);
            }
        }).always(function() {
            state.pollBadgeBusy = false;
        });
    }

    function loadRooms(silent, cb) {
        if (silent && state.pollRoomBusy) {
            if (state.pollRoomBusySince && (Date.now() - state.pollRoomBusySince) < 15000) return;
            state.pollRoomBusy = false;
        }
        state.pollRoomBusy = true;
        state.pollRoomBusySince = Date.now();
        $.ajax({
            url: API + 'rooms',
            cache: false,
            dataType: 'json',
            timeout: 12000
        }).done(function(res) {
            if (!res || res.status !== 'ok') return;
            if (res.me && Array.isArray(res.me.linked_ids) && res.me.linked_ids.length) {
                state.myLinkedIds = res.me.linked_ids.map(function(x) { return parseInt(x, 10); });
            }
            if (res.me && typeof res.me.can_purge_messages === 'boolean') {
                CAN_PURGE = res.me.can_purge_messages;
            }
            state.rooms = res.rooms || [];
            ssSetJson(ROOMS_CACHE_KEY, { ts: Date.now(), rooms: state.rooms });
            state.typingByRoom = (res.typing_map && typeof res.typing_map === 'object') ? res.typing_map : {};
            checkChatUiVersion(res);
            updateBadge(res.total_unread);
            if (res.latest_notif) {
                showDesktopNotification(res.latest_notif);
            }
            if (!state.globalSearchMode) {
                renderRoomList();
            }
            if (typeof cb === 'function') cb(state.rooms);
        }).fail(function(xhr) {
            if (!silent) {
                var msg = (xhr && xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : 'Gagal memuat daftar room chat.';
                $('#icw-room-list').html('<div style="text-align:center;padding:24px 12px;color:#ef4444;font-size:12px;">' + esc(msg) + '</div>');
            }
        }).always(function() {
            state.pollRoomBusy = false;
            state.pollRoomBusySince = 0;
        });
    }

    function renderRoomAvatarHtml(room, extraCls, enableLightbox) {
        if (!room) return '';
        var avCls = room.room_type === 'division' ? 'div' : (room.status === 'finished' ? 'proj-finished' : 'proj-ongoing');
        var initTxt = (initials(room.title) || 'RM').replace(/[^a-zA-Z0-9]/g, '') || 'RM';
        var cls = 'icw-avatar ' + avCls + (extraCls ? (' ' + extraCls) : '');
        if (room.avatar_path) {
            var avUrl = BASE + String(room.avatar_path).replace(/^\/+/, '');
            var lbCls = enableLightbox ? ' icw-open-lightbox' : '';
            var lbStyle = enableLightbox ? ' style="cursor:pointer;" title="Klik untuk perbesar"' : '';
            return '<div class="' + cls + ' has-img">' +
                '<img class="' + lbCls.trim() + '" src="' + esc(avUrl) + '" data-dl-url="' + esc(avUrl) + '" alt="' + esc(room.title || 'Grup') + '"' + lbStyle + ' onerror="var p=this.parentNode;this.remove();p.classList.remove(\'has-img\');p.textContent=\'' + initTxt + '\';">' +
            '</div>';
        }
        return '<div class="' + cls + '">' + esc(initTxt) + '</div>';
    }

    function renderRoomList() {
        if (state.globalSearchMode) return;
        var q = ($('#icw-room-search').val() || '').trim().toLowerCase();
        var projUnread = 0, divUnread = 0, totalUnreadRooms = 0, totalMentionRooms = 0;
        state.rooms.forEach(function(r) {
            var u = parseInt(r.unread_count || 0, 10);
            var um = parseInt(r.unread_mention_count || 0, 10);
            if (r.room_type === 'division') divUnread += u;
            else projUnread += u;
            if (u > 0) totalUnreadRooms++;
            if (um > 0) totalMentionRooms++;
        });

        $('#icw-tab-badge-project').text(projUnread > 99 ? '99+' : projUnread).toggleClass('show', projUnread > 0);
        $('#icw-tab-badge-division').text(divUnread > 99 ? '99+' : divUnread).toggleClass('show', divUnread > 0);
        $('#icw-qf-unread-cnt').text(totalUnreadRooms > 0 ? ('(' + totalUnreadRooms + ')') : '');
        $('#icw-qf-mention-cnt').text(totalMentionRooms > 0 ? ('(' + totalMentionRooms + ')') : '');
        $('#icw-status-pills').toggle(state.activeTab === 'project' && state.quickFilter === 'all');

        var filtered = state.rooms.filter(function(r) {
            var u = parseInt(r.unread_count || 0, 10);
            var um = parseInt(r.unread_mention_count || 0, 10);
            if (state.quickFilter === 'unread') {
                if (u <= 0) return false;
            } else if (state.quickFilter === 'mention') {
                if (um <= 0) return false;
            } else {
                if (r.room_type !== state.activeTab) return false;
                if (state.activeTab === 'project' && state.statusFilter && r.status !== state.statusFilter) return false;
            }
            if (q) {
                var hay = ((r.title || '') + ' ' + (r.ref_label || '') + ' ' + (r.last_message_preview || '')).toLowerCase();
                if (hay.indexOf(q) === -1) return false;
            }
            return true;
        });

        var $list = $('#icw-room-list');
        if (!filtered.length) {
            var emptyMsg = state.quickFilter === 'unread'
                ? 'Semua pesan sudah dibaca.'
                : (state.quickFilter === 'mention' ? 'Semua @tag sudah dibaca.' : 'Belum ada room pada tab ini.');
            $list.html('<div style="text-align:center;padding:24px 12px;color:#94a3b8;font-size:12px;">' + emptyMsg + '</div>');
            return;
        }

        var html = filtered.map(function(r) {
            var isActive = parseInt(r.id, 10) === state.activeRoomId;
            var isPinned = parseInt(r.is_pinned || 0, 10) === 1;
            var isMuted = parseInt(r.is_muted || 0, 10) === 1;
            var avCls = r.room_type === 'division' ? 'div' : (r.status === 'finished' ? 'proj-finished' : 'proj-ongoing');
            var tags = '';
            if (r.room_type === 'project') {
                tags += r.status === 'finished'
                    ? '<span class="icw-tag finished">Finish</span>'
                    : '<span class="icw-tag ongoing">On-going</span>';
            } else if (state.quickFilter !== 'all') {
                tags += '<span class="icw-tag">Divisi</span>';
            }
            var rb = refTypeBadge(r.ref_type);
            if (rb) tags += '<span class="icw-tag ref">' + esc(rb) + '</span>';
            if (typeof r.is_joined !== 'undefined' && parseInt(r.is_joined, 10) === 0) {
                tags += '<span class="icw-tag" style="background:#ede9fe;color:#6d28d9;">Pantau Admin</span>';
            }
            var u = parseInt(r.unread_count || 0, 10);
            var um = parseInt(r.unread_mention_count || 0, 10);
            var badgesHtml = '';
            if (um > 0) badgesHtml += '<span class="icw-mention-badge" title="' + um + ' tag belum dibaca">@' + (um > 9 ? '9+' : um) + '</span>';
            if (u > 0) badgesHtml += '<span class="icw-unread">' + (u > 99 ? '99+' : u) + '</span>';

            var typingList = (state.typingByRoom && state.typingByRoom[String(r.id)]) ? state.typingByRoom[String(r.id)] : [];
            var typingPreview = formatTypingText(typingList);

            return '<div class="icw-room-item ' + (isActive ? 'active' : '') + '" data-room-id="' + r.id + '">' +
                renderRoomAvatarHtml(r) +
                '<div class="icw-room-meta">' +
                    '<div class="icw-room-top">' +
                        '<div class="icw-room-name" title="' + esc(r.title) + '">' + esc(r.title) + (isMuted ? '<i class="fas fa-bell-slash icw-muted-ico" title="Room dibisukan"></i>' : '') + '</div>' +
                        '<div style="display:flex;align-items:center;gap:2px;flex-shrink:0;">' +
                            '<button type="button" class="icw-pin-room-btn ' + (isPinned ? 'pinned' : '') + '" data-room-id="' + r.id + '" title="' + (isPinned ? 'Lepas Pin Room' : 'Pin Room ke Atas') + '"><i class="fas fa-thumbtack"></i></button>' +
                            '<div class="icw-room-time">' + esc(fmtTime(r.last_message_at || r.created_at)) + '</div>' +
                        '</div>' +
                    '</div>' +
                    (tags ? '<div class="icw-room-tags">' + tags + '</div>' : '') +
                    '<div class="icw-room-bottom">' +
                        (typingPreview
                            ? '<div class="icw-room-preview is-typing">' + esc(typingPreview) + '</div>'
                            : '<div class="icw-room-preview">' + esc(r.last_message_preview || 'Belum ada pesan') + '</div>') +
                        '<div style="display:flex;align-items:center;gap:3px;flex-shrink:0;">' + badgesHtml + '</div>' +
                    '</div>' +
                '</div>' +
            '</div>';
        }).join('');
        $list.html(html);
    }

    var globalSearchTimer = null;
    function runGlobalMessageSearch() {
        var q = ($('#icw-room-search').val() || '').trim();
        var $list = $('#icw-room-list');
        if (q.length < 2) {
            $list.html('<div style="text-align:center;padding:24px 12px;color:#94a3b8;font-size:12px;">Ketik minimal 2 karakter untuk mencari isi pesan di semua room.</div>');
            return;
        }
        $list.html('<div style="text-align:center;padding:24px 12px;color:#94a3b8;font-size:12px;"><i class="fas fa-spinner fa-spin"></i> Mencari pesan...</div>');
        $.getJSON(API + 'search_messages?q=' + encodeURIComponent(q), function(res) {
            var items = (res && res.items) ? res.items : [];
            if (!items.length) {
                $list.html('<div style="text-align:center;padding:24px 12px;color:#94a3b8;font-size:12px;">Tidak ditemukan pesan yang cocok dengan "' + esc(q) + '".</div>');
                return;
            }
            var html = items.map(function(it) {
                return '<div class="icw-gsearch-item" data-room-id="' + it.room_id + '" data-msg-id="' + it.id + '" data-room-type="' + esc(it.room_type) + '">' +
                    '<div style="display:flex;justify-content:space-between;gap:6px;margin-bottom:2px;">' +
                        '<strong style="font-size:11.5px;color:#1d4ed8;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">' + esc(it.room_title) + '</strong>' +
                        '<span style="font-size:10px;color:#64748b;flex-shrink:0;">' + esc(fmtTime(it.created_at)) + '</span>' +
                    '</div>' +
                    '<div style="font-size:11px;color:#334155;"><strong>' + esc(it.sender_name) + ':</strong> ' + highlightSearchSnippet(it.snippet, q) + '</div>' +
                '</div>';
            }).join('');
            $list.html(html);
        });
    }

    function renderPinnedBar() {
        var list = state.pinnedMessages || [];
        var $bar = $('#icw-pinned-bar');
        if (!list.length) {
            $bar.removeClass('show');
            $('#icw-pinned-dropdown').removeClass('open').empty();
            return;
        }
        if (state.pinnedIdx >= list.length) state.pinnedIdx = 0;
        var cur = list[state.pinnedIdx];
        $('#icw-pinned-label').text('Pesan Disematkan' + (list.length > 1 ? (' (' + (state.pinnedIdx + 1) + '/' + list.length + ')') : '') + ' • ' + (cur.sender_name || ''));
        $('#icw-pinned-text').text(cur.preview || '');
        $('#icw-pinned-main').data('msg-id', cur.id);
        $('#icw-pinned-list-btn').toggle(list.length > 1);
        $bar.addClass('show');

        var dHtml = list.map(function(pm) {
            return '<div class="icw-pinned-drop-item" data-msg-id="' + pm.id + '">' +
                '<div style="min-width:0;flex:1;">' +
                    '<div style="font-weight:700;font-size:11px;color:#b45309;">' + esc(pm.sender_name) + ' • ' + esc(fmtTime(pm.created_at)) + '</div>' +
                    '<div style="font-size:11.5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + esc(pm.preview) + '</div>' +
                '</div>' +
                '<button type="button" class="icw-act-btn icw-do-pin" data-msg-id="' + pm.id + '" title="Lepas Pin"><i class="fas fa-times"></i></button>' +
            '</div>';
        }).join('');
        $('#icw-pinned-dropdown').html(dHtml);
    }

    function updateMentionJumpButton() {
        var cnt = (state.unvisitedMentionIds || []).length;
        var $btn = $('#icw-btn-jump-mention');
        if (cnt > 0) {
            $('#icw-jump-mention-cnt').text(cnt > 99 ? '99+' : cnt);
            $btn.addClass('show');
        } else {
            $btn.removeClass('show');
        }
    }

    function updateScrollBottomButton() {
        var el = document.getElementById('icw-messages');
        if (!el || !state.activeRoomId) {
            $('#icw-btn-jump-bottom').removeClass('show');
            return;
        }
        var dist = el.scrollHeight - el.scrollTop - el.clientHeight;
        $('#icw-btn-jump-bottom').toggleClass('show', state.hasMoreNewer || dist > 180);
    }

    function renderLoadOlderBar() {
        $('#icw-load-older-bar').remove();
        if (state.hasMoreOlder) {
            $('#icw-messages').prepend(
                '<div class="icw-load-older-bar" id="icw-load-older-bar">' +
                    '<button type="button" class="icw-load-older-btn" id="icw-btn-load-older"><i class="fas fa-history"></i> Muat pesan lebih lama</button>' +
                '</div>'
            );
        }
    }

    function formatTypingText(names) {
        if (!Array.isArray(names) || !names.length) return '';
        if (names.length === 1) return names[0] + ' sedang mengetik...';
        if (names.length === 2) return names[0] + ' dan ' + names[1] + ' sedang mengetik...';
        return names[0] + ', ' + names[1] + ', dan ' + (names.length - 2) + ' lainnya sedang mengetik...';
    }

    function renderTypingIndicator() {
        var names = Array.isArray(state.typingUsers) ? state.typingUsers : [];
        var txt = formatTypingText(names);
        var $bar = $('#icw-typing-bar');
        if (txt) {
            $('#icw-typing-text').text(txt);
            $bar.addClass('show');
            $('#icw-active-sub').html('<span class="icw-typing-sub">' + esc(txt) + '</span>');
        } else {
            $bar.removeClass('show');
            $('#icw-typing-text').text('');
            if (state.activeRoomSubHtml) {
                $('#icw-active-sub').html(state.activeRoomSubHtml);
            }
        }
        if (state.activeRoomId) {
            var key = String(state.activeRoomId);
            if (!state.typingByRoom || typeof state.typingByRoom !== 'object') state.typingByRoom = {};
            var prevTxt = formatTypingText(state.typingByRoom[key] || []);
            if (names.length) {
                state.typingByRoom[key] = names.slice();
            } else {
                delete state.typingByRoom[key];
            }
            if (prevTxt !== txt && !state.globalSearchMode) {
                renderRoomList();
            }
        }
    }

    function sendTypingPing(roomId, isTyping) {
        roomId = parseInt(roomId || 0, 10);
        if (!roomId) return;
        $.ajax({
            url: API + 'typing',
            type: 'POST',
            data: { room_id: roomId, is_typing: isTyping ? 1 : 0 },
            dataType: 'json',
            timeout: 4000
        });
    }

    function notifyTyping(isTyping) {
        if (isTyping) {
            var rid = state.activeRoomId;
            if (!rid) return;
            var now = Date.now();
            if (state.typingPingRoomId !== rid || (now - state.typingPingLastAt) >= 2500) {
                state.typingPingLastAt = now;
                state.typingPingRoomId = rid;
                sendTypingPing(rid, true);
            }
            if (state.typingStopTimer) clearTimeout(state.typingStopTimer);
            state.typingStopTimer = setTimeout(function() {
                state.typingStopTimer = null;
                if (state.typingPingRoomId) {
                    var stopRid = state.typingPingRoomId;
                    state.typingPingRoomId = 0;
                    state.typingPingLastAt = 0;
                    sendTypingPing(stopRid, false);
                }
            }, 3500);
        } else {
            if (state.typingStopTimer) {
                clearTimeout(state.typingStopTimer);
                state.typingStopTimer = null;
            }
            if (state.typingPingRoomId) {
                var oldRid = state.typingPingRoomId;
                state.typingPingRoomId = 0;
                state.typingPingLastAt = 0;
                sendTypingPing(oldRid, false);
            }
        }
    }

    function selectRoom(roomId, targetMsgId) {
        roomId = parseInt(roomId, 10);
        if (!roomId) return;
        if (state.activeRoomId && state.activeRoomId !== roomId) {
            notifyTyping(false);
        }
        var openedFromMentionFilter = (state.quickFilter === 'mention');
        state.activeRoomId = roomId;
        state.pollMsgBusy = false;
        state.pollMsgBusySince = 0;
        state.typingUsers = [];
        state.activeRoomSubHtml = '';
        $('#icw-typing-bar').removeClass('show');
        $('#icw-typing-text').text('');
        state.messages = [];
        state.oldestMsgId = 0;
        state.lastMsgId = 0;
        state.hasMoreOlder = false;
        state.hasMoreNewer = false;
        state.loadingOlder = false;
        state.syncToken = '';
        state.pinnedMessages = [];
        state.pinnedIdx = 0;
        state.readStates = [];
        state.unvisitedMentionIds = [];
        state.allMentionIds = [];
        state.pendingMentions = [];
        state.pendingMentionAll = false;
        state.allowedSlashCommands = IS_ADMIN ? SLASH_DEFS.map(function(d) { return d.cmd; }) : ['task', 'karyawan'];
        state.sharedSlashCommands = [];
        cancelReply();
        cancelEdit();
        clearPendingPhoto();
        clearPendingCard();
        clearPendingGdrive();
        clearPendingAck();
        hideMentionPopup();
        hideSlashPopup();
        closeDrawer();
        $('#icw-mobile-more-menu').removeClass('open');
        $('#icw-attach-tray').removeClass('open');
        $('#icw-btn-attach-mobile').removeClass('active');
        $('#icw-inroom-search').removeClass('show');
        $('#icw-inroom-search-input').val('');
        $('#icw-inroom-cal-pop').removeClass('open');
        $('#icw-inroom-cal-btn').removeClass('active');
        $('#icw-inroom-date-chip').removeClass('show');
        $('#icw-inroom-results').removeClass('show').empty();
        if (typeof resetInroomSearchDate === 'function') resetInroomSearchDate();
        $('#icw-pinned-bar').removeClass('show');
        $('#icw-pinned-dropdown').removeClass('open');
        updateMentionJumpButton();
        updateScrollBottomButton();

        $('#icw-panel').addClass('icw-mobile-chat');
        $('#icw-empty-state').hide();
        $('#icw-chat-header, #icw-messages-stage, #icw-messages, #icw-composer-wrap').addClass('show');

        var roomMeta = null;
        (state.rooms || []).forEach(function(r) {
            if (parseInt(r.id, 10) === roomId) roomMeta = r;
        });

        var cached = (!targetMsgId || parseInt(targetMsgId, 10) <= 0) ? getRoomCache(roomId) : null;
        if (cached && Array.isArray(cached.messages)) {
            state.messages = cached.messages.slice();
            state.oldestMsgId = parseInt(cached.oldestMsgId || 0, 10);
            state.lastMsgId = parseInt(cached.lastMsgId || 0, 10);
            state.hasMoreOlder = !!cached.hasMoreOlder;
            state.hasMoreNewer = false;
            state.syncToken = cached.syncToken || '';
            state.roomMembers = Array.isArray(cached.roomMembers) ? cached.roomMembers : [];
            state.pinnedMessages = Array.isArray(cached.pinnedMessages) ? cached.pinnedMessages : [];
            state.readStates = Array.isArray(cached.readStates) ? cached.readStates : [];
            if (Array.isArray(cached.allowedSlashCommands) && cached.allowedSlashCommands.length) {
                state.allowedSlashCommands = cached.allowedSlashCommands;
            }
            if (Array.isArray(cached.sharedSlashCommands)) {
                state.sharedSlashCommands = cached.sharedSlashCommands;
            }
            state.canManage = !!cached.canManage;
            state.allMentionIds = Array.isArray(cached.allMentionIds) ? cached.allMentionIds : [];

            renderActiveRoomHeader(roomMeta || cached.room);
            renderPinnedBar();
            var $box = $('#icw-messages');
            if (!state.messages.length) {
                $box.html('<div class="icw-sys-msg">Belum ada pesan. Mulai percakapan sekarang.</div>');
            } else {
                $box.html(state.messages.map(renderMessageItem).join(''));
                renderLoadOlderBar();
            }
            $box.scrollTop($box[0].scrollHeight);
            updateScrollBottomButton();
            renderRoomList();

            var unreadCount = roomMeta ? parseInt(roomMeta.unread_count || 0, 10) : 0;
            if (unreadCount > 35 || openedFromMentionFilter || state.lastMsgId <= 0) {
                fetchMessages(true, openedFromMentionFilter);
            } else {
                fetchMessages(false);
            }
            return;
        }

        if (roomMeta) {
            renderActiveRoomHeader(roomMeta);
        }
        $('#icw-messages').html('<div style="text-align:center;padding:24px;color:#94a3b8;">Memuat percakapan...</div>');

        renderRoomList();
        if (targetMsgId && parseInt(targetMsgId, 10) > 0) {
            loadAroundMessage(parseInt(targetMsgId, 10));
        } else {
            fetchMessages(true, openedFromMentionFilter);
        }
    }

    function openRoomAtMessage(roomId, msgId, roomTypeHint) {
        roomId = parseInt(roomId, 10);
        msgId = parseInt(msgId || 0, 10);
        if (!roomId) return;
        if (!state.isOpen) openPanel();
        if (roomTypeHint === 'division' || roomTypeHint === 'project') {
            state.activeTab = roomTypeHint;
            state.quickFilter = 'all';
            state.statusFilter = '';
            $('.icw-sidebar .icw-tab').removeClass('active');
            $('.icw-sidebar .icw-tab[data-tab="' + roomTypeHint + '"]').addClass('active');
            $('.icw-qchip').removeClass('active');
            $('.icw-qchip[data-qfilter="all"]').addClass('active');
        }
        var existingRoom = null;
        (state.rooms || []).forEach(function(r) {
            if (parseInt(r.id, 10) === roomId) existingRoom = r;
        });
        if (existingRoom) {
            state.activeTab = existingRoom.room_type === 'division' ? 'division' : 'project';
            state.statusFilter = existingRoom.room_type === 'project' ? existingRoom.status : '';
            $('.icw-sidebar .icw-tab').removeClass('active');
            $('.icw-sidebar .icw-tab[data-tab="' + state.activeTab + '"]').addClass('active');
            if (existingRoom.room_type === 'project') {
                $('.icw-pill').removeClass('active');
                $('.icw-pill[data-status="' + existingRoom.status + '"]').addClass('active');
            }
            renderRoomList();
            selectRoom(roomId, msgId);
            loadRooms(true);
            return;
        }
        loadRooms(true, function(rooms) {
            var found = null;
            (rooms || []).forEach(function(r) {
                if (parseInt(r.id, 10) === roomId) found = r;
            });
            if (found) {
                state.activeTab = found.room_type === 'division' ? 'division' : 'project';
                state.statusFilter = found.room_type === 'project' ? found.status : '';
                $('.icw-sidebar .icw-tab').removeClass('active');
                $('.icw-sidebar .icw-tab[data-tab="' + state.activeTab + '"]').addClass('active');
                if (found.room_type === 'project') {
                    $('.icw-pill').removeClass('active');
                    $('.icw-pill[data-status="' + found.status + '"]').addClass('active');
                }
                renderRoomList();
            }
            selectRoom(roomId, msgId);
        });
    }

    function renderActiveRoomHeader(room) {
        if (!room) return;
        state.activeRoom = room;
        $('#icw-active-avatar').html(renderRoomAvatarHtml(room, 'icw-avatar-hdr', false));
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
        state.activeRoomSubHtml = subParts.join(' ');
        if (state.typingUsers && state.typingUsers.length) {
            $('#icw-active-sub').html('<span class="icw-typing-sub">' + esc(formatTypingText(state.typingUsers)) + '</span>');
        } else {
            $('#icw-active-sub').html(state.activeRoomSubHtml);
        }

        // Update mute room button icon based on state.rooms
        var roomMeta = null;
        state.rooms.forEach(function(r) { if (parseInt(r.id, 10) === parseInt(room.id, 10)) roomMeta = r; });
        var muted = roomMeta && parseInt(roomMeta.is_muted || 0, 10) === 1;
        $('#icw-btn-mute-room')
            .html(muted ? '<i class="fas fa-bell-slash" style="color:#ef4444;"></i>' : '<i class="fas fa-bell"></i>')
            .attr('title', muted ? 'Room dibisukan (klik untuk aktifkan notifikasi)' : 'Bisukan notifikasi room ini');

        var $stBtn = $('#icw-btn-toggle-status');
        if (room.room_type === 'project') {
            if (room.status === 'finished') {
                $stBtn.show().removeClass('btn-finish').addClass('btn-reopen').html('<i class="fas fa-redo"></i> <span class="icw-btn-lbl-sm">Buka Lagi</span>').attr('title', 'Buka Lagi Case');
                $('#icw-finished-banner').addClass('show');
            } else {
                $stBtn.show().removeClass('btn-reopen').addClass('btn-finish').html('<i class="fas fa-check"></i> <span class="icw-btn-lbl-sm">Selesai</span>').attr('title', 'Tandai Selesai');
                $('#icw-finished-banner').removeClass('show');
            }
        } else {
            $stBtn.hide();
            $('#icw-finished-banner').removeClass('show');
        }
    }

    function renderAckBlock(m) {
        if (parseInt(m.require_ack || 0, 10) !== 1) return '';
        var ak = m.ack || { counts: { paham: 0, setuju: 0, diskusi: 0 }, my_status: '', confirmed_count: 0, entries: [] };
        var counts = ak.counts || { paham: 0, setuju: 0, diskusi: 0 };
        var mySt = ak.my_status || '';
        var totalMem = Math.max(ak.confirmed_count || 0, (state.roomMembers || []).length);
        return '<div class="icw-ack-box">' +
            '<div class="icw-ack-head">' +
                '<span><i class="fas fa-user-check"></i> Konfirmasi Anggota</span>' +
                '<button type="button" class="icw-ack-progress icw-open-ack-detail" data-msg-id="' + m.id + '">' +
                    (ak.confirmed_count || 0) + (totalMem > 0 ? (' / ' + totalMem) : '') + ' konfirmasi' +
                '</button>' +
            '</div>' +
            '<div class="icw-ack-btns">' +
                '<button type="button" class="icw-ack-btn icw-do-ack ' + (mySt === 'paham' ? 'active-paham' : '') + '" data-msg-id="' + m.id + '" data-ack="paham">✅ Paham' + (counts.paham ? (' (' + counts.paham + ')') : '') + '</button>' +
                '<button type="button" class="icw-ack-btn icw-do-ack ' + (mySt === 'setuju' ? 'active-setuju' : '') + '" data-msg-id="' + m.id + '" data-ack="setuju">🤝 Setuju' + (counts.setuju ? (' (' + counts.setuju + ')') : '') + '</button>' +
                '<button type="button" class="icw-ack-btn icw-do-ack ' + (mySt === 'diskusi' ? 'active-diskusi' : '') + '" data-msg-id="' + m.id + '" data-ack="diskusi">💬 Diskusi' + (counts.diskusi ? (' (' + counts.diskusi + ')') : '') + '</button>' +
            '</div>' +
        '</div>';
    }

    function renderMessageItem(m) {
        if (parseInt(m.is_system || 0, 10) === 1) {
            return '<div class="icw-sys-msg" id="icw-msg-' + m.id + '">' + esc(m.message) + ' • ' + esc(fmtTime(m.created_at)) + '</div>';
        }
        var isMine = isMySender(m.sender_id);
        var isDeleted = parseInt(m.is_deleted || 0, 10) === 1;

        if (isDeleted) {
            var purgeDelBtn = CAN_PURGE
                ? '<div class="icw-msg-actions"><button type="button" class="icw-act-btn icw-do-purge" data-msg-id="' + m.id + '" title="Hapus Tanpa Jejak" style="color:#dc2626;"><i class="fas fa-eraser"></i></button></div>'
                : '';
            return '<div class="icw-msg-row ' + (isMine ? 'mine' : 'other') + '" id="icw-msg-' + m.id + '" data-msg-id="' + m.id + '">' +
                (!isMine ? '<div class="icw-msg-sender">' + esc(m.sender_name || 'User') + '</div>' : '') +
                '<div class="icw-bubble-wrap">' +
                    '<div class="icw-bubble">' +
                        '<div class="icw-deleted-msg"><i class="fas fa-ban"></i> Pesan ini telah dihapus</div>' +
                        '<div class="icw-msg-time">' + esc(fmtTime(m.created_at)) + '</div>' +
                    '</div>' +
                    purgeDelBtn +
                '</div>' +
            '</div>';
        }

        var isDecision = parseInt(m.is_decision || 0, 10) === 1;
        var decisionHtml = isDecision
            ? '<div class="icw-decision-ribbon" title="Disahkan oleh ' + esc(m.decision_by_name || '-') + '"><i class="fas fa-gavel"></i> Keputusan Final</div>'
            : '';
        var fwdHtml = m.forwarded_from_id ? '<div class="icw-forwarded-label"><i class="fas fa-share"></i> Diteruskan</div>' : '';
        var replyHtml = '';
        if (m.reply_to_id) {
            var rTxt = parseInt(m.reply_is_deleted || 0, 10) === 1
                ? 'Pesan telah dihapus'
                : (m.reply_message || (m.reply_gdrive_url ? ('[GDrive] ' + (m.reply_gdrive_title || 'Lampiran')) : (m.reply_card_json ? '[Smart Card]' : (m.reply_poll_json ? '[Polling/Checklist]' : 'Pesan'))));
            replyHtml = '<div class="icw-reply-quote" data-jump-id="' + m.reply_to_id + '">' +
                '<div class="icw-reply-quote-sender">' + esc(m.reply_sender_name || 'Pengguna') + '</div>' +
                '<div class="icw-reply-quote-text">' + esc(rTxt) + '</div>' +
            '</div>';
        }
        var textHtml = m.message ? '<div class="icw-msg-text">' + linkify(m.message) + '</div>' : '';
        var photoHtml = renderPhotoBlock(m);
        var driveHtml = renderGdriveCard(m);
        var cardHtml = renderSmartCard(m);
        var pollHtml = renderPollOrChecklist(m);
        var ackHtml = renderAckBlock(m);
        var reactionsHtml = renderReactionsBlock(m);
        var threadCnt = parseInt(m.thread_reply_count || 0, 10);
        var threadPillHtml = threadCnt > 0
            ? '<button type="button" class="icw-thread-pill icw-do-thread" data-msg-id="' + m.id + '">' +
                '<i class="fas fa-comments"></i> ' + threadCnt + ' balasan • Lihat Thread' +
              '</button>'
            : '';
        var pinTagHtml = parseInt(m.is_pinned || 0, 10) === 1 ? '<span class="icw-pin-tag" title="Pesan disematkan"><i class="fas fa-thumbtack"></i></span>' : '';
        var isStarred = !!m.is_starred;
        var starTagHtml = isStarred ? '<span class="icw-star-tag" title="Pesan berbintang"><i class="fas fa-star"></i></span>' : '';
        var editedHtml = m.edited_at ? '<span class="icw-edited-tag">diedit</span>' : '';
        var isOptimistic = !!m._optimistic;
        var readHtml = isOptimistic
            ? '<span class="icw-read-receipt" title="Mengirim..."><i class="far fa-clock"></i></span>'
            : renderReadReceiptHtml(m);
        var canMod = !isOptimistic && canModifyMsg(m);
        var modBtns = canMod
            ? '<button type="button" class="icw-act-btn icw-do-edit" data-msg-id="' + m.id + '" title="Edit (maks. 1 jam)"><i class="fas fa-pen"></i></button>' +
              '<button type="button" class="icw-act-btn icw-do-delete" data-msg-id="' + m.id + '" title="Hapus (maks. 1 jam)"><i class="fas fa-trash"></i></button>'
            : '';
        if (CAN_PURGE && !isOptimistic) {
            modBtns += '<button type="button" class="icw-act-btn icw-do-purge" data-msg-id="' + m.id + '" title="Hapus Tanpa Jejak" style="color:#dc2626;"><i class="fas fa-eraser"></i></button>';
        }

        var isBot = parseInt(m.sender_id || 0, 10) === 0;
        var senderLabelHtml = isBot
            ? '<div class="icw-msg-sender" style="color:#1d4ed8;"><i class="fas fa-robot" style="margin-right:4px;"></i>' + esc(m.sender_name || 'Sistem Office') + ' <span class="icw-tag" style="background:#dbeafe;color:#1d4ed8;margin-left:3px;">Notif Otomatis</span></div>'
            : (!isMine ? '<div class="icw-msg-sender">' + esc(m.sender_name || 'User') + '</div>' : '');

        return '<div class="icw-msg-row ' + (isMine ? 'mine' : 'other') + (isBot ? ' icw-bot-msg' : '') + (isDecision ? ' icw-is-decision' : '') + (isOptimistic ? ' icw-msg-sending' : '') + '" id="icw-msg-' + m.id + '" data-msg-id="' + m.id + '">' +
            senderLabelHtml +
            '<div class="icw-bubble-wrap">' +
                '<div class="icw-bubble">' +
                    decisionHtml +
                    fwdHtml +
                    replyHtml +
                    photoHtml +
                    textHtml +
                    driveHtml +
                    cardHtml +
                    pollHtml +
                    ackHtml +
                    '<div class="icw-msg-time">' + starTagHtml + pinTagHtml + editedHtml + esc(fmtTime(m.created_at)) + readHtml + '</div>' +
                '</div>' +
                '<div class="icw-msg-actions">' +
                    '<button type="button" class="icw-act-btn icw-open-rx-picker" data-msg-id="' + m.id + '" title="Reaksi Cepat"><i class="far fa-smile"></i></button>' +
                    '<button type="button" class="icw-act-btn icw-do-reply" data-msg-id="' + m.id + '" title="Balas"><i class="fas fa-reply"></i></button>' +
                    '<button type="button" class="icw-act-btn icw-do-thread" data-msg-id="' + m.id + '" title="Diskusi Berutas (Thread)"><i class="fas fa-comments"></i></button>' +
                    '<button type="button" class="icw-act-btn icw-do-star" data-msg-id="' + m.id + '" title="' + (isStarred ? 'Hapus Bintang' : 'Beri Bintang') + '" style="' + (isStarred ? 'color:#f59e0b;border-color:#fcd34d;background:#fffbeb;' : '') + '"><i class="' + (isStarred ? 'fas' : 'far') + ' fa-star"></i></button>' +
                    '<button type="button" class="icw-act-btn icw-do-decision" data-msg-id="' + m.id + '" title="' + (isDecision ? 'Lepas Tanda Keputusan' : 'Tandai Keputusan Final') + '" style="' + (isDecision ? 'background:#16a34a;color:#fff;border-color:#16a34a;' : '') + '"><i class="fas fa-gavel"></i></button>' +
                    '<button type="button" class="icw-act-btn icw-do-remind" data-msg-id="' + m.id + '" title="Jadwalkan Pengingat Follow-Up"><i class="far fa-bell"></i></button>' +
                    '<button type="button" class="icw-act-btn icw-do-pin" data-msg-id="' + m.id + '" title="' + (parseInt(m.is_pinned || 0, 10) === 1 ? 'Lepas Pin' : 'Sematkan Pesan') + '"><i class="fas fa-thumbtack"></i></button>' +
                    '<button type="button" class="icw-act-btn icw-do-forward" data-msg-id="' + m.id + '" title="Teruskan"><i class="fas fa-share"></i></button>' +
                    modBtns +
                '</div>' +
            '</div>' +
            threadPillHtml +
            reactionsHtml +
        '</div>';
    }

    function applyCommonRoomResponse(res) {
        if (res.me && Array.isArray(res.me.linked_ids) && res.me.linked_ids.length) {
            state.myLinkedIds = res.me.linked_ids.map(function(x) { return parseInt(x, 10); });
        }
        if (res.me && typeof res.me.can_purge_messages === 'boolean') {
            CAN_PURGE = res.me.can_purge_messages;
        }
        if (res.server_now) {
            state.serverOffsetSec = parseInt(res.server_now, 10) - Math.floor(Date.now() / 1000);
        }
        if (res.sync_token) {
            state.syncToken = res.sync_token;
        }
        if (Array.isArray(res.members)) {
            state.roomMembers = res.members;
        }
        if (Array.isArray(res.pinned_messages)) {
            state.pinnedMessages = res.pinned_messages;
            renderPinnedBar();
        }
        if (Array.isArray(res.read_states)) {
            state.readStates = res.read_states;
        }
        if (Array.isArray(res.typing_users)) {
            state.typingUsers = res.typing_users;
        }
        if (Array.isArray(res.allowed_slash_commands)) {
            state.allowedSlashCommands = res.allowed_slash_commands;
        }
        if (Array.isArray(res.shared_slash_commands)) {
            state.sharedSlashCommands = res.shared_slash_commands;
        }
        state.canManage = !!res.can_manage;
        checkChatUiVersion(res);
        if (res.room) {
            renderActiveRoomHeader(res.room);
        }
        renderTypingIndicator();
        if (typeof res.total_unread !== 'undefined') {
            updateBadge(res.total_unread);
        }
    }

    function fetchMessages(isInitial, seedAllMentionsFallback) {
        if (!state.activeRoomId) return;
        if (!isInitial && state.hasMoreNewer) return; // Sedang melihat window history lama
        if (!isInitial && state.pollMsgBusy) {
            // Safeguard: bila request sebelumnya menggantung > 15 detik (mis. habis sleep), lepas lock otomatis
            if (state.pollMsgBusySince && (Date.now() - state.pollMsgBusySince) < 15000) return;
            state.pollMsgBusy = false;
        }
        var rid = state.activeRoomId;
        var url = API + 'messages/' + rid + '?after_id=' + (isInitial ? 0 : state.lastMsgId) + '&ui_v=' + CHAT_UI_VERSION;
        if (!isInitial) {
            url += '&lite=1';
            if (state.syncToken) {
                url += '&sync_since=' + encodeURIComponent(state.syncToken);
            }
        }
        state.pollMsgBusy = true;
        state.pollMsgBusySince = Date.now();
        $.ajax({
            url: url,
            cache: false,
            dataType: 'json',
            timeout: 12000
        }).done(function(res) {
            if (!res || res.status !== 'ok' || state.activeRoomId !== rid) return;
            applyCommonRoomResponse(res);

            var $box = $('#icw-messages');
            var nearBottom = ($box[0].scrollHeight - $box.scrollTop() - $box.outerHeight()) < 90;
            var incoming = res.messages || [];

            if (isInitial) {
                state.messages = incoming;
                state.hasMoreOlder = !!res.has_more_older;
                state.hasMoreNewer = !!res.has_more_newer;
                if (!incoming.length) {
                    $box.html('<div class="icw-sys-msg">Belum ada pesan. Mulai percakapan sekarang.</div>');
                    state.oldestMsgId = 0;
                    state.lastMsgId = 0;
                    $box.scrollTop($box[0].scrollHeight);
                } else {
                    $box.html(incoming.map(renderMessageItem).join(''));
                    state.oldestMsgId = parseInt(incoming[0].id, 10);
                    state.lastMsgId = parseInt(incoming[incoming.length - 1].id, 10);
                    renderLoadOlderBar();

                    var firstUnreadId = parseInt(res.first_unread_id || 0, 10);
                    var unreadBefore = parseInt(res.unread_count_before_open || 0, 10);
                    var $firstUnreadEl = firstUnreadId > 0 ? $('#icw-msg-' + firstUnreadId) : $();
                    if ($firstUnreadEl.length) {
                        var divLabel = (unreadBefore > 0 ? unreadBefore : 1) + ' pesan belum dibaca';
                        $firstUnreadEl.before('<div class="icw-unread-divider" id="icw-unread-divider"><span>' + esc(divLabel) + '</span></div>');
                        var divEl = document.getElementById('icw-unread-divider');
                        if (divEl) {
                            $box.scrollTop(Math.max(0, divEl.offsetTop - 12));
                        } else {
                            $box.scrollTop(Math.max(0, $firstUnreadEl[0].offsetTop - 12));
                        }
                    } else {
                        $box.scrollTop($box[0].scrollHeight);
                    }
                }

                state.allMentionIds = Array.isArray(res.all_mention_ids) ? res.all_mention_ids.map(function(x) { return parseInt(x, 10); }) : [];
                var unreadM = Array.isArray(res.unread_mention_ids) ? res.unread_mention_ids.map(function(x) { return parseInt(x, 10); }) : [];
                if (!unreadM.length && seedAllMentionsFallback && state.allMentionIds.length) {
                    unreadM = state.allMentionIds.slice(-5);
                }
                state.unvisitedMentionIds = unreadM;
                updateMentionJumpButton();
                updateScrollBottomButton();

                state.rooms.forEach(function(r) {
                    if (parseInt(r.id, 10) === rid) {
                        r.unread_count = 0;
                        r.unread_mention_count = 0;
                    }
                });
                renderRoomList();
                saveRoomCache(rid);
            } else {
                // Live sync pesan yang diedit / dihapus / reaksi / pin / polling / checklist
                var updated = res.updated_messages || [];
                updated.forEach(function(um) {
                    replaceLocalMessage(um);
                });
                // Live sync pesan yang dihapus permanen tanpa jejak (Dimas / Admin)
                var purgedIds = Array.isArray(res.purged_ids) ? res.purged_ids : [];
                if (purgedIds.length) {
                    purgedIds.forEach(function(pid) { removeLocalMessage(pid); });
                }

                if (incoming.length) {
                    if (state.messages.length === 0) $box.empty();
                    incoming.forEach(function(m) {
                        if ($('#icw-msg-' + m.id).length === 0) {
                            state.messages.push(m);
                            $box.append(renderMessageItem(m));
                        }
                        var mid = parseInt(m.id, 10);
                        if (mid > state.lastMsgId) state.lastMsgId = mid;
                        if (state.oldestMsgId === 0 || mid < state.oldestMsgId) state.oldestMsgId = mid;
                    });
                    if (nearBottom) $box.scrollTop($box[0].scrollHeight);
                }

                // Cek mention baru masuk live
                var newM = Array.isArray(res.new_mention_ids) ? res.new_mention_ids : [];
                if (newM.length) {
                    newM.forEach(function(mid) {
                        mid = parseInt(mid, 10);
                        if (state.unvisitedMentionIds.indexOf(mid) === -1) state.unvisitedMentionIds.push(mid);
                        if (state.allMentionIds.indexOf(mid) === -1) state.allMentionIds.push(mid);
                    });
                    updateMentionJumpButton();
                }

                refreshVisibleReadReceipts();
                updateScrollBottomButton();
                if (incoming.length || updated.length || purgedIds.length) {
                    state.rooms.forEach(function(r) {
                        if (parseInt(r.id, 10) === rid) {
                            r.unread_count = 0;
                            r.unread_mention_count = 0;
                        }
                    });
                    renderRoomList();
                    saveRoomCache(rid);
                }
            }
        }).always(function() {
            state.pollMsgBusy = false;
            state.pollMsgBusySince = 0;
        });
    }

    function loadOlderMessages() {
        if (!state.activeRoomId || !state.hasMoreOlder || state.loadingOlder || state.oldestMsgId <= 0) return;
        state.loadingOlder = true;
        var rid = state.activeRoomId;
        var $btn = $('#icw-btn-load-older');
        if ($btn.length) $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Memuat...');
        $.getJSON(API + 'messages/' + rid + '?before_id=' + state.oldestMsgId + '&limit=50&ui_v=' + CHAT_UI_VERSION, function(res) {
            state.loadingOlder = false;
            if (!res || res.status !== 'ok' || state.activeRoomId !== rid) return;
            var older = res.messages || [];
            state.hasMoreOlder = !!res.has_more_older;
            var $box = $('#icw-messages');
            var prevHeight = $box[0].scrollHeight;
            var prevTop = $box.scrollTop();
            $('#icw-load-older-bar').remove();
            if (older.length) {
                var toPrepend = [];
                older.forEach(function(m) {
                    if ($('#icw-msg-' + m.id).length === 0) {
                        toPrepend.push(m);
                    }
                });
                if (toPrepend.length) {
                    state.messages = toPrepend.concat(state.messages);
                    $box.prepend(toPrepend.map(renderMessageItem).join(''));
                    state.oldestMsgId = parseInt(state.messages[0].id, 10);
                }
            }
            renderLoadOlderBar();
            var newHeight = $box[0].scrollHeight;
            $box.scrollTop(prevTop + (newHeight - prevHeight));
        }).fail(function() {
            state.loadingOlder = false;
            renderLoadOlderBar();
        });
    }

    function highlightMessageEl(msgId) {
        var $target = $('#icw-msg-' + msgId);
        if (!$target.length) return false;
        $target[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
        $target.addClass('icw-highlight');
        setTimeout(function() { $target.removeClass('icw-highlight'); }, 2200);
        return true;
    }

    function loadAroundMessage(targetMsgId) {
        if (!state.activeRoomId || !targetMsgId) return;
        var rid = state.activeRoomId;
        $.getJSON(API + 'messages/' + rid + '?around_id=' + targetMsgId + '&limit=50&ui_v=' + CHAT_UI_VERSION, function(res) {
            if (!res || res.status !== 'ok' || state.activeRoomId !== rid) return;
            applyCommonRoomResponse(res);
            var incoming = res.messages || [];
            state.messages = incoming;
            state.hasMoreOlder = !!res.has_more_older;
            state.hasMoreNewer = !!res.has_more_newer;
            var $box = $('#icw-messages');
            if (!incoming.length) {
                $box.html('<div class="icw-sys-msg">Pesan tidak ditemukan.</div>');
                return;
            }
            $box.html(incoming.map(renderMessageItem).join(''));
            state.oldestMsgId = parseInt(incoming[0].id, 10);
            state.lastMsgId = parseInt(incoming[incoming.length - 1].id, 10);
            renderLoadOlderBar();

            if (Array.isArray(res.all_mention_ids)) {
                state.allMentionIds = res.all_mention_ids.map(function(x) { return parseInt(x, 10); });
            }
            if (Array.isArray(res.unread_mention_ids) && state.unvisitedMentionIds.length === 0) {
                state.unvisitedMentionIds = res.unread_mention_ids.map(function(x) { return parseInt(x, 10); }).filter(function(id) {
                    return id !== parseInt(targetMsgId, 10);
                });
            }
            updateMentionJumpButton();
            updateScrollBottomButton();
            state.rooms.forEach(function(r) {
                if (parseInt(r.id, 10) === rid) {
                    r.unread_count = 0;
                    r.unread_mention_count = 0;
                }
            });
            renderRoomList();
            var resolvedRootId = parseInt(res.resolved_thread_root_id || 0, 10);
            if (resolvedRootId > 0) {
                setTimeout(function() {
                    highlightMessageEl(resolvedRootId);
                    openThreadModal(resolvedRootId, targetMsgId);
                }, 60);
            } else {
                setTimeout(function() { highlightMessageEl(targetMsgId); }, 60);
            }
        });
    }

    function jumpToMessage(msgId) {
        msgId = parseInt(msgId, 10);
        if (!msgId || !state.activeRoomId) return;
        if (!highlightMessageEl(msgId)) {
            loadAroundMessage(msgId);
        }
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
        state.pendingMentions = [];
        state.pendingMentionAll = false;
        hideMentionPopup();
        state.editingMsg = msg;
        $('#icw-edit-bar-text').text(msg.message || '');
        $('#icw-edit-bar').addClass('show');
        $('#icw-input-msg').val(msg.message || '').focus();
        autoResizeComposer();
        $('#icw-btn-send').html('<i class="fas fa-check"></i> <span class="icw-btn-lbl-sm">Simpan</span>');
    }

    function cancelEdit() {
        state.editingMsg = null;
        state.pendingMentions = [];
        state.pendingMentionAll = false;
        hideMentionPopup();
        $('#icw-edit-bar').removeClass('show');
        $('#icw-btn-send').html('<i class="fas fa-paper-plane"></i> <span class="icw-btn-lbl-sm">Kirim</span>');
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
        saveRoomCache(state.activeRoomId);
    }

    function removeLocalMessage(msgId) {
        var idNum = parseInt(msgId, 10);
        if (!idNum) return;
        state.messages = (state.messages || []).filter(function(item) {
            return parseInt(item.id, 10) !== idNum;
        });
        $('#icw-msg-' + idNum).remove();
        saveRoomCache(state.activeRoomId);
    }

    function purgeMessage(msg) {
        if (!CAN_PURGE || !msg || !msg.id) return;
        if (!confirm('Hapus permanen pesan ini TANPA JEJAK?\nPesan akan langsung lenyap sepenuhnya bagi semua orang dan tidak bisa dikembalikan.')) return;
        var mid = parseInt(msg.id, 10);
        $.post(API + 'purge_message', { message_id: mid }, function(res) {
            if (!res || res.status !== 'ok') {
                alert((res && res.msg) || 'Gagal menghapus pesan tanpa jejak.');
                return;
            }
            if (state.editingMsg && parseInt(state.editingMsg.id, 10) === mid) {
                cancelEdit();
                $('#icw-input-msg').val('');
            }
            var ids = Array.isArray(res.purged_ids) && res.purged_ids.length ? res.purged_ids : [mid];
            ids.forEach(removeLocalMessage);
            showCopyToast('Pesan dihapus tanpa jejak');
            loadRooms(true);
        }, 'json').fail(function(xhr) {
            alert((xhr.responseJSON && xhr.responseJSON.msg) || 'Gagal menghapus pesan tanpa jejak.');
        });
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

    // @Mention Autocomplete (shared antara composer utama & thread)
    function buildMentionMatches(query) {
        var others = (state.roomMembers || []).filter(function(mem) {
            var uid = parseInt(mem.pengguna_id, 10);
            if (isMySender(uid)) return false;
            var linked = mem.linked_ids || [];
            for (var i = 0; i < linked.length; i++) {
                if (isMySender(linked[i])) return false;
            }
            return true;
        });
        var matches = [];
        if (others.length > 0 && (!query || 'semua'.indexOf(query) === 0 || 'all'.indexOf(query) === 0)) {
            matches.push({ _isAll: true, nama: 'semua', count: others.length });
        }
        others.forEach(function(mem) {
            if (matches.length >= 9) return;
            if (!query) {
                matches.push(mem);
                return;
            }
            var hay = ((mem.nama || '') + ' ' + (mem.jabatan || '') + ' ' + (mem.nama_divisi || '')).toLowerCase();
            if (hay.indexOf(query) !== -1) matches.push(mem);
        });
        return matches;
    }

    function renderMentionItemsHtml(matches, activeIdx) {
        return matches.map(function(mem, idx) {
            if (mem._isAll) {
                return '<div class="icw-mention-item ' + (idx === activeIdx ? 'active' : '') + '" data-idx="' + idx + '">' +
                    '<span style="color:#b45309;"><i class="fas fa-bullhorn" style="margin-right:5px;"></i><strong>@semua</strong></span>' +
                    '<span style="font-size:10.5px;color:#92400e;font-weight:600;">Tandai semua (' + mem.count + ' anggota)</span>' +
                '</div>';
            }
            return '<div class="icw-mention-item ' + (idx === activeIdx ? 'active' : '') + '" data-idx="' + idx + '">' +
                '<span><strong>@' + esc(mem.nama) + '</strong></span>' +
                '<span style="font-size:10.5px;color:#64748b;">' + esc(mem.nama_divisi || mem.jabatan || '') + '</span>' +
            '</div>';
        }).join('');
    }

    function collectMentionsForText(text, pendingMentions, pendingMentionAll) {
        var map = {};
        var lower = (text || '').toLowerCase();
        (pendingMentions || []).forEach(function(pm) {
            if (pm && pm.id && lower.indexOf(pm.tag.toLowerCase()) !== -1) {
                map[pm.id] = pm.id;
            }
        });
        return {
            mentionIds: Object.keys(map),
            isMentionAll: !!pendingMentionAll || /(?:^|[\s(])@(?:semua|all)(?=$|[\s.,!?:;)])/i.test(text || '')
        };
    }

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
        $pop.html(renderMentionItemsHtml(state.mentionMatches, state.mentionActiveIdx)).addClass('show');
    }

    function checkMentionTrigger() {
        var el = document.getElementById('icw-input-msg');
        if (!el) { hideMentionPopup(); return; }
        var pos = el.selectionStart || 0;
        var before = (el.value || '').slice(0, pos);
        var match = before.match(/(?:^|\s)@([^\s@]{0,30})$/);
        if (!match) {
            hideMentionPopup();
            return;
        }
        var query = (match[1] || '').toLowerCase();
        state.mentionStartPos = pos - match[1].length - 1;
        state.mentionMatches = buildMentionMatches(query);
        state.mentionActiveIdx = 0;
        renderMentionPopup();
    }

    function pickMention(idx) {
        var mem = state.mentionMatches[idx];
        var el = document.getElementById('icw-input-msg');
        if (!mem || !el || state.mentionStartPos < 0) return;
        var tagText = mem._isAll
            ? '@semua '
            : ('@' + (String(mem.nama || '').replace(/\s*\([^)]*\)\s*/g, '').trim() || mem.nama) + ' ');
        var val = el.value || '';
        var pos = el.selectionStart || val.length;
        el.value = val.slice(0, state.mentionStartPos) + tagText + val.slice(pos);
        var newPos = state.mentionStartPos + tagText.length;
        el.setSelectionRange(newPos, newPos);
        el.focus();

        if (mem._isAll) {
            state.pendingMentionAll = true;
        } else {
            var cleanName = String(mem.nama || '').replace(/\s*\([^)]*\)\s*/g, '').trim() || mem.nama;
            state.pendingMentions.push({
                id: parseInt(mem.pengguna_id, 10),
                tag: '@' + cleanName
            });
        }
        autoResizeComposer();
        hideMentionPopup();
    }

    function hideThreadMentionPopup() {
        state.threadMentionMatches = [];
        state.threadMentionStartPos = -1;
        state.threadMentionActiveIdx = 0;
        $('#icw-thread-mention-popup').removeClass('show').empty();
    }

    function renderThreadMentionPopup() {
        var $pop = $('#icw-thread-mention-popup');
        if (!state.threadMentionMatches.length) {
            hideThreadMentionPopup();
            return;
        }
        $pop.html(renderMentionItemsHtml(state.threadMentionMatches, state.threadMentionActiveIdx)).addClass('show');
    }

    function checkThreadMentionTrigger() {
        var el = document.getElementById('icw-thread-input');
        if (!el) { hideThreadMentionPopup(); return; }
        var pos = el.selectionStart || 0;
        var before = (el.value || '').slice(0, pos);
        var match = before.match(/(?:^|\s)@([^\s@]{0,30})$/);
        if (!match) {
            hideThreadMentionPopup();
            return;
        }
        var query = (match[1] || '').toLowerCase();
        state.threadMentionStartPos = pos - match[1].length - 1;
        state.threadMentionMatches = buildMentionMatches(query);
        state.threadMentionActiveIdx = 0;
        renderThreadMentionPopup();
    }

    function pickThreadMention(idx) {
        var mem = state.threadMentionMatches[idx];
        var el = document.getElementById('icw-thread-input');
        if (!mem || !el || state.threadMentionStartPos < 0) return;
        var cleanName = mem._isAll
            ? 'semua'
            : (String(mem.nama || '').replace(/\s*\([^)]*\)\s*/g, '').trim() || mem.nama);
        var tagText = '@' + cleanName + ' ';
        var val = el.value || '';
        var pos = el.selectionStart || val.length;
        el.value = val.slice(0, state.threadMentionStartPos) + tagText + val.slice(pos);
        var newPos = state.threadMentionStartPos + tagText.length;
        el.setSelectionRange(newPos, newPos);
        el.focus();

        if (mem._isAll) {
            state.threadPendingMentionAll = true;
        } else {
            state.threadPendingMentions.push({
                id: parseInt(mem.pengguna_id, 10),
                tag: '@' + cleanName
            });
        }
        el.style.height = 'auto';
        el.style.height = Math.min(el.scrollHeight, 90) + 'px';
        hideThreadMentionPopup();
    }

    function autoResizeComposer() {
        var el = document.getElementById('icw-input-msg');
        if (!el) return;
        el.style.height = 'auto';
        el.style.height = Math.min(96, Math.max(34, el.scrollHeight)) + 'px';
    }

    // Slash Command Smart Card (/po, /stok, /task, /izin)
    var slashSearchTimer = null;
    function hideSlashPopup() {
        state.slashCmd = '';
        state.slashMatches = [];
        state.slashStartPos = -1;
        state.slashActiveIdx = 0;
        $('#icw-slash-popup').removeClass('show').empty();
    }

    function setPendingCard(card) {
        if (!card) return;
        state.pendingCard = card;
        $('#icw-card-bar-title').html('<i class="fas fa-layer-group"></i> [' + esc((card.type || '').toUpperCase()) + '] ' + esc(card.title));
        $('#icw-card-bar-sub').text((card.status ? card.status + ' • ' : '') + (card.subtitle || ''));
        $('#icw-card-bar').addClass('show');
    }

    function clearPendingCard() {
        state.pendingCard = null;
        $('#icw-card-bar').removeClass('show');
    }

    function renderSlashPopup() {
        var $pop = $('#icw-slash-popup');
        if (!state.slashMatches.length) {
            hideSlashPopup();
            return;
        }
        var html = state.slashMatches.map(function(it, idx) {
            if (it._isCmdHint) {
                var sharedBadge = it._isShared
                    ? '<span class="icw-tag" style="background:#ede9fe;color:#6d28d9;margin-left:5px;font-size:9.5px;">via grup</span>'
                    : '';
                return '<div class="icw-mention-item ' + (idx === state.slashActiveIdx ? 'active' : '') + '" data-sidx="' + idx + '">' +
                    '<span><i class="' + esc(it.icon || 'fas fa-terminal') + '" style="width:16px;color:#2563eb;margin-right:5px;"></i><strong>' + esc(it.label) + '</strong>' + sharedBadge + '</span>' +
                    '<span style="font-size:10.5px;color:#64748b;text-align:right;margin-left:8px;">' + esc(it.desc) + '</span>' +
                '</div>';
            }
            return '<div class="icw-mention-item ' + (idx === state.slashActiveIdx ? 'active' : '') + '" data-sidx="' + idx + '">' +
                '<div style="min-width:0;flex:1;">' +
                    '<div style="font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + esc(it.title) + '</div>' +
                    '<div style="font-size:10.5px;color:#64748b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + esc(it.subtitle || '') + '</div>' +
                '</div>' +
                '<span class="icw-card-badge ' + esc(it.badge || 'info') + '" style="flex-shrink:0;margin-left:6px;">' + esc(it.status || '') + '</span>' +
            '</div>';
        }).join('');
        $pop.html(html).addClass('show');
    }

    function checkSlashTrigger() {
        var el = document.getElementById('icw-input-msg');
        if (!el || state.editingMsg) { hideSlashPopup(); return; }
        var pos = el.selectionStart || 0;
        var before = (el.value || '').slice(0, pos);
        // Mode 1: /po, /pomasuk, /stok, /tracking, /task, /izin, /visilab, /tiket, /training, /funnel, /pelanggan, /karyawan, /kompetitor, /forecast
        var cmdMatch = before.match(/(?:^|\s)\/(pomasuk|po|stok|tracking|task|izin|visilab|tiket|training|funnel|pelanggan|karyawan|kompetitor|forecast)(?:\s+([^\n]{0,40}))?$/i);
        if (cmdMatch && (before.slice(-1) === ' ' || typeof cmdMatch[2] === 'string')) {
            var cmd = cmdMatch[1].toLowerCase();
            var q = (cmdMatch[2] || '').trim();
            state.slashCmd = cmd;
            state.slashStartPos = pos - cmdMatch[0].length + (cmdMatch[0][0] === '/' ? 0 : 1);
            clearTimeout(slashSearchTimer);
            if (state.allowedSlashCommands.indexOf(cmd) === -1) {
                state.slashMatches = [];
                $('#icw-slash-popup').html('<div style="padding:8px 10px;color:#b45309;font-size:11.5px;"><i class="fas fa-lock" style="margin-right:4px;"></i>Perintah /' + esc(cmd) + ' hanya untuk role terkait (atau room yang beranggotakan role tersebut).</div>').addClass('show');
                return;
            }
            var reqRoomId = state.activeRoomId || 0;
            slashSearchTimer = setTimeout(function() {
                $('#icw-slash-popup').html('<div style="padding:8px 10px;color:#94a3b8;font-size:11.5px;"><i class="fas fa-spinner fa-spin"></i> Memuat data /' + esc(cmd) + '...</div>').addClass('show');
                $.getJSON(API + 'slash_search?cmd=' + encodeURIComponent(cmd) + '&q=' + encodeURIComponent(q) + '&room_id=' + encodeURIComponent(reqRoomId)).done(function(res) {
                    if (state.slashCmd !== cmd || (state.activeRoomId || 0) !== reqRoomId) return;
                    var items = (res && res.items) ? res.items : [];
                    if (!items.length) {
                        $('#icw-slash-popup').html('<div style="padding:8px 10px;color:#94a3b8;font-size:11.5px;">Data /' + esc(cmd) + ' tidak ditemukan.</div>').addClass('show');
                        state.slashMatches = [];
                        return;
                    }
                    state.slashMatches = items;
                    state.slashActiveIdx = 0;
                    renderSlashPopup();
                }).fail(function(xhr) {
                    if (state.slashCmd !== cmd) return;
                    var msg = (xhr && xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : ('Gagal memuat data /' + cmd + '.');
                    $('#icw-slash-popup').html('<div style="padding:8px 10px;color:#b45309;font-size:11.5px;"><i class="fas fa-lock" style="margin-right:4px;"></i>' + esc(msg) + '</div>').addClass('show');
                    state.slashMatches = [];
                });
            }, 180);
            return;
        }
        // Mode 2: Mengetik "/" atau "/p" dst -> tampilkan daftar slash command sesuai role/room
        var hintMatch = before.match(/(?:^|\s)\/([a-z]{0,12})$/i);
        if (hintMatch) {
            var hq = (hintMatch[1] || '').toLowerCase();
            state.slashCmd = '';
            state.slashStartPos = pos - hintMatch[1].length - 1;
            state.slashMatches = SLASH_DEFS.filter(function(d) {
                if (state.allowedSlashCommands.indexOf(d.cmd) === -1) return false;
                return !hq || d.cmd.indexOf(hq) !== -1 || d.desc.toLowerCase().indexOf(hq) !== -1;
            }).map(function(d) {
                return {
                    _isCmdHint: true,
                    cmd: d.cmd,
                    label: d.label,
                    icon: d.icon,
                    desc: d.desc,
                    _isShared: state.sharedSlashCommands.indexOf(d.cmd) !== -1
                };
            });
            if (!state.slashMatches.length && hq) {
                var restrictedHit = SLASH_DEFS.some(function(d) { return d.cmd.indexOf(hq) === 0; });
                if (restrictedHit) {
                    $('#icw-slash-popup').html('<div style="padding:8px 10px;color:#b45309;font-size:11.5px;"><i class="fas fa-lock" style="margin-right:4px;"></i>Perintah /' + esc(hq) + ' tidak tersedia untuk role di room ini.</div>').addClass('show');
                    return;
                }
            }
            state.slashActiveIdx = 0;
            renderSlashPopup();
            return;
        }
        hideSlashPopup();
    }

    function pickSlashItem(idx) {
        var it = state.slashMatches[idx];
        var el = document.getElementById('icw-input-msg');
        if (!it || !el || state.slashStartPos < 0) return;
        var val = el.value || '';
        var pos = el.selectionStart || val.length;
        if (it._isCmdHint) {
            var insertCmd = '/' + it.cmd + ' ';
            el.value = val.slice(0, state.slashStartPos) + insertCmd + val.slice(pos);
            var np = state.slashStartPos + insertCmd.length;
            el.setSelectionRange(np, np);
            el.focus();
            checkSlashTrigger();
            return;
        }
        // Hapus teks "/cmd query" dari input lalu pasang Smart Card
        el.value = (val.slice(0, state.slashStartPos) + val.slice(pos)).trimStart();
        el.focus();
        setPendingCard(it);
        hideSlashPopup();
    }

    // Kompresi otomatis gambar di browser agar di bawah 100 KB (kecuali GIF agar animasi tetap jalan)
    function compressImageFile(file, callback) {
        var TARGET_BYTES = 98 * 1024; // ~98 KB (< 100 KB)
        if (!file || /^image\/gif$/i.test(file.type || '') || file.size <= TARGET_BYTES) {
            callback(file, false);
            return;
        }
        var url = URL.createObjectURL(file);
        var img = new Image();
        img.onload = function() {
            try { URL.revokeObjectURL(url); } catch (e) {}
            var w = img.naturalWidth || img.width;
            var h = img.naturalHeight || img.height;
            if (!w || !h) { callback(file, false); return; }

            var dims = [1280, 960, 720, 540, 420];
            var qualities = [0.78, 0.64, 0.50, 0.38, 0.28];
            var dimIdx = 0;
            var qIdx = 0;
            var bestBlob = null;
            var canvas = document.createElement('canvas');
            var ctx = canvas.getContext('2d');
            if (!ctx) { callback(file, false); return; }

            function drawAtDim(maxDim) {
                var scale = Math.min(1, maxDim / Math.max(w, h));
                var tw = Math.max(1, Math.round(w * scale));
                var th = Math.max(1, Math.round(h * scale));
                canvas.width = tw;
                canvas.height = th;
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, tw, th);
                ctx.drawImage(img, 0, 0, tw, th);
            }

            function finish(blob) {
                if (!blob || blob.size >= file.size) {
                    callback(file, false);
                    return;
                }
                var baseName = (file.name || 'foto').replace(/\.[^.]+$/, '');
                var compressed;
                try {
                    compressed = new File([blob], baseName + '.jpg', { type: 'image/jpeg' });
                } catch (e) {
                    blob.name = baseName + '.jpg';
                    compressed = blob;
                }
                callback(compressed, true);
            }

            drawAtDim(dims[0]);
            function step() {
                canvas.toBlob(function(blob) {
                    if (blob && (!bestBlob || blob.size < bestBlob.size)) {
                        bestBlob = blob;
                    }
                    if (blob && blob.size <= TARGET_BYTES) {
                        finish(blob);
                        return;
                    }
                    qIdx++;
                    if (qIdx < qualities.length) {
                        step();
                        return;
                    }
                    dimIdx++;
                    if (dimIdx < dims.length) {
                        qIdx = 0;
                        drawAtDim(dims[dimIdx]);
                        step();
                        return;
                    }
                    finish(bestBlob);
                }, 'image/jpeg', qualities[qIdx]);
            }
            step();
        };
        img.onerror = function() {
            try { URL.revokeObjectURL(url); } catch (e) {}
            callback(file, false);
        };
        img.src = url;
    }

    function isPdfFile(file) {
        if (!file) return false;
        var t = String(file.type || '').toLowerCase();
        var n = String(file.name || '').toLowerCase();
        return t === 'application/pdf' || t === 'application/x-pdf' || /\.pdf$/i.test(n);
    }

    function setPendingPhoto(file) {
        if (!file) return;
        if (isPdfFile(file)) {
            var maxPdf = 10 * 1024 * 1024;
            if (file.size <= 0 || file.size > maxPdf) {
                alert('Ukuran file PDF maksimal 10 MB.');
                return;
            }
            clearPendingPhoto();
            state.pendingPhotoFile = file;
            var sizeStr = file.size >= 1024 * 1024
                ? ((file.size / (1024 * 1024)).toFixed(2) + ' MB')
                : (Math.max(1, Math.round(file.size / 1024)) + ' KB');
            var pdfName = file.name || ('dokumen_' + Date.now() + '.pdf');
            $('#icw-photo-bar-thumb').hide().attr('src', '');
            $('#icw-photo-bar-pdf-icon').css('display', 'flex');
            $('#icw-photo-bar-name').text(pdfName + ' (' + sizeStr + ')');
            $('#icw-photo-bar-sub').html('<i class="far fa-clock"></i> Dokumen PDF • otomatis dihapus setelah 30 hari');
            $('#icw-photo-bar').addClass('show');
            $('#icw-btn-pdf').addClass('active');
            $('#icw-input-msg').focus();
            return;
        }
        if (!/^image\/(jpeg|png|gif|webp)$/i.test(file.type || '')) {
            alert('Format lampiran hanya mendukung foto (JPG, PNG, GIF, WEBP) atau dokumen PDF.');
            return;
        }
        var origKb = Math.max(1, Math.round(file.size / 1024));
        compressImageFile(file, function(finalFile, wasCompressed) {
            if (finalFile.size > 5 * 1024 * 1024) {
                alert('Ukuran foto masih melebihi 5 MB setelah dikompres.');
                return;
            }
            clearPendingPhoto();
            state.pendingPhotoFile = finalFile;
            state.pendingPhotoUrl = URL.createObjectURL(finalFile);
            var kb = Math.max(1, Math.round(finalFile.size / 1024));
            var name = finalFile.name || ('paste_' + Date.now() + '.jpg');
            var sizeNote = wasCompressed ? (origKb + ' KB → ' + kb + ' KB dikompres') : (kb + ' KB');
            $('#icw-photo-bar-pdf-icon').hide();
            $('#icw-photo-bar-thumb').show().attr('src', state.pendingPhotoUrl);
            $('#icw-photo-bar-name').text(name + ' (' + sizeNote + ')');
            $('#icw-photo-bar-sub').html('<i class="far fa-clock"></i> Otomatis dikompres &lt; 100 KB • bertahan 30 hari');
            $('#icw-photo-bar').addClass('show');
            $('#icw-btn-photo').addClass('active');
            $('#icw-input-msg').focus();
        });
    }

    function clearPendingPhoto() {
        if (state.pendingPhotoUrl) {
            try { URL.revokeObjectURL(state.pendingPhotoUrl); } catch (e) {}
        }
        state.pendingPhotoFile = null;
        state.pendingPhotoUrl = '';
        $('#icw-photo-input, #icw-pdf-input').val('');
        $('#icw-photo-bar-pdf-icon').hide();
        $('#icw-photo-bar-thumb').show().attr('src', '');
        $('#icw-photo-bar').removeClass('show');
        $('#icw-btn-photo, #icw-btn-pdf').removeClass('active');
    }

    function clearPendingGdrive() {
        $('#icw-gdrive-url').val('');
        $('#icw-gdrive-title').val('');
        $('#icw-gdrive-bar').removeClass('show');
        $('#icw-btn-gdrive').removeClass('active');
    }

    function clearPendingAck() {
        state.pendingRequireAck = false;
        $('#icw-ack-bar').removeClass('show');
        $('#icw-btn-ack-toggle').removeClass('active');
    }

    function sendMessage(extraPollObj) {
        if (!state.activeRoomId || state.isSending) return;
        var msg = extraPollObj ? '' : ($('#icw-input-msg').val() || '').trim();

        // Mode Edit Pesan
        if (!extraPollObj && state.editingMsg) {
            var editId = state.editingMsg.id;
            var editMentionMap = {};
            state.pendingMentions.forEach(function(pm) {
                if (pm && pm.id && msg.toLowerCase().indexOf(pm.tag.toLowerCase()) !== -1) {
                    editMentionMap[pm.id] = pm.id;
                }
            });
            var editMentionIds = Object.keys(editMentionMap);
            var editMentionAll = state.pendingMentionAll || /(?:^|[\s(])@(?:semua|all)(?=$|[\s.,!?:;)])/i.test(msg);
            state.isSending = true;
            var $ebtn = $('#icw-btn-send').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
            $.ajax({
                url: API + 'edit_message',
                type: 'POST',
                data: {
                    message_id: editId,
                    message: msg,
                    mention_ids: editMentionIds,
                    mention_all: editMentionAll ? 1 : 0
                },
                dataType: 'json',
                timeout: 15000
            }).done(function(res) {
                if (!res || res.status !== 'ok') {
                    alert((res && res.msg) || 'Gagal mengedit pesan.');
                    return;
                }
                $('#icw-input-msg').val('');
                autoResizeComposer();
                cancelEdit();
                replaceLocalMessage(res.message);
                loadRooms(true);
            }).fail(function(xhr) {
                alert((xhr.responseJSON && xhr.responseJSON.msg) || 'Gagal mengedit pesan. Silakan coba lagi.');
            }).always(function() {
                state.isSending = false;
                $ebtn.prop('disabled', false);
                if (state.editingMsg) {
                    $ebtn.html('<i class="fas fa-check"></i> <span class="icw-btn-lbl-sm">Simpan</span>');
                } else {
                    $ebtn.html('<i class="fas fa-paper-plane"></i> <span class="icw-btn-lbl-sm">Kirim</span>');
                }
            });
            return;
        }

        // Hanya baca field Google Drive jika mode Drive benar-benar sedang aktif/terbuka
        var driveActive = !extraPollObj && $('#icw-gdrive-bar').hasClass('show');
        var gUrl = driveActive ? ($('#icw-gdrive-url').val() || '').trim() : '';
        var gTitle = driveActive ? ($('#icw-gdrive-title').val() || '').trim() : '';
        var hasPhoto = !extraPollObj && !!state.pendingPhotoFile;
        var hasCard = !extraPollObj && !!state.pendingCard;
        if (!msg && !gUrl && !hasPhoto && !hasCard && !extraPollObj) return;

        // Hentikan timer status mengetik lokal (server send_message juga langsung membersihkan)
        if (state.typingStopTimer) {
            clearTimeout(state.typingStopTimer);
            state.typingStopTimer = null;
        }
        state.typingPingRoomId = 0;
        state.typingPingLastAt = 0;

        // Kumpulkan mention_ids yang tag-nya masih ada di teks
        var mentionMap = {};
        if (!extraPollObj) {
            state.pendingMentions.forEach(function(pm) {
                if (pm && pm.id && msg.toLowerCase().indexOf(pm.tag.toLowerCase()) !== -1) {
                    mentionMap[pm.id] = pm.id;
                }
            });
        }
        var mentionIds = Object.keys(mentionMap);
        var isMentionAll = !extraPollObj && (state.pendingMentionAll || /(?:^|[\s(])@(?:semua|all)(?=$|[\s.,!?:;)])/i.test(msg));

        var targetRid = state.activeRoomId;
        var $btn = $('#icw-btn-send');
        var replySnapshot = (!extraPollObj && state.replyTo) ? state.replyTo : null;
        var cardSnapshot = hasCard ? state.pendingCard : null;
        var requireAckSnapshot = !extraPollObj && !!state.pendingRequireAck;
        var useOptimistic = !extraPollObj && !hasPhoto;
        var tempId = '';

        if (useOptimistic) {
            // Instant Optimistic UI: langsung tampilkan bubble & kosongkan kolom ketik tanpa tunggu round-trip server
            tempId = 'tmp_' + Date.now() + '_' + Math.random().toString(36).slice(2, 6);
            var nowD = new Date(Date.now() + (state.serverOffsetSec * 1000));
            var nowSql = nowD.getFullYear() + '-' + pad2(nowD.getMonth() + 1) + '-' + pad2(nowD.getDate()) + ' ' + pad2(nowD.getHours()) + ':' + pad2(nowD.getMinutes()) + ':' + pad2(nowD.getSeconds());
            var tempMsg = {
                id: tempId,
                room_id: targetRid,
                sender_id: MY_ID,
                sender_name: 'Anda',
                message: msg,
                gdrive_url: gUrl || null,
                gdrive_title: gTitle || null,
                reply_to_id: replySnapshot ? replySnapshot.id : null,
                reply_sender_name: replySnapshot ? replySnapshot.sender_name : null,
                reply_message: replySnapshot ? (replySnapshot.message || replySnapshot.gdrive_title || '[Lampiran]') : null,
                card: cardSnapshot,
                created_at: nowSql,
                _optimistic: true
            };
            $('#icw-input-msg').val('');
            autoResizeComposer();
            clearPendingGdrive();
            clearPendingCard();
            clearPendingAck();
            state.pendingMentions = [];
            state.pendingMentionAll = false;
            hideMentionPopup();
            hideSlashPopup();
            cancelReply();

            if (!state.hasMoreNewer && state.activeRoomId === targetRid) {
                var $tbox = $('#icw-messages');
                if (state.messages.length === 0) $tbox.empty();
                $tbox.append(renderMessageItem(tempMsg));
                $tbox.scrollTop($tbox[0].scrollHeight);
            }
            state.rooms.forEach(function(r) {
                if (parseInt(r.id, 10) === targetRid) {
                    r.last_message_at = nowSql;
                    r.last_message_preview = 'Anda: ' + (msg || '[Lampiran]');
                }
            });
            renderRoomList();
        } else {
            state.isSending = true;
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> <span class="icw-btn-lbl-sm">Kirim...</span>');
        }

        var submitFinalMessage = function(stagedUploadId) {
            var fd = new FormData();
            fd.append('room_id', String(targetRid));
            fd.append('message', msg);
            fd.append('gdrive_url', gUrl);
            fd.append('gdrive_title', gTitle);
            fd.append('reply_to_id', replySnapshot ? String(replySnapshot.id) : '');
            if (isMentionAll) {
                fd.append('mention_all', '1');
            }
            if (requireAckSnapshot) {
                fd.append('require_ack', '1');
            }
            mentionIds.forEach(function(mid) { fd.append('mention_ids[]', mid); });
            if (stagedUploadId) {
                fd.append('staged_upload_id', stagedUploadId);
            } else if (hasPhoto) {
                fd.append('image', state.pendingPhotoFile, state.pendingPhotoFile.name || 'paste.jpg');
            }
            if (cardSnapshot) {
                fd.append('card_json', JSON.stringify(cardSnapshot));
            }
            if (extraPollObj) {
                fd.append('poll_json', JSON.stringify(extraPollObj));
            }

            $.ajax({
                url: API + 'send_message',
                type: 'POST',
                data: fd,
                processData: false,
                contentType: false,
                dataType: 'json',
                timeout: 30000
            }).done(function(res) {
                if (!res || res.status !== 'ok') {
                    if (tempId) {
                        $('#icw-msg-' + tempId).remove();
                        if (msg && !$('#icw-input-msg').val()) {
                            $('#icw-input-msg').val(msg);
                            autoResizeComposer();
                        }
                    }
                    alert((res && res.msg) || 'Gagal mengirim pesan.');
                    return;
                }
                if (!extraPollObj && !useOptimistic) {
                    $('#icw-input-msg').val('');
                    autoResizeComposer();
                    clearPendingGdrive();
                    clearPendingPhoto();
                    clearPendingCard();
                    clearPendingAck();
                    state.pendingMentions = [];
                    state.pendingMentionAll = false;
                    hideMentionPopup();
                    hideSlashPopup();
                    cancelReply();
                }

                if (res.server_now) {
                    state.serverOffsetSec = parseInt(res.server_now, 10) - Math.floor(Date.now() / 1000);
                }
                if (state.hasMoreNewer) {
                    if (tempId) $('#icw-msg-' + tempId).remove();
                    fetchMessages(true);
                } else if (res.message && state.activeRoomId === targetRid) {
                    var $box = $('#icw-messages');
                    var $tmpEl = tempId ? $('#icw-msg-' + tempId) : $();
                    if (state.messages.length === 0 && !$tmpEl.length) $box.empty();
                    if ($('#icw-msg-' + res.message.id).length === 0) {
                        state.messages.push(res.message);
                        if ($tmpEl.length) {
                            $tmpEl.replaceWith(renderMessageItem(res.message));
                        } else {
                            $box.append(renderMessageItem(res.message));
                        }
                    } else if ($tmpEl.length) {
                        $tmpEl.remove();
                    }
                    state.lastMsgId = Math.max(state.lastMsgId, parseInt(res.message.id, 10));
                    if (state.oldestMsgId === 0) state.oldestMsgId = parseInt(res.message.id, 10);
                    $box.scrollTop($box[0].scrollHeight);
                }
                if (res.message) {
                    // Perbarui preview room lokal langsung agar terasa instan tanpa menunggu request rooms tambahan
                    state.rooms.forEach(function(r) {
                        if (parseInt(r.id, 10) === targetRid) {
                            r.last_message_at = res.message.created_at || r.last_message_at;
                            r.last_message_preview = (res.message.sender_name || 'Anda') + ': ' + (res.message.message || '[Lampiran]');
                        }
                    });
                    renderRoomList();
                }
            }).fail(function(xhr, textStatus) {
                if (tempId) {
                    $('#icw-msg-' + tempId).remove();
                    if (msg && !$('#icw-input-msg').val()) {
                        $('#icw-input-msg').val(msg);
                        autoResizeComposer();
                    }
                }
                var m = (xhr.responseJSON && xhr.responseJSON.msg)
                    || (textStatus === 'timeout' ? 'Koneksi lambat (timeout). Cek apakah pesan sudah terkirim atau coba lagi.' : 'Gagal mengirim pesan.');
                alert(m);
            }).always(function() {
                if (!useOptimistic) {
                    state.isSending = false;
                    $btn.prop('disabled', false).html('<i class="fas fa-paper-plane"></i> <span class="icw-btn-lbl-sm">Kirim</span>');
                }
            });
        };

        // PDF > 1.5 MB otomatis dipecah per 1 MB agar lolos batas upload_max_filesize server (mis. 4 MB di cPanel)
        if (hasPhoto && isPdfFile(state.pendingPhotoFile) && state.pendingPhotoFile.size > 1536 * 1024) {
            var pdfFile = state.pendingPhotoFile;
            var chunkSize = 1024 * 1024; // 1 MB per potongan
            var totalChunks = Math.ceil(pdfFile.size / chunkSize);
            var uploadId = (Date.now().toString(16) + Math.random().toString(16).slice(2) + Math.random().toString(16).slice(2)).replace(/[^a-f0-9]/g, '').slice(0, 24);
            var sendNextChunk = function(idx) {
                var start = idx * chunkSize;
                var end = Math.min(pdfFile.size, start + chunkSize);
                var pct = Math.min(99, Math.round(((idx + 1) / totalChunks) * 100));
                $btn.html('<i class="fas fa-spinner fa-spin"></i> <span class="icw-btn-lbl-sm">' + pct + '%</span>');

                var cfd = new FormData();
                cfd.append('room_id', String(targetRid));
                cfd.append('upload_id', uploadId);
                cfd.append('chunk_index', String(idx));
                cfd.append('total_chunks', String(totalChunks));
                cfd.append('filename', pdfFile.name || 'dokumen.pdf');
                cfd.append('chunk', pdfFile.slice(start, end), 'chunk.bin');

                $.ajax({
                    url: API + 'upload_chunk',
                    type: 'POST',
                    data: cfd,
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    timeout: 30000
                }).done(function(res) {
                    if (!res || res.status !== 'ok') {
                        alert((res && res.msg) || 'Gagal mengunggah potongan PDF.');
                        state.isSending = false;
                        $btn.prop('disabled', false).html('<i class="fas fa-paper-plane"></i> <span class="icw-btn-lbl-sm">Kirim</span>');
                        return;
                    }
                    if (idx + 1 < totalChunks) {
                        sendNextChunk(idx + 1);
                    } else if (res.done && res.staged_id) {
                        $btn.html('<i class="fas fa-spinner fa-spin"></i> <span class="icw-btn-lbl-sm">Kirim...</span>');
                        submitFinalMessage(res.staged_id);
                    } else {
                        alert('Upload PDF belum selesai di server. Silakan coba lagi.');
                        state.isSending = false;
                        $btn.prop('disabled', false).html('<i class="fas fa-paper-plane"></i> <span class="icw-btn-lbl-sm">Kirim</span>');
                    }
                }).fail(function(xhr, textStatus) {
                    var m = (xhr.responseJSON && xhr.responseJSON.msg)
                        || (textStatus === 'timeout' ? 'Koneksi lambat saat upload PDF (timeout). Silakan coba lagi.' : 'Gagal mengunggah file PDF.');
                    alert(m);
                    state.isSending = false;
                    $btn.prop('disabled', false).html('<i class="fas fa-paper-plane"></i> <span class="icw-btn-lbl-sm">Kirim</span>');
                });
            };
            sendNextChunk(0);
            return;
        }

        submitFinalMessage('');
    }

    function toggleRoomStatus() {
        if (!state.activeRoom || state.activeRoom.room_type !== 'project') return;
        var nextStatus = state.activeRoom.status === 'finished' ? 'ongoing' : 'finished';
        if (nextStatus === 'finished') {
            $('#icw-finish-summary').val(state.activeRoom.summary_note || '');
            $('#icw-finish-stats').html('<div style="grid-column:1/-1;color:#94a3b8;font-size:11.5px;padding:6px;">Memuat ringkasan case...</div>');
            $('#icw-modal-finish').addClass('open');
            $.getJSON(API + 'room_minutes_summary/' + state.activeRoomId, function(res) {
                if (!res || res.status !== 'ok') return;
                if (res.summary_note && !$('#icw-finish-summary').val()) {
                    $('#icw-finish-summary').val(res.summary_note);
                }
                var st = res.stats || {};
                $('#icw-finish-stats').html(
                    '<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:6px;"><div style="font-size:16px;font-weight:700;color:#16a34a;">' + (st.decisions || 0) + '</div><div style="font-size:10px;color:#64748b;">Keputusan</div></div>' +
                    '<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:6px;"><div style="font-size:16px;font-weight:700;color:#2563eb;">' + (st.polls || 0) + '</div><div style="font-size:10px;color:#64748b;">Poll / Checklist</div></div>' +
                    '<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:6px;"><div style="font-size:16px;font-weight:700;color:#0284c7;">' + (st.gdrive_files || 0) + '</div><div style="font-size:10px;color:#64748b;">File GDrive</div></div>'
                );
            });
            return;
        }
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
            var avatarBox = '';
            if (d.room) {
                var avActions = '';
                if (d.can_manage) {
                    avActions = '<div style="display:flex;justify-content:center;gap:6px;margin-top:4px;">' +
                        '<input type="file" id="icw-room-avatar-input" accept="image/jpeg,image/png,image/webp" style="display:none;">' +
                        '<button type="button" class="icw-btn-sec" id="icw-room-avatar-btn" style="font-size:11px;padding:4px 9px;"><i class="fas fa-camera"></i> ' + (d.room.avatar_path ? 'Ganti Foto' : 'Pasang Foto') + '</button>' +
                        (d.room.avatar_path ? '<button type="button" class="icw-btn-sec" id="icw-room-avatar-del" style="font-size:11px;padding:4px 9px;color:#dc2626;border-color:#fecaca;"><i class="fas fa-trash"></i> Hapus</button>' : '') +
                    '</div>';
                }
                avatarBox = '<div style="text-align:center;margin-bottom:10px;padding-bottom:10px;border-bottom:1px solid #e2e8f0;">' +
                    renderRoomAvatarHtml(d.room, 'icw-avatar-lg', true) +
                    '<div style="font-weight:700;font-size:12.5px;color:#1e293b;word-break:break-word;">' + esc(d.room.title || '') + '</div>' +
                    avActions +
                '</div>';
            }
            var renameBox = '';
            if (d.can_manage && d.room) {
                renameBox = '<div style="margin-bottom:10px;padding-bottom:10px;border-bottom:1px solid #e2e8f0;">' +
                    '<div style="font-size:11px;font-weight:700;color:#64748b;margin-bottom:4px;">NAMA ROOM (SAMAKAN DGN GRUP WA)</div>' +
                    '<input type="text" id="icw-rename-title" class="icw-search-input" value="' + esc(d.room.title || '') + '" style="margin-bottom:5px;">' +
                    '<button type="button" class="icw-btn-sec" id="icw-rename-save" style="width:100%;font-size:11px;padding:4px 8px;"><i class="fas fa-save"></i> Simpan Nama Room</button>' +
                '</div>';
            }
            var canManageMembers = !!(d.can_manage_members || d.can_manage);
            var addBox = '';
            if (canManageMembers) {
                addBox = '<div style="margin-bottom:10px;padding-bottom:8px;border-bottom:1px solid #e2e8f0;">' +
                    '<button type="button" class="icw-btn-pri" id="icw-btn-add-member-toggle" style="width:100%;font-size:11.5px;"><i class="fas fa-user-plus"></i> Tambah Anggota</button>' +
                    '<div id="icw-add-member-box" style="display:none;margin-top:8px;">' +
                        '<input type="text" id="icw-add-member-search" class="icw-search-input" placeholder="Cari karyawan...">' +
                        '<div id="icw-add-member-list" class="icw-check-list" style="margin-top:5px;max-height:130px;"></div>' +
                        '<button type="button" class="icw-btn-pri" id="icw-add-member-save" style="width:100%;margin-top:5px;font-size:11.5px;">Simpan Anggota</button>' +
                    '</div>' +
                '</div>';
            }

            var listHtml = (d.members || []).map(function(mem) {
                var isMandatory = !!mem.is_mandatory;
                var isMemOwner = (mem.role === 'owner');
                var isMemAdmin = (mem.role === 'admin');
                var canRem = canManageMembers && !isMySender(mem.pengguna_id) && !isMandatory && (d.can_manage || !isMemOwner);
                var canSetAdmin = !!d.can_manage && !isMySender(mem.pengguna_id) && !isMemOwner;
                var badge = isMandatory
                    ? ' <span class="icw-tag" style="background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;">Direktur • Wajib</span>'
                    : (isMemOwner
                        ? ' <span class="icw-tag ongoing">Pembuat</span>'
                        : (isMemAdmin ? ' <span class="icw-tag" style="background:#ecfdf5;color:#047857;border:1px solid #a7f3d0;">Admin Grup</span>' : ''));
                var actions = '';
                if (canSetAdmin) {
                    actions += '<button type="button" class="icw-act-btn icw-toggle-admin" data-uid="' + mem.pengguna_id + '" data-next-role="' + (isMemAdmin ? 'member' : 'admin') + '" title="' + (isMemAdmin ? 'Cabut Admin Grup' : 'Jadikan Admin Grup') + '" style="' + (isMemAdmin ? 'color:#047857;border-color:#a7f3d0;background:#ecfdf5;' : '') + '"><i class="fas fa-user-shield"></i></button>';
                }
                if (canRem) {
                    actions += '<button type="button" class="icw-act-btn icw-remove-member" data-uid="' + mem.pengguna_id + '" title="Keluarkan"><i class="fas fa-times"></i></button>';
                }
                return '<div style="display:flex;align-items:center;justify-content:space-between;gap:6px;padding:6px 0;border-bottom:1px solid #f1f5f9;">' +
                    '<div style="min-width:0;">' +
                        '<div style="font-weight:600;font-size:12px;">' + esc(mem.nama) + badge + '</div>' +
                        '<div style="font-size:10.5px;color:#64748b;">' + esc((mem.jabatan || '') + (mem.nama_divisi ? ' • ' + mem.nama_divisi : '')) + '</div>' +
                    '</div>' +
                    (actions ? '<div style="display:flex;align-items:center;gap:4px;flex-shrink:0;">' + actions + '</div>' : '') +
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
            $body.html(avatarBox + renameBox + addBox + '<div style="font-size:11px;font-weight:700;color:#64748b;margin-bottom:4px;">ANGGOTA (' + (d.members || []).length + ')</div>' + listHtml + delRoomBox);
        } else if (state.drawerTab === 'decisions') {
            var decs = d.decisions || [];
            if (!decs.length) {
                $body.html('<div style="text-align:center;color:#94a3b8;padding:24px 8px;font-size:12px;">Belum ada pesan yang ditandai sebagai <strong>Keputusan Final</strong>.<br><span style="font-size:11px;">Klik ikon palu (<i class="fas fa-gavel"></i>) pada pesan untuk menandainya.</span></div>');
                return;
            }
            var dHtml = decs.map(function(dc) {
                var bodyTxt = dc.message || dc.gdrive_title || '[Kartu Data]';
                return '<div style="padding:8px;border:1px solid #bbf7d0;border-left:3.5px solid #16a34a;border-radius:8px;margin-bottom:7px;background:#f0fdf4;">' +
                    '<div style="font-size:12px;color:#0f172a;white-space:pre-wrap;word-break:break-word;">' + esc(bodyTxt) + '</div>' +
                    '<div style="font-size:10px;color:#166534;margin-top:5px;">Disahkan oleh <strong>' + esc(dc.decision_by_name || '-') + '</strong> • ' + esc(fmtTime(dc.decision_at)) + '</div>' +
                    '<button type="button" class="icw-btn-sec icw-jump-drawer-msg" data-msg-id="' + dc.id + '" style="margin-top:5px;font-size:10.5px;padding:2px 8px;"><i class="fas fa-arrow-right"></i> Lihat Pesan</button>' +
                '</div>';
            }).join('');
            $body.html(dHtml);
        } else if (state.drawerTab === 'reminders') {
            var rems = d.reminders || [];
            if (!rems.length) {
                $body.html('<div style="text-align:center;color:#94a3b8;padding:24px 8px;font-size:12px;">Belum ada pengingat follow-up aktif di room ini.<br><span style="font-size:11px;">Klik ikon lonceng (<i class="far fa-bell"></i>) pada pesan untuk menjadwalkan.</span></div>');
                return;
            }
            var rHtml = rems.map(function(rm) {
                return '<div style="padding:8px;border:1px solid #fde68a;border-left:3.5px solid #d97706;border-radius:8px;margin-bottom:7px;background:#fffbeb;">' +
                    '<div style="display:flex;justify-content:space-between;align-items:center;gap:4px;">' +
                        '<span style="font-size:10.5px;font-weight:700;color:#b45309;"><i class="far fa-clock"></i> ' + esc(fmtTime(rm.remind_at)) + '</span>' +
                        '<button type="button" class="icw-act-btn icw-del-rem" data-rem-id="' + rm.id + '" title="Batalkan Pengingat" style="width:20px;height:20px;font-size:10px;"><i class="fas fa-times"></i></button>' +
                    '</div>' +
                    '<div style="font-size:11.5px;font-weight:600;color:#0f172a;margin-top:3px;">PIC: ' + esc(rm.target_name || '-') + '</div>' +
                    (rm.note ? '<div style="font-size:11px;color:#475569;margin-top:2px;">' + esc(rm.note) + '</div>' : '') +
                    (rm.msg_snippet ? '<div style="font-size:10.5px;color:#64748b;margin-top:3px;font-style:italic;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">"' + esc(rm.msg_snippet) + '"</div>' : '') +
                    '<button type="button" class="icw-btn-sec icw-jump-drawer-msg" data-msg-id="' + rm.message_id + '" style="margin-top:5px;font-size:10.5px;padding:2px 8px;"><i class="fas fa-arrow-right"></i> Pesan</button>' +
                '</div>';
            }).join('');
            $body.html(rHtml);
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
            $('#icw-c-bob-note').hide();
        } else {
            $('#icw-create-heading').html('<i class="fas fa-plus-circle text-primary"></i> Open Case / Project Room');
            $('#icw-c-ref-section').show();
            $('#icw-c-bob-note').show();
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
        }, 6000);
        state.pollRoomTimer = setInterval(function() {
            if (state.isOpen && document.visibilityState !== 'hidden') {
                loadRooms(true);
            }
        }, 25000);
    }

    function stopOpenPolling() {
        if (state.pollMsgTimer) { clearInterval(state.pollMsgTimer); state.pollMsgTimer = null; }
        if (state.pollRoomTimer) { clearInterval(state.pollRoomTimer); state.pollRoomTimer = null; }
    }

    function openPanel() {
        state.isOpen = true;
        document.body.classList.add('icw-chat-open');
        $('#icw-root').addClass('icw-panel-open');
        $('#icw-launcher').hide();
        $('#icw-panel').addClass('open');
        if (typeof syncMobileLayoutClass === 'function') syncMobileLayoutClass();
        if (!state.rooms.length) {
            var cachedRooms = ssGetJson(ROOMS_CACHE_KEY);
            if (cachedRooms && Array.isArray(cachedRooms.rooms) && cachedRooms.rooms.length) {
                state.rooms = cachedRooms.rooms;
                renderRoomList();
            }
        }
        loadRooms(state.rooms.length > 0);
        startOpenPolling();
    }

    function closePanel() {
        notifyTyping(false);
        state.isOpen = false;
        document.body.classList.remove('icw-chat-open', 'icw-chat-fullscreen');
        $('#icw-root').removeClass('icw-panel-open icw-fullscreen');
        $('#icw-panel').removeClass('open icw-max');
        $('#icw-btn-max').html('<i class="fas fa-expand-alt"></i>').attr('title', 'Full Layar');
        $('#icw-launcher').show();
        if (typeof syncMobileLayoutClass === 'function') syncMobileLayoutClass();
        stopOpenPolling();
    }

    function applyFontSize(size) {
        var fs = Math.min(22, Math.max(10, parseInt(size, 10) || 13));
        state.fontSize = fs;
        lsSet('icw_font_size_' + MY_ID, fs);
        var panelEl = document.getElementById('icw-panel');
        if (panelEl) {
            panelEl.style.setProperty('--icw-fs', fs + 'px');
        }
        $('#icw-btn-font-reset').text(fs).attr('title', 'Ukuran huruf ' + fs + 'px (klik untuk reset ke 13px)');
        $('#icw-mm-font-val').text(fs);
        $('#icw-btn-font-dec').prop('disabled', fs <= 10);
        $('#icw-btn-font-inc').prop('disabled', fs >= 22);
    }

    var DEFAULT_THEME = { bg: '#eef2f7', mine: '#dbeafe', other: '#ffffff', sidebar: '#f8fafc', header: '#ffffff', composer: '#ffffff', bubbleStyle: 'default' };
    var BUBBLE_STYLES = [
        { id: 'default', label: '💬 Standar' },
        { id: 'pill',    label: '☁️ Gemoy' },
        { id: 'cat',     label: '🐱 Kucing' },
        { id: 'bear',    label: '🐻 Beruang' },
        { id: 'comic',   label: '💥 Komik' },
        { id: 'stitch',  label: '✨ Stiker' }
    ];
    var VALID_BUBBLE_STYLES = BUBBLE_STYLES.map(function(b) { return b.id; });
    var THEME_PRESETS = [
        { name: 'Default',        bg: '#eef2f7', mine: '#dbeafe', other: '#ffffff', sidebar: '#f8fafc', header: '#ffffff', composer: '#ffffff' },
        { name: 'Hangat / Sepia', bg: '#f5efe6', mine: '#fde68a', other: '#fffdf9', sidebar: '#f3ead8', header: '#faf4e8', composer: '#faf4e8' },
        { name: 'Hijau WA',       bg: '#efeae2', mine: '#d9fdd3', other: '#ffffff', sidebar: '#f0f2f5', header: '#f0f2f5', composer: '#f0f2f5' },
        { name: 'Mode Gelap',     bg: '#0f172a', mine: '#1d4ed8', other: '#1e293b', sidebar: '#111827', header: '#1e293b', composer: '#1e293b' },
        { name: 'Soft Mint',      bg: '#ecfdf5', mine: '#a7f3d0', other: '#ffffff', sidebar: '#f0fdf4', header: '#ffffff', composer: '#ffffff' }
    ];
    function isValidHex(h) { return /^#[0-9a-f]{6}$/i.test(String(h || '')); }
    function isDarkHex(hex) {
        var h = String(hex || '').replace('#', '');
        if (h.length !== 6) return false;
        var r = parseInt(h.slice(0, 2), 16);
        var g = parseInt(h.slice(2, 4), 16);
        var b = parseInt(h.slice(4, 6), 16);
        return (0.299 * r + 0.587 * g + 0.114 * b) < 145;
    }
    function normalizeTheme(src) {
        src = src || {};
        var bs = String(src.bubbleStyle || '');
        if (VALID_BUBBLE_STYLES.indexOf(bs) === -1) bs = DEFAULT_THEME.bubbleStyle;
        return {
            bg: isValidHex(src.bg) ? src.bg : DEFAULT_THEME.bg,
            mine: isValidHex(src.mine) ? src.mine : DEFAULT_THEME.mine,
            other: isValidHex(src.other) ? src.other : DEFAULT_THEME.other,
            sidebar: isValidHex(src.sidebar) ? src.sidebar : DEFAULT_THEME.sidebar,
            header: isValidHex(src.header) ? src.header : DEFAULT_THEME.header,
            composer: isValidHex(src.composer) ? src.composer : DEFAULT_THEME.composer,
            bubbleStyle: bs
        };
    }
    function loadSavedTheme() {
        try {
            var raw = lsGet('icw_theme_' + MY_ID, '');
            if (!raw) return normalizeTheme(DEFAULT_THEME);
            return normalizeTheme(JSON.parse(raw));
        } catch (e) { return normalizeTheme(DEFAULT_THEME); }
    }
    function applyTheme(th) {
        var t = normalizeTheme(th);
        state.theme = t;
        lsSet('icw_theme_' + MY_ID, JSON.stringify(t));
        var darkBg = isDarkHex(t.bg);
        var darkMine = isDarkHex(t.mine);
        var darkOther = isDarkHex(t.other);
        var darkSide = isDarkHex(t.sidebar);
        var darkHdr = isDarkHex(t.header);
        var darkComp = isDarkHex(t.composer);
        var panelEl = document.getElementById('icw-panel');
        if (panelEl) {
            var s = panelEl.style;
            s.setProperty('--icw-chat-bg', t.bg);
            s.setProperty('--icw-chat-bg-fg', darkBg ? '#cbd5e1' : '#475569');
            s.setProperty('--icw-sys-bg', darkBg ? 'rgba(255,255,255,0.12)' : '#e2e8f0');
            s.setProperty('--icw-mine-bg', t.mine);
            s.setProperty('--icw-mine-fg', darkMine ? '#f8fafc' : '#0f172a');
            s.setProperty('--icw-mine-muted', darkMine ? 'rgba(248,250,252,0.78)' : '#475569');
            s.setProperty('--icw-mine-link', darkMine ? '#93c5fd' : '#1d4ed8');
            s.setProperty('--icw-mine-quote-bg', darkMine ? 'rgba(255,255,255,0.12)' : 'rgba(15,23,42,0.06)');
            s.setProperty('--icw-other-bg', t.other);
            s.setProperty('--icw-other-fg', darkOther ? '#f8fafc' : '#1e293b');
            s.setProperty('--icw-other-muted', darkOther ? 'rgba(248,250,252,0.75)' : '#64748b');
            s.setProperty('--icw-other-link', darkOther ? '#93c5fd' : '#1d4ed8');
            s.setProperty('--icw-other-quote-bg', darkOther ? 'rgba(255,255,255,0.10)' : 'rgba(15,23,42,0.06)');
            s.setProperty('--icw-side-bg', t.sidebar);
            s.setProperty('--icw-side-fg', darkSide ? '#f1f5f9' : '#1e293b');
            s.setProperty('--icw-side-muted', darkSide ? '#94a3b8' : '#64748b');
            s.setProperty('--icw-side-border', darkSide ? 'rgba(255,255,255,0.12)' : '#e2e8f0');
            s.setProperty('--icw-side-ctrl', darkSide ? 'rgba(255,255,255,0.08)' : 'rgba(255,255,255,0.65)');
            s.setProperty('--icw-side-hover', darkSide ? 'rgba(255,255,255,0.08)' : 'rgba(15,23,42,0.06)');
            s.setProperty('--icw-side-active', darkSide ? 'rgba(59,130,246,0.28)' : 'rgba(37,99,235,0.14)');
            s.setProperty('--icw-hdr-bg', t.header);
            s.setProperty('--icw-hdr-fg', darkHdr ? '#f8fafc' : '#0f172a');
            s.setProperty('--icw-hdr-muted', darkHdr ? '#94a3b8' : '#64748b');
            s.setProperty('--icw-hdr-border', darkHdr ? 'rgba(255,255,255,0.12)' : '#e2e8f0');
            s.setProperty('--icw-hdr-btn', darkHdr ? 'rgba(255,255,255,0.08)' : '#f8fafc');
            s.setProperty('--icw-comp-bg', t.composer);
            s.setProperty('--icw-comp-fg', darkComp ? '#f8fafc' : '#1e293b');
            s.setProperty('--icw-comp-muted', darkComp ? '#94a3b8' : '#64748b');
            s.setProperty('--icw-comp-border', darkComp ? 'rgba(255,255,255,0.16)' : '#cbd5e1');
            s.setProperty('--icw-comp-input', darkComp ? 'rgba(255,255,255,0.08)' : '#f8fafc');
            panelEl.setAttribute('data-bubble-style', t.bubbleStyle);
        }
        $('#icw-th-bg').val(t.bg);
        $('#icw-th-mine').val(t.mine);
        $('#icw-th-other').val(t.other);
        $('#icw-th-sidebar').val(t.sidebar);
        $('#icw-th-header').val(t.header);
        $('#icw-th-composer').val(t.composer);
        $('#icw-th-bubbles .icw-theme-preset').removeClass('active');
        $('#icw-th-bubbles .icw-theme-preset[data-bstyle="' + t.bubbleStyle + '"]').addClass('active');
        $('#icw-th-pv-side').css({ background: t.sidebar, color: darkSide ? '#f1f5f9' : '#1e293b' });
        $('#icw-th-pv-side-act').css('background', darkSide ? 'rgba(59,130,246,0.28)' : 'rgba(37,99,235,0.14)');
        $('#icw-th-pv-hdr').css({ background: t.header, color: darkHdr ? '#f8fafc' : '#0f172a' });
        $('#icw-th-pv-bg').css('background', t.bg);
        $('#icw-th-pv-mine').css({ background: t.mine, color: darkMine ? '#f8fafc' : '#0f172a' });
        $('#icw-th-pv-other').css({ background: t.other, color: darkOther ? '#f8fafc' : '#1e293b' });
        $('#icw-th-pv-comp').css({ background: t.composer, color: darkComp ? '#cbd5e1' : '#64748b' });
    }
    $('#icw-th-presets').html(THEME_PRESETS.map(function(p, idx) {
        return '<button type="button" class="icw-theme-preset" data-pidx="' + idx + '">' +
            '<span class="icw-theme-dots"><i style="background:' + p.sidebar + '"></i><i style="background:' + p.bg + '"></i><i style="background:' + p.mine + '"></i></span>' +
            esc(p.name) +
        '</button>';
    }).join(''));
    $('#icw-th-bubbles').html(BUBBLE_STYLES.map(function(b) {
        return '<button type="button" class="icw-theme-preset" data-bstyle="' + b.id + '">' + esc(b.label) + '</button>';
    }).join(''));

    // Event Bindings
    $('#icw-btn-font-dec').on('click', function() { applyFontSize(state.fontSize - 1); });
    $('#icw-btn-font-inc').on('click', function() { applyFontSize(state.fontSize + 1); });
    $('#icw-btn-font-reset').on('click', function() { applyFontSize(13); });
    applyFontSize(state.fontSize);

    applyTheme(loadSavedTheme());
    $('#icw-btn-theme').on('click', function() {
        applyTheme(state.theme || loadSavedTheme());
        $('#icw-modal-theme').addClass('open');
    });
    $('#icw-th-presets').on('click', '.icw-theme-preset', function() {
        var p = THEME_PRESETS[parseInt($(this).data('pidx'), 10)];
        if (p) applyTheme($.extend({}, p, { bubbleStyle: (state.theme && state.theme.bubbleStyle) || 'default' }));
    });
    $('#icw-th-bubbles').on('click', '.icw-theme-preset', function() {
        var bs = $(this).data('bstyle');
        if (bs) applyTheme($.extend({}, state.theme || DEFAULT_THEME, { bubbleStyle: bs }));
    });
    $('#icw-th-bg, #icw-th-mine, #icw-th-other, #icw-th-sidebar, #icw-th-header, #icw-th-composer').on('input change', function() {
        applyTheme({
            bg: $('#icw-th-bg').val(),
            mine: $('#icw-th-mine').val(),
            other: $('#icw-th-other').val(),
            sidebar: $('#icw-th-sidebar').val(),
            header: $('#icw-th-header').val(),
            composer: $('#icw-th-composer').val(),
            bubbleStyle: (state.theme && state.theme.bubbleStyle) || 'default'
        });
    });
    $('#icw-th-reset').on('click', function() { applyTheme(DEFAULT_THEME); });

    $('#icw-launcher').on('click', openPanel);
    $('#icw-btn-min').on('click', closePanel);
    $('#icw-btn-max').on('click', function() {
        var isFull = !$('#icw-panel').hasClass('icw-max');
        $('#icw-panel').toggleClass('icw-max', isFull);
        $('#icw-root').toggleClass('icw-fullscreen', isFull);
        document.body.classList.toggle('icw-chat-fullscreen', isFull);
        $(this)
            .html(isFull ? '<i class="fas fa-compress-alt"></i>' : '<i class="fas fa-expand-alt"></i>')
            .attr('title', isFull ? 'Keluar Full Layar (Esc)' : 'Full Layar');
    });
    $(document).on('keydown', function(e) {
        if (e.key === 'Escape' && $('#icw-panel').hasClass('icw-max') && !$('#icw-panel .icw-overlay.open').length) {
            $('#icw-btn-max').trigger('click');
        }
    });
    var mobileScaleFactor = 1;
    function syncMobileLayoutClass() {
        var isMob = isMobileTouchDevice() || window.innerWidth <= 820;
        var $panel = $('#icw-panel');
        var $root = $('#icw-root');
        $panel.toggleClass('icw-is-mobile', isMob);
        if (!isMob) {
            $('#icw-mobile-more-menu').removeClass('open');
            $('#icw-attach-tray').removeClass('open');
        }

        // Auto-koreksi bila Chrome HP mengaktifkan mode "Situs Desktop" (memaksa viewport 980px sehingga semua elemen jadi super kecil)
        var sw = window.screen ? Math.min(window.screen.width || 0, window.screen.height || 0) : 0;
        var dpr = window.devicePixelRatio || 1;
        if (sw > 540 && dpr > 1.5) sw = Math.round(sw / dpr);
        var isStandalone = document.body.classList.contains('icw-standalone-app');
        var panelVisible = isStandalone || state.isOpen;
        var isTouchPhone = isMob && sw >= 300 && sw <= 540;
        var vw = window.innerWidth || document.documentElement.clientWidth || 0;
        var vh = window.innerHeight || document.documentElement.clientHeight || 0;

        if (isTouchPhone && panelVisible && vw > Math.round(sw * 1.35)) {
            var targetW = Math.min(430, Math.max(360, sw));
            var scale = vw / targetW;
            var targetH = Math.ceil(vh / scale);
            mobileScaleFactor = scale;
            $root.addClass('icw-desktop-site-fix').css({
                width: targetW + 'px',
                height: targetH + 'px',
                transform: 'scale(' + scale.toFixed(4) + ')'
            });
            $panel.css({
                width: '100%',
                height: '100%',
                maxWidth: '100%',
                maxHeight: '100%',
                borderRadius: '0',
                border: 'none'
            });
        } else {
            mobileScaleFactor = 1;
            if ($root.hasClass('icw-desktop-site-fix')) {
                $root.removeClass('icw-desktop-site-fix').css({ width: '', height: '', transform: '' });
                $panel.css({ width: '', height: '', maxWidth: '', maxHeight: '', borderRadius: '', border: '' });
            }
        }
    }
    syncMobileLayoutClass();
    window.addEventListener('resize', syncMobileLayoutClass);
    if (window.visualViewport) {
        window.visualViewport.addEventListener('resize', syncMobileLayoutClass);
    }

    // Mobile Topbar More Menu (⋮) & Mobile Attachment Tray (+)
    $('#icw-mobile-more-btn').on('click', function(e) {
        e.stopPropagation();
        $('#icw-mobile-more-menu').toggleClass('open');
    });
    $('#icw-mobile-more-menu').on('click', '[data-mm-act]', function(e) {
        e.stopPropagation();
        var act = $(this).data('mm-act');
        if (act === 'font-dec') { $('#icw-btn-font-dec').trigger('click'); return; }
        if (act === 'font-inc') { $('#icw-btn-font-inc').trigger('click'); return; }
        if (act === 'font-reset') { $('#icw-btn-font-reset').trigger('click'); return; }
        $('#icw-mobile-more-menu').removeClass('open');
        if (act === 'new-div') { $('#icw-btn-open-div').trigger('click'); }
        else if (act === 'links') { $('#icw-btn-links').trigger('click'); }
        else if (act === 'theme') { $('#icw-btn-theme').trigger('click'); }
        else if (act === 'notif') { $('#icw-btn-notif').trigger('click'); }
    });
    $('#icw-btn-attach-mobile').on('click', function(e) {
        e.stopPropagation();
        var $tray = $('#icw-attach-tray');
        $tray.toggleClass('open');
        $(this).toggleClass('active', $tray.hasClass('open'));
    });
    $('#icw-attach-tray').on('click', '[data-attach-act]', function(e) {
        e.stopPropagation();
        var act = $(this).data('attach-act');
        $('#icw-attach-tray').removeClass('open');
        $('#icw-btn-attach-mobile').removeClass('active');
        if (act === 'photo') { $('#icw-btn-photo').trigger('click'); }
        else if (act === 'pdf') { $('#icw-btn-pdf').trigger('click'); }
        else if (act === 'gdrive') { $('#icw-btn-gdrive').trigger('click'); }
        else if (act === 'poll') { $('#icw-btn-poll').trigger('click'); }
        else if (act === 'ack') { $('#icw-btn-ack-toggle').trigger('click'); }
        else if (act === 'slash') { $('#icw-btn-slash').trigger('click'); }
    });
    $('#icw-input-msg').on('focus', function() {
        $('#icw-attach-tray').removeClass('open');
        $('#icw-btn-attach-mobile').removeClass('active');
    });
    $(document).on('click', function(e) {
        if ($('#icw-mobile-more-menu').hasClass('open') && !$(e.target).closest('#icw-mobile-more-menu, #icw-mobile-more-btn').length) {
            $('#icw-mobile-more-menu').removeClass('open');
        }
        if ($('#icw-attach-tray').hasClass('open') && !$(e.target).closest('#icw-attach-tray, #icw-btn-attach-mobile').length) {
            $('#icw-attach-tray').removeClass('open');
            $('#icw-btn-attach-mobile').removeClass('active');
        }
    });

    $('#icw-btn-back-list').on('click', function() {
        notifyTyping(false);
        $('#icw-attach-tray').removeClass('open');
        $('#icw-btn-attach-mobile').removeClass('active');
        $('#icw-panel').removeClass('icw-mobile-chat');
        renderRoomList();
    });

    // Tabs & Filters
    $('#icw-root').on('click', '.icw-sidebar .icw-tab', function() {
        state.userPickedTab = true;
        state.activeTab = $(this).data('tab');
        $('.icw-sidebar .icw-tab').removeClass('active');
        $(this).addClass('active');
        state.quickFilter = 'all';
        $('.icw-qchip').removeClass('active');
        $('.icw-qchip[data-qfilter="all"]').addClass('active');
        if (state.globalSearchMode) {
            state.globalSearchMode = false;
            $('#icw-btn-global-search').removeClass('active');
            $('#icw-room-search').attr('placeholder', 'Cari room / customer / PO...');
        }
        renderRoomList();
    });
    $('#icw-root').on('click', '.icw-qchip', function() {
        state.quickFilter = $(this).data('qfilter');
        $('.icw-qchip').removeClass('active');
        $(this).addClass('active');
        if (state.globalSearchMode) {
            state.globalSearchMode = false;
            $('#icw-btn-global-search').removeClass('active');
            $('#icw-room-search').attr('placeholder', 'Cari room / customer / PO...');
        }
        renderRoomList();
    });
    $('#icw-btn-global-search').on('click', function() {
        state.globalSearchMode = !state.globalSearchMode;
        $(this).toggleClass('active', state.globalSearchMode);
        if (state.globalSearchMode) {
            $('#icw-room-search').attr('placeholder', 'Cari isi pesan lintas semua room...').focus();
            $('#icw-quick-filters, #icw-status-pills').hide();
            runGlobalMessageSearch();
        } else {
            $('#icw-room-search').attr('placeholder', 'Cari room / customer / PO...');
            $('#icw-quick-filters').show();
            renderRoomList();
        }
    });
    $('#icw-root').on('click', '.icw-pill', function() {
        state.statusFilter = $(this).data('status');
        $('.icw-pill').removeClass('active');
        $(this).addClass('active');
        renderRoomList();
    });
    $('#icw-room-search').on('input', function() {
        if (state.globalSearchMode) {
            clearTimeout(globalSearchTimer);
            globalSearchTimer = setTimeout(runGlobalMessageSearch, 260);
        } else {
            renderRoomList();
        }
    });
    $('#icw-room-list').on('click', '.icw-pin-room-btn', function(e) {
        e.stopPropagation();
        var rid = parseInt($(this).data('room-id'), 10);
        if (!rid) return;
        $.post(API + 'toggle_pin_room', { room_id: rid }, function(res) {
            if (res && res.status === 'ok') {
                loadRooms(true);
            }
        }, 'json');
    });
    $('#icw-room-list').on('click', '.icw-room-item', function() {
        selectRoom($(this).data('room-id'));
    });
    $('#icw-room-list').on('click', '.icw-gsearch-item', function() {
        var rid = parseInt($(this).data('room-id'), 10);
        var mid = parseInt($(this).data('msg-id'), 10);
        var rt = $(this).data('room-type');
        state.globalSearchMode = false;
        $('#icw-btn-global-search').removeClass('active');
        $('#icw-room-search').val('').attr('placeholder', 'Cari room / customer / PO...');
        $('#icw-quick-filters').show();
        openRoomAtMessage(rid, mid, rt);
    });

    // Topbar Notification Toggle (Desktop/HP Browser + Suara + Izin Notifikasi)
    updateNotifButtonUI();
    $('#icw-btn-enable-notif').on('click', function() {
        state.notifEnabled = true;
        lsSet('icw_notif_enabled', '1');
        lsSet('icw_notif_perm_dismissed', '0');
        playNotifSound(false);
        requestBrowserNotifPermission(true);
    });
    $('#icw-btn-dismiss-notif').on('click', function() {
        lsSet('icw_notif_perm_dismissed', '1');
        $('#icw-notif-perm-bar').hide();
    });
    $('#icw-btn-notif').on('click', function() {
        var perm = ('Notification' in window) ? Notification.permission : 'unsupported';
        if (state.notifEnabled && perm === 'default') {
            playNotifSound(false);
            requestBrowserNotifPermission(true);
            return;
        }
        if (perm === 'denied') {
            alert('Notifikasi sedang diblokir oleh browser/HP Anda. Aktifkan izin notifikasi untuk office.visiyosindo.id di Pengaturan Situs browser / Pengaturan Aplikasi HP.');
            return;
        }
        state.notifEnabled = !state.notifEnabled;
        lsSet('icw_notif_enabled', state.notifEnabled ? '1' : '0');
        updateNotifButtonUI();
        if (state.notifEnabled) {
            playNotifSound(false);
            if (perm === 'default') {
                requestBrowserNotifPermission(true);
            }
        }
    });

    // Mute Room Toggle
    $('#icw-btn-mute-room').on('click', function() {
        if (!state.activeRoomId) return;
        var rid = state.activeRoomId;
        $.post(API + 'toggle_mute_room', { room_id: rid }, function(res) {
            if (res && res.status === 'ok') {
                state.rooms.forEach(function(r) {
                    if (parseInt(r.id, 10) === rid) r.is_muted = res.is_muted ? 1 : 0;
                });
                renderActiveRoomHeader(state.activeRoom);
                renderRoomList();
            }
        }, 'json');
    });

    // Pinned Bar Jump & Dropdown
    $('#icw-pinned-main').on('click', function() {
        var list = state.pinnedMessages || [];
        if (!list.length) return;
        var cur = list[state.pinnedIdx] || list[0];
        if (cur && cur.id) jumpToMessage(cur.id);
        if (list.length > 1) {
            state.pinnedIdx = (state.pinnedIdx + 1) % list.length;
            renderPinnedBar();
        }
    });
    $('#icw-pinned-list-btn').on('click', function(e) {
        e.stopPropagation();
        $('#icw-pinned-dropdown').toggleClass('open');
    });
    $('#icw-pinned-dropdown').on('click', '.icw-pinned-drop-item', function(e) {
        if ($(e.target).closest('.icw-do-pin').length) return;
        var mid = parseInt($(this).data('msg-id'), 10);
        $('#icw-pinned-dropdown').removeClass('open');
        if (mid) jumpToMessage(mid);
    });

    // In-Room Search + Calendar Date Picker (ala WhatsApp Web)
    var inroomSearchTimer = null;
    var inroomSearchDate = '';
    var calViewYear = new Date().getFullYear();
    var calViewMonth = new Date().getMonth(); // 0..11
    var calActiveDaysCache = {}; // key: roomId_YYYY-MM -> { dayNum: true }
    var CAL_MONTH_NAMES = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    var CAL_MONTH_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    function pad2(n) { return n < 10 ? ('0' + n) : String(n); }
    function getTodayIso() {
        var now = new Date(Date.now() + (state.serverOffsetSec * 1000));
        return now.getFullYear() + '-' + pad2(now.getMonth() + 1) + '-' + pad2(now.getDate());
    }
    function formatDateIdShort(iso) {
        if (!iso || !/^\d{4}-\d{2}-\d{2}$/.test(iso)) return '';
        var p = iso.split('-');
        return parseInt(p[2], 10) + ' ' + CAL_MONTH_SHORT[parseInt(p[1], 10) - 1] + ' ' + p[0];
    }
    function resetInroomSearchDate() {
        inroomSearchDate = '';
        $('#icw-inroom-date-chip').removeClass('show');
        $('#icw-inroom-date-label').text('');
        $('#icw-inroom-cal-btn').removeClass('active');
        $('#icw-inroom-cal-pop').removeClass('open');
        $('#icw-cal-clear').hide();
    }
    function renderSearchCalendar() {
        var todayIso = getTodayIso();
        var todayParts = todayIso.split('-');
        var todayY = parseInt(todayParts[0], 10);
        var todayM = parseInt(todayParts[1], 10) - 1;
        var monthKey = calViewYear + '-' + pad2(calViewMonth + 1);
        var cacheKey = state.activeRoomId + '_' + monthKey;
        var activeDays = calActiveDaysCache[cacheKey] || {};

        $('#icw-cal-month-label').text(CAL_MONTH_NAMES[calViewMonth] + ' ' + calViewYear);
        var atCurrentMonth = (calViewYear > todayY) || (calViewYear === todayY && calViewMonth >= todayM);
        $('#icw-cal-next').prop('disabled', atCurrentMonth);
        $('#icw-cal-clear').toggle(!!inroomSearchDate);

        var firstDow = new Date(calViewYear, calViewMonth, 1).getDay(); // 0=Sun..6=Sat
        var daysInMonth = new Date(calViewYear, calViewMonth + 1, 0).getDate();
        var daysInPrev = new Date(calViewYear, calViewMonth, 0).getDate();

        var cells = [];
        for (var p = firstDow - 1; p >= 0; p--) {
            cells.push('<button type="button" class="icw-cal-day other" disabled>' + (daysInPrev - p) + '</button>');
        }
        for (var d = 1; d <= daysInMonth; d++) {
            var iso = monthKey + '-' + pad2(d);
            var isFuture = iso > todayIso;
            var cls = ['icw-cal-day'];
            if (isFuture) cls.push('future');
            if (iso === todayIso) cls.push('today');
            if (iso === inroomSearchDate) cls.push('selected');
            if (activeDays[d]) cls.push('has-msg');
            cells.push('<button type="button" class="' + cls.join(' ') + '" data-iso="' + iso + '"' + (isFuture ? ' disabled' : '') + '>' + d + '</button>');
        }
        var rem = cells.length % 7;
        if (rem !== 0) {
            for (var nx = 1; nx <= (7 - rem); nx++) {
                cells.push('<button type="button" class="icw-cal-day other" disabled>' + nx + '</button>');
            }
        }
        $('#icw-cal-grid').html(cells.join(''));
    }
    function loadCalendarActiveDays() {
        if (!state.activeRoomId) return;
        var monthKey = calViewYear + '-' + pad2(calViewMonth + 1);
        var cacheKey = state.activeRoomId + '_' + monthKey;
        var rid = state.activeRoomId;
        $.getJSON(API + 'message_dates?room_id=' + rid + '&month=' + encodeURIComponent(monthKey), function(res) {
            if (!res || res.status !== 'ok') return;
            var map = {};
            (res.days || []).forEach(function(dayNum) { map[parseInt(dayNum, 10)] = true; });
            calActiveDaysCache[cacheKey] = map;
            if (state.activeRoomId === rid && $('#icw-inroom-cal-pop').hasClass('open')) {
                renderSearchCalendar();
            }
        });
    }
    function highlightSearchSnippet(text, query) {
        var safe = esc(text || '');
        var q = String(query || '').trim();
        if (!q || !safe) return safe;
        var parts = q.split(/\s+/).filter(function(w) { return w.length >= 1; }).slice(0, 6);
        if (!parts.length) return safe;
        parts.sort(function(a, b) { return b.length - a.length; });
        var reSrc = parts.map(function(w) { return w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); }).join('|');
        try {
            return safe.replace(new RegExp('(' + reSrc + ')', 'gi'), '<mark class="icw-search-hl">$1</mark>');
        } catch (e) {
            return safe;
        }
    }

    function runInroomSearch(autoJumpFirst) {
        if (!state.activeRoomId) return;
        var q = ($('#icw-inroom-search-input').val() || '').trim();
        var d = inroomSearchDate;
        if (q.length < 2 && !d) {
            $('#icw-inroom-results').removeClass('show').empty();
            return;
        }
        var url = API + 'search_messages?room_id=' + state.activeRoomId;
        if (q.length >= 2) url += '&q=' + encodeURIComponent(q);
        if (d) url += '&date=' + encodeURIComponent(d);
        $('#icw-inroom-results').html('<div style="padding:8px;color:#94a3b8;font-size:11.5px;">Mencari...</div>').addClass('show');
        $.getJSON(url, function(res) {
            var items = (res && res.items) ? res.items : [];
            if (!items.length) {
                var emptyMsg = d
                    ? ('Tidak ada pesan' + (q.length >= 2 ? (' yang cocok dengan "' + esc(q) + '"') : '') + ' pada ' + esc(formatDateIdShort(d)) + '.')
                    : 'Tidak ada pesan yang cocok.';
                $('#icw-inroom-results').html('<div style="padding:8px;color:#94a3b8;font-size:11.5px;">' + emptyMsg + '</div>').addClass('show');
                return;
            }
            var hdr = d
                ? '<div style="padding:5px 9px;background:#eff6ff;border-bottom:1px solid #dbeafe;font-size:10.5px;font-weight:700;color:#1d4ed8;">' + items.length + ' pesan pada ' + esc(formatDateIdShort(d)) + ' — klik untuk loncat</div>'
                : '';
            var html = hdr + items.map(function(it) {
                return '<div class="icw-inroom-res-item" data-msg-id="' + it.id + '">' +
                    '<div style="display:flex;justify-content:space-between;gap:6px;"><strong>' + esc(it.sender_name) + '</strong><span style="font-size:10px;color:#64748b;">' + esc(fmtTime(it.created_at)) + '</span></div>' +
                    '<div style="color:#334155;">' + highlightSearchSnippet(it.snippet, q) + '</div>' +
                '</div>';
            }).join('');
            $('#icw-inroom-results').html(html).addClass('show');
            if (autoJumpFirst && d && q.length < 2 && items[0] && items[0].id) {
                jumpToMessage(parseInt(items[0].id, 10));
            }
        });
    }
    function pickInroomSearchDate(iso) {
        if (!iso) return;
        inroomSearchDate = iso;
        $('#icw-inroom-date-label').text(formatDateIdShort(iso));
        $('#icw-inroom-date-chip').addClass('show');
        $('#icw-inroom-cal-btn').addClass('active');
        $('#icw-inroom-cal-pop').removeClass('open');
        runInroomSearch(true);
    }

    $('#icw-btn-reload-ui').on('click', function() { window.location.reload(); });
    $('#icw-btn-inroom-search').on('click', function() {
        var $bar = $('#icw-inroom-search');
        $bar.toggleClass('show');
        if ($bar.hasClass('show')) {
            $('#icw-inroom-search-input').focus();
        } else {
            $('#icw-inroom-search-input').val('');
            resetInroomSearchDate();
            $('#icw-inroom-results').removeClass('show').empty();
        }
    });
    $('#icw-inroom-search-close').on('click', function() {
        $('#icw-inroom-search').removeClass('show');
        $('#icw-inroom-search-input').val('');
        resetInroomSearchDate();
        $('#icw-inroom-results').removeClass('show').empty();
    });
    $('#icw-inroom-cal-btn').on('click', function(e) {
        e.stopPropagation();
        var $pop = $('#icw-inroom-cal-pop');
        if ($pop.hasClass('open')) {
            $pop.removeClass('open');
            return;
        }
        var refIso = inroomSearchDate || getTodayIso();
        var parts = refIso.split('-');
        calViewYear = parseInt(parts[0], 10);
        calViewMonth = parseInt(parts[1], 10) - 1;
        renderSearchCalendar();
        $pop.addClass('open');
        loadCalendarActiveDays();
    });
    $('#icw-cal-prev').on('click', function(e) {
        e.stopPropagation();
        calViewMonth--;
        if (calViewMonth < 0) { calViewMonth = 11; calViewYear--; }
        renderSearchCalendar();
        loadCalendarActiveDays();
    });
    $('#icw-cal-next').on('click', function(e) {
        e.stopPropagation();
        if ($(this).prop('disabled')) return;
        calViewMonth++;
        if (calViewMonth > 11) { calViewMonth = 0; calViewYear++; }
        renderSearchCalendar();
        loadCalendarActiveDays();
    });
    $('#icw-cal-grid').on('click', '.icw-cal-day:not(:disabled)', function(e) {
        e.stopPropagation();
        pickInroomSearchDate($(this).attr('data-iso'));
    });
    $('#icw-cal-today').on('click', function(e) {
        e.stopPropagation();
        pickInroomSearchDate(getTodayIso());
    });
    $('#icw-cal-clear, #icw-inroom-date-clear').on('click', function(e) {
        e.stopPropagation();
        resetInroomSearchDate();
        runInroomSearch(false);
    });
    $(document).on('click', function(e) {
        if ($('#icw-inroom-cal-pop').hasClass('open') && !$(e.target).closest('#icw-inroom-cal-pop, #icw-inroom-cal-btn').length) {
            $('#icw-inroom-cal-pop').removeClass('open');
        }
    });
    $('#icw-inroom-search-input').on('input', function() {
        clearTimeout(inroomSearchTimer);
        inroomSearchTimer = setTimeout(function() {
            runInroomSearch(false);
        }, 240);
    });
    $('#icw-inroom-results').on('click', '.icw-inroom-res-item', function() {
        var mid = parseInt($(this).data('msg-id'), 10);
        $('#icw-inroom-results').removeClass('show');
        if (mid) jumpToMessage(mid);
    });

    // Infinite Scroll Up (Unlimited History) + Auto-Resume Latest + Scroll Bottom + Floating @ Tag Jump
    $('#icw-messages').on('scroll', function() {
        if (this.scrollTop < 75 && state.hasMoreOlder && !state.loadingOlder) {
            loadOlderMessages();
        }
        var distBottom = this.scrollHeight - this.scrollTop - this.clientHeight;
        if (state.hasMoreNewer && distBottom < 40 && !state.pollMsgBusy) {
            fetchMessages(true);
        }
        updateScrollBottomButton();
    });

    // Langsung sinkronkan saat tab kembali aktif / koneksi pulih (habis sleep/pindah tab)
    function resumeRealtimeSync() {
        if (!state.isOpen || document.visibilityState === 'hidden') return;
        state.pollMsgBusy = false;
        state.pollRoomBusy = false;
        loadRooms(true);
        if (state.activeRoomId && !state.hasMoreNewer) {
            fetchMessages(false);
        }
    }
    document.addEventListener('visibilitychange', function() {
        if (document.visibilityState === 'visible') resumeRealtimeSync();
    });
    window.addEventListener('focus', resumeRealtimeSync);
    window.addEventListener('online', resumeRealtimeSync);

    // Terima pesan dari Service Worker (klik notifikasi / selesai inline reply)
    if ('serviceWorker' in navigator && navigator.serviceWorker.addEventListener) {
        navigator.serviceWorker.addEventListener('message', function(ev) {
            var d = ev && ev.data;
            if (!d || !d.type) return;
            if (d.type === 'icw-open-room' && d.room_id) {
                openRoomAtMessage(parseInt(d.room_id, 10), parseInt(d.msg_id || 0, 10), d.room_type || '');
            } else if (d.type === 'icw-refresh-room') {
                loadRooms(true);
                if (state.activeRoomId && parseInt(d.room_id || 0, 10) === state.activeRoomId && !state.hasMoreNewer) {
                    fetchMessages(false);
                }
            }
        });
    }
    $('#icw-messages').on('click', '#icw-btn-load-older', loadOlderMessages);
    $('#icw-btn-jump-bottom').on('click', function() {
        if (state.hasMoreNewer) {
            fetchMessages(true);
        } else {
            var $box = $('#icw-messages');
            $box.animate({ scrollTop: $box[0].scrollHeight }, 220);
        }
    });
    $('#icw-btn-jump-mention').on('click', function() {
        if (!state.unvisitedMentionIds || !state.unvisitedMentionIds.length) return;
        var nextId = state.unvisitedMentionIds.shift();
        updateMentionJumpButton();
        jumpToMessage(nextId);
    });

    // Drag & Drop Photo langsung ke Panel Chat
    var dragCounter = 0;
    $('#icw-panel').on('dragenter', function(e) {
        if (!state.activeRoomId || state.editingMsg) return;
        var dt = (e.originalEvent && e.originalEvent.dataTransfer) || e.dataTransfer;
        if (!dt || !dt.types || Array.prototype.indexOf.call(dt.types, 'Files') === -1) return;
        e.preventDefault();
        dragCounter++;
        $('#icw-drop-overlay').addClass('show');
    }).on('dragover', function(e) {
        if (!state.activeRoomId || state.editingMsg) return;
        e.preventDefault();
    }).on('dragleave', function(e) {
        if (!state.activeRoomId) return;
        dragCounter = Math.max(0, dragCounter - 1);
        if (dragCounter === 0) $('#icw-drop-overlay').removeClass('show');
    }).on('drop', function(e) {
        dragCounter = 0;
        $('#icw-drop-overlay').removeClass('show');
        if (!state.activeRoomId || state.editingMsg) return;
        var dt = (e.originalEvent && e.originalEvent.dataTransfer) || e.dataTransfer;
        if (!dt || !dt.files || !dt.files.length) return;
        var file = dt.files[0];
        if (file && (/^image\//i.test(file.type || '') || isPdfFile(file))) {
            e.preventDefault();
            setPendingPhoto(file);
        }
    });

    function isMobileTouchDevice() {
        return (window.matchMedia && window.matchMedia('(pointer: coarse)').matches)
            || /Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent || '')
            || window.innerWidth <= 768;
    }

    // Auto-lanjut daftar bullet ("- ") & nomor ("1. " / "1) " / "1 ") saat pindah baris seperti WhatsApp
    function parseListPrefix(line) {
        var bm = line.match(/^([ \t]*)([-*•])([ \t]+)(.*)$/);
        if (bm) {
            return {
                empty: bm[4].trim() === '',
                nextPrefix: bm[1] + bm[2] + ' '
            };
        }
        var nm = line.match(/^([ \t]*)(\d+)(\.|\))?([ \t]+)(.*)$/);
        if (nm) {
            var num = parseInt(nm[2], 10);
            var delim = nm[3] || '';
            // Tanpa titik/kurung ("1 + spasi"): batasi 1..99 agar tahun (mis. "2026 ...") tidak ikut jadi list
            if (!delim && (isNaN(num) || num < 1 || num > 99)) return null;
            return {
                empty: nm[5].trim() === '',
                nextPrefix: nm[1] + (num + 1) + delim + ' '
            };
        }
        return null;
    }

    function applyListNewlineKeydown(el) {
        if (!el || typeof el.selectionStart !== 'number') return false;
        var val = el.value || '';
        var start = el.selectionStart;
        var end = el.selectionEnd;
        var lineStart = val.lastIndexOf('\n', start - 1) + 1;
        var beforeCaret = val.slice(lineStart, start);
        var info = parseListPrefix(beforeCaret);
        if (!info) return false;

        var afterCaret = val.slice(end);
        var restOfLine = afterCaret.split('\n')[0];
        var nextPos;
        if (info.empty && restOfLine.trim() === '') {
            el.value = val.slice(0, lineStart) + afterCaret;
            nextPos = lineStart;
        } else {
            var insert = '\n' + info.nextPrefix;
            el.value = val.slice(0, start) + insert + afterCaret;
            nextPos = start + insert.length;
        }
        el.setSelectionRange(nextPos, nextPos);
        if (nextPos === el.value.length) el.scrollTop = el.scrollHeight;
        el._icwListHandledAt = Date.now();
        el._icwPrevVal = el.value;
        return true;
    }

    function applyListNewlineInputFallback(el, e) {
        if (!el || typeof el.selectionStart !== 'number') return false;
        var val = el.value || '';
        var prevVal = el._icwPrevVal;
        if (el._icwListHandledAt && (Date.now() - el._icwListHandledAt) < 120) {
            el._icwPrevVal = val;
            return false;
        }
        var oe = (e && e.originalEvent) ? e.originalEvent : e;
        var it = oe ? (oe.inputType || '') : '';
        var isNewlineInput = (it === 'insertLineBreak' || it === 'insertParagraph')
            || ((it === 'insertText' || it === '') && (!oe || oe.data === '\n' || oe.data === null || oe.data === undefined));
        var pos = el.selectionStart;
        if (!isNewlineInput || pos < 1 || val.charAt(pos - 1) !== '\n') {
            el._icwPrevVal = val;
            return false;
        }
        if (typeof prevVal === 'string' && val.length !== prevVal.length + 1) {
            el._icwPrevVal = val;
            return false;
        }
        var prevLineEnd = pos - 1;
        var prevLineStart = val.lastIndexOf('\n', prevLineEnd - 1) + 1;
        var prevLine = val.slice(prevLineStart, prevLineEnd);
        var info = parseListPrefix(prevLine);
        if (!info) {
            el._icwPrevVal = val;
            return false;
        }
        var afterCaret = val.slice(pos);
        var restOfLine = afterCaret.split('\n')[0];
        var nextPos;
        if (info.empty && restOfLine.trim() === '') {
            el.value = val.slice(0, prevLineStart) + afterCaret;
            nextPos = prevLineStart;
        } else {
            el.value = val.slice(0, pos) + info.nextPrefix + afterCaret;
            nextPos = pos + info.nextPrefix.length;
        }
        el.setSelectionRange(nextPos, nextPos);
        if (nextPos === el.value.length) el.scrollTop = el.scrollHeight;
        el._icwListHandledAt = Date.now();
        el._icwPrevVal = el.value;
        return true;
    }

    // Composer, @Mention & Slash Command (/po, /stok, /task, /izin)
    $('#icw-btn-send').on('click', function() { sendMessage(); });
    $('#icw-card-cancel').on('click', clearPendingCard);
    $('#icw-input-msg').on('input keyup click', function(e) {
        if (e.type === 'input') {
            applyListNewlineInputFallback(this, e);
            autoResizeComposer();
            if (!state.editingMsg && ($(this).val() || '').trim().length > 0) {
                notifyTyping(true);
            } else {
                notifyTyping(false);
            }
        }
        if (e.type === 'keyup' && (e.key === 'ArrowDown' || e.key === 'ArrowUp' || e.key === 'Enter' || e.key === 'Escape')) return;
        checkMentionTrigger();
        if (!$('#icw-mention-popup').hasClass('show')) {
            checkSlashTrigger();
        } else {
            hideSlashPopup();
        }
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
        if ($('#icw-slash-popup').hasClass('show') && state.slashMatches.length) {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                state.slashActiveIdx = (state.slashActiveIdx + 1) % state.slashMatches.length;
                renderSlashPopup();
                return;
            }
            if (e.key === 'ArrowUp') {
                e.preventDefault();
                state.slashActiveIdx = (state.slashActiveIdx - 1 + state.slashMatches.length) % state.slashMatches.length;
                renderSlashPopup();
                return;
            }
            if (e.key === 'Enter' || e.key === 'Tab') {
                e.preventDefault();
                pickSlashItem(state.slashActiveIdx);
                return;
            }
            if (e.key === 'Escape') {
                e.preventDefault();
                hideSlashPopup();
                return;
            }
        }
        if (e.key === 'Enter') {
            if (e.shiftKey || isMobileTouchDevice()) {
                if (applyListNewlineKeydown(this)) {
                    e.preventDefault();
                    autoResizeComposer();
                    return;
                }
            } else {
                e.preventDefault();
                sendMessage();
            }
        }
    });
    $('#icw-mention-popup').on('mousedown', '.icw-mention-item', function(e) {
        e.preventDefault();
        pickMention(parseInt($(this).data('idx'), 10));
    });
    $('#icw-slash-popup').on('mousedown', '.icw-mention-item', function(e) {
        e.preventDefault();
        pickSlashItem(parseInt($(this).data('sidx'), 10));
    });
    $('#icw-btn-slash').on('click', function() {
        if (state.editingMsg) return;
        var el = document.getElementById('icw-input-msg');
        if (!el) return;
        if ($('#icw-slash-popup').hasClass('show') && !state.slashCmd) {
            hideSlashPopup();
            return;
        }
        var val = el.value || '';
        if (val === '' || /\s$/.test(val)) {
            el.value = val + '/';
        } else {
            el.value = val + ' /';
        }
        var endPos = el.value.length;
        el.focus();
        el.setSelectionRange(endPos, endPos);
        autoResizeComposer();
        hideMentionPopup();
        checkSlashTrigger();
    });
    $('#icw-btn-photo').on('click', function() {
        if (state.editingMsg) return;
        $('#icw-photo-input').trigger('click');
    });
    $('#icw-btn-pdf').on('click', function() {
        if (state.editingMsg) return;
        $('#icw-pdf-input').trigger('click');
    });
    $('#icw-photo-input, #icw-pdf-input').on('change', function() {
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
        var dl = $(this).attr('data-dl-url') || src;
        $('#icw-lightbox-img').attr('src', src);
        $('#icw-lightbox-download').attr('href', dl);
        $('#icw-modal-img').addClass('open');
    });
    $('#icw-btn-gdrive').on('click', function() {
        var isOpen = $('#icw-gdrive-bar').hasClass('show');
        if (isOpen) {
            clearPendingGdrive();
        } else {
            $('#icw-gdrive-bar').addClass('show');
            $(this).addClass('active');
            $('#icw-gdrive-url').focus();
        }
    });
    $('#icw-gdrive-cancel').on('click', clearPendingGdrive);
    $('#icw-reply-cancel').on('click', cancelReply);
    $('#icw-edit-cancel').on('click', function() {
        cancelEdit();
        $('#icw-input-msg').val('');
    });

    // Modal Mini Polling & Checklist Builder
    function addPollOptionRow(val) {
        if ($('#icw-poll-options-list .icw-poll-opt-inp').length >= 8) return;
        var idx = $('#icw-poll-options-list .icw-poll-opt-inp').length + 1;
        $('#icw-poll-options-list').append(
            '<div style="display:flex;gap:5px;margin-bottom:5px;" class="icw-dyn-row">' +
                '<input type="text" class="icw-poll-opt-inp" placeholder="Opsi ' + idx + '..." value="' + esc(val || '') + '">' +
                '<button type="button" class="icw-act-btn icw-rem-dyn-row" title="Hapus"><i class="fas fa-times"></i></button>' +
            '</div>'
        );
    }
    function addChecklistBuilderRow(val) {
        if ($('#icw-chk-items-list .icw-chk-item-inp').length >= 25) return;
        var idx = $('#icw-chk-items-list .icw-chk-item-inp').length + 1;
        $('#icw-chk-items-list').append(
            '<div style="display:flex;gap:5px;margin-bottom:5px;" class="icw-dyn-row">' +
                '<input type="text" class="icw-chk-item-inp" placeholder="Item tugas ' + idx + '..." value="' + esc(val || '') + '">' +
                '<button type="button" class="icw-act-btn icw-rem-dyn-row" title="Hapus"><i class="fas fa-times"></i></button>' +
            '</div>'
        );
    }
    $('#icw-btn-poll').on('click', function() {
        if (!state.activeRoomId || state.editingMsg) return;
        state.pollTab = 'poll';
        $('#icw-modal-poll .icw-tab').removeClass('active');
        $('#icw-modal-poll .icw-tab[data-ptab="poll"]').addClass('active');
        $('#icw-poll-form-pane').show();
        $('#icw-chk-form-pane').hide();
        $('#icw-poll-question, #icw-chk-title').val('');
        $('#icw-poll-multi').prop('checked', false);
        $('#icw-poll-options-list').empty();
        addPollOptionRow(''); addPollOptionRow('');
        $('#icw-chk-items-list').empty();
        addChecklistBuilderRow(''); addChecklistBuilderRow('');
        $('#icw-modal-poll').addClass('open');
        $('#icw-poll-question').focus();
    });
    $('#icw-modal-poll').on('click', '.icw-tab', function() {
        state.pollTab = $(this).data('ptab');
        $('#icw-modal-poll .icw-tab').removeClass('active');
        $(this).addClass('active');
        $('#icw-poll-form-pane').toggle(state.pollTab === 'poll');
        $('#icw-chk-form-pane').toggle(state.pollTab === 'checklist');
    });
    $('#icw-poll-add-opt').on('click', function() { addPollOptionRow(''); });
    $('#icw-chk-add-row').on('click', function() { addChecklistBuilderRow(''); });
    $('#icw-modal-poll').on('click', '.icw-rem-dyn-row', function() {
        var $parent = $(this).closest('#icw-poll-options-list, #icw-chk-items-list');
        if ($parent.find('.icw-dyn-row').length > 1) {
            $(this).closest('.icw-dyn-row').remove();
        }
    });
    $('#icw-poll-submit').on('click', function() {
        if (state.pollTab === 'poll') {
            var q = ($('#icw-poll-question').val() || '').trim();
            var opts = [];
            $('#icw-poll-options-list .icw-poll-opt-inp').each(function() {
                var v = ($(this).val() || '').trim();
                if (v) opts.push({ text: v });
            });
            if (!q || opts.length < 2) {
                alert('Isi pertanyaan dan minimal 2 opsi jawaban.');
                return;
            }
            $('#icw-modal-poll').removeClass('open');
            sendMessage({ kind: 'poll', question: q, multi: $('#icw-poll-multi').is(':checked'), options: opts });
        } else {
            var title = ($('#icw-chk-title').val() || '').trim();
            var items = [];
            $('#icw-chk-items-list .icw-chk-item-inp').each(function() {
                var v = ($(this).val() || '').trim();
                if (v) items.push({ text: v });
            });
            if (!title || items.length < 1) {
                alert('Isi judul checklist dan minimal 1 item tugas.');
                return;
            }
            $('#icw-modal-poll').removeClass('open');
            sendMessage({ kind: 'checklist', title: title, items: items });
        }
    });

    // Message Actions: Tap bubble on mobile to toggle action pill bar, React, Pin, Reply, Forward, Edit, Delete
    $(document).on('click', function(e) {
        if (!$(e.target).closest('.icw-rx-picker, .icw-open-rx-picker').length) {
            $('.icw-rx-picker').remove();
        }
        if (!$(e.target).closest('#icw-pinned-bar').length) {
            $('#icw-pinned-dropdown').removeClass('open');
        }
        if (!$(e.target).closest('.icw-msg-row').length) {
            $('#icw-messages .icw-msg-row.icw-actions-open').removeClass('icw-actions-open');
        }
    });
    $('#icw-messages').on('click', '.icw-bubble', function(e) {
        if ($(e.target).closest('a, button, input, .icw-reply-quote, .icw-open-lightbox, .icw-do-preview, .icw-do-vote, .icw-do-toggle-chk, .icw-open-reads').length) return;
        var $row = $(this).closest('.icw-msg-row');
        var wasOpen = $row.hasClass('icw-actions-open');
        $('#icw-messages .icw-msg-row.icw-actions-open').removeClass('icw-actions-open');
        if (!wasOpen) $row.addClass('icw-actions-open');
    });
    $('#icw-messages').on('click', '.icw-open-rx-picker', function(e) {
        e.stopPropagation();
        var msgId = parseInt($(this).data('msg-id'), 10);
        var $row = $('#icw-msg-' + msgId);
        var hadPicker = $row.find('.icw-rx-picker').length > 0;
        $('.icw-rx-picker').remove();
        if (hadPicker) return;
        var html = '<div class="icw-rx-picker">' + QUICK_EMOJIS.map(function(em) {
            return '<button type="button" class="icw-rx-opt icw-do-react" data-msg-id="' + msgId + '" data-emoji="' + esc(em) + '">' + em + '</button>';
        }).join('') + '</div>';
        $row.append(html);
    });
    $('#icw-messages').on('click', '.icw-do-react', function(e) {
        e.stopPropagation();
        var msgId = parseInt($(this).data('msg-id'), 10);
        var emoji = $(this).data('emoji');
        $('.icw-rx-picker').remove();
        $.post(API + 'toggle_reaction', { message_id: msgId, emoji: emoji }, function(res) {
            if (res && res.status === 'ok' && res.message) {
                replaceLocalMessage(res.message);
            }
        }, 'json');
    });
    $('#icw-root').on('click', '.icw-do-pin', function(e) {
        e.stopPropagation();
        var msgId = parseInt($(this).data('msg-id'), 10);
        if (!msgId) return;
        $.post(API + 'toggle_pin', { message_id: msgId }, function(res) {
            if (res && res.status === 'ok') {
                if (res.message) replaceLocalMessage(res.message);
                if (Array.isArray(res.pinned_messages)) {
                    state.pinnedMessages = res.pinned_messages;
                    renderPinnedBar();
                }
            } else {
                alert((res && res.msg) || 'Gagal mengubah pin pesan.');
            }
        }, 'json');
    });
    function openReadsModal(msgId) {
        var m = findMessage(msgId);
        if (!m) return;
        var st = computeReadStats(m.id, m.sender_id);
        var readHtml = st.readBy.length
            ? st.readBy.map(function(u) { return '<div style="padding:5px 0;border-bottom:1px solid #f1f5f9;font-size:12px;"><i class="fas fa-check-double" style="color:#2563eb;margin-right:6px;"></i>' + esc(u.nama) + '</div>'; }).join('')
            : '<div style="color:#94a3b8;font-size:12px;padding:6px 0;">Belum ada anggota yang membaca.</div>';
        var unreadHtml = st.unreadBy.length
            ? st.unreadBy.map(function(u) { return '<div style="padding:5px 0;border-bottom:1px solid #f1f5f9;font-size:12px;color:#64748b;"><i class="far fa-clock" style="margin-right:6px;"></i>' + esc(u.nama) + '</div>'; }).join('')
            : '<div style="color:#10b981;font-size:12px;padding:6px 0;">Semua anggota sudah membaca pesan ini.</div>';
        $('#icw-reads-body').html(
            '<div style="font-size:11px;font-weight:700;color:#2563eb;margin-bottom:4px;">SUDAH MEMBACA (' + st.readBy.length + ')</div>' +
            readHtml +
            '<div style="font-size:11px;font-weight:700;color:#64748b;margin:12px 0 4px;">BELUM MEMBACA (' + st.unreadBy.length + ')</div>' +
            unreadHtml
        );
        $('#icw-modal-reads').addClass('open');
    }
    $('#icw-messages').on('click', '.icw-open-reads', function() {
        openReadsModal(parseInt($(this).data('msg-id'), 10));
    });

    // WhatsApp-style Right-Click & Mobile Long-Press Context Menu
    var miniToastTimer = null;
    function showMiniToast(text) {
        clearTimeout(miniToastTimer);
        $('#icw-mini-toast').text(text).addClass('show');
        miniToastTimer = setTimeout(function() { $('#icw-mini-toast').removeClass('show'); }, 1800);
    }
    function copyTextToClipboard(text) {
        if (!text) return;
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(function() {
                showMiniToast('Teks pesan disalin');
            }).catch(function() { fallbackCopy(text); });
            return;
        }
        fallbackCopy(text);
    }
    function fallbackCopy(text) {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); showMiniToast('Teks pesan disalin'); } catch (e) {}
        document.body.removeChild(ta);
    }
    function closeContextMenu() {
        $('#icw-ctx-menu').removeClass('open align-right').empty();
    }
    function getMessageCopyableText(m) {
        if (!m) return '';
        if (m.message) return String(m.message);
        if (m.gdrive_url) return (m.gdrive_title ? (m.gdrive_title + '\n') : '') + m.gdrive_url;
        if (m.card && m.card.title) return m.card.title + (m.card.subtitle ? (' — ' + m.card.subtitle) : '');
        if (m.poll) return m.poll.kind === 'checklist' ? (m.poll.title || '') : (m.poll.question || '');
        return '';
    }
    function openMessageContextMenu(msgId, clientX, clientY, selectedText) {
        var m = findMessage(msgId);
        if (!m) return;
        var isDeletedMsg = parseInt(m.is_deleted || 0, 10) === 1;
        var isSysMsg = parseInt(m.is_system || 0, 10) === 1;
        if (isSysMsg) return;
        if (isDeletedMsg && !CAN_PURGE) return;
        if (isDeletedMsg && CAN_PURGE) {
            var $delMenu = $('#icw-ctx-menu');
            $delMenu.data('copy-text', '');
            $delMenu.html('<div class="icw-ctx-card"><button type="button" class="icw-ctx-item danger" data-ctx-act="purge" data-msg-id="' + m.id + '"><i class="fas fa-eraser"></i><span>Hapus Tanpa Jejak</span></button></div>')
                .removeClass('align-right')
                .css({ left: '-9999px', top: '-9999px' })
                .addClass('open');
            var dmw = $delMenu.outerWidth() || 220;
            var dmh = $delMenu.outerHeight() || 60;
            var dz = (mobileScaleFactor && mobileScaleFactor > 1) ? mobileScaleFactor : 1;
            var dvw = window.innerWidth / dz;
            var dvh = window.innerHeight / dz;
            var dx = clientX / dz;
            var dy = clientY / dz;
            if (dx + dmw > dvw - 10) dx = Math.max(10, dvw - dmw - 10);
            if (dy + dmh > dvh - 10) dy = Math.max(10, dvh - dmh - 10);
            $delMenu.css({ left: Math.max(10, dx) + 'px', top: Math.max(10, dy) + 'px' });
            return;
        }
        var isMine = isMySender(m.sender_id);
        var canMod = canModifyMsg(m);
        var isPinned = parseInt(m.is_pinned || 0, 10) === 1;
        var isDecision = parseInt(m.is_decision || 0, 10) === 1;
        var copyTxt = (selectedText && selectedText.trim()) ? selectedText.trim() : getMessageCopyableText(m);
        var hasPhoto = false;
        if (m.image_path) {
            if (typeof m.image_is_expired === 'boolean') {
                hasPhoto = !m.image_is_expired;
            } else {
                hasPhoto = true;
                if (m.image_expires_at) {
                    var expMs = Date.parse(String(m.image_expires_at).replace(' ', 'T'));
                    if (!isNaN(expMs) && (Date.now() + state.serverOffsetSec * 1000) >= expMs) hasPhoto = false;
                }
            }
        }

        var emojiHtml = '<div class="icw-ctx-emojis">' + QUICK_EMOJIS.map(function(em) {
            return '<button type="button" class="icw-ctx-emoji-btn" data-ctx-react="' + esc(em) + '" data-msg-id="' + m.id + '" title="Reaksi ' + esc(em) + '">' + em + '</button>';
        }).join('') + '</div>';

        var items = [];
        if (isMine) {
            items.push('<button type="button" class="icw-ctx-item" data-ctx-act="info" data-msg-id="' + m.id + '"><i class="fas fa-info-circle"></i><span>Info Pesan</span></button>');
        }
        items.push('<button type="button" class="icw-ctx-item" data-ctx-act="reply" data-msg-id="' + m.id + '"><i class="fas fa-reply"></i><span>Balas</span></button>');
        items.push('<button type="button" class="icw-ctx-item" data-ctx-act="thread" data-msg-id="' + m.id + '"><i class="fas fa-comments"></i><span>Diskusi Thread</span></button>');
        if (copyTxt) {
            items.push('<button type="button" class="icw-ctx-item" data-ctx-act="copy" data-msg-id="' + m.id + '"><i class="far fa-copy"></i><span>' + (selectedText && selectedText.trim() ? 'Salin Pilihan' : 'Salin') + '</span></button>');
        }
        if (hasPhoto) {
            var dlUrl = API + 'download_image/' + m.id;
            var dlLabel = isPdfPath(m.image_path) ? 'Download PDF' : 'Download Foto';
            items.push('<a class="icw-ctx-item" href="' + esc(dlUrl) + '" download data-ctx-act="download"><i class="fas fa-download"></i><span>' + dlLabel + '</span></a>');
        }
        items.push('<button type="button" class="icw-ctx-item" data-ctx-act="forward" data-msg-id="' + m.id + '"><i class="fas fa-share"></i><span>Teruskan</span></button>');
        items.push('<button type="button" class="icw-ctx-item" data-ctx-act="pin" data-msg-id="' + m.id + '"><i class="fas fa-thumbtack"></i><span>' + (isPinned ? 'Lepas Pin' : 'Sematkan') + '</span></button>');
        items.push('<button type="button" class="icw-ctx-item" data-ctx-act="star" data-msg-id="' + m.id + '"><i class="' + (m.is_starred ? 'fas' : 'far') + ' fa-star" style="' + (m.is_starred ? 'color:#fbbf24;' : '') + '"></i><span>' + (m.is_starred ? 'Hapus Bintang' : 'Beri Bintang') + '</span></button>');
        items.push('<button type="button" class="icw-ctx-item" data-ctx-act="decision" data-msg-id="' + m.id + '"><i class="fas fa-gavel"></i><span>' + (isDecision ? 'Lepas Keputusan' : 'Keputusan Final') + '</span></button>');
        items.push('<button type="button" class="icw-ctx-item" data-ctx-act="remind" data-msg-id="' + m.id + '"><i class="far fa-bell"></i><span>Ingatkan Follow-Up</span></button>');
        if (!isMine) {
            items.push('<button type="button" class="icw-ctx-item" data-ctx-act="info" data-msg-id="' + m.id + '"><i class="fas fa-info-circle"></i><span>Info Dibaca</span></button>');
        }
        if (canMod || CAN_PURGE) {
            items.push('<div class="icw-ctx-sep"></div>');
            if (canMod) {
                items.push('<button type="button" class="icw-ctx-item" data-ctx-act="edit" data-msg-id="' + m.id + '"><i class="fas fa-pen"></i><span>Edit</span></button>');
                items.push('<button type="button" class="icw-ctx-item danger" data-ctx-act="delete" data-msg-id="' + m.id + '"><i class="fas fa-trash-alt"></i><span>Hapus</span></button>');
            }
            if (CAN_PURGE) {
                items.push('<button type="button" class="icw-ctx-item danger" data-ctx-act="purge" data-msg-id="' + m.id + '"><i class="fas fa-eraser"></i><span>Hapus Tanpa Jejak</span></button>');
            }
        }

        var $menu = $('#icw-ctx-menu');
        $menu.data('copy-text', copyTxt);
        $menu.html(emojiHtml + '<div class="icw-ctx-card">' + items.join('') + '</div>')
            .removeClass('align-right')
            .css({ left: '-9999px', top: '-9999px' })
            .addClass('open');

        var mw = $menu.outerWidth() || 240;
        var mh = $menu.outerHeight() || 320;
        var zScale = (mobileScaleFactor && mobileScaleFactor > 1) ? mobileScaleFactor : 1;
        var vw = window.innerWidth / zScale;
        var vh = window.innerHeight / zScale;
        var x = clientX / zScale;
        var y = clientY / zScale;
        if (x + mw > vw - 10) {
            x = Math.max(10, vw - mw - 10);
            $menu.addClass('align-right');
        }
        if (y + mh > vh - 10) {
            y = Math.max(10, vh - mh - 10);
        }
        $menu.css({ left: Math.max(10, x) + 'px', top: Math.max(10, y) + 'px' });
    }

    $('#icw-messages').on('contextmenu', '.icw-bubble', function(e) {
        var $row = $(this).closest('.icw-msg-row');
        var msgId = parseInt($row.data('msg-id'), 10);
        if (!msgId) return;
        e.preventDefault();
        e.stopPropagation();
        var sel = '';
        try { sel = window.getSelection ? String(window.getSelection().toString() || '') : ''; } catch (err) {}
        openMessageContextMenu(msgId, e.clientX, e.clientY, sel);
    });

    // Mobile Long-Press pada bubble untuk membuka menu yang sama
    var ctxTouchTimer = null;
    var ctxTouchStartPos = null;
    $('#icw-messages').on('touchstart', '.icw-bubble', function(e) {
        var touches = e.originalEvent && e.originalEvent.touches;
        if (!touches || touches.length !== 1) return;
        var $row = $(this).closest('.icw-msg-row');
        var msgId = parseInt($row.data('msg-id'), 10);
        if (!msgId) return;
        var tx = touches[0].clientX;
        var ty = touches[0].clientY;
        ctxTouchStartPos = { x: tx, y: ty };
        clearTimeout(ctxTouchTimer);
        ctxTouchTimer = setTimeout(function() {
            openMessageContextMenu(msgId, tx, ty, '');
        }, 480);
    }).on('touchmove', '.icw-bubble', function(e) {
        if (!ctxTouchTimer || !ctxTouchStartPos) return;
        var touches = e.originalEvent && e.originalEvent.touches;
        if (!touches || !touches.length) return;
        if (Math.abs(touches[0].clientX - ctxTouchStartPos.x) > 12 || Math.abs(touches[0].clientY - ctxTouchStartPos.y) > 12) {
            clearTimeout(ctxTouchTimer);
            ctxTouchTimer = null;
        }
    }).on('touchend touchcancel', '.icw-bubble', function() {
        clearTimeout(ctxTouchTimer);
        ctxTouchTimer = null;
    });

    $('#icw-ctx-menu').on('click', '.icw-ctx-emoji-btn', function(e) {
        e.stopPropagation();
        var msgId = parseInt($(this).data('msg-id'), 10);
        var emoji = $(this).data('ctx-react');
        closeContextMenu();
        if (!msgId || !emoji) return;
        $.post(API + 'toggle_reaction', { message_id: msgId, emoji: emoji }, function(res) {
            if (res && res.status === 'ok' && res.message) {
                replaceLocalMessage(res.message);
            }
        }, 'json');
    });
    $('#icw-ctx-menu').on('click', '.icw-ctx-item', function(e) {
        var act = $(this).data('ctx-act');
        var msgId = parseInt($(this).data('msg-id'), 10);
        var copyTxt = $('#icw-ctx-menu').data('copy-text') || '';
        closeContextMenu();
        if (act === 'download') return; // biarkan <a download> jalan normal
        e.stopPropagation();
        var m = findMessage(msgId);
        if (act === 'info') { openReadsModal(msgId); }
        else if (act === 'reply') { setReply(m); }
        else if (act === 'thread') { openThreadModal(msgId); }
        else if (act === 'copy') { copyTextToClipboard(copyTxt); }
        else if (act === 'forward') { openForwardModal(m); }
        else if (act === 'pin') { $('#icw-msg-' + msgId + ' .icw-do-pin').trigger('click'); }
        else if (act === 'star') { toggleStarMessage(msgId); }
        else if (act === 'decision') { $('#icw-msg-' + msgId + ' .icw-do-decision').trigger('click'); }
        else if (act === 'remind') { $('#icw-msg-' + msgId + ' .icw-do-remind').trigger('click'); }
        else if (act === 'edit') { $('#icw-msg-' + msgId + ' .icw-do-edit').trigger('click'); }
        else if (act === 'delete') { $('#icw-msg-' + msgId + ' .icw-do-delete').trigger('click'); }
        else if (act === 'purge') { purgeMessage(m); }
    });
    $(document).on('click', function(e) {
        if (!$(e.target).closest('#icw-ctx-menu').length) closeContextMenu();
    });
    $(document).on('keydown', function(e) {
        if (e.key === 'Escape' && $('#icw-ctx-menu').hasClass('open')) closeContextMenu();
    });
    $('#icw-messages').on('scroll', closeContextMenu);
    function toggleStarMessage(msgId, onDone) {
        msgId = parseInt(msgId || 0, 10);
        if (!msgId) return;
        $.post(API + 'toggle_star', { message_id: msgId }, function(res) {
            if (res && res.status === 'ok') {
                if (res.message) replaceLocalMessage(res.message);
                showCopyToast(res.starred ? 'Pesan diberi bintang' : 'Bintang dihapus');
                if (typeof onDone === 'function') onDone(res);
            }
        }, 'json');
    }

    var starredScope = 'all';
    function loadStarredMessages(scope) {
        starredScope = (scope === 'room' && state.activeRoomId) ? 'room' : 'all';
        $('.icw-starred-tab').removeClass('icw-btn-pri').addClass('icw-btn-sec');
        $('.icw-starred-tab[data-scope="' + starredScope + '"]').removeClass('icw-btn-sec').addClass('icw-btn-pri');
        $('#icw-starred-tab-room').toggle(!!state.activeRoomId);
        var $list = $('#icw-starred-list');
        $list.html('<div style="text-align:center;color:#94a3b8;padding:24px 8px;font-size:12px;"><i class="fas fa-spinner fa-spin"></i> Memuat pesan berbintang...</div>');
        var url = API + 'starred_messages' + (starredScope === 'room' ? ('?room_id=' + state.activeRoomId) : '');
        $.getJSON(url, function(res) {
            var items = (res && res.items) ? res.items : [];
            if (!items.length) {
                $list.html('<div style="text-align:center;color:#94a3b8;padding:28px 12px;font-size:12px;"><i class="far fa-star" style="font-size:24px;display:block;margin-bottom:8px;color:#cbd5e1;"></i>Belum ada pesan berbintang.<br><span style="font-size:11px;">Klik kanan pada pesan lalu pilih <strong>Beri Bintang</strong> untuk menyimpannya di sini.</span></div>');
                return;
            }
            var html = items.map(function(it) {
                return '<div class="icw-starred-item" data-room-id="' + it.room_id + '" data-msg-id="' + it.id + '" data-room-type="' + esc(it.room_type) + '">' +
                    '<div style="display:flex;justify-content:space-between;align-items:center;gap:6px;margin-bottom:3px;">' +
                        '<div style="font-size:11px;font-weight:700;color:#b45309;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">' +
                            '<i class="fas fa-star" style="color:#f59e0b;margin-right:4px;"></i>' + esc(it.room_title) +
                        '</div>' +
                        '<div style="display:flex;align-items:center;gap:6px;flex-shrink:0;">' +
                            '<span style="font-size:10px;color:#64748b;">' + esc(fmtTime(it.created_at)) + '</span>' +
                            '<button type="button" class="icw-act-btn icw-unstar-item" data-msg-id="' + it.id + '" title="Hapus Bintang" style="width:20px;height:20px;font-size:10px;"><i class="fas fa-times"></i></button>' +
                        '</div>' +
                    '</div>' +
                    '<div style="font-size:12px;color:#0f172a;word-break:break-word;"><strong>' + esc(it.sender_name) + ':</strong> ' + esc(it.snippet || '[Lampiran]') + '</div>' +
                '</div>';
            }).join('');
            $list.html(html);
        });
    }

    $('#icw-messages').on('click', '.icw-do-star', function() {
        toggleStarMessage($(this).data('msg-id'));
    });
    $('#icw-btn-starred').on('click', function() {
        $('#icw-modal-starred').addClass('open');
        loadStarredMessages('all');
    });
    $('.icw-starred-tab').on('click', function() {
        loadStarredMessages($(this).data('scope'));
    });
    $('#icw-starred-list').on('click', '.icw-unstar-item', function(e) {
        e.stopPropagation();
        var mid = parseInt($(this).data('msg-id'), 10);
        toggleStarMessage(mid, function() {
            loadStarredMessages(starredScope);
        });
    }).on('click', '.icw-starred-item', function() {
        var rid = parseInt($(this).data('room-id'), 10);
        var mid = parseInt($(this).data('msg-id'), 10);
        var rtype = $(this).data('room-type') || '';
        $('#icw-modal-starred').removeClass('open');
        if (rid === state.activeRoomId) {
            jumpToMessage(mid);
        } else {
            openRoomAtMessage(rid, mid, rtype);
        }
    });

    $('#icw-messages').on('click', '.icw-do-vote', function() {
        var msgId = parseInt($(this).data('msg-id'), 10);
        var optId = parseInt($(this).data('opt-id'), 10);
        $.post(API + 'vote_poll', { message_id: msgId, option_id: optId }, function(res) {
            if (res && res.status === 'ok' && res.message) {
                replaceLocalMessage(res.message);
            }
        }, 'json');
    });
    $('#icw-messages').on('click', '.icw-do-toggle-chk', function() {
        var msgId = parseInt($(this).data('msg-id'), 10);
        var itemId = parseInt($(this).data('item-id'), 10);
        $.post(API + 'toggle_checklist', { message_id: msgId, item_id: itemId }, function(res) {
            if (res && res.status === 'ok' && res.message) {
                replaceLocalMessage(res.message);
            }
        }, 'json');
    });
    $('#icw-messages').on('click', '.icw-do-add-chk', function() {
        var msgId = parseInt($(this).data('msg-id'), 10);
        var $inp = $(this).siblings('.icw-chk-new-input');
        var text = ($inp.val() || '').trim();
        if (!text) return;
        $inp.prop('disabled', true);
        $.post(API + 'add_checklist_item', { message_id: msgId, text: text }, function(res) {
            if (res && res.status === 'ok' && res.message) {
                replaceLocalMessage(res.message);
            } else {
                $inp.prop('disabled', false);
                alert((res && res.msg) || 'Gagal menambah item checklist.');
            }
        }, 'json').fail(function() { $inp.prop('disabled', false); });
    });
    $('#icw-messages').on('keydown', '.icw-chk-new-input', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            $(this).siblings('.icw-do-add-chk').trigger('click');
        }
    });
    $('#icw-messages').on('click', '.icw-do-reply', function() {
        setReply(findMessage($(this).data('msg-id')));
    });

    // #2 Tandai Keputusan Final
    $('#icw-messages').on('click', '.icw-do-decision', function() {
        var msgId = parseInt($(this).data('msg-id'), 10);
        if (!msgId) return;
        $.post(API + 'toggle_decision', { message_id: msgId }, function(res) {
            if (res && res.status === 'ok' && res.message) {
                replaceLocalMessage(res.message);
                if (state.drawerData && Array.isArray(res.decisions)) {
                    state.drawerData.decisions = res.decisions;
                    if ($('#icw-drawer').hasClass('open') && state.drawerTab === 'decisions') {
                        renderDrawerContent();
                    }
                }
            } else {
                alert((res && res.msg) || 'Gagal menandai keputusan.');
            }
        }, 'json');
    });

    // #3 Mini-Thread Diskusi Berutas
    function openThreadModal(rootId, highlightReplyId) {
        rootId = parseInt(rootId, 10);
        highlightReplyId = parseInt(highlightReplyId || 0, 10);
        if (!rootId) return;
        state.activeThreadRootId = rootId;
        state.threadPendingMentions = [];
        state.threadPendingMentionAll = false;
        hideThreadMentionPopup();
        $('#icw-thread-cnt').text('');
        $('#icw-thread-body').html('<div style="text-align:center;color:#94a3b8;padding:24px;">Memuat thread...</div>');
        $('#icw-thread-input').val('').css('height', '');
        $('#icw-modal-thread').addClass('open');
        $.getJSON(API + 'thread_messages/' + rootId + '?ui_v=' + CHAT_UI_VERSION, function(res) {
            if (!res || res.status !== 'ok' || !res.root) {
                $('#icw-thread-body').html('<div style="text-align:center;color:#ef4444;padding:20px;">Gagal memuat thread.</div>');
                return;
            }
            var root = res.root;
            var replies = res.replies || [];
            $('#icw-thread-cnt').text('(' + replies.length + ' balasan)');
            var rootHtml = '<div class="icw-thread-root-card">' +
                '<div style="font-size:11px;font-weight:700;color:#1d4ed8;margin-bottom:3px;">' + esc(root.sender_name || 'Pengguna') + ' • ' + esc(fmtTime(root.created_at)) + '</div>' +
                '<div style="font-size:12.5px;white-space:pre-wrap;word-break:break-word;">' + (root.message ? linkify(root.message) : esc(root.gdrive_title || '[Lampiran]')) + '</div>' +
            '</div>';
            var listHtml = replies.length
                ? '<div class="icw-thread-list">' + replies.map(function(rp) {
                    var mine = isMySender(rp.sender_id);
                    return '<div class="icw-thread-item ' + (mine ? 'mine' : '') + '" data-thread-msg-id="' + rp.id + '">' +
                        '<div style="display:flex;justify-content:space-between;font-size:11px;margin-bottom:3px;">' +
                            '<strong style="color:' + (mine ? '#1d4ed8' : '#334155') + ';">' + esc(rp.sender_name || 'Pengguna') + '</strong>' +
                            '<span style="color:#64748b;font-size:10px;">' + esc(fmtTime(rp.created_at)) + '</span>' +
                        '</div>' +
                        '<div style="font-size:12.5px;white-space:pre-wrap;word-break:break-word;">' + linkify(rp.message || '') + '</div>' +
                    '</div>';
                }).join('') + '</div>'
                : '<div style="text-align:center;color:#94a3b8;padding:18px;font-size:12px;">Belum ada balasan di thread ini. Mulai diskusi terfokus di bawah.</div>';
            $('#icw-thread-body').html(rootHtml + listHtml);
            var tb = document.getElementById('icw-thread-body');
            var $hl = highlightReplyId ? $('#icw-thread-body .icw-thread-item[data-thread-msg-id="' + highlightReplyId + '"]') : $();
            if ($hl.length) {
                $hl[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                $hl.addClass('icw-thread-highlight');
                setTimeout(function() { $hl.removeClass('icw-thread-highlight'); }, 2200);
            } else if (tb) {
                tb.scrollTop = tb.scrollHeight;
            }
            $('#icw-thread-input').focus();
        }).fail(function() {
            $('#icw-thread-body').html('<div style="text-align:center;color:#ef4444;padding:20px;">Gagal memuat thread.</div>');
        });
    }
    function sendThreadReply() {
        var rootId = state.activeThreadRootId;
        var text = ($('#icw-thread-input').val() || '').trim();
        if (!rootId || !state.activeRoomId || !text) return;
        var mentionData = collectMentionsForText(text, state.threadPendingMentions, state.threadPendingMentionAll);
        var $btn = $('#icw-thread-send').prop('disabled', true);
        $.post(API + 'send_message', {
            room_id: state.activeRoomId,
            message: text,
            thread_root_id: rootId,
            mention_ids: mentionData.mentionIds,
            mention_all: mentionData.isMentionAll ? 1 : 0
        }, function(res) {
            if (res && res.status === 'ok') {
                $('#icw-thread-input').val('').css('height', '');
                state.threadPendingMentions = [];
                state.threadPendingMentionAll = false;
                hideThreadMentionPopup();
                openThreadModal(rootId);
                var localRoot = findMessage(rootId);
                if (localRoot) {
                    localRoot.thread_reply_count = (parseInt(localRoot.thread_reply_count || 0, 10) + 1);
                    replaceLocalMessage(localRoot);
                }
            } else {
                alert((res && res.msg) || 'Gagal mengirim balasan thread.');
            }
        }, 'json').always(function() {
            $btn.prop('disabled', false);
        });
    }
    $('#icw-messages').on('click', '.icw-do-thread', function() {
        openThreadModal($(this).data('msg-id'));
    });
    $('#icw-thread-send').on('click', sendThreadReply);
    $('#icw-thread-input').on('input keyup click', function(e) {
        if (e.type === 'input') {
            applyListNewlineInputFallback(this, e);
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 90) + 'px';
        }
        if (e.type === 'keyup' && (e.key === 'ArrowDown' || e.key === 'ArrowUp' || e.key === 'Enter' || e.key === 'Escape')) return;
        checkThreadMentionTrigger();
    }).on('keydown', function(e) {
        if ($('#icw-thread-mention-popup').hasClass('show') && state.threadMentionMatches.length) {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                state.threadMentionActiveIdx = (state.threadMentionActiveIdx + 1) % state.threadMentionMatches.length;
                renderThreadMentionPopup();
                return;
            }
            if (e.key === 'ArrowUp') {
                e.preventDefault();
                state.threadMentionActiveIdx = (state.threadMentionActiveIdx - 1 + state.threadMentionMatches.length) % state.threadMentionMatches.length;
                renderThreadMentionPopup();
                return;
            }
            if (e.key === 'Enter' || e.key === 'Tab') {
                e.preventDefault();
                pickThreadMention(state.threadMentionActiveIdx);
                return;
            }
            if (e.key === 'Escape') {
                e.preventDefault();
                hideThreadMentionPopup();
                return;
            }
        }
        if (e.key === 'Enter') {
            if (e.shiftKey || isMobileTouchDevice()) {
                if (applyListNewlineKeydown(this)) {
                    e.preventDefault();
                    this.style.height = 'auto';
                    this.style.height = Math.min(this.scrollHeight, 90) + 'px';
                    return;
                }
            } else {
                e.preventDefault();
                sendThreadReply();
            }
        }
    });
    $('#icw-thread-mention-popup').on('mousedown', '.icw-mention-item', function(e) {
        e.preventDefault();
        pickThreadMention(parseInt($(this).data('idx'), 10));
    });

    // #7 Konfirmasi Wajib Anggota (Paham / Setuju / Butuh Diskusi)
    $('#icw-btn-ack-toggle').on('click', function() {
        if (state.editingMsg) return;
        state.pendingRequireAck = !state.pendingRequireAck;
        $('#icw-ack-bar').toggleClass('show', state.pendingRequireAck);
        $(this).toggleClass('active', state.pendingRequireAck);
    });
    $('#icw-ack-cancel').on('click', clearPendingAck);
    $('#icw-messages').on('click', '.icw-do-ack', function() {
        var msgId = parseInt($(this).data('msg-id'), 10);
        var st = $(this).data('ack');
        if (!msgId || !st) return;
        $.post(API + 'acknowledge_message', { message_id: msgId, status: st }, function(res) {
            if (res && res.status === 'ok' && res.message) {
                replaceLocalMessage(res.message);
            } else {
                alert((res && res.msg) || 'Gagal menyimpan konfirmasi.');
            }
        }, 'json');
    });
    $('#icw-messages').on('click', '.icw-open-ack-detail', function() {
        var msgId = parseInt($(this).data('msg-id'), 10);
        var m = findMessage(msgId);
        if (!m || !m.ack) return;
        var entries = m.ack.entries || [];
        var ackedMap = {};
        var labelMap = { paham: '✅ Paham', setuju: '🤝 Setuju', diskusi: '💬 Butuh Diskusi' };
        var doneHtml = entries.length
            ? entries.map(function(en) {
                ackedMap[parseInt(en.pengguna_id, 10)] = true;
                return '<div style="display:flex;justify-content:space-between;align-items:center;padding:5px 0;border-bottom:1px solid #f1f5f9;font-size:12px;">' +
                    '<span><strong>' + esc(en.nama) + '</strong></span>' +
                    '<span style="font-size:11px;font-weight:600;">' + esc(labelMap[en.status] || en.status) + '</span>' +
                '</div>';
            }).join('')
            : '<div style="color:#94a3b8;font-size:12px;padding:6px 0;">Belum ada anggota yang konfirmasi.</div>';
        var pendingMembers = (state.roomMembers || []).filter(function(mem) {
            return !ackedMap[parseInt(mem.pengguna_id, 10)];
        });
        var pendingHtml = pendingMembers.length
            ? pendingMembers.map(function(mem) {
                return '<div style="padding:4px 0;border-bottom:1px solid #f1f5f9;font-size:12px;color:#64748b;"><i class="far fa-clock" style="margin-right:6px;"></i>' + esc(mem.nama) + '</div>';
            }).join('')
            : '<div style="color:#16a34a;font-size:12px;padding:6px 0;">Semua anggota sudah konfirmasi!</div>';
        $('#icw-ack-detail-body').html(
            '<div style="font-size:11px;font-weight:700;color:#16a34a;margin-bottom:4px;">SUDAH KONFIRMASI (' + entries.length + ')</div>' +
            doneHtml +
            '<div style="font-size:11px;font-weight:700;color:#64748b;margin:12px 0 4px;">BELUM KONFIRMASI (' + pendingMembers.length + ')</div>' +
            pendingHtml
        );
        $('#icw-modal-ack').addClass('open');
    });

    // #4 Pengingat Follow-Up Pesan
    $('#icw-messages').on('click', '.icw-do-remind', function() {
        var msgId = parseInt($(this).data('msg-id'), 10);
        var m = findMessage(msgId);
        if (!m) return;
        state.reminderMsgId = msgId;
        state.reminderPreset = '1h';
        $('#icw-rem-snippet').text((m.sender_name ? (m.sender_name + ': ') : '') + (m.message || m.gdrive_title || '[Lampiran]'));
        $('#icw-rem-note').val('');
        $('#icw-rem-custom').hide().val('');
        $('#icw-rem-presets .icw-rem-preset').removeClass('active');
        $('#icw-rem-presets .icw-rem-preset[data-preset="1h"]').addClass('active');
        var opts = '<option value="0">Diri Sendiri</option>' + (state.roomMembers || []).map(function(mem) {
            return '<option value="' + mem.pengguna_id + '">' + esc(mem.nama) + '</option>';
        }).join('');
        $('#icw-rem-target').html(opts);
        $('#icw-modal-reminder').addClass('open');
    });
    $('#icw-rem-presets').on('click', '.icw-rem-preset', function() {
        state.reminderPreset = $(this).data('preset');
        $('#icw-rem-presets .icw-rem-preset').removeClass('active');
        $(this).addClass('active');
        $('#icw-rem-custom').toggle(state.reminderPreset === 'custom');
    });
    $('#icw-rem-submit').on('click', function() {
        if (!state.activeRoomId || !state.reminderMsgId) return;
        var $btn = $(this).prop('disabled', true);
        $.post(API + 'set_reminder', {
            room_id: state.activeRoomId,
            message_id: state.reminderMsgId,
            target_user_id: $('#icw-rem-target').val() || 0,
            preset: state.reminderPreset,
            custom_at: $('#icw-rem-custom').val() || '',
            note: ($('#icw-rem-note').val() || '').trim()
        }, function(res) {
            if (res && res.status === 'ok') {
                $('#icw-modal-reminder').removeClass('open');
                if (state.drawerData && Array.isArray(res.reminders)) {
                    state.drawerData.reminders = res.reminders;
                    if ($('#icw-drawer').hasClass('open') && state.drawerTab === 'reminders') renderDrawerContent();
                }
                alert(res.msg || 'Pengingat follow-up berhasil disimpan.');
            } else {
                alert((res && res.msg) || 'Gagal menyimpan pengingat.');
            }
        }, 'json').fail(function(xhr) {
            alert((xhr.responseJSON && xhr.responseJSON.msg) || 'Gagal menyimpan pengingat.');
        }).always(function() {
            $btn.prop('disabled', false);
        });
    });
    $('#icw-drawer-body').on('click', '.icw-del-rem', function() {
        var remId = parseInt($(this).data('rem-id'), 10);
        if (!remId || !confirm('Batalkan pengingat ini?')) return;
        $.post(API + 'cancel_reminder', { reminder_id: remId }, function(res) {
            if (res && res.status === 'ok' && state.drawerData) {
                state.drawerData.reminders = res.reminders || [];
                renderDrawerContent();
            }
        }, 'json');
    });
    $('#icw-drawer-body').on('click', '.icw-jump-drawer-msg', function() {
        var mid = parseInt($(this).data('msg-id'), 10);
        if (!mid) return;
        closeDrawer();
        $('#icw-mobile-more-menu').removeClass('open');
        $('#icw-attach-tray').removeClass('open');
        $('#icw-btn-attach-mobile').removeClass('active');
        jumpToMessage(mid);
    });

    // #6 Selesaikan Case & Ekspor Notulen PDF
    $('#icw-finish-submit').on('click', function() {
        if (!state.activeRoomId) return;
        var openMin = $('#icw-finish-open-minutes').is(':checked');
        var rid = state.activeRoomId;
        var $btn = $(this).prop('disabled', true);
        $.post(API + 'update_status', {
            room_id: rid,
            status: 'finished',
            summary_note: ($('#icw-finish-summary').val() || '').trim()
        }, function(res) {
            if (res && res.status === 'ok') {
                $('#icw-modal-finish').removeClass('open');
                renderActiveRoomHeader(res.room);
                fetchMessages(false);
                loadRooms(true);
                if (openMin) {
                    window.open(API + 'export_minutes/' + rid, '_blank');
                }
            } else {
                alert((res && res.msg) || 'Gagal menyelesaikan case.');
            }
        }, 'json').always(function() {
            $btn.prop('disabled', false);
        });
    });
    $('#icw-btn-export-minutes, #icw-btn-banner-minutes').on('click', function() {
        if (!state.activeRoomId) return;
        window.open(API + 'export_minutes/' + state.activeRoomId, '_blank');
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
    $('#icw-messages').on('click', '.icw-do-purge', function() {
        purgeMessage(findMessage($(this).data('msg-id')));
    });
    $('#icw-messages').on('click', '.icw-reply-quote', function() {
        var jumpId = $(this).data('jump-id');
        if (jumpId) jumpToMessage(jumpId);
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
    function compressAvatarSquare(file, callback) {
        var url = URL.createObjectURL(file);
        var img = new Image();
        img.onload = function() {
            try { URL.revokeObjectURL(url); } catch (e) {}
            var w = img.naturalWidth || img.width;
            var h = img.naturalHeight || img.height;
            if (!w || !h) { callback(file); return; }
            var side = Math.min(w, h);
            var sx = Math.floor((w - side) / 2);
            var sy = Math.floor((h - side) / 2);
            var outSize = Math.min(320, side);
            var canvas = document.createElement('canvas');
            canvas.width = outSize;
            canvas.height = outSize;
            var ctx = canvas.getContext('2d');
            if (!ctx) { callback(file); return; }
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, outSize, outSize);
            ctx.drawImage(img, sx, sy, side, side, 0, 0, outSize, outSize);
            canvas.toBlob(function(blob) {
                if (!blob) { callback(file); return; }
                try {
                    callback(new File([blob], 'avatar.jpg', { type: 'image/jpeg' }));
                } catch (e) {
                    blob.name = 'avatar.jpg';
                    callback(blob);
                }
            }, 'image/jpeg', 0.80);
        };
        img.onerror = function() {
            try { URL.revokeObjectURL(url); } catch (e) {}
            callback(file);
        };
        img.src = url;
    }

    $('#icw-active-avatar').on('click', function() {
        if (!state.activeRoomId) return;
        openDrawer();
    });
    $('#icw-drawer-body').on('click', '#icw-room-avatar-btn', function() {
        $('#icw-room-avatar-input').trigger('click');
    });
    $('#icw-drawer-body').on('change', '#icw-room-avatar-input', function() {
        var file = this.files && this.files[0];
        this.value = '';
        if (!file || !state.activeRoomId) return;
        if (!/^image\/(jpeg|png|webp)$/i.test(file.type || '')) {
            alert('Format foto profil grup hanya mendukung JPG, PNG, atau WEBP.');
            return;
        }
        var $btn = $('#icw-room-avatar-btn').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Mengunggah...');
        compressAvatarSquare(file, function(finalFile) {
            var fd = new FormData();
            fd.append('room_id', state.activeRoomId);
            fd.append('avatar', finalFile, finalFile.name || 'avatar.jpg');
            $.ajax({
                url: API + 'update_room_avatar',
                method: 'POST',
                data: fd,
                processData: false,
                contentType: false,
                dataType: 'json',
                timeout: 15000
            }).done(function(res) {
                if (res && res.status === 'ok' && res.room) {
                    renderActiveRoomHeader(res.room);
                    loadRooms(true);
                    fetchMessages(false);
                    openDrawer();
                } else {
                    alert((res && res.msg) || 'Gagal mengunggah foto profil grup.');
                    $btn.prop('disabled', false).html('<i class="fas fa-camera"></i> Ganti Foto');
                }
            }).fail(function(xhr) {
                alert((xhr && xhr.responseJSON && xhr.responseJSON.msg) || 'Gagal mengunggah foto profil grup.');
                $btn.prop('disabled', false).html('<i class="fas fa-camera"></i> Ganti Foto');
            });
        });
    });
    $('#icw-drawer-body').on('click', '#icw-room-avatar-del', function() {
        if (!state.activeRoomId || !confirm('Hapus foto profil grup ini?')) return;
        $.post(API + 'update_room_avatar', { room_id: state.activeRoomId, remove: 1 }, function(res) {
            if (res && res.status === 'ok' && res.room) {
                renderActiveRoomHeader(res.room);
                loadRooms(true);
                fetchMessages(false);
                openDrawer();
            } else {
                alert((res && res.msg) || 'Gagal menghapus foto profil grup.');
            }
        }, 'json');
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
        var $btn = $(this).prop('disabled', true);
        $.post(API + 'add_members', { room_id: state.activeRoomId, member_ids: ids }, function(res) {
            if (res && res.status === 'ok') {
                drawerAddSelected = {};
                if (Array.isArray(res.members)) state.roomMembers = res.members;
                if (Array.isArray(res.allowed_slash_commands)) state.allowedSlashCommands = res.allowed_slash_commands;
                if (Array.isArray(res.shared_slash_commands)) state.sharedSlashCommands = res.shared_slash_commands;
                openDrawer();
                fetchMessages(false);
            } else {
                $btn.prop('disabled', false);
                alert((res && res.msg) || 'Gagal menambahkan anggota.');
            }
        }, 'json').fail(function(xhr) {
            $btn.prop('disabled', false);
            var msg = (xhr && xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : 'Gagal menambahkan anggota.';
            alert(msg);
        });
    });
    $('#icw-drawer-body').on('click', '.icw-toggle-admin', function() {
        var uid = $(this).data('uid');
        var nextRole = $(this).data('next-role');
        var msg = nextRole === 'admin'
            ? 'Jadikan anggota ini sebagai Admin Grup (bisa tambah/hapus anggota)?'
            : 'Cabut status Admin Grup dari anggota ini?';
        if (!confirm(msg)) return;
        $.post(API + 'set_member_role', { room_id: state.activeRoomId, pengguna_id: uid, role: nextRole }, function(res) {
            if (res && res.status === 'ok') {
                if (Array.isArray(res.members)) state.roomMembers = res.members;
                openDrawer();
                fetchMessages(false);
            } else if (res && res.msg) {
                alert(res.msg);
            }
        }, 'json').fail(function(xhr) {
            var err = (xhr && xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : 'Gagal mengubah role anggota.';
            alert(err);
        });
    });
    $('#icw-drawer-body').on('click', '.icw-remove-member', function() {
        var uid = $(this).data('uid');
        if (!confirm('Keluarkan anggota ini dari room?')) return;
        $.post(API + 'remove_member', { room_id: state.activeRoomId, pengguna_id: uid }, function(res) {
            if (res && res.status === 'ok') {
                if (Array.isArray(res.members)) state.roomMembers = res.members;
                if (Array.isArray(res.allowed_slash_commands)) state.allowedSlashCommands = res.allowed_slash_commands;
                if (Array.isArray(res.shared_slash_commands)) state.sharedSlashCommands = res.shared_slash_commands;
                openDrawer();
                fetchMessages(false);
            } else if (res && res.msg) {
                alert(res.msg);
            }
        }, 'json').fail(function(xhr) {
            var msg = (xhr && xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : 'Gagal mengeluarkan anggota.';
            alert(msg);
        });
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
        $('#icw-mobile-more-menu').removeClass('open');
        $('#icw-attach-tray').removeClass('open');
        $('#icw-btn-attach-mobile').removeClass('active');
                state.activeRoomId = 0;
                state.activeRoom = null;
                state.messages = [];
                state.lastMsgId = 0;
                $('#icw-chat-header, #icw-messages-stage, #icw-messages, #icw-composer-wrap, #icw-finished-banner').removeClass('show');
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
        } else if ($ov.attr('id') === 'icw-modal-thread') {
            state.threadPendingMentions = [];
            state.threadPendingMentionAll = false;
            hideThreadMentionPopup();
        }
    });

    // Global API: Tombol "Diskusikan di Chat" dari halaman modul (PO, Task Proyek, Funnel, Tiket, Tracking Perizinan)
    window.openInternalChatForRef = function(opts) {
        opts = opts || {};
        var refType = String(opts.ref_type || '').trim();
        var refId = String(opts.ref_id || '').trim();
        if (!state.isOpen) openPanel();

        function openPrefilledCreate() {
            openCreateModal('project');
            if (refType) {
                $('#icw-c-ref-type').val(refType);
                $('#icw-c-ref-search-wrap').show();
            }
            $('#icw-c-ref-id').val(refId);
            $('#icw-c-ref-label').val(opts.ref_label || opts.title || '');
            $('#icw-c-ref-url').val(opts.ref_url || '');
            if (opts.ref_label || opts.title) {
                $('#icw-c-ref-picked').html('<i class="fas fa-check-circle"></i> Referensi Modul: <strong>' + esc(opts.ref_label || opts.title) + '</strong>').show();
            }
            if (opts.title) {
                $('#icw-c-title').val(opts.title);
            }
            if (opts.description) {
                $('#icw-c-desc').val(opts.description);
            }
            var sugg = Array.isArray(opts.suggested_members) ? opts.suggested_members : [];
            if (sugg.length) {
                sugg.forEach(function(uid) {
                    uid = parseInt(uid, 10);
                    if (uid > 0 && !isMySender(uid)) createSelectedUsers[uid] = true;
                });
                $('#icw-c-member-count').text(Object.keys(createSelectedUsers).length);
                ensureUsersLoaded(function(users) {
                    renderUserCheckboxes($('#icw-c-user-list'), users, '', createSelectedUsers);
                });
            }
        }

        if (refType && refId) {
            $.getJSON(API + 'find_by_ref?ref_type=' + encodeURIComponent(refType) + '&ref_id=' + encodeURIComponent(refId), function(res) {
                if (res && res.status === 'ok' && res.room && res.room.id) {
                    openRoomAtMessage(parseInt(res.room.id, 10), 0, 'project');
                } else {
                    openPrefilledCreate();
                }
            }).fail(openPrefilledCreate);
        } else {
            openPrefilledCreate();
        }
    };

    // Deep Link dari Notifikasi WA Mention (?chat_room=123&chat_msg=456)
    (function handleChatDeepLink() {
        try {
            var sp = new URLSearchParams(window.location.search || '');
            var dRoom = parseInt(sp.get('chat_room') || '0', 10);
            var dMsg = parseInt(sp.get('chat_msg') || '0', 10);
            if (dRoom > 0) {
                setTimeout(function() {
                    openRoomAtMessage(dRoom, dMsg);
                }, 250);
                sp.delete('chat_room');
                sp.delete('chat_msg');
                var cleanQs = sp.toString();
                var cleanUrl = window.location.pathname + (cleanQs ? ('?' + cleanQs) : '') + (window.location.hash || '');
                if (window.history && window.history.replaceState) {
                    window.history.replaceState({}, document.title, cleanUrl);
                }
            }
        } catch (e) {}
    })();

    // Mode Standalone App (PWA /internal_chat/app): langsung buka panel penuh
    if (document.body.classList.contains('icw-standalone-app')) {
        openPanel();
    }

    // Initial lightweight badge & desktop notification polling (hemat request, dikoordinasikan antar-tab)
    fetchUnreadBadge(true);
    state.pollBadgeTimer = setInterval(function() {
        fetchUnreadBadge(false);
    }, 25000);
})();
</script>
