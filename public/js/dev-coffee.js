(() => {
    // Tombol - dan + di samping kolom jumlah. Di keranjang, perubahan disimpan otomatis.
    const antre = new Set();
    let tunda, menyimpan;

    // Simpan semua jumlah yang berubah, satu per satu karena keranjang ada di session
    const simpan = async () => {
        clearTimeout(tunda);
        for (const form of [...antre]) {
            if (! form.reportValidity()) return false;
            // redirect manual: pesan dari server tetap tersimpan untuk halaman berikutnya
            await fetch(form.action, { method: 'POST', body: new FormData(form), redirect: 'manual', credentials: 'same-origin' });
            antre.delete(form);
        }
        return true;
    };
    const simpanLalu = async lanjut => {
        clearTimeout(tunda);
        if (menyimpan) await menyimpan;
        menyimpan = simpan();
        try {
            if (await menyimpan) lanjut();
        } catch {
            alert('Jumlah belum tersimpan. Periksa koneksi internet, lalu coba lagi.');
        } finally {
            menyimpan = null;
        }
    };

    document.querySelectorAll('.jumlah').forEach(kotak => {
        const input = kotak.querySelector('input');
        const kirim = () => {
            if (! kotak.hasAttribute('data-kirim')) return;
            antre.add(input.form);
            clearTimeout(tunda);
            tunda = setTimeout(() => simpanLalu(() => location.reload()), 600);
        };
        kotak.querySelectorAll('button[data-ubah]').forEach(tombol => tombol.addEventListener('click', () => {
            const nilai = (Number(input.value) || Number(input.min)) + Number(tombol.dataset.ubah);
            input.value = Math.min(Number(input.max), Math.max(Number(input.min), nilai));
            input.dispatchEvent(new Event('input', { bubbles: true }));
            kirim();
        }));
        input.addEventListener('change', kirim);
    });

    // Pindah halaman saat jumlah belum tersimpan: simpan dulu
    document.addEventListener('click', e => {
        const tautan = e.target.closest('a[href]');
        if (! tautan || ! (antre.size || menyimpan) || e.ctrlKey || e.metaKey || e.shiftKey || tautan.target === '_blank') return;
        e.preventDefault();
        simpanLalu(() => { location.href = tautan.href; });
    });
    document.addEventListener('submit', e => {
        if (e.defaultPrevented || ! (antre.size || menyimpan)) return;
        e.preventDefault();
        const form = e.target;
        if (form.querySelector('[data-kirim]')) antre.add(form);
        simpanLalu(() => form.querySelector('[data-kirim]') ? location.reload() : form.submit());
    });

    // Foto dari kamera HP diperkecil di perangkat sebelum diunggah (batas server 2 MB)
    document.querySelectorAll('input[type=file][data-perkecil]').forEach(input => {
        const BATAS = 2 * 1024 * 1024;
        let proses = null;

        const perkecil = async berkas => {
            const gambar = await createImageBitmap(berkas, { imageOrientation: 'from-image' });
            const skala = Math.min(1, 1600 / Math.max(gambar.width, gambar.height));
            const kanvas = document.createElement('canvas');
            kanvas.width = Math.round(gambar.width * skala);
            kanvas.height = Math.round(gambar.height * skala);
            const ctx = kanvas.getContext('2d');
            ctx.fillStyle = '#fff';
            ctx.fillRect(0, 0, kanvas.width, kanvas.height);
            ctx.drawImage(gambar, 0, 0, kanvas.width, kanvas.height);
            const hasil = await new Promise(selesai => kanvas.toBlob(selesai, 'image/jpeg', .85));
            const isi = new DataTransfer();
            isi.items.add(new File([hasil], berkas.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }));
            input.files = isi.files;
        };

        input.addEventListener('change', () => {
            input.setCustomValidity('');
            const berkas = input.files[0];
            if (! berkas || berkas.size <= BATAS * .9) return;
            proses = perkecil(berkas).catch(() => {}).then(() => {
                proses = null;
                if (input.files[0]?.size > BATAS) {
                    input.setCustomValidity('Foto lebih dari 2 MB dan tidak bisa diperkecil. Pilih foto JPG atau PNG yang lebih kecil.');
                    input.reportValidity();
                }
            });
        });
        input.form.addEventListener('submit', e => {
            if (! proses) return;
            e.preventDefault();
            proses.then(() => input.form.requestSubmit());
        });
    });

    // Tombol salin nomor rekening dan jumlah
    document.querySelectorAll('[data-salin]').forEach(tombol => {
        const teks = tombol.textContent;
        tombol.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(tombol.dataset.salin);
                tombol.textContent = 'Tersalin';
            } catch {
                tombol.textContent = 'Gagal menyalin';
            }
            setTimeout(() => { tombol.textContent = teks; }, 1800);
        });
    });

    // Tab panel yang aktif selalu terlihat di layar sempit
    const aktif = document.querySelector('.subnav a.aktif');
    if (aktif) {
        const wadah = aktif.parentElement;
        wadah.scrollLeft = aktif.offsetLeft - wadah.offsetLeft - (wadah.clientWidth - aktif.offsetWidth) / 2;
    }

    // Di HP, gelas pada daftar menu timbul saat kartunya melewati tengah layar
    const kartu = document.querySelectorAll('.daftar-menu .menu');
    if (kartu.length && matchMedia('(hover: none), (max-width: 767.98px)').matches
        && ! matchMedia('(prefers-reduced-motion: reduce)').matches) {
        const pengamat = new IntersectionObserver(
            daftar => daftar.forEach(d => d.target.classList.toggle('timbul', d.isIntersecting)),
            { rootMargin: '-38% 0px -38% 0px' },
        );
        kartu.forEach(k => pengamat.observe(k));
    }
})();
