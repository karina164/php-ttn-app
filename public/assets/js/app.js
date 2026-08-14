(function () {
    const refreshBtn = document.getElementById('refresh-status');

    async function pollStatus() {
        try {
            const res = await fetch('api/status.php', { cache: 'no-store' });
            if (!res.ok) return;
            const data = await res.json();

            const visits = document.getElementById('stat-visits');
            const notes = document.getElementById('stat-notes');
            const last = document.getElementById('stat-last');

            if (visits && data.stats) {
                visits.textContent = data.stats.visits;
                visits.classList.add('live-pulse');
            }
            if (notes && data.stats) {
                notes.textContent = data.stats.notes;
                notes.classList.add('live-pulse');
            }
            if (last && data.stats) {
                last.textContent = data.stats.last_visit || '—';
                last.classList.add('live-pulse');
            }

            setTimeout(() => {
                document.querySelectorAll('.live-pulse').forEach((el) => el.classList.remove('live-pulse'));
            }, 700);
        } catch (_) {
            /* silent */
        }
    }

    if (refreshBtn) {
        refreshBtn.addEventListener('click', pollStatus);
    }

    setInterval(pollStatus, 60000);
})();
