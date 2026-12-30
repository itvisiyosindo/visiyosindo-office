<style>
/* Accurate Online Multi-Tab Workspace Shell */
.content-body.content-body-modern { padding: 0 !important; }
header.page-header { display: none !important; }

.aol-ws-root {
    display: flex;
    flex-direction: column;
    height: calc(100vh - 64px);
    min-height: 620px;
    background: #e5e7eb;
    overflow: hidden;
}
.aol-ws-tabbar {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    background: #eef1f5;
    border-bottom: 2px solid #1e3a5f;
    padding: 6px 10px 0 10px;
    gap: 8px;
    flex-shrink: 0;
    user-select: none;
}
.aol-ws-tabs {
    display: flex;
    align-items: flex-end;
    gap: 4px;
    overflow-x: auto;
    scrollbar-width: thin;
    flex: 1;
    min-width: 0;
}
.aol-ws-tab {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 7px 14px;
    font-size: 12.5px;
    font-weight: 600;
    color: #334155;
    background: #d8dee6;
    border: 1px solid #cbd5e1;
    border-bottom: none;
    border-radius: 5px 5px 0 0;
    cursor: pointer;
    white-space: nowrap;
    max-width: 220px;
    transition: background .12s, color .12s;
}
.aol-ws-tab:hover { background: #cbd5e1; color: #0f172a; }
.aol-ws-tab.active {
    background: #1e3a5f;
    border-color: #1e3a5f;
    color: #fff;
    box-shadow: 0 -2px 8px rgba(30, 58, 95, .18);
}
.aol-ws-tab-lbl {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.aol-ws-tab-close {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 16px;
    height: 16px;
    border-radius: 50%;
    font-size: 12px;
    line-height: 1;
    opacity: .75;
    border: none;
    background: transparent;
    color: inherit;
    padding: 0;
    cursor: pointer;
}
.aol-ws-tab-close:hover { opacity: 1; background: rgba(0, 0, 0, .18); }

.aol-ws-actions {
    display: flex;
    align-items: center;
    gap: 4px;
    padding-bottom: 5px;
    flex-shrink: 0;
}
.aol-ws-act-btn {
    border: 1px solid #cbd5e1;
    background: #fff;
    color: #475569;
    border-radius: 4px;
    width: 28px;
    height: 26px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 11.5px;
    cursor: pointer;
}
.aol-ws-act-btn:hover { background: #f1f5f9; color: #0f172a; }

.aol-ws-stage {
    position: relative;
    flex: 1;
    background: #f4f6f9;
    overflow: hidden;
}
.aol-ws-pane {
    position: absolute;
    inset: 0;
    display: none;
    background: #f4f6f9;
}
.aol-ws-pane.active { display: block; }
.aol-ws-frame {
    width: 100%;
    height: 100%;
    border: none;
    display: block;
    background: #f4f6f9;
}
.aol-ws-loader {
    position: absolute;
    inset: 0;
    background: rgba(244, 246, 249, .88);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    gap: 8px;
    color: #475569;
    font-size: 13px;
    font-weight: 600;
    z-index: 5;
}
</style>

<div class="aol-ws-root" id="accWorkspaceRoot">
    <div class="aol-ws-tabbar">
        <div class="aol-ws-tabs" id="aolWsTabs"></div>
        <div class="aol-ws-actions">
            <span class="badge badge-light border text-muted mr-1" id="aolWsTabCount" style="font-size:11px;padding:4px 7px;">1</span>
            <button type="button" class="aol-ws-act-btn" id="btnWsReload" title="Muat ulang tab aktif"><i class="fas fa-sync-alt"></i></button>
            <button type="button" class="aol-ws-act-btn" id="btnWsOpenExternal" title="Buka tab aktif di jendela baru"><i class="fas fa-external-link-alt"></i></button>
            <button type="button" class="aol-ws-act-btn" id="btnWsCloseOthers" title="Tutup semua tab lain"><i class="fas fa-times-circle"></i></button>
        </div>
    </div>
    <div class="aol-ws-stage" id="aolWsStage"></div>
</div>

<script>
(function() {
    var baseUrl = '<?= base_url() ?>';
    var initialOpenUrl   = <?= json_encode((string) ($ws_open_url ?? ''), JSON_UNESCAPED_UNICODE) ?>;
    var initialOpenTitle = <?= json_encode((string) ($ws_open_title ?? ''), JSON_UNESCAPED_UNICODE) ?>;

    var tabs = [];
    var activeKey = null;

    function normalizeKey(url) {
        try {
            var u = new URL(url, baseUrl);
            u.searchParams.delete('embed');
            return (u.pathname + (u.search || '')).toLowerCase();
        } catch (e) {
            return String(url || '').toLowerCase();
        }
    }

    function toEmbedUrl(url) {
        try {
            var u = new URL(url, baseUrl);
            u.searchParams.set('embed', '1');
            return u.toString();
        } catch (e) {
            return url + (url.indexOf('?') === -1 ? '?embed=1' : '&embed=1');
        }
    }

    function toCleanUrl(url) {
        try {
            var u = new URL(url, baseUrl);
            u.searchParams.delete('embed');
            return u.toString();
        } catch (e) {
            return url;
        }
    }

    function syncSidebarActive(url) {
        var aside = document.getElementById('sidebar-left');
        if (!aside) return;
        var targetKey = normalizeKey(url);
        aside.querySelectorAll('li.nav-active:not(.nav-parent)').forEach(function(li) {
            li.classList.remove('nav-active');
        });
        aside.querySelectorAll('a.nav-link[href]').forEach(function(a) {
            var h = a.getAttribute('href') || '';
            if (!h || h === '#' || h.indexOf('javascript:') === 0) return;
            if (normalizeKey(h) === targetKey && a.parentElement) {
                a.parentElement.classList.add('nav-active');
            }
        });
    }

    function renderTabBar() {
        var wrap = document.getElementById('aolWsTabs');
        if (!wrap) return;
        wrap.innerHTML = '';
        tabs.forEach(function(t) {
            var btn = document.createElement('div');
            btn.className = 'aol-ws-tab' + (t.key === activeKey ? ' active' : '');
            btn.setAttribute('data-ws-key', t.key);
            btn.title = t.title;

            var lbl = document.createElement('span');
            lbl.className = 'aol-ws-tab-lbl';
            lbl.textContent = t.title;
            btn.appendChild(lbl);

            if (!t.pinned) {
                var cls = document.createElement('button');
                cls.type = 'button';
                cls.className = 'aol-ws-tab-close';
                cls.innerHTML = '&times;';
                cls.title = 'Tutup tab';
                cls.addEventListener('click', function(ev) {
                    ev.stopPropagation();
                    closeTab(t.key);
                });
                btn.appendChild(cls);
            }

            btn.addEventListener('click', function() {
                focusTab(t.key);
            });
            wrap.appendChild(btn);
        });
        var cnt = document.getElementById('aolWsTabCount');
        if (cnt) cnt.textContent = String(tabs.length);
    }

    function focusTab(key) {
        activeKey = key;
        var stage = document.getElementById('aolWsStage');
        if (stage) {
            stage.querySelectorAll('.aol-ws-pane').forEach(function(p) {
                p.classList.toggle('active', p.getAttribute('data-ws-key') === key);
            });
        }
        renderTabBar();
        var cur = tabs.find(function(t) { return t.key === key; });
        if (cur) {
            syncSidebarActive(cur.url);
            document.title = cur.title + ' | Visi Accounting';
        }
        var activePane = stage ? stage.querySelector('.aol-ws-pane.active') : null;
        var activeFrame = activePane ? activePane.querySelector('iframe') : null;
        if (activeFrame && activeFrame.contentWindow) {
            try {
                activeFrame.contentWindow.postMessage({ type: 'acc:tab-activated', key: key }, window.location.origin);
            } catch (e) {}
        }
    }

    function openTab(url, title, opts) {
        opts = opts || {};
        var key = normalizeKey(url);
        var existing = tabs.find(function(t) { return t.key === key; });
        if (existing) {
            focusTab(key);
            if (opts.reload) reloadTab(key);
            return;
        }

        var tabObj = {
            key: key,
            url: toCleanUrl(url),
            embedUrl: toEmbedUrl(url),
            title: title || 'Visi Accounting',
            pinned: !!opts.pinned
        };
        tabs.push(tabObj);

        var pane = document.createElement('div');
        pane.className = 'aol-ws-pane';
        pane.setAttribute('data-ws-key', key);

        var loader = document.createElement('div');
        loader.className = 'aol-ws-loader';
        loader.innerHTML = '<i class="fas fa-spinner fa-spin fa-2x text-primary"></i><div>Memuat ' + tabObj.title.replace(/</g, '&lt;') + '...</div>';

        var iframe = document.createElement('iframe');
        iframe.className = 'aol-ws-frame';
        iframe.src = tabObj.embedUrl;
        iframe.addEventListener('load', function() {
            loader.style.display = 'none';
        });

        pane.appendChild(loader);
        pane.appendChild(iframe);
        document.getElementById('aolWsStage').appendChild(pane);

        focusTab(key);
    }

    function closeTab(key) {
        var idx = tabs.findIndex(function(t) { return t.key === key; });
        if (idx === -1 || tabs[idx].pinned) return;
        tabs.splice(idx, 1);
        var pane = document.querySelector('.aol-ws-pane[data-ws-key="' + CSS.escape(key) + '"]');
        if (pane) pane.remove();
        if (activeKey === key) {
            var next = tabs[Math.max(0, idx - 1)];
            if (next) focusTab(next.key);
        } else {
            renderTabBar();
        }
    }

    function reloadTab(key) {
        var k = key || activeKey;
        var pane = document.querySelector('.aol-ws-pane[data-ws-key="' + CSS.escape(k) + '"]');
        if (!pane) return;
        var iframe = pane.querySelector('iframe');
        var loader = pane.querySelector('.aol-ws-loader');
        if (loader) loader.style.display = 'flex';
        if (iframe) iframe.src = iframe.src;
    }

    function closeOthers() {
        var toRemove = tabs.filter(function(t) { return !t.pinned && t.key !== activeKey; });
        toRemove.forEach(function(t) { closeTab(t.key); });
    }

    window.AccWorkspace = {
        openTab: openTab,
        focusTab: focusTab,
        closeTab: closeTab,
        reloadActive: function() { reloadTab(activeKey); }
    };

    document.addEventListener('DOMContentLoaded', function() {
        document.getElementById('btnWsReload').addEventListener('click', function() { reloadTab(activeKey); });
        document.getElementById('btnWsCloseOthers').addEventListener('click', closeOthers);
        document.getElementById('btnWsOpenExternal').addEventListener('click', function() {
            var cur = tabs.find(function(t) { return t.key === activeKey; });
            if (cur) window.open(cur.url, '_blank');
        });

        // Tab 1 (Pinned): Dashboard Utama (Accurate Online Style)
        openTab(baseUrl + 'dashboard_accounting', 'Dashboard', { pinned: true });

        // If opened with ?open=..., immediately open that module as Tab 2
        if (initialOpenUrl) {
            openTab(initialOpenUrl, initialOpenTitle || 'Modul');
        }
    });
})();
</script>
