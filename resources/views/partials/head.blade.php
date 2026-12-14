<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
<meta name="theme-color" content="#6366f1" />

<title>{{ $title ?? config('app.name') }}</title>

<link rel="icon" href="/favicon.svg" type="image/svg+xml">

<link rel="preconnect" href="https://fonts.bunny.net">
<link rel="preload" href="https://fonts.bunny.net/css?family=nunito:400,500,600,700,800&display=swap" as="style" />
<link href="https://fonts.bunny.net/css?family=nunito:400,500,600,700,800&display=swap" rel="stylesheet" />
<link rel="preconnect" href="https://i.imgur.com">

@vite(['resources/css/app.css', 'resources/js/app.js'])

<script>
    (function () {
        const STORAGE_KEY = 'canonico.theme';

        function resolveDark(pref) {
            if (pref === 'dark') return true;
            if (pref === 'light') return false;
            return window.matchMedia('(prefers-color-scheme: dark)').matches;
        }

        function applyTheme(pref) {
            const mode = pref || localStorage.getItem(STORAGE_KEY) || 'system';
            const isDark = resolveDark(mode);
            const html = document.documentElement;
            html.setAttribute('data-theme', isDark ? 'canonico-dark' : 'canonico-light');
            html.classList.toggle('dark', isDark);

            const meta = document.querySelector('meta[name="theme-color"]');
            if (meta) {
                meta.setAttribute('content', isDark ? '#18181b' : '#6366f1');
            }

            window.dispatchEvent(new CustomEvent('canonico-theme-changed', {
                detail: { mode, isDark }
            }));
        }

        window.canonicoTheme = {
            get() {
                return localStorage.getItem(STORAGE_KEY) || 'system';
            },
            isDark() {
                return resolveDark(this.get());
            },
            set(mode) {
                localStorage.setItem(STORAGE_KEY, mode);
                applyTheme(mode);
            },
            toggle() {
                this.set(this.isDark() ? 'light' : 'dark');
            },
            apply: applyTheme,
        };

        applyTheme();
        document.addEventListener('livewire:navigated', () => applyTheme());
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
            if (window.canonicoTheme.get() === 'system') applyTheme('system');
        });
    })();
</script>
