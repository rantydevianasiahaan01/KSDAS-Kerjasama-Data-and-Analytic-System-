/*
 * Penentuan tema awal dan penyimpanan di browser ada di resources/views/partials/theme.blade.php
 * (window.ksdasTheme), dipakai bersama halaman login. File ini menyimpan pilihan itu ke akun.
 */

export function getActiveTheme() {
    return window.ksdasTheme.get();
}

/** Terapkan tema pilihan pengguna dan simpan ke akunnya. */
export function setTheme(theme) {
    window.ksdasTheme.choose(theme);
    saveToAccount(theme);
}

/** Simpan ke akun pilihan yang dibuat sebelum login, atau yang sebelumnya gagal tersimpan. */
export function syncPendingTheme() {
    if (window.ksdasTheme.isPending()) saveToAccount(getActiveTheme());
}

function saveToAccount(theme) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
    fetch('/module-a/theme', {
        method: 'PATCH',
        credentials: 'same-origin',
        keepalive: true, // tetap terkirim bila pengguna langsung pindah halaman
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify({ theme }),
    })
        .then((response) => {
            // Jangan tandai tersimpan bila pengguna sudah mengganti tema lagi sementara itu.
            if (response.ok && getActiveTheme() === theme) window.ksdasTheme.markSaved();
        })
        .catch(() => {});
}
