/**
 * Layar presensi: setiap ketukan langsung tampil, lalu dikirim lewat antrean.
 * Antrean dikirim satu per satu (urutan terjaga), disimpan di browser sehingga bertahan saat
 * koneksi putus atau halaman dimuat ulang, dan dikirim ulang saat koneksi kembali.
 */
export default (data) => ({
    ...data,
    cari: '',
    antrean: [],
    mengirim: false,
    gangguan: false,
    sesiHabis: false,
    galat: {},
    asli: {},
    ulang: null,

    init() {
        for (const s of this.siswa) this.asli[s.id] = { status: s.status, kurang: [...s.kurang] };
        if (!this.bolehUbah) return;

        try {
            this.antrean = JSON.parse(localStorage.getItem(this.kunciAntrean)) || [];
        } catch {
            this.antrean = [];
        }
        this.antrean.forEach((a) => this.terapkan(a));
        window.addEventListener('online', () => this.kirim());
        this.kirim();
    },

    get tampil() {
        const kata = this.cari.trim().toLowerCase();
        return kata ? this.siswa.filter((s) => s.nama.toLowerCase().includes(kata)) : this.siswa;
    },

    jumlah(status) {
        return this.siswa.filter((s) => s.status === status).length;
    },

    get ringkasan() {
        const bagian = Object.keys(this.status)
            .filter((k) => k === 'hadir' || this.jumlah(k) > 0)
            .map((k) => `${this.jumlah(k)} ${k}`);
        bagian.push(`${this.jumlah(null)} belum dicek`);
        return bagian.join(' · ');
    },

    cariSiswa(id) {
        return this.siswa.find((s) => s.id === id);
    },

    keadaan(s) {
        if (this.antrean.some((a) => a.siswaId === s.id || a.ids?.includes(s.id))) return this.gangguan ? 'gagal' : 'menyimpan';
        if (this.galat[s.id]) return 'ditolak';
        return s.status ? 'tersimpan' : '';
    },

    tandai(s, status) {
        if (!this.bolehUbah || s.status === status) return;
        this.antre({ kunci: `s:${s.id}`, jenis: 'tandai', siswaId: s.id, body: { siswa_id: s.id, status } });
    },

    semuaHadir() {
        const ids = this.siswa.filter((s) => !s.status).map((s) => s.id);
        if (!this.bolehUbah || !ids.length) return;
        this.antre({ kunci: `semua:${Date.now()}`, jenis: 'semua', ids, body: {} });
    },

    ubahPakaian(s, item) {
        if (!this.bolehUbah) return;
        const tidakLengkap = !s.kurang.includes(item);
        this.antre({ kunci: `p:${s.id}:${item}`, jenis: 'pakaian', siswaId: s.id, body: { siswa_id: s.id, item, tidak_lengkap: tidakLengkap } });
    },

    terapkan(a) {
        if (a.jenis === 'semua') {
            a.ids.map((id) => this.cariSiswa(id)).filter((s) => s && !s.status).forEach((s) => (s.status = 'hadir'));
            return;
        }
        const s = this.cariSiswa(a.siswaId);
        if (!s) return;
        if (a.jenis === 'tandai') {
            s.status = a.body.status;
            if (!['hadir', 'terlambat'].includes(s.status)) s.kurang = [];
        } else {
            s.kurang = s.kurang.filter((i) => i !== a.body.item);
            if (a.body.tidak_lengkap) s.kurang.push(a.body.item);
        }
    },

    antre(a) {
        delete this.galat[a.siswaId];
        this.terapkan(a);
        // ketukan baru menggantikan yang belum terkirim; yang sedang dikirim tidak disentuh
        const i = this.antrean.findIndex((x, n) => x.kunci === a.kunci && !(n === 0 && this.mengirim));
        if (i >= 0) this.antrean.splice(i, 1, a);
        else this.antrean.push(a);
        this.simpanAntrean();
        this.kirim();
    },

    simpanAntrean() {
        try {
            localStorage.setItem(this.kunciAntrean, JSON.stringify(this.antrean));
        } catch {
            // penyimpanan browser penuh atau dimatikan: antrean tetap ada selama halaman terbuka
        }
    },

    async kirim() {
        if (this.mengirim || this.sesiHabis || !this.antrean.length) return;
        this.mengirim = true;
        clearTimeout(this.ulang);
        const a = this.antrean[0];

        try {
            const respons = await fetch(this.url[a.jenis], {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                },
                body: JSON.stringify(a.body),
                signal: AbortSignal.timeout(10000),
            });

            if (respons.status === 401 || respons.status === 419) {
                this.sesiHabis = true;
            } else if (respons.status === 408 || respons.status === 429 || respons.status >= 500) {
                throw new Error('coba lagi');
            } else {
                this.gangguan = false;
                this.antrean.shift();
                if (respons.ok) this.sahkan(a);
                else this.tolak(a, (await respons.json().catch(() => ({}))).message || 'Tidak tersimpan.');
                this.simpanAntrean();
            }
        } catch {
            this.gangguan = true;
            this.ulang = setTimeout(() => this.kirim(), 4000);
        }

        this.mengirim = false;
        if (!this.gangguan) this.kirim();
    },

    sahkan(a) {
        if (a.jenis === 'semua') {
            a.ids.forEach((id) => this.asli[id] && !this.asli[id].status && (this.asli[id].status = 'hadir'));
            return;
        }
        const asli = this.asli[a.siswaId];
        if (!asli) return;
        if (a.jenis === 'tandai') {
            asli.status = a.body.status;
            if (!['hadir', 'terlambat'].includes(asli.status)) asli.kurang = [];
        } else {
            asli.kurang = asli.kurang.filter((i) => i !== a.body.item);
            if (a.body.tidak_lengkap) asli.kurang.push(a.body.item);
        }
    },

    /** Server menolak: kembalikan tampilan ke data terakhir yang benar-benar tersimpan. */
    tolak(a, pesan) {
        for (const id of a.ids ?? [a.siswaId]) {
            const s = this.cariSiswa(id);
            if (!s) continue;
            s.status = this.asli[id].status;
            s.kurang = [...this.asli[id].kurang];
            this.galat[id] = pesan;
            this.antrean.filter((x) => x.siswaId === id).forEach((x) => this.terapkan(x));
        }
    },
});
