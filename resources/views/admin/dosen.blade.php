@extends('layouts.app')

@section('title', 'Manajemen Data Dosen')

@section('content')
<div class="page-header no-print">
    <div>
        <h1 class="page-title">Manajemen Data Dosen</h1>
        <p class="page-subtitle">Kelola akun dan bidang keahlian dosen pengampu agar sinkron otomatis dengan mata kuliah. Password awal: <code>dosen123</code>.</p>
    </div>
</div>

@php
    $sumberBidang = isset($masterBidangList)
        ? $masterBidangList->pluck('nama')
        : collect($daftarBidangKeahlian ?? []);

    $semuaBidangUnik = $sumberBidang
        ->flatMap(fn ($b) => array_map('trim', explode(',', (string) $b)))
        ->filter()
        ->unique(fn ($b) => mb_strtolower($b))
        ->sort()
        ->values();
@endphp

<!-- IMPORT MASSAL DOSEN VIA CSV / EXCEL -->
<div class="card no-print" style="border-left: 5px solid var(--primary);">
    <div class="card-header">
        <span>Import Massal Akun Dosen (CSV / Excel)</span>
        <a href="{{ route('admin.dosen.template') }}" class="btn btn-outline btn-sm">
            Unduh Template CSV
        </a>
    </div>

    <p style="color: var(--text-muted); font-size: 13px; margin-bottom: 18px;">
        Gunakan file <strong>.csv</strong> dengan urutan kolom <code>nidn, nama_lengkap, prodi, bidang_keahlian, email</code> (format lama 4 kolom tanpa <code>bidang_keahlian</code> tetap didukung). Jika satu dosen memiliki lebih dari satu bidang keahlian, bungkus dengan tanda kutip (misal: <code>"Pemrograman Web, Basis Data"</code>). Password awal otomatis <code>dosen123</code>.
    </p>

    <form action="{{ route('admin.dosen.import') }}" method="POST" enctype="multipart/form-data" style="display: flex; flex-wrap: wrap; gap: 14px; align-items: end; min-width: 0;">
        @csrf
        <div class="form-group" style="margin-bottom: 0; flex: 1 1 260px; min-width: 0;">
            <label for="file_csv_dosen" class="form-label">Pilih File CSV (.csv)</label>
            <input type="file" id="file_csv_dosen" name="file_csv" class="form-control" accept=".csv,text/csv" required>
        </div>
        <div>
            <button type="submit" class="btn btn-primary" style="padding: 11px 20px;">
                Upload &amp; Import Data
            </button>
        </div>
    </form>
</div>

<!-- KELOLA DAFTAR MASTER BIDANG KEAHLIAN -->
<div class="card no-print">
    <div class="card-header">
        <span>Kelola Master Bidang Keahlian ({{ $masterBidangList->count() }})</span>
        <button
            type="button"
            id="btn-toggle-bidang"
            class="btn btn-outline btn-sm"
            aria-expanded="false"
            aria-controls="panel-daftar-bidang"
            data-label-tutup="Tampilkan Semua Bidang ({{ $masterBidangList->count() }})"
        >
            Tampilkan Semua Bidang ({{ $masterBidangList->count() }})
        </button>
    </div>

    <form action="{{ route('admin.bidang.store') }}" method="POST" style="display: flex; flex-wrap: wrap; gap: 10px; align-items: end;">
        @csrf
        <div class="form-group" style="margin-bottom: 0; flex: 1 1 260px; min-width: 0;">
            <label for="master_bidang_nama" class="form-label">Tambah Bidang Keahlian Baru</label>
            <input type="text" id="master_bidang_nama" name="nama" class="form-control" maxlength="120" placeholder="Contoh: Pengolahan Citra Digital" required>
        </div>
        <button type="submit" class="btn btn-primary" style="padding: 10px 18px;">
            + Tambah Bidang
        </button>
    </form>

    <!-- DISEMBUNYIKAN SECARA DEFAULT -->
    <div id="panel-daftar-bidang" class="bidang-panel" hidden>
        @if(!empty($bidangGroupedByProdi))
            @foreach($bidangGroupedByProdi as $prodiNama => $semesterGroups)
                <div class="bidang-prodi-group">
                    <div class="bidang-prodi-title">{{ $prodiNama }}</div>

                    @foreach($semesterGroups as $semesterLabel => $items)
                        <div class="bidang-semester-block">
                            <div class="bidang-semester-title">{{ $semesterLabel }}</div>
                            <div class="master-bidang-list">
                                @foreach($items as $entry)
                                    @php $bidang = $entry['bidang']; @endphp
                                    <form
                                        action="{{ route('admin.bidang.destroy', $bidang->id) }}"
                                        method="POST"
                                        class="master-bidang-item"
                                        data-confirm="Hapus bidang keahlian {{ $bidang->nama }} dari daftar master dan lepas dari semua dosen yang memakainya?"
                                        onsubmit="return confirm(this.dataset.confirm)"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <span>{{ $bidang->nama }}</span>
                                        <span class="master-bidang-meta">({{ implode(', ', $entry['mk_list']) }})</span>
                                        <button type="submit" class="master-bidang-delete" title="Hapus {{ $bidang->nama }}" aria-label="Hapus {{ $bidang->nama }}">&times;</button>
                                    </form>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
        @endif

        @if($bidangBelumTerhubung->isNotEmpty())
            <div class="bidang-prodi-group">
                <div class="bidang-prodi-title" style="color: var(--text-muted);">
                    Belum Terhubung ke Mata Kuliah ({{ $bidangBelumTerhubung->count() }})
                </div>
                <div class="master-bidang-list">
                    @foreach($bidangBelumTerhubung as $bidang)
                        <form
                            action="{{ route('admin.bidang.destroy', $bidang->id) }}"
                            method="POST"
                            class="master-bidang-item"
                            data-confirm="Hapus bidang keahlian {{ $bidang->nama }} dari daftar master dan lepas dari semua dosen yang memakainya?"
                            onsubmit="return confirm(this.dataset.confirm)"
                        >
                            @csrf
                            @method('DELETE')
                            <span>{{ $bidang->nama }}</span>
                            <button type="submit" class="master-bidang-delete" title="Hapus {{ $bidang->nama }}" aria-label="Hapus {{ $bidang->nama }}">&times;</button>
                        </form>
                    @endforeach
                </div>
            </div>
        @endif

        @if(empty($bidangGroupedByProdi) && $bidangBelumTerhubung->isEmpty())
            <div style="font-size: 13px; color: var(--text-muted);">Belum ada bidang keahlian di daftar master.</div>
        @endif
    </div>
</div>


<!-- FORM TAMBAH DOSEN BARU -->
<div class="card no-print">
    <div class="card-header">
        <span>Registrasi Dosen Baru (Satuan)</span>
    </div>
    <form action="{{ route('admin.dosen.store') }}" method="POST" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 14px; align-items: end;">
        @csrf
        <div class="form-group" style="margin-bottom: 0;">
            <label for="create_dosen_nidn" class="form-label">NIDN</label>
            <input type="text" id="create_dosen_nidn" name="nomor_induk" class="form-control" placeholder="Contoh: 0015099203" required>
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label for="create_dosen_name" class="form-label">Nama Lengkap &amp; Gelar</label>
            <input type="text" id="create_dosen_name" name="name" class="form-control" placeholder="Contoh: Rina Wijaya, M.Kom." required>
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label for="create_dosen_prodi" class="form-label">Homebase Prodi</label>
            <input type="text" id="create_dosen_prodi" name="prodi" class="form-control" placeholder="Contoh: Teknik Informatika" required>
        </div>
        <div class="form-group" style="margin-bottom: 0; grid-column: 1 / -1;">
            <label for="create_dosen_bidang_text" class="form-label">Bidang Keahlian (bisa lebih dari satu)</label>
            <div id="picker-bidang-create" data-name="bidang_keahlian" data-input-id="create_dosen_bidang_text" data-initial="{{ old('bidang_keahlian', '') }}" data-placeholder="Ketik keahlian lalu tekan Enter atau koma..."></div>
            <div style="font-size: 11.5px; color: var(--text-muted); margin-top: 4px;">
                Klik saran di bawah untuk menambah/melepas cepat, atau ketik keahlian baru lalu tekan <code>Enter</code> / koma.
            </div>
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label for="create_dosen_email" class="form-label">Email Kampus</label>
            <input type="email" id="create_dosen_email" name="email" class="form-control" placeholder="dosen@kampus.ac.id">
        </div>
        <div>
            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 10px;">+ Simpan Dosen</button>
        </div>
    </form>
</div>

<!-- DAFTAR & PENCARIAN DOSEN -->
<div class="card">
    <div class="card-header no-print">
        <span>Daftar Dosen Terdaftar ({{ $dosenList->total() }})</span>
        <form action="{{ route('admin.dosen') }}" method="GET" style="display: flex; gap: 8px; flex-wrap: wrap; max-width: 100%;">
            <input type="text" name="q" class="form-control" value="{{ $search }}" placeholder="Cari NIDN, nama, prodi, keahlian..." style="padding: 6px 12px; width: 250px; max-width: 100%;">
            <button type="submit" class="btn btn-primary btn-sm">Cari</button>
            @if($search)
                <a href="{{ route('admin.dosen') }}" class="btn btn-outline btn-sm">Reset</a>
            @endif
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width: 60px;">No.</th>
                    <th>NIDN</th>
                    <th>Nama Dosen</th>
                    <th>Homebase &amp; Bidang Keahlian</th>
                    <th>Kelas Diampu</th>
                    <th class="col-aksi">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($dosenList as $dsn)
                    <tr>
                        <td style="color: var(--text-muted); font-weight: 600;">
                            {{ $dosenList->firstItem() + $loop->index }}
                        </td>
                        <td><strong>{{ $dsn->nomor_induk }}</strong></td>
                        <td>
                            {{ $dsn->name }}<br>
                            <span style="font-size: 12px; color: var(--text-muted);">{{ $dsn->email ?? 'Belum ada email' }}</span>
                        </td>
                        <td>
                            <div>{{ $dsn->prodi }}</div>
                            @if($dsn->bidang_keahlian)
                                <div style="display: flex; flex-wrap: wrap; gap: 4px; margin-top: 4px;">
                                    @foreach(array_filter(array_map('trim', explode(',', $dsn->bidang_keahlian))) as $itemBidang)
                                        <span class="badge badge-blue" style="margin: 0;">{{ $itemBidang }}</span>
                                    @endforeach
                                </div>
                            @else
                                <span style="font-size: 12px; color: var(--text-muted);">Bidang belum diisi</span>
                            @endif
                        </td>
                        <td style="white-space: nowrap;"><span class="badge badge-blue">{{ $dsn->kelas_diampu_count }} Kelas</span></td>
                        <td class="col-aksi">
                            <div class="action-buttons-row">
                                <button
                                    type="button"
                                    class="btn btn-outline btn-action"
                                    data-action="{{ route('admin.dosen.update', $dsn->id) }}"
                                    data-nidn="{{ $dsn->nomor_induk }}"
                                    data-name="{{ $dsn->name }}"
                                    data-prodi="{{ $dsn->prodi }}"
                                    data-bidang="{{ $dsn->bidang_keahlian ?? '' }}"
                                    data-email="{{ $dsn->email ?? '' }}"
                                    onclick="bukaModalEditDosen(this)"
                                >Edit</button>

                                <form
                                    action="{{ route('admin.dosen.destroy', $dsn->id) }}"
                                    method="POST"
                                    data-confirm="Hapus data dosen {{ $dsn->name }}?"
                                    onsubmit="return confirm(this.dataset.confirm)"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-action">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; color: var(--text-muted);">Data dosen tidak ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- INFORMASI URUTAN DATA & NAVIGASI ANGKA HALAMAN -->
    @if($dosenList->total() > 0)
        @php
            $currentPage = $dosenList->currentPage();
            $lastPage = $dosenList->lastPage();
            $startPage = max(1, $currentPage - 2);
            $endPage = min($lastPage, $currentPage + 2);
        @endphp

        <div class="no-print" style="margin-top: 22px; padding-top: 18px; border-top: 1.5px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
            <div style="font-size: 13px; color: var(--text-muted);">
                Menampilkan urutan data ke-<strong>{{ $dosenList->firstItem() }}</strong> sampai <strong>{{ $dosenList->lastItem() }}</strong>
                dari total <strong>{{ $dosenList->total() }}</strong> dosen
                <span style="margin-left: 6px;">(Halaman <strong>{{ $currentPage }}</strong> dari <strong>{{ $lastPage }}</strong>)</span>
            </div>

            @if($dosenList->hasPages())
                <nav aria-label="Navigasi Halaman Dosen" style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                    @if($dosenList->onFirstPage())
                        <span class="btn btn-outline btn-sm" style="opacity: 0.45; cursor: not-allowed;">&laquo; Sebelumnya</span>
                    @else
                        <a href="{{ $dosenList->previousPageUrl() }}" class="btn btn-outline btn-sm">&laquo; Sebelumnya</a>
                    @endif

                    @if($startPage > 1)
                        <a href="{{ $dosenList->url(1) }}" class="btn btn-outline btn-sm">1</a>
                        @if($startPage > 2)
                            <span style="padding: 0 4px; color: var(--text-muted);">...</span>
                        @endif
                    @endif

                    @for($page = $startPage; $page <= $endPage; $page++)
                        @if($page === $currentPage)
                            <span class="btn btn-primary btn-sm" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $dosenList->url($page) }}" class="btn btn-outline btn-sm">{{ $page }}</a>
                        @endif
                    @endfor

                    @if($endPage < $lastPage)
                        @if($endPage < $lastPage - 1)
                            <span style="padding: 0 4px; color: var(--text-muted);">...</span>
                        @endif
                        <a href="{{ $dosenList->url($lastPage) }}" class="btn btn-outline btn-sm">{{ $lastPage }}</a>
                    @endif

                    @if($dosenList->hasMorePages())
                        <a href="{{ $dosenList->nextPageUrl() }}" class="btn btn-outline btn-sm">Berikutnya &raquo;</a>
                    @else
                        <span class="btn btn-outline btn-sm" style="opacity: 0.45; cursor: not-allowed;">Berikutnya &raquo;</span>
                    @endif
                </nav>
            @endif
        </div>
    @endif
</div>

<!-- MODAL EDIT DOSEN -->
<div id="modal-edit-dosen" class="modal-overlay no-print" hidden onclick="if(event.target === this) tutupModalEditDosen()">
    <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="modal-edit-dosen-title">
        <div class="modal-header">
            <h3 id="modal-edit-dosen-title" class="modal-title">Edit Data Dosen</h3>
            <button type="button" class="modal-close" onclick="tutupModalEditDosen()" aria-label="Tutup">&times;</button>
        </div>

        <form id="form-edit-dosen" method="POST">
            @csrf
            @method('PUT')
            <div class="modal-body" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="edit_dosen_nidn" class="form-label">NIDN</label>
                    <input type="text" id="edit_dosen_nidn" name="nomor_induk" class="form-control" required>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="edit_dosen_name" class="form-label">Nama &amp; Gelar</label>
                    <input type="text" id="edit_dosen_name" name="name" class="form-control" required>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="edit_dosen_prodi" class="form-label">Homebase Prodi</label>
                    <input type="text" id="edit_dosen_prodi" name="prodi" class="form-control" required>
                </div>
                <div class="form-group" style="margin-bottom: 0; grid-column: 1 / -1;">
                    <label for="edit_dosen_bidang_text" class="form-label">Bidang Keahlian (bisa lebih dari satu)</label>
                    <div id="picker-bidang-edit" data-name="bidang_keahlian" data-input-id="edit_dosen_bidang_text" data-initial="" data-placeholder="Ketik keahlian lalu tekan Enter atau koma..."></div>
                </div>
                <div class="form-group" style="margin-bottom: 0; grid-column: 1 / -1;">
                    <label for="edit_dosen_email" class="form-label">Email Kampus</label>
                    <input type="email" id="edit_dosen_email" name="email" class="form-control" placeholder="Opsional">
                </div>
                <div class="form-group" style="margin-bottom: 0; grid-column: 1 / -1;">
                    <label for="edit_dosen_reset_password" style="display: inline-flex; align-items: center; gap: 8px; cursor: pointer; font-size: 13px; font-weight: 500;">
                        <input type="checkbox" id="edit_dosen_reset_password" name="reset_password" value="1">
                        <span>Reset password ke <code>dosen123</code> (wajib ganti saat login berikutnya)</span>
                    </label>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="tutupModalEditDosen()">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<div id="dosen-config" hidden data-bidang-list="{{ json_encode($semuaBidangUnik->all(), JSON_UNESCAPED_UNICODE) }}"></div>

<script>
    const DAFTAR_BIDANG_SARAN = JSON.parse(document.getElementById('dosen-config').dataset.bidangList || '[]');

    function pecahNilaiBidang(raw) {
        const hasil = [];
        const seen = new Set();
        String(raw || '').split(/[,;]+/).forEach(item => {
            const bersih = item.trim();
            const key = bersih.toLowerCase();
            if (bersih && !seen.has(key)) {
                seen.add(key);
                hasil.push(bersih);
            }
        });
        return hasil;
    }

    function initTagPicker(wrapperId) {
        const host = document.getElementById(wrapperId);
        if (!host) return null;

        let values = pecahNilaiBidang(host.dataset.initial);
        const hiddenInput = document.createElement('input');
        hiddenInput.type = 'hidden';
        hiddenInput.name = host.dataset.name || 'bidang_keahlian';

        const box = document.createElement('div');
        box.className = 'tag-picker';

        const textInput = document.createElement('input');
        textInput.type = 'text';
        textInput.id = host.dataset.inputId || '';
        textInput.className = 'tag-picker-input';
        textInput.placeholder = host.dataset.placeholder || 'Ketik lalu Enter...';
        textInput.autocomplete = 'off';

        const suggestBox = document.createElement('div');
        suggestBox.className = 'tag-suggestions';

        box.addEventListener('click', () => textInput.focus());
        box.appendChild(textInput);
        host.appendChild(hiddenInput);
        host.appendChild(box);
        if (DAFTAR_BIDANG_SARAN.length > 0) {
            host.appendChild(suggestBox);
        }

        function sync() {
            hiddenInput.value = values.join(', ');
            box.querySelectorAll('.tag-chip').forEach(el => el.remove());

            values.forEach((label, idx) => {
                const chip = document.createElement('span');
                chip.className = 'tag-chip';
                chip.textContent = label + ' ';

                const btnX = document.createElement('button');
                btnX.type = 'button';
                btnX.className = 'tag-chip-remove';
                btnX.setAttribute('aria-label', 'Hapus ' + label);
                btnX.textContent = '×';
                btnX.addEventListener('mousedown', e => e.preventDefault());
                btnX.addEventListener('click', () => {
                    values.splice(idx, 1);
                    sync();
                });

                chip.appendChild(btnX);
                box.insertBefore(chip, textInput);
            });

            suggestBox.innerHTML = '';
            DAFTAR_BIDANG_SARAN.forEach(saran => {
                const aktif = values.some(v => v.toLowerCase() === saran.toLowerCase());
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'tag-suggest-btn' + (aktif ? ' is-selected' : '');
                btn.textContent = (aktif ? '✓ ' : '+ ') + saran;
                btn.addEventListener('mousedown', e => e.preventDefault());
                btn.addEventListener('click', () => {
                    if (aktif) {
                        values = values.filter(v => v.toLowerCase() !== saran.toLowerCase());
                    } else {
                        values.push(saran);
                    }
                    sync();
                });
                suggestBox.appendChild(btn);
            });
        }

        function commitPending() {
            const tambahan = pecahNilaiBidang(textInput.value);
            if (tambahan.length > 0) {
                tambahan.forEach(item => {
                    if (!values.some(v => v.toLowerCase() === item.toLowerCase())) {
                        values.push(item);
                    }
                });
                textInput.value = '';
                sync();
            }
        }

        textInput.addEventListener('keydown', e => {
            if (e.key === 'Enter' || e.key === ',') {
                e.preventDefault();
                commitPending();
            } else if (e.key === 'Backspace' && textInput.value === '' && values.length > 0) {
                values.pop();
                sync();
            }
        });
        textInput.addEventListener('blur', commitPending);

        const parentForm = host.closest('form');
        if (parentForm) {
            parentForm.addEventListener('submit', commitPending);
        }

        sync();
        return {
            setValues(raw) {
                values = pecahNilaiBidang(raw);
                textInput.value = '';
                sync();
            }
        };
    }

    initTagPicker('picker-bidang-create');
    const editBidangPicker = initTagPicker('picker-bidang-edit');

    const modalEditDosen = document.getElementById('modal-edit-dosen');
    const formEditDosen = document.getElementById('form-edit-dosen');

    function bukaModalEditDosen(btn) {
        formEditDosen.action = btn.dataset.action;
        document.getElementById('edit_dosen_nidn').value = btn.dataset.nidn || '';
        document.getElementById('edit_dosen_name').value = btn.dataset.name || '';
        document.getElementById('edit_dosen_prodi').value = btn.dataset.prodi || '';
        document.getElementById('edit_dosen_email').value = btn.dataset.email || '';
        document.getElementById('edit_dosen_reset_password').checked = false;
        if (editBidangPicker) {
            editBidangPicker.setValues(btn.dataset.bidang || '');
        }
        modalEditDosen.removeAttribute('hidden');
        document.body.style.overflow = 'hidden';
    }

    function tutupModalEditDosen() {
        modalEditDosen.setAttribute('hidden', '');
        document.body.style.overflow = '';
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modalEditDosen.hasAttribute('hidden')) {
            tutupModalEditDosen();
        }
    });
        const btnToggleBidang = document.getElementById('btn-toggle-bidang');
    const panelDaftarBidang = document.getElementById('panel-daftar-bidang');

    if (btnToggleBidang && panelDaftarBidang) {
        btnToggleBidang.addEventListener('click', function () {
            const akanTampil = panelDaftarBidang.hasAttribute('hidden');
            if (akanTampil) {
                panelDaftarBidang.removeAttribute('hidden');
                this.textContent = 'Sembunyikan Daftar Bidang';
                this.setAttribute('aria-expanded', 'true');
            } else {
                panelDaftarBidang.setAttribute('hidden', '');
                this.textContent = this.dataset.labelTutup;
                this.setAttribute('aria-expanded', 'false');
            }
        });
    }
</script>
@endsection
