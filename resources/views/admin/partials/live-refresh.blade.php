{{--
    Pembaruan data realtime (polling): mengambil ulang halaman ini dari database setiap
    beberapa detik dan mengganti isi elemen [data-live-region] bila ada perubahan.
    Dilewati saat modal terbuka, form sedang diisi, atau teks sedang diseleksi.
    Opsi: $guardSelector (CSS selector tambahan penahan), $interval (ms, default 10000),
    $mode ('swap' = ganti isi region, 'reload' = muat ulang halaman penuh untuk halaman dengan banyak event handler).
--}}
@php
    $liveInterval = (int) ($interval ?? 10000);
    $liveGuard = $guardSelector ?? '';
    $liveMode = ($mode ?? 'swap') === 'reload' ? 'reload' : 'swap';
@endphp
<div id="liveStatus" class="no-print pointer-events-none fixed bottom-4 right-4 z-40 flex items-center gap-2 rounded-full border border-slate-200 bg-white/95 px-3 py-1.5 text-[11px] font-bold text-slate-500 shadow-sm backdrop-blur-xs" role="status" aria-live="off">
    <span id="liveDot" class="h-2 w-2 rounded-full bg-emerald-500"></span>
    <span>Live · <span id="liveTime">{{ now()->format('H:i:s') }}</span> WIB</span>
</div>
<script>
    (function () {
        const INTERVAL = {{ $liveInterval }};
        const GUARD = @json($liveGuard);
        const MODE = @json($liveMode);
        const SCROLL_KEY = 'adminLiveScroll:' + location.pathname;
        let dirty = false;

        document.addEventListener('input', (e) => {
            const r = document.querySelector('[data-live-region]');
            if (r && r.contains(e.target)) dirty = true;
        });

        const savedScroll = sessionStorage.getItem(SCROLL_KEY);
        if (savedScroll !== null) {
            sessionStorage.removeItem(SCROLL_KEY);
            window.addEventListener('load', () => window.scrollTo({ top: parseInt(savedScroll, 10) || 0 }));
        }
        const region = () => document.querySelector('[data-live-region]');
        const dot = document.getElementById('liveDot');
        const timeEl = document.getElementById('liveTime');
        let busy = false;

        const isEditing = () => {
            const r = region();
            const a = document.activeElement;
            if (r && a && r.contains(a) && /^(INPUT|SELECT|TEXTAREA)$/.test(a.tagName)) return true;
            if (dirty || (GUARD && document.querySelector(GUARD))) return true;
            const sel = window.getSelection && window.getSelection();
            return !!(sel && !sel.isCollapsed && String(sel).length > 0);
        };

        const stamp = () => {
            if (timeEl) timeEl.textContent = new Date().toLocaleTimeString('id-ID', { hour12: false, timeZone: 'Asia/Jakarta' }).replace(/\./g, ':');
        };

        async function refresh() {
            const current = region();
            if (busy || document.hidden || !current || isEditing()) return;
            busy = true;
            try {
                const res = await fetch(window.location.href, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                    credentials: 'same-origin',
                    cache: 'no-store',
                });
                if (!res.ok || res.redirected) { if (dot) dot.className = 'h-2 w-2 rounded-full bg-amber-500'; return; }
                const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
                const next = doc.querySelector('[data-live-region]');
                if (next && !isEditing() && next.innerHTML !== current.innerHTML) {
                    if (MODE === 'reload') {
                        sessionStorage.setItem(SCROLL_KEY, String(window.scrollY));
                        window.location.reload();
                        return;
                    }
                    const scrollY = window.scrollY;
                    current.innerHTML = next.innerHTML;
                    window.scrollTo({ top: scrollY });
                }
                if (dot) dot.className = 'h-2 w-2 rounded-full bg-emerald-500';
                stamp();
            } catch (err) {
                if (dot) dot.className = 'h-2 w-2 rounded-full bg-rose-500';
            } finally {
                busy = false;
            }
        }

        setInterval(refresh, INTERVAL);
        document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
    })();
</script>
