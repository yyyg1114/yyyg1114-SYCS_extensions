(() => {
    const user = document.body.dataset.user;
    const key = 'sycs_personal_theme_' + user;
    const defaults = { palette: 'light', size: 'normal', layout: 'normal' };
    let settings = { ...defaults };
    try {
        const stored = JSON.parse(localStorage.getItem(key) || '{}');
        if (['light', 'dark', 'night'].includes(stored.palette)) settings.palette = stored.palette;
        if (['normal', 'large'].includes(stored.size)) settings.size = stored.size;
        if (['normal', 'wide', 'compact'].includes(stored.layout)) settings.layout = stored.layout;
    } catch (_) { /* Use defaults when storage is unavailable. */ }
    const apply = () => {
        Object.assign(document.documentElement.dataset, settings);
    };
    apply();
    const form = document.getElementById('theme-form');
    if (form) {
        const status = document.getElementById('status');
        const fill = () => {
            for (const [name, value] of Object.entries(settings)) form.elements[name].value = value;
        };
        const save = () => {
            apply();
            try {
                localStorage.setItem(key, JSON.stringify(settings));
                localStorage.setItem('sycs_theme', settings.palette);
                status.textContent = '設定を保存しました。';
            } catch (_) {
                status.textContent = '設定を保存できませんでした。';
            }
        };
        fill();
        form.addEventListener('submit', event => {
            event.preventDefault();
            settings = Object.fromEntries(new FormData(form));
            save();
        });
        document.getElementById('theme-reset').addEventListener('click', () => {
            settings = { ...defaults };
            fill();
            save();
        });
    }
    const reminder = document.getElementById('reminder');
    if (reminder) {
        const events = [...document.querySelectorAll('[data-event-id]')];
        const check = () => {
            const now = Date.now();
            const due = [];
            for (const event of events) {
                const start = Number(event.dataset.start) * 1000;
                const lead = Number(event.dataset.minutes) * 60000;
                if (now >= start - lead && now <= start + 60000) {
                    due.push(event.querySelector('strong').textContent);
                }
            }
            if (due.length) reminder.textContent = '予定のリマインダー　' + due.join('、');
        };
        check();
        setInterval(check, 15000);
    }
})();
