<div class="lv-toasts" aria-live="polite"></div>
<script>
(() => {
    const url = @json(route('notifications.live')), box = document.querySelector('.lv-toasts');
    let last = null;
    const poll = async () => {
        if (document.hidden) return;
        try {
            const r = await fetch(url + (last === null ? '' : '?after=' + last), { headers: { Accept: 'application/json' } });
            if (r.status === 401) return location.reload();
            if (!r.ok) return;
            const d = await r.json();
            d.items.forEach(n => {
                const a = document.createElement('a'), b = document.createElement('b'), s = document.createElement('span');
                a.href = n.link || @json(route('notifications.index')); b.textContent = n.title; s.textContent = n.body || '';
                a.append(b, s); box.append(a); setTimeout(() => a.remove(), 9000);
                if (navigator.vibrate) navigator.vibrate(150);
            });
            last = d.last;
        } catch (e) {}
    };
    poll(); setInterval(poll, 4000);
    document.addEventListener('visibilitychange', poll);
})();
</script>
