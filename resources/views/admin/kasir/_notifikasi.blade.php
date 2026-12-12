{{-- Pemberitahuan pesanan QR/aplikasi baru, tanpa memuat ulang halaman (keranjang kasir tidak hilang). --}}
<div id="notif-pesanan" class="position-fixed bottom-0 end-0 m-3 p-3 bg-white rounded d-none" role="status"
    style="z-index: 1080; max-width: 320px; border: 1px solid var(--pi-kuning-garis); border-left: 6px solid var(--pi-kuning); box-shadow: 0 8px 30px rgba(0,0,0,.12)">
    <div class="fw-bold mb-1"><span id="notif-jumlah"></span> pesanan menunggu diterima</div>
    <div id="notif-daftar" class="small mb-2"></div>
    <div class="d-flex gap-2">
        <a href="{{ url()->current() }}" class="btn btn-primary btn-sm">Muat ulang</a>
        <button type="button" class="btn btn-light btn-sm" onclick="this.closest('#notif-pesanan').classList.add('d-none')">Tutup</button>
    </div>
</div>

@push('scripts')
<script>
(function () {
    let terakhir = {{ (int) $awal }};
    const kotak = document.getElementById('notif-pesanan');

    function bunyi() {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.frequency.value = 660;
            gain.gain.setValueAtTime(0.2, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.4);
            osc.connect(gain).connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + 0.4);
        } catch (e) {}
    }

    async function cek() {
        try {
            const res = await fetch(@json(route('kasir.notifikasi')), { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
            if (!res.ok || res.redirected) return;
            const data = await res.json();
            if (data.jumlah > terakhir) {
                document.getElementById('notif-jumlah').textContent = data.jumlah;
                const daftar = document.getElementById('notif-daftar');
                daftar.innerHTML = '';
                data.tagihan.slice(0, 5).forEach((t) => {
                    const a = document.createElement('a');
                    a.href = t.url;
                    a.className = 'd-block text-dark';
                    a.textContent = (t.meja ? 'Meja ' + t.meja : t.kode) + ' · ' + t.nama;
                    daftar.appendChild(a);
                });
                kotak.classList.remove('d-none');
                bunyi();
            }
            terakhir = data.jumlah;
        } catch (e) {}
    }

    setInterval(cek, 15000);
})();
</script>
@endpush
