{{--
    Light or dark, applied before first paint so a page never flashes the wrong one.
    The choice lives in localStorage under "filament:theme:mode", the same key and values ("light",
    "dark", "system") the Filament panels use, so one switch covers the whole site.
    Light is the default for everyone until they choose otherwise.
--}}
<meta name="color-scheme" content="light dark">
<meta name="theme-color" content="#f8f1e9">
<script>
    (() => {
        const media = window.matchMedia('(prefers-color-scheme: dark)');
        const apply = () => {
            let choice = 'light';
            try { choice = localStorage.getItem('filament:theme:mode') || 'light'; } catch (e) {}
            const dark = choice === 'dark' || (choice === 'system' && media.matches);
            document.documentElement.classList.toggle('dark', dark);
            document.documentElement.dataset.theme = choice;
            document.querySelector('meta[name="theme-color"]')?.setAttribute('content', dark ? '#141216' : '#f8f1e9');
            // Inside the native app the status bar text follows the theme: light text on dark, dark text on light.
            window.Capacitor?.isPluginAvailable?.('StatusBar') && window.Capacitor.Plugins.StatusBar.setStyle({ style: dark ? 'DARK' : 'LIGHT' });
        };
        window.buSetTheme = (choice) => {
            try { localStorage.setItem('filament:theme:mode', choice); } catch (e) {}
            apply();
            window.dispatchEvent(new CustomEvent('theme-changed', { detail: choice }));
        };
        media.addEventListener?.('change', apply);
        document.addEventListener('livewire:navigated', apply);
        apply();
    })();
</script>
