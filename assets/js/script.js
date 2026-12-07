document.addEventListener('DOMContentLoaded', () => {
    // 1. Otomatis sembunyikan notifikasi alert setelah 4 detik
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-6px)';
            setTimeout(() => alert.remove(), 500);
        }, 4000);
    });

    // 2. Cegah klik ganda (double submit) pada tombol utama form
    const mainForms = document.querySelectorAll('form:not(.inline-form)');
    mainForms.forEach(form => {
        form.addEventListener('submit', () => {
            const btn = form.querySelector('button[type="submit"]');
            if (btn) {
                btn.disabled = true;
                btn.style.opacity = '0.7';
                btn.textContent = 'Memproses...';
            }
        });
    });

    // 3. Filter pencarian cepat untuk tabel di stok.php & riwayat.php
    const tables = document.querySelectorAll('table');
    tables.forEach(table => {
        const tbody = table.querySelector('tbody');
        if (!tbody || tbody.rows.length <= 1) return;

        const searchInput = document.createElement('input');
        searchInput.type = 'text';
        searchInput.placeholder = '🔍 Cari nama produk di tabel ini...';
        searchInput.style.marginBottom = '14px';

        table.parentNode.insertBefore(searchInput, table);

        searchInput.addEventListener('keyup', () => {
            const keyword = searchInput.value.toLowerCase();
            Array.from(tbody.rows).forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(keyword) ? '' : 'none';
            });
        });
    });
});
