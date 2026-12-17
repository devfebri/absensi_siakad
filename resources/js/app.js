import Alpine from 'alpinejs';
import presensi from './presensi';

/** Pemindai QR ruang. Pustaka kamera baru dimuat saat tombol ditekan. */
Alpine.data('pindaiQr', () => ({
    memindai: false,
    galat: '',
    pemindai: null,

    async pindai(form) {
        if (this.memindai) return;
        this.galat = '';
        this.memindai = true;
        try {
            const { Html5Qrcode } = await import('html5-qrcode');
            this.pemindai = new Html5Qrcode(this.$refs.layar.id);
            await this.pemindai.start({ facingMode: 'environment' }, { fps: 10, qrbox: 220 }, async (isi) => {
                await this.berhenti();
                form.querySelector('[name=qr]').value = isi;
                form.submit();
            });
        } catch {
            this.memindai = false;
            this.galat = 'Kamera tidak bisa dibuka. Izinkan akses kamera, atau pindai QR dengan aplikasi kamera HP.';
        }
    },

    async berhenti() {
        this.memindai = false;
        const p = this.pemindai;
        this.pemindai = null;
        if (p) await p.stop().catch(() => {});
    },
}));

Alpine.data('presensi', presensi);

/** Pantauan: ambil ulang isi halaman secara berkala (polling biasa); berhenti saat tab tersembunyi. */
Alpine.data('segarkan', (jeda) => ({
    gagal: false,

    init() {
        setInterval(() => !document.hidden && this.muat(), jeda);
        document.addEventListener('visibilitychange', () => !document.hidden && this.muat());
    },

    async muat() {
        try {
            const respons = await fetch(location.href, { headers: { 'X-Segarkan': '1', Accept: 'text/html' }, redirect: 'manual' });
            // sesi login habis: muat ulang penuh agar diarahkan ke SIAKAD
            if (respons.type === 'opaqueredirect' || respons.status === 401) return location.reload();
            if (!respons.ok) throw new Error(String(respons.status));
            this.$refs.isi.innerHTML = await respons.text();
            this.gagal = false;
        } catch {
            this.gagal = true;
        }
    },
}));

window.Alpine = Alpine;
Alpine.start();
