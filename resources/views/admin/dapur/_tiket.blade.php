@forelse ($tiket as $t)
    @php
        $menit = (int) \App\Services\Dapur::masukDapur($t)->diffInMinutes(now());
        $warna = $menit >= 20 ? 'merah' : ($menit >= 10 ? 'kuning' : 'hijau');
        $adaAntri = $t->items->contains('status', 'antri');
    @endphp
    <article class="tiket {{ $warna }}" data-id="{{ $t->id }}">
        <header>
            <div class="judul">{{ $t->meja ? 'Meja ' . $t->meja->name : $t->jenis_label }}</div>
            <div class="menit" title="Menunggu sejak masuk dapur">{{ $menit }}<small> mnt</small></div>
            <div class="info">
                {{ $t->kode }} · {{ $t->nama_tampil }}@if ($t->meja) · {{ $t->jenis_label }}@endif
            </div>
        </header>

        @if ($t->catatan)
            <div class="catatan-tiket">{{ $t->catatan }}</div>
        @endif

        <ul>
            @foreach ($t->items as $item)
                <li>
                    <form method="POST" action="{{ route('dapur.item', $item->id) }}" class="js-aksi">
                        @csrf
                        <button type="submit" class="item {{ $item->status }}"
                            title="{{ $item->status === 'antri' ? 'Ketuk: mulai dimasak' : 'Ketuk: selesai' }}">
                            <span class="qty">{{ $item->qty }}×</span>
                            <span class="nama">
                                {{ $item->nama_menu }}
                                @if ($item->catatan)<em>{{ $item->catatan }}</em>@endif
                            </span>
                            <span class="status">{{ $item->status_label }}</span>
                        </button>
                    </form>
                </li>
            @endforeach
        </ul>

        <footer>
            @if ($adaAntri)
                <form method="POST" action="{{ route('dapur.proses', $t->kode) }}" class="js-aksi">
                    @csrf
                    <input type="hidden" name="aksi" value="masak">
                    <button type="submit" class="tombol masak">Masak semua</button>
                </form>
            @endif
            <form method="POST" action="{{ route('dapur.proses', $t->kode) }}" class="js-aksi">
                @csrf
                <input type="hidden" name="aksi" value="selesai">
                <button type="submit" class="tombol selesai">Selesai ✓</button>
            </form>
            <a href="{{ route('dapur.cetak', [$t->kode, 'cetak' => 1]) }}" target="_blank" class="tombol cetak" title="Cetak tiket">🖨</a>
        </footer>
    </article>
@empty
    <div class="kosong">Belum ada pesanan. Pesanan baru muncul otomatis.</div>
@endforelse
