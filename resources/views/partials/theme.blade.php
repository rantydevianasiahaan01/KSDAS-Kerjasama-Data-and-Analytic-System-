{{--
    Satu-satunya tempat penentuan tema, dipasang di <head> sebelum render agar tidak berkedip.
    Urutan: pilihan yang belum tersimpan ke akun (mis. dari halaman login) > tema akun > pilihan di browser ini > light.
    Bawaan laptop/browser (prefers-color-scheme) sengaja tidak dipakai.
--}}
<script>
    (function(accountTheme) {
        var KEY = 'ksdas-theme';
        var PENDING_KEY = 'ksdas-theme-pending'; // dipilih pengguna, belum tersimpan ke akun
        var DEFAULT_THEME = 'light';

        function read(key) {
            try {
                return localStorage.getItem(key);
            } catch (e) {
                return null;
            }
        }

        function write(key, value) {
            try {
                localStorage.setItem(key, value);
            } catch (e) {}
        }

        function stored() {
            var value = read(KEY);
            return value === 'light' || value === 'dark' ? value : null;
        }

        function apply(theme) {
            document.documentElement.classList.toggle('dark', theme === 'dark');
            window.dispatchEvent(new CustomEvent('ksdas:theme', { detail: theme }));
        }

        window.ksdasTheme = {
            get: function() {
                return document.documentElement.classList.contains('dark') ? 'dark' : 'light';
            },
            choose: function(theme) {
                write(KEY, theme);
                write(PENDING_KEY, '1');
                apply(theme);
            },
            isPending: function() {
                return stored() !== null && read(PENDING_KEY) === '1';
            },
            markSaved: function() {
                try {
                    localStorage.removeItem(PENDING_KEY);
                } catch (e) {}
            },
        };

        if (accountTheme && !window.ksdasTheme.isPending()) {
            write(KEY, accountTheme);
            apply(accountTheme);
        } else {
            apply(stored() || accountTheme || DEFAULT_THEME);
        }

        // Samakan dengan pilihan terbaru dari tab lain, atau saat kembali lewat tombol Back.
        function reapply() {
            var theme = stored();
            if (theme && theme !== window.ksdasTheme.get()) apply(theme);
        }
        window.addEventListener('storage', function(event) {
            if (event.key === KEY) reapply();
        });
        window.addEventListener('pageshow', function(event) {
            if (event.persisted) reapply();
        });
    })(@js($accountTheme ?? null));
</script>
