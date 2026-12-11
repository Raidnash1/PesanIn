<div class="sidebar-wrapper h-100">
    <nav class="sidebar-main">
        <div id="sidebar-menu">
            <ul class="sidebar-links custom-scrollbar">
                <li class="back-btn">
                    <a href="#">
                        <img class="img-fluid" src="#" alt="">
                    </a>
                    <div class="mobile-back text-right">
                        <span>Back</span>
                        <i class="fa fa-angle-right pl-2" aria-hidden="true"></i>
                    </div>
                </li>

                <li class="sidebar-main-title pt-0">
                    <div>
                        <h6>Halaman Utama</h6>
                        <p>Dashboard & Overview</p>
                    </div>
                </li>

                @if (auth()->user() && auth()->user()->role === 'superadmin')
                <li class="sidebar-list">
                    <a class="sidebar-link sidebar-title link-nav" href="{{ route('superadmin.langganan.index') }}">
                        <i data-feather="credit-card"></i>
                        <span>Langganan Kedai</span>
                    </a>
                </li>

                <li class="sidebar-list">
                    <a class="sidebar-link sidebar-title link-nav" href="{{ route('superadmin.pengaturan') }}">
                        <i data-feather="settings"></i>
                        <span>Info Pembayaran</span>
                    </a>
                </li>
                @else
                <li class="sidebar-list">
                    <a class="sidebar-link sidebar-title link-nav" href="{{ url('admin') }}">
                        <i data-feather="home"></i>
                        <span>Dashboard</span>
                    </a>
                </li>

                <li class="sidebar-list">
                    <a class="sidebar-link sidebar-title link-nav" href="{{ route('kasir.index') }}">
                        <i data-feather="shopping-cart"></i>
                        <span>Kasir (POS)</span>
                    </a>
                </li>

                <li class="sidebar-list">
                    <a class="sidebar-link sidebar-title link-nav" href="{{ route('kasir.meja') }}">
                        <i data-feather="grid"></i>
                        <span>Denah Meja</span>
                    </a>
                </li>

                <li class="sidebar-list">
                    <a class="sidebar-link sidebar-title link-nav" href="{{ route('dapur.index') }}" target="_blank">
                        <i data-feather="monitor"></i>
                        <span>Layar Dapur</span>
                    </a>
                </li>

                <li class="sidebar-list">
                    <a class="sidebar-link sidebar-title link-nav" href="{{ route('admin.pengaturan.edit') }}">
                        <i data-feather="settings"></i>
                        <span>Pengaturan Kedai</span>
                    </a>
                </li>

                <li class="sidebar-list">
                    <a class="sidebar-link sidebar-title link-nav" href="{{ url('/admin/menus') }}">
                        <i data-feather="coffee"></i>
                        <span>Menu</span>
                    </a>
                </li>
                <li class="sidebar-main-title">
                    <div>
                        <h6>Kelola Kategori & Menu</h6>
                        <p>Data Kategori & Menu</p>
                    </div>
                </li>

                <li class="sidebar-list">
                    <a class="sidebar-link sidebar-title" href="#">
                        <i data-feather="grid"></i>
                        <span>Kategori Makanan</span>
                    </a>
                    <ul class="sidebar-submenu">
                        <li class="active">
                            <a href="{{ url('/admin/categories') }}">
                                Data Kategori Makanan
                            </a>
                        </li>
                        <li>
                            <a href="{{ url('/admin/categories/create') }}">
                                Tambah Kategori Makanan / Minuman
                            </a>
                        </li>
                    </ul>
                </li>

                <li class="sidebar-main-title">
                    <div>
                        <h6>Kelola Meja & Reservasi</h6>
                        <p>Data Meja & Reservasi</p>
                    </div>
                </li>

                <li class="sidebar-list">
                    <a class="sidebar-link sidebar-title" href="#">
                        <i data-feather="users"></i>
                        <span>Data Meja Restawrant</span>
                    </a>
                    <ul class="sidebar-submenu">
                        <li>
                            <a href="{{ url('/admin/tables') }}">
                                Daftar Meja di Restawrant
                            </a>
                        </li>
                        <li>
                            <a href="{{ url('/admin/tables/create') }}">
                                Tambah Data Meja Baru
                            </a>
                        </li>
                    </ul>
                </li>

                <li class="sidebar-list">
                    <a class="sidebar-link sidebar-title" href="#">
                        <i data-feather="users"></i>
                        <span>Transaksi</span>
                    </a>
                    <ul class="sidebar-submenu">
                        <li>
                            <a href="/pesanan">
                                Semua Pesanan
                            </a>
                        </li>
                        <li>
                            <a href="/pesanan/pembayaran">
                                Belum Dibayar
                            </a>
                        </li>
                        <li>
                            <a href="/pesanan/antri">
                                Antri
                            </a>
                        </li>
                        <li>
                            <a href="/pesanan/dimasak">
                                Dimasak
                            </a>
                        </li>
                        <li>
                            <a href="/pesanan/selesai">
                                Selesai
                            </a>
                        </li>

                    </ul>
                </li>
                @endif

            </ul>
        </div>
        <div class="right-arrow" id="right-arrow"><i data-feather="arrow-right"></i></div>
    </nav>
</div>
