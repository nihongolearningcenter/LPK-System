@php
    $idleMinutes = (int) config('session.idle_timeout', 30);
@endphp
@if(auth()->check() && $idleMinutes > 0)
<form id="nlc-idle-logout-form" method="POST" action="{{ route('logout', ['timeout' => 1]) }}" class="hidden">
    @csrf
</form>

<div id="nlc-idle-toast"
     class="hidden fixed bottom-4 inset-x-4 sm:left-auto sm:right-5 sm:max-w-sm z-50 bg-gray-900 text-white rounded-2xl shadow-2xl border border-gray-700 p-4">
    <div class="flex items-start gap-3">
        <div class="text-xl flex-shrink-0">⏳</div>
        <div class="flex-1 min-w-0">
            <div class="text-sm font-semibold">Sesi Akan Segera Berakhir</div>
            <p class="text-xs text-gray-300 mt-1 leading-relaxed">
                Tidak ada aktivitas terdeteksi. Anda akan keluar otomatis dalam
                <strong id="nlc-idle-countdown" class="text-red-400">60</strong> detik.
            </p>
            <div class="mt-3 flex items-center gap-2">
                <button type="button" id="nlc-idle-stay-btn"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-red-600 hover:bg-red-700 text-white transition">
                    Tetap Masuk
                </button>
                <button type="button" id="nlc-idle-logout-btn"
                        class="px-3 py-1.5 rounded-lg text-xs font-medium bg-gray-800 hover:bg-gray-700 text-gray-200 transition">
                    Keluar
                </button>
            </div>
        </div>
    </div>
</div>

<script>
(() => {
    const timeoutMs = {{ $idleMinutes }} * 60 * 1000;
    const warningLeadMs = Math.min(60 * 1000, Math.floor(timeoutMs / 3));
    const pingIntervalMs = 5 * 60 * 1000;
    const storageKey = 'nlc_last_activity_at';
    const keepAliveUrl = @json(route('session.keepAlive'));

    const toast = document.getElementById('nlc-idle-toast');
    const countdownEl = document.getElementById('nlc-idle-countdown');
    const stayBtn = document.getElementById('nlc-idle-stay-btn');
    const logoutBtn = document.getElementById('nlc-idle-logout-btn');
    const logoutForm = document.getElementById('nlc-idle-logout-form');

    let lastActivity = Date.now();
    let lastPing = Date.now();
    let loggedOut = false;

    const saveActivity = (ts) => {
        lastActivity = ts;
        try { localStorage.setItem(storageKey, String(ts)); } catch (e) {}
    };

    const readActivity = () => {
        try {
            const stored = parseInt(localStorage.getItem(storageKey) || '0', 10);
            if (stored > lastActivity) lastActivity = stored;
        } catch (e) {}
        return lastActivity;
    };

    saveActivity(lastActivity);

    const doLogout = () => {
        if (loggedOut) return;
        loggedOut = true;
        if (logoutForm) {
            logoutForm.submit();
        } else {
            window.location.href = @json(route('login'));
        }
    };

    const keepAlive = () => {
        const now = Date.now();
        saveActivity(now);
        toast?.classList.add('hidden');
        if (now - lastPing >= 30000) {
            lastPing = now;
            fetch(keepAliveUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                .then((res) => { if (res.status === 401) window.location.href = @json(route('login')); })
                .catch(() => {});
        }
    };

    const onActivity = () => {
        if (loggedOut) return;
        // Require explicit button click once warning is visible so accidental scroll does not hide it
        if (toast && !toast.classList.contains('hidden')) return;

        const now = Date.now();
        if (now - lastActivity < 2000) return;
        saveActivity(now);

        if (now - lastPing >= pingIntervalMs) {
            lastPing = now;
            fetch(keepAliveUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' }).catch(() => {});
        }
    };

    ['pointerdown', 'keydown', 'touchstart', 'scroll'].forEach((evt) => {
        window.addEventListener(evt, onActivity, { passive: true });
    });

    stayBtn?.addEventListener('click', keepAlive);
    logoutBtn?.addEventListener('click', doLogout);

    const tick = () => {
        if (loggedOut) return;
        const idleMs = Date.now() - readActivity();
        if (idleMs >= timeoutMs) {
            doLogout();
            return;
        }

        const remainingMs = timeoutMs - idleMs;
        if (remainingMs <= warningLeadMs && toast && countdownEl) {
            countdownEl.textContent = String(Math.max(1, Math.ceil(remainingMs / 1000)));
            toast.classList.remove('hidden');
        } else if (toast && !toast.classList.contains('hidden')) {
            toast.classList.add('hidden');
        }
    };

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) tick();
    });
    setInterval(tick, 1000);
})();
</script>
@endif
