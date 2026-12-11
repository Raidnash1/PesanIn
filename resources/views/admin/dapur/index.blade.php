<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Dapur — {{ $kedai->nama_user }}</title>
    <style>
        :root {
            --latar: #121417;
            --kartu: #1d2025;
            --garis: #2c3037;
            --teks: #eceef1;
            --redup: #9aa1ab;
            --hijau: #2f9e5b;
            --kuning: #d99a1e;
            --merah: #d64545;
            --biru: #3b7ddd;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: var(--latar);
            color: var(--teks);
            font: 16px/1.35 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
        }
        a { color: inherit; }

        .atas {
            position: sticky; top: 0; z-index: 5;
            display: flex; align-items: center; gap: 12px; flex-wrap: wrap;
            padding: 10px 16px;
            background: #0b0c0e;
            border-bottom: 1px solid var(--garis);
        }
        .atas h1 { font-size: 18px; margin: 0; }
        .atas .jumlah { color: var(--redup); }
        .atas .jam { margin-left: auto; font-variant-numeric: tabular-nums; font-size: 20px; font-weight: 600; }
        .atas button, .atas a.tombol-atas {
            background: var(--kartu); color: var(--teks);
            border: 1px solid var(--garis); border-radius: 8px;
            padding: 7px 12px; font-size: 14px; cursor: pointer; text-decoration: none;
        }
        .atas button[aria-pressed="true"] { border-color: var(--hijau); color: #8ee0ad; }

        .pesan {
            display: none;
            margin: 10px 16px 0; padding: 10px 14px; border-radius: 8px;
            background: #3a2424; color: #ffcfcf;
        }
        .pesan.tampil { display: block; }

        .papan {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(270px, 1fr));
            gap: 14px;
            padding: 16px;
            align-items: start;
        }
        .kosong { grid-column: 1 / -1; text-align: center; color: var(--redup); padding: 80px 0; font-size: 20px; }

        .tiket { background: var(--kartu); border-radius: 12px; overflow: hidden; border: 1px solid var(--garis); }
        .tiket header {
            display: grid; grid-template-columns: 1fr auto; gap: 2px 8px;
            padding: 10px 12px; color: #fff;
        }
        .tiket.hijau header { background: var(--hijau); }
        .tiket.kuning header { background: var(--kuning); }
        .tiket.merah header { background: var(--merah); }
        .tiket.baru { animation: kedip 1s ease-in-out 3; }
        @keyframes kedip { 50% { box-shadow: 0 0 0 4px #fff; } }
        .tiket .judul { font-size: 22px; font-weight: 700; }
        .tiket .menit { font-size: 22px; font-weight: 700; text-align: right; font-variant-numeric: tabular-nums; }
        .tiket .menit small { font-size: 13px; font-weight: 500; }
        .tiket .info { grid-column: 1 / -1; font-size: 13px; opacity: .9; }
        .catatan-tiket { padding: 8px 12px; background: #3b3215; color: #ffe08a; font-size: 14px; }

        .tiket ul { list-style: none; margin: 0; padding: 4px 0; }
        .tiket form { margin: 0; }
        .item {
            width: 100%; display: grid; grid-template-columns: auto 1fr auto; gap: 10px; align-items: start;
            padding: 9px 12px; border: 0; border-bottom: 1px solid var(--garis);
            background: transparent; color: var(--teks); text-align: left; font: inherit; cursor: pointer;
        }
        .item:hover { background: #262a31; }
        .item .qty { font-size: 20px; font-weight: 700; min-width: 34px; }
        .item .nama { font-size: 17px; font-weight: 600; }
        .item em { display: block; font-style: normal; font-weight: 500; font-size: 14px; color: #ffd166; }
        .item .status { font-size: 12px; padding: 3px 8px; border-radius: 99px; background: #3a3f47; white-space: nowrap; }
        .item.dimasak .status { background: var(--biru); }
        .item.dimasak .nama::before { content: "🔥 "; }

        .tiket footer { display: flex; align-items: stretch; gap: 8px; padding: 10px 12px; }
        .tiket footer form { flex: 1; display: flex; }
        .tombol {
            display: block; width: 100%; padding: 10px 6px; border-radius: 8px; border: 0; white-space: nowrap;
            font: 600 14px system-ui, sans-serif; cursor: pointer; text-align: center; text-decoration: none;
        }
        .tombol.masak { background: var(--biru); color: #fff; }
        .tombol.selesai { background: var(--hijau); color: #fff; }
        .tombol.cetak { width: auto; flex: 0 0 auto; background: #3a3f47; color: #fff; }

        .stok {
            position: fixed; top: 0; right: 0; bottom: 0; width: min(360px, 90vw); z-index: 10;
            background: #0b0c0e; border-left: 1px solid var(--garis);
            transform: translateX(100%); transition: transform .2s;
            display: flex; flex-direction: column;
        }
        .stok.buka { transform: none; }
        .stok h2 { font-size: 17px; margin: 0; padding: 14px 16px; border-bottom: 1px solid var(--garis); display: flex; justify-content: space-between; }
        .stok h2 button { background: none; border: 0; color: var(--teks); font-size: 20px; cursor: pointer; }
        .stok .daftar { overflow-y: auto; padding: 6px 0; }
        .stok form { margin: 0; }
        .stok .menu {
            width: 100%; display: flex; justify-content: space-between; gap: 8px;
            padding: 10px 16px; border: 0; background: none; color: var(--teks); font: inherit; text-align: left; cursor: pointer;
        }
        .stok .menu:hover { background: var(--kartu); }
        .stok .menu .label { font-size: 12px; padding: 2px 8px; border-radius: 99px; background: var(--hijau); }
        .stok .menu.habis .label { background: var(--merah); }
        .stok .menu.habis .nama { color: var(--redup); text-decoration: line-through; }
    </style>
</head>
<body>
    <div class="atas">
        <h1>Dapur · {{ $kedai->nama_user }}</h1>
        <span class="jumlah"><span id="jumlah-tiket">{{ $tiket->count() }}</span> tiket</span>
        <span class="jam" id="jam">--:--</span>
        <button type="button" id="tombol-suara" aria-pressed="false">🔕 Suara mati</button>
        <button type="button" id="tombol-stok">Menu habis</button>
        <a href="{{ url('/admin') }}" class="tombol-atas">Kembali</a>
    </div>

    <div class="pesan" id="pesan" role="alert"></div>

    <main class="papan" id="papan" aria-live="polite">
        @include('admin.dapur._tiket')
    </main>

    <aside class="stok" id="stok" aria-label="Ketersediaan menu">
        <h2>Ketersediaan menu <button type="button" id="tutup-stok" aria-label="Tutup">×</button></h2>
        <div class="daftar">
            @foreach ($menus as $menu)
                <form method="POST" action="{{ route('dapur.menu', $menu->id) }}" class="js-stok">
                    @csrf
                    <button type="submit" class="menu {{ $menu->tersedia ? '' : 'habis' }}">
                        <span class="nama">{{ $menu->name }}</span>
                        <span class="label">{{ $menu->tersedia ? 'Tersedia' : 'Habis' }}</span>
                    </button>
                </form>
            @endforeach
        </div>
    </aside>

<script>
(function () {
    const papan = document.getElementById('papan');
    const pesan = document.getElementById('pesan');
    const jumlah = document.getElementById('jumlah-tiket');
    const tombolSuara = document.getElementById('tombol-suara');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const URL_TIKET = @json(route('dapur.tiket'));
    let idLama = new Set(Array.from(papan.querySelectorAll('.tiket')).map((t) => t.dataset.id));
    let suara = localStorage.getItem('dapur-suara') === '1';
    let audio = null;

    function tampilPesan(teks) {
        pesan.textContent = teks;
        pesan.classList.toggle('tampil', Boolean(teks));
    }

    function aturSuara(nyala) {
        suara = nyala;
        localStorage.setItem('dapur-suara', nyala ? '1' : '0');
        tombolSuara.setAttribute('aria-pressed', String(nyala));
        tombolSuara.textContent = nyala ? '🔔 Suara nyala' : '🔕 Suara mati';
        if (nyala && !audio) audio = new (window.AudioContext || window.webkitAudioContext)();
    }

    function bunyi() {
        if (!suara || !audio) return;
        if (audio.state === 'suspended') audio.resume();
        [0, 0.25].forEach((jeda) => {
            const osc = audio.createOscillator();
            const gain = audio.createGain();
            osc.frequency.value = 880;
            gain.gain.setValueAtTime(0.25, audio.currentTime + jeda);
            gain.gain.exponentialRampToValueAtTime(0.001, audio.currentTime + jeda + 0.2);
            osc.connect(gain).connect(audio.destination);
            osc.start(audio.currentTime + jeda);
            osc.stop(audio.currentTime + jeda + 0.2);
        });
    }

    async function muat() {
        try {
            const res = await fetch(URL_TIKET, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store' });
            if (res.redirected || res.status === 401 || res.status === 419) {
                tampilPesan('Sesi login berakhir. Muat ulang halaman lalu login lagi.');
                return;
            }
            if (!res.ok) throw new Error(res.status);
            papan.innerHTML = await res.text();
            tampilPesan('');

            const tiket = Array.from(papan.querySelectorAll('.tiket'));
            const baru = tiket.filter((t) => !idLama.has(t.dataset.id));
            baru.forEach((t) => t.classList.add('baru'));
            if (baru.length) bunyi();
            idLama = new Set(tiket.map((t) => t.dataset.id));
            jumlah.textContent = tiket.length;
        } catch (e) {
            tampilPesan('Koneksi terputus, mencoba lagi…');
        }
    }

    async function kirim(form) {
        const tombol = form.querySelector('button');
        if (tombol) tombol.disabled = true;
        try {
            const res = await fetch(form.action, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(form),
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                const galat = data.errors ? Object.values(data.errors).flat()[0] : data.message;
                tampilPesan(galat || 'Gagal memperbarui. Coba lagi.');
            }
            return data;
        } catch (e) {
            tampilPesan('Koneksi terputus. Coba lagi.');
        } finally {
            if (tombol) tombol.disabled = false;
        }
    }

    papan.addEventListener('submit', async (e) => {
        if (!e.target.classList.contains('js-aksi')) return;
        e.preventDefault();
        await kirim(e.target);
        muat();
    });

    document.getElementById('stok').addEventListener('submit', async (e) => {
        if (!e.target.classList.contains('js-stok')) return;
        e.preventDefault();
        const data = await kirim(e.target);
        if (data && 'tersedia' in data) {
            const tombol = e.target.querySelector('.menu');
            tombol.classList.toggle('habis', !data.tersedia);
            tombol.querySelector('.label').textContent = data.tersedia ? 'Tersedia' : 'Habis';
        }
    });

    const stok = document.getElementById('stok');
    document.getElementById('tombol-stok').addEventListener('click', () => stok.classList.add('buka'));
    document.getElementById('tutup-stok').addEventListener('click', () => stok.classList.remove('buka'));
    tombolSuara.addEventListener('click', () => aturSuara(!suara));

    function jam() {
        document.getElementById('jam').textContent = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
    }

    // Browser hanya mengizinkan suara setelah layar disentuh; tombol suara menyalakannya.
    aturSuara(suara);
    document.addEventListener('pointerdown', () => audio && audio.resume(), { once: true });
    jam();
    setInterval(jam, 10000);
    setInterval(muat, 5000);
})();
</script>
</body>
</html>
