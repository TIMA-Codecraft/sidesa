<!-- SiDesa Demo Mode Floating Banner -->
<style>
    #sidesa-demo-badge {
        position: fixed;
        bottom: 16px;
        right: 16px;
        z-index: 999999;
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
        pointer-events: auto;
    }
    #sidesa-demo-badge .sdb-card {
        width: 340px;
        max-width: calc(100vw - 32px);
        background: rgba(15, 23, 42, 0.94);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        color: #fff;
        padding: 14px 16px;
        border-radius: 12px;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.4), 0 8px 10px -6px rgba(0, 0, 0, 0.3);
        border: 1px solid rgba(255, 255, 255, 0.12);
        line-height: 1.4;
    }
    #sidesa-demo-badge .sdb-pill {
        display: none;
        align-items: center;
        gap: 8px;
        background: rgba(15, 23, 42, 0.94);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        color: #f8fafc;
        padding: 8px 12px;
        border-radius: 9999px;
        border: 1px solid rgba(255, 255, 255, 0.14);
        box-shadow: 0 6px 18px -4px rgba(0, 0, 0, 0.35);
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        cursor: pointer;
    }
    #sidesa-demo-badge .sdb-pill:hover { background: rgba(30, 41, 59, 0.98); }
    #sidesa-demo-badge.is-minimized .sdb-card { display: none; }
    #sidesa-demo-badge.is-minimized .sdb-pill { display: inline-flex; }
    #sidesa-demo-badge .sdb-dot {
        display: inline-block;
        width: 8px;
        height: 8px;
        background: #10b981;
        border-radius: 50%;
        box-shadow: 0 0 8px #10b981;
        flex-shrink: 0;
    }
    #sidesa-demo-badge .sdb-btn-min {
        background: rgba(255, 255, 255, 0.08);
        border: none;
        color: #cbd5e1;
        cursor: pointer;
        width: 24px;
        height: 24px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        line-height: 1;
        padding: 0;
    }
    #sidesa-demo-badge .sdb-btn-min:hover { background: rgba(255, 255, 255, 0.18); color: #fff; }
    #sidesa-demo-badge .sdb-link-primary {
        flex: 1;
        text-align: center;
        background: #2563eb;
        color: #fff;
        padding: 6px 10px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 600;
        text-decoration: none;
    }
    #sidesa-demo-badge .sdb-link-primary:hover { background: #1d4ed8; }
    #sidesa-demo-badge .sdb-link-doc {
        text-align: center;
        background: rgba(16, 185, 129, 0.2);
        border: 1px solid rgba(16, 185, 129, 0.4);
        color: #6ee7b7;
        padding: 6px 10px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 600;
        text-decoration: none;
    }
    #sidesa-demo-badge .sdb-link-doc:hover { background: rgba(16, 185, 129, 0.3); }
    #sidesa-demo-badge .sdb-link-gh {
        text-align: center;
        background: rgba(255, 255, 255, 0.1);
        color: #e2e8f0;
        padding: 6px 10px;
        border-radius: 6px;
        font-size: 11px;
        text-decoration: none;
    }
    #sidesa-demo-badge .sdb-link-gh:hover { background: rgba(255, 255, 255, 0.2); }
</style>

<div id="sidesa-demo-badge" role="region" aria-label="Informasi Mode Demo Publik">
    <div class="sdb-card">
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 8px;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <span class="sdb-dot"></span>
                <span style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #34d399;">Mode Demo Publik</span>
            </div>
            <div style="display: flex; align-items: center; gap: 6px;">
                <span style="font-size: 10px; color: #94a3b8; background: rgba(255, 255, 255, 0.08); padding: 2px 6px; border-radius: 4px; white-space: nowrap;">{{ $resetLabel ?? 'Reset 00:00 WIB' }}</span>
                <button type="button" class="sdb-btn-min" data-sdb-toggle="minimize" title="Perkecil Banner" aria-label="Perkecil Banner Mode Demo">&minus;</button>
            </div>
        </div>
        <p style="margin: 0 0 10px 0; font-size: 12px; color: #cbd5e1;">
            Website ini adalah demo online <strong>SiDesa</strong>. Anda dapat mencoba login dengan akun berikut:
        </p>
        <div style="background: rgba(255, 255, 255, 0.06); padding: 6px 10px; border-radius: 6px; font-size: 11px; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; color: #f8fafc; display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 10px; border: 1px solid rgba(255, 255, 255, 0.08);">
            <span>admin@sidesa.timacodecraft.com</span>
            <span style="color: #94a3b8;">password</span>
        </div>
        <div style="display: flex; gap: 6px; align-items: center;">
            <a href="/login" class="sdb-link-primary">Masuk Admin</a>
            <a href="https://sidesa-7ch.pages.dev" target="_blank" rel="noopener noreferrer" class="sdb-link-doc">Dokumentasi</a>
            <a href="https://github.com/TIMA-Codecraft/sidesa" target="_blank" rel="noopener noreferrer" class="sdb-link-gh">GitHub</a>
        </div>
    </div>

    <button type="button" class="sdb-pill" data-sdb-toggle="expand" title="Tampilkan Info Mode Demo" aria-label="Tampilkan Info Mode Demo">
        <span class="sdb-dot"></span>
        <span style="color: #34d399;">Mode Demo</span>
        <span style="color: #94a3b8; font-size: 12px; line-height: 1;">&#9650;</span>
    </button>
</div>

<script>
    (function () {
        var el = document.getElementById('sidesa-demo-badge');
        if (!el) return;
        var key = 'sidesa_demo_banner_minimized';
        var setState = function (minimized) {
            el.classList.toggle('is-minimized', minimized);
            try { localStorage.setItem(key, minimized ? '1' : '0'); } catch (e) {}
        };
        try {
            if (localStorage.getItem(key) === '1') el.classList.add('is-minimized');
        } catch (e) {}
        el.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-sdb-toggle]');
            if (!btn) return;
            setState(btn.getAttribute('data-sdb-toggle') === 'minimize');
        });
    })();
</script>
