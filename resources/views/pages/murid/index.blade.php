@extends('layouts.app')

@section('content')
<style>
    .select2-container .select2-selection--single {
        height: 38px;
    }

    .select2-dropdown {
        max-height: 300px;
        overflow-y: auto;
    }

    .kenaikan-table-wrapper {
        max-height: 340px;
        overflow-y: auto;
        border: 1px solid #dee2e6;
        border-radius: 0.25rem;
    }

    .kenaikan-table-wrapper thead th {
        position: sticky;
        top: 0;
        background-color: #f8f9fa;
        z-index: 2;
        box-shadow: inset 0 -1px 0 #dee2e6;
    }

    .kenaikan-murid-row {
        cursor: pointer;
    }

    .murid-inactive-row {
        background-color: #f8f9fa !important;
        color: #6c757d;
    }
</style>
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">Data Murid</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item">Master Data</li>
                    <li class="breadcrumb-item active"><a href="{{ route('murid.index') }}">Data Murid</a></li>
                </ol>
            </div>
        </div>
    </div>
</div>
<section class="content">
    <div class="container-fluid">
        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <strong>Terjadi kesalahan:</strong>
                <ul class="mb-0 pl-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        @php
            $totalMurid    = $datas->count();
            $activeMurid   = $datas->where('status', 1)->count();
            $inactiveMurid = $datas->where('status', 0)->count();
        @endphp

        <div class="row">
            <div class="col-12">
                <div class="card card-outline card-success shadow-sm">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-user-graduate mr-1"></i>
                            Daftar Data Murid
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                            <div class="btn-group btn-group-sm mb-2" role="group" aria-label="Filter Status Murid">
                                <button type="button" class="btn btn-outline-secondary active status-filter-btn" data-status-filter="all">
                                    Semua <span class="badge badge-light ml-1">{{ $totalMurid }}</span>
                                </button>
                                <button type="button" class="btn btn-outline-success status-filter-btn" data-status-filter="active">
                                    <i class="fas fa-check-circle mr-1"></i> Active <span class="badge badge-success ml-1">{{ $activeMurid }}</span>
                                </button>
                                <button type="button" class="btn btn-outline-secondary status-filter-btn" data-status-filter="inactive">
                                    <i class="fas fa-times-circle mr-1"></i> Non Active <span class="badge badge-secondary ml-1">{{ $inactiveMurid }}</span>
                                </button>
                            </div>

                            <div class="d-flex flex-wrap align-items-center mb-2">
                                @if ($canManageDivisiKelas)
                                    <button type="button" class="btn btn-success btn-sm shadow-sm mr-1 mb-1" data-toggle="modal" data-target="#modalInput" id="tambahData">
                                        <i class="fa fa-plus mr-1"></i> Tambah Murid
                                    </button>
                                    <button type="button" class="btn btn-primary btn-sm shadow-sm mr-1 mb-1" data-toggle="modal" data-target="#modalKenaikanKelas" id="btnKenaikanKelas">
                                        <i class="fas fa-level-up-alt mr-1"></i> Kenaikan Kelas
                                    </button>
                                @endif
                                <form method="GET" action="{{ route('murid.export_excel') }}" class="mb-1">
                                    <button type="submit" class="btn btn-sm btn-outline-success shadow-sm">
                                        <i class="fa-regular fa-file-excel mr-1"></i> Export Excel
                                    </button>
                                </form>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table id="dataTables" class="table table-bordered table-striped table-hover w-100">
                                <thead>
                                    <tr class="text-center">
                                        <th style="width: 4%;">No</th>
                                        <th>Nama Lengkap</th>
                                        <th>Nama Panggilan</th>
                                        <th>Jenis Kelamin</th>
                                        <th>Divisi</th>
                                        <th>Kelas</th>
                                        <th>TTL</th>
                                        <th>Status</th>
                                        <th>Dibuat</th>
                                        <th>Diperbarui</th>
                                        <th style="width: 15%;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($datas as $key => $data)
                                        <tr class="{{ $data->status ? '' : 'murid-inactive-row' }}" data-status="{{ $data->status ? 'active' : 'inactive' }}">
                                            <td class="text-center align-middle">{{ ++$key }}</td>
                                            <td class="align-middle font-weight-bold">
                                                {{ $data->nama_lengkap }}
                                            </td>
                                            <td class="align-middle">{{ $data->nama_panggilan }}</td>
                                            <td class="text-center align-middle">
                                                @if ($data->jenis_kelamin == 1)
                                                    <span class="badge badge-info px-2 py-1">
                                                        <i class="fas fa-mars mr-1"></i> Laki-laki
                                                    </span>
                                                @else
                                                    <span class="badge badge-danger px-2 py-1" style="background-color: #e83e8c;">
                                                        <i class="fas fa-venus mr-1"></i> Perempuan
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="text-center align-middle">
                                                <span class="badge badge-light border px-2 py-1">{{ $data->getDivisi->nama ?? '-' }}</span>
                                            </td>
                                            <td class="text-center align-middle">
                                                <span class="badge badge-primary px-2 py-1">{{ $data->getKelas->nama ?? '-' }}</span>
                                            </td>
                                            <td class="align-middle small">
                                                @if (!empty($data->tempat_lahir) || !empty($data->tanggal_lahir))
                                                    {{ !empty($data->tempat_lahir) ? $data->tempat_lahir . ', ' : '' }}
                                                    {{ !empty($data->tanggal_lahir) ? date('d M Y', strtotime($data->tanggal_lahir)) : '' }}
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            <td class="text-center align-middle">
                                                @if ($data->status == 1)
                                                    <span class="badge badge-success px-2 py-1">
                                                        <i class="fas fa-check-circle mr-1"></i> Active
                                                    </span>
                                                @else
                                                    <span class="badge badge-secondary px-2 py-1">
                                                        <i class="fas fa-times-circle mr-1"></i> Non Active
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="text-center align-middle small text-muted">{{ date('d M Y', strtotime($data->created_at)) }}</td>
                                            <td class="text-center align-middle small text-muted">{{ date('d M Y', strtotime($data->updated_at)) }}</td>
                                            <td class="text-center align-middle">
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <button type="button" class="btn btn-warning update-data"
                                                        data-toggle="modal" data-target="#modalInput"
                                                        data-id="{{ $data->id }}"
                                                        data-nama_lengkap="{{ $data->nama_lengkap }}"
                                                        data-nama_panggilan="{{ $data->nama_panggilan }}"
                                                        data-jenis_kelamin="{{ $data->jenis_kelamin }}"
                                                        data-divisi_id="{{ $data->divisi_id }}"
                                                        data-divisi_nama="{{ $data->getDivisi->nama ?? '' }}"
                                                        data-kelas_id="{{ $data->kelas_id }}"
                                                        data-kelas_nama="{{ $data->getKelas->nama ?? '' }}"
                                                        data-tempat_lahir="{{ $data->tempat_lahir }}"
                                                        data-tanggal_lahir="{{ $data->tanggal_lahir }}"
                                                        data-alamat="{{ $data->alamat }}"
                                                        data-no_telp="{{ $data->no_telp }}"
                                                        data-status="{{ $data->status ? 1 : 0 }}"
                                                        title="Ubah Data Murid"
                                                    >
                                                        <i class="far fa-edit"></i> Ubah
                                                    </button>
                                                    @if ($canManageDivisiKelas)
                                                        <button type="button"
                                                            class="btn {{ $data->status == 1 ? 'btn-outline-danger' : 'btn-outline-success' }} toggle-status"
                                                            data-id="{{ $data->id }}"
                                                            data-nama_lengkap="{{ $data->nama_lengkap }}"
                                                            data-status="{{ $data->status ? 1 : 0 }}"
                                                            data-next-action="{{ $data->status == 1 ? 'menonaktifkan' : 'mengaktifkan kembali' }}"
                                                            title="{{ $data->status == 1 ? 'Nonaktifkan Murid' : 'Aktifkan Kembali Murid' }}"
                                                        >
                                                            <i class="fas {{ $data->status == 1 ? 'fa-toggle-on text-success' : 'fa-toggle-off text-muted' }}"></i>
                                                            {{ $data->status == 1 ? 'Nonaktifkan' : 'Aktifkan' }}
                                                        </button>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Modal Tambah / Edit Data Murid -->
<div class="modal fade" data-keyboard="false" data-backdrop="static" id="modalInput" role="dialog" aria-labelledby="modalInputLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="overlay loading">
                <div class="d-flex justify-content-center align-items-center h-100">
                    <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                </div>
            </div>
            <div class="modal-header bg-light">
                <h5 class="modal-title font-weight-bold" id="modalInputLabel">
                    <i class="fas fa-user-graduate text-success mr-1"></i> <span id="title"></span> Data Murid
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
            </div>
            <form name="input-data" method="POST" action="{{ route('murid.create')}}" onsubmit="return validateForm()">
                @csrf
                <div class="modal-body">
                    <input type="hidden" id="id" name="id">

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="namaLengkap">Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" placeholder="Input nama lengkap" id="namaLengkap" name="nama_lengkap">
                                <small class="form-text text-danger error-nama-lengkap">Harap masukan nama lengkap!</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="namaPanggilan">Nama Panggilan <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" placeholder="Input nama panggilan" id="namaPanggilan" name="nama_panggilan">
                                <small class="form-text text-danger error-nama-panggilan">Harap masukan nama panggilan!</small>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="jenisKelamin">Jenis Kelamin <span class="text-danger">*</span></label>
                                <select id="jenisKelamin" name="jenis_kelamin" class="form-control select2-jenis-kelamin select2-success" data-dropdown-css-class="select2-success" style="width: 100%;">
                                    <option value=""></option>
                                    <option value="0">Perempuan</option>
                                    <option value="1">Laki - laki</option>
                                </select>
                                <small class="form-text text-danger error-jenis-kelamin">Harap pilih jenis kelamin!</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="statusInput">Status Keaktifan</label>
                                <select id="statusInput" name="status" class="form-control" {{ !$canManageDivisiKelas ? 'disabled' : '' }}>
                                    <option value="1">Active (Aktif)</option>
                                    <option value="0">Non Active (Nonaktif)</option>
                                </select>
                                <small class="form-text text-muted">Data murid nonaktif tetap aman dan dapat diaktifkan kembali kapan saja.</small>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="divisiId">Divisi <span class="text-danger">*</span></label>
                                <select id="divisiId" name="divisi_id" class="form-control select2-divisi select2-success" data-dropdown-css-class="select2-success" style="width: 100%;" {{ !$canManageDivisiKelas ? 'disabled' : '' }}>
                                    <option value=""></option>
                                    @foreach ($listDivisi as $divisi)
                                        <option value="{{ $divisi->id }}">
                                            {{ $divisi->nama }}
                                        </option>
                                    @endforeach
                                </select>
                                @if (!$canManageDivisiKelas)
                                    <small class="form-text text-muted">Anda hanya dapat melihat informasi Divisi murid.</small>
                                @endif
                                <small class="form-text text-danger error-divisi-id">Harap pilih divisi!</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="kelasId">Kelas <span class="text-danger">*</span></label>
                                <select id="kelasId" name="kelas_id" class="form-control select2-kelas select2-success" data-dropdown-css-class="select2-success" style="width: 100%;" disabled>
                                    <option value=""></option>
                                </select>
                                @if (!$canManageDivisiKelas)
                                    <small class="form-text text-muted">Anda hanya dapat melihat informasi Kelas murid.</small>
                                @else
                                    <small class="form-text text-muted">Pilih divisi terlebih dahulu untuk menampilkan daftar kelas.</small>
                                @endif
                                <small class="form-text text-danger error-kelas-id">Harap pilih kelas!</small>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="tempatLahir">Tempat Lahir</label>
                                <input type="text" class="form-control" placeholder="Input tempat lahir" id="tempatLahir" name="tempat_lahir">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="tanggalLahir">Tanggal Lahir</label>
                                <input type="date" class="form-control" placeholder="Input tanggal lahir" id="tanggalLahir" name="tanggal_lahir">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="noTelp">No Telp / WhatsApp</label>
                                <input type="text" class="form-control" placeholder="Input No Telp." id="noTelp" name="no_telp">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="alamat">Alamat</label>
                                <input type="text" class="form-control" placeholder="Input alamat" id="alamat" name="alamat">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fa-solid fa-xmark mr-1"></i> Batal
                    </button>
                    <button type="submit" class="btn btn-primary" id="btnSave"></button>
                </div>
            </form>
        </div>
    </div>
</div>

@if ($canManageDivisiKelas)
<!-- Modal Kenaikan Kelas -->
<div class="modal fade" data-keyboard="false" data-backdrop="static" id="modalKenaikanKelas" role="dialog" aria-labelledby="modalKenaikanKelasLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="overlay" id="kenaikanLoadingOverlay" style="display: none;">
                <div class="d-flex justify-content-center align-items-center h-100">
                    <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                </div>
            </div>
            <div class="modal-header bg-light">
                <h5 class="modal-title font-weight-bold" id="modalKenaikanKelasLabel">
                    <i class="fas fa-level-up-alt text-primary mr-1"></i> Kenaikan Kelas Murid
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info py-2 mb-3">
                    <i class="fas fa-info-circle mr-1"></i>
                    Pilih <strong>Divisi</strong>, lalu tentukan <strong>Kelas Asal</strong>, centang murid yang akan dipindahkan (individu atau massal), dan pilih <strong>Kelas Tujuan</strong> pada divisi yang sama.
                </div>

                <div class="row">
                    <div class="col-md-4 col-12">
                        <div class="form-group">
                            <label for="kenaikanDivisiId">Divisi <span class="text-danger">*</span></label>
                            <select id="kenaikanDivisiId" class="form-control select2-kenaikan-divisi select2-success" data-dropdown-css-class="select2-success" style="width: 100%;">
                                <option value=""></option>
                                @foreach ($listDivisi as $divisi)
                                    <option value="{{ $divisi->id }}">{{ $divisi->nama }}</option>
                                @endforeach
                            </select>
                            <small class="form-text text-danger d-none" id="errorKenaikanDivisi">Harap pilih divisi.</small>
                        </div>
                    </div>
                    <div class="col-md-4 col-12">
                        <div class="form-group">
                            <label for="kenaikanKelasAsalId">Kelas Asal <span class="text-danger">*</span></label>
                            <select id="kenaikanKelasAsalId" class="form-control select2-kenaikan-kelas-asal select2-success" data-dropdown-css-class="select2-success" style="width: 100%;" disabled>
                                <option value=""></option>
                            </select>
                            <small class="form-text text-danger d-none" id="errorKenaikanKelasAsal">Harap pilih kelas asal.</small>
                        </div>
                    </div>
                    <div class="col-md-4 col-12">
                        <div class="form-group">
                            <label for="kenaikanKelasTujuanId">Kelas Tujuan <span class="text-danger">*</span></label>
                            <select id="kenaikanKelasTujuanId" class="form-control select2-kenaikan-kelas-tujuan select2-success" data-dropdown-css-class="select2-success" style="width: 100%;" disabled>
                                <option value=""></option>
                            </select>
                            <small class="form-text text-danger d-none" id="errorKenaikanKelasTujuan">Harap pilih kelas tujuan.</small>
                        </div>
                    </div>
                </div>

                <div class="card card-outline card-primary mb-0">
                    <div class="card-header py-2 d-flex flex-wrap justify-content-between align-items-center">
                        <div class="font-weight-bold mb-1 mb-sm-0">
                            <i class="fas fa-users mr-1"></i> Daftar Murid Kelas Asal
                            <span class="badge badge-primary ml-1" id="kenaikanSelectedBadge">0 dipilih</span>
                        </div>
                        <div class="input-group input-group-sm" style="max-width: 260px;">
                            <input type="text" id="kenaikanSearchMurid" class="form-control" placeholder="Cari nama murid...">
                            <div class="input-group-append">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive kenaikan-table-wrapper">
                            <table class="table table-bordered table-hover table-sm mb-0" id="kenaikanTableMurid">
                                <thead>
                                    <tr class="text-center">
                                        <th style="width: 90px;">
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox" class="custom-control-input" id="checkAllMurid" disabled>
                                                <label class="custom-control-label" for="checkAllMurid">Semua</label>
                                            </div>
                                        </th>
                                        <th style="width: 50px;">No</th>
                                        <th>Nama Lengkap</th>
                                        <th>Nama Panggilan</th>
                                        <th>Jenis Kelamin</th>
                                        <th>Kelas Saat Ini</th>
                                    </tr>
                                </thead>
                                <tbody id="kenaikanMuridTbody">
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">
                                            Silakan pilih <strong>Divisi</strong> dan <strong>Kelas Asal</strong> untuk menampilkan daftar murid.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer justify-content-between bg-light">
                <small class="text-muted">Data riwayat absensi &amp; target murid sebelumnya tetap tersimpan.</small>
                <div>
                    <button type="button" class="btn btn-secondary mr-1" data-dismiss="modal">
                        <i class="fa-solid fa-xmark mr-1"></i> Batal
                    </button>
                    <button type="button" class="btn btn-success" id="btnProsesKenaikanKelas">
                        <i class="fas fa-check mr-1"></i> Proses Kenaikan Kelas
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endif
@endsection

@section('js')
<script>
    const canManageDivisiKelas = @json($canManageDivisiKelas);
    const getKelasUrl = "{{ route('murid.get_kelas') }}";
    const toggleStatusBaseUrl = "{{ url('/murid/toggle-status') }}";
    let pendingKelasId = null;
    let pendingKelasNama = null;
    let formKelasXhr = null;
    let activeStatusFilter = 'all';

    $(document).ready(function () {
        const modalInputDropdownParent = $('#modalInput .modal-content');

        $('.select2-jenis-kelamin').select2({
            placeholder: "Pilih Jenis Kelamin",
            allowClear: true,
            dropdownParent: modalInputDropdownParent
        });

        $('.select2-divisi').select2({
            placeholder: "Pilih Divisi",
            allowClear: canManageDivisiKelas,
            dropdownParent: modalInputDropdownParent
        });

        $('.select2-kelas').select2({
            placeholder: "Pilih Divisi Terlebih Dahulu",
            allowClear: canManageDivisiKelas,
            dropdownParent: modalInputDropdownParent
        });

        @if ($canManageDivisiKelas)
        const modalKenaikanDropdownParent = $('#modalKenaikanKelas .modal-content');

        $('.select2-kenaikan-divisi').select2({
            placeholder: "Pilih Divisi",
            allowClear: true,
            dropdownParent: modalKenaikanDropdownParent
        });

        $('.select2-kenaikan-kelas-asal').select2({
            placeholder: "Pilih Kelas Asal",
            allowClear: true,
            dropdownParent: modalKenaikanDropdownParent
        });

        $('.select2-kenaikan-kelas-tujuan').select2({
            placeholder: "Pilih Kelas Tujuan",
            allowClear: true,
            dropdownParent: modalKenaikanDropdownParent
        });
        @endif

        // Pastikan input pencarian Select2 langsung siap diketik tanpa menutup dropdown
        $(document).on('select2:open', function () {
            setTimeout(function () {
                const searchField = document.querySelector('.select2-container--open .select2-search__field');
                if (searchField) {
                    searchField.focus();
                }
            }, 0);
        });

        // Filter cepat berdasarkan status Active / Non Active pada DataTables
        if ($.fn.dataTable) {
            $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
                if (!settings.nTable || settings.nTable.id !== 'dataTables') {
                    return true;
                }
                if (activeStatusFilter === 'all') {
                    return true;
                }
                const rowNode = settings.aoData[dataIndex] ? settings.aoData[dataIndex].nTr : null;
                if (!rowNode) {
                    return true;
                }
                return rowNode.getAttribute('data-status') === activeStatusFilter;
            });
        }

        $('.status-filter-btn').on('click', function () {
            $('.status-filter-btn').removeClass('active');
            $(this).addClass('active');
            activeStatusFilter = $(this).data('status-filter') || 'all';
            if ($.fn.DataTable.isDataTable('#dataTables')) {
                $('#dataTables').DataTable().draw();
            }
        });

        $('.loading').hide();

        $('.error-nama-lengkap').hide();
        $('.error-nama-panggilan').hide();
        $('.error-jenis-kelamin').hide();
        $('.error-divisi-id').hide();
        $('.error-kelas-id').hide();
    });

    function resetKelasDropdown(placeholderText, disabledState) {
        const $kelasSelect = $('#kelasId');
        $kelasSelect.empty().append('<option value=""></option>');
        $kelasSelect.prop('disabled', disabledState);
        $kelasSelect.select2({
            placeholder: placeholderText || "Pilih Kelas",
            allowClear: canManageDivisiKelas,
            dropdownParent: $('#modalInput .modal-content')
        });
        $kelasSelect.val(null).trigger('change');
    }

    function escapeHtml(text) {
        if (text === null || text === undefined) {
            return '';
        }
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    $('#divisiId').on('change', function () {
        if (!canManageDivisiKelas) {
            return;
        }

        const divisiId = $(this).val();
        const targetKelasId = pendingKelasId;
        const targetKelasNama = pendingKelasNama;
        pendingKelasId = null;
        pendingKelasNama = null;

        if (formKelasXhr && formKelasXhr.readyState !== 4) {
            formKelasXhr.abort();
        }

        resetKelasDropdown(divisiId ? "Memuat kelas..." : "Pilih Divisi Terlebih Dahulu", true);

        if (!divisiId) {
            return;
        }

        formKelasXhr = $.ajax({
            url: getKelasUrl,
            type: 'GET',
            data: { divisi_id: divisiId },
            dataType: 'json',
            success: function (response) {
                const $kelasSelect = $('#kelasId');
                $kelasSelect.empty().append('<option value=""></option>');

                let hasTargetKelas = false;
                if (Array.isArray(response) && response.length > 0) {
                    response.forEach(function (kelas) {
                        if (targetKelasId && String(kelas.id) === String(targetKelasId)) {
                            hasTargetKelas = true;
                        }
                        $kelasSelect.append('<option value="' + escapeHtml(kelas.id) + '">' + escapeHtml(kelas.nama) + '</option>');
                    });
                }

                if (targetKelasId && !hasTargetKelas && targetKelasNama) {
                    $kelasSelect.append('<option value="' + escapeHtml(targetKelasId) + '">' + escapeHtml(targetKelasNama) + ' (Nonaktif)</option>');
                    hasTargetKelas = true;
                }

                if ($kelasSelect.find('option').length > 1) {
                    $kelasSelect.prop('disabled', false);
                    $kelasSelect.select2({
                        placeholder: "Pilih Kelas",
                        allowClear: true,
                        dropdownParent: $('#modalInput .modal-content')
                    });

                    if (hasTargetKelas) {
                        $kelasSelect.val(String(targetKelasId)).trigger('change');
                    } else {
                        $kelasSelect.val(null).trigger('change');
                    }
                } else {
                    $kelasSelect.prop('disabled', true);
                    $kelasSelect.select2({
                        placeholder: "Tidak ada kelas aktif pada divisi ini",
                        allowClear: true,
                        dropdownParent: $('#modalInput .modal-content')
                    });
                    $kelasSelect.val(null).trigger('change');
                }
            },
            error: function (xhr, status) {
                if (status === 'abort') {
                    return;
                }
                resetKelasDropdown("Gagal memuat daftar kelas", true);
                toastMixin.fire({
                    icon: 'error',
                    title: 'Gagal memuat daftar kelas berdasarkan divisi.'
                });
            }
        });
    });

    function validateForm() {
        $('.loading').show();
        let status = true;

        const fields = [
            { selector: '#namaLengkap', errorSelector: '.error-nama-lengkap' },
            { selector: '#namaPanggilan', errorSelector: '.error-nama-panggilan' },
            { selector: '#jenisKelamin', errorSelector: '.error-jenis-kelamin' },
        ];

        if (canManageDivisiKelas) {
            fields.push(
                { selector: '#divisiId', errorSelector: '.error-divisi-id' },
                { selector: '#kelasId', errorSelector: '.error-kelas-id' }
            );
        }

        fields.forEach(field => {
            const value = $(field.selector).val();

            if (value === null || value === '') {
                $(field.errorSelector).show();
                status = false;
            } else {
                $(field.errorSelector).hide();
            }
        });

        if (!status) {
            $('.loading').hide();
        }

        return status;
    }

    @if ($canManageDivisiKelas)
    $('#tambahData').on('click', function () {
        $('.loading').hide();
        pendingKelasId = null;
        pendingKelasNama = null;

        $('#btnSave').html('<i class="fas fa-save mr-1"></i> Simpan');
        $('#title').text('Tambah');

        $('#id').val('');
        $('#namaLengkap').val('');
        $('#namaPanggilan').val('');
        $('.select2-jenis-kelamin').val(null).trigger('change');
        $('#statusInput').val('1').prop('disabled', false);
        $('#divisiId').prop('disabled', false).val(null).trigger('change');
        resetKelasDropdown("Pilih Divisi Terlebih Dahulu", true);
        $('#tempatLahir').val('');
        $('#tanggalLahir').val('');
        $('#alamat').val('');
        $('#noTelp').val('');

        $('.error-nama-lengkap').hide();
        $('.error-nama-panggilan').hide();
        $('.error-jenis-kelamin').hide();
        $('.error-divisi-id').hide();
        $('.error-kelas-id').hide();
    });
    @endif

    $(document).on("click", ".update-data", function () {
        $('.loading').hide();

        $('#btnSave').html('<i class="fas fa-save mr-1"></i> Perbarui');
        $('#title').text('Ubah');

        var id            = $(this).data('id');
        var namaLengkap   = $(this).data('nama_lengkap');
        var namaPanggilan = $(this).data('nama_panggilan');
        var jenisKelamin  = $(this).data('jenis_kelamin');
        var divisiId      = $(this).data('divisi_id');
        var divisiNama    = $(this).data('divisi_nama');
        var kelasId       = $(this).data('kelas_id');
        var kelasNama     = $(this).data('kelas_nama');
        var tempatLahir   = $(this).data('tempat_lahir');
        var tanggalLahir  = $(this).data('tanggal_lahir');
        var alamat        = $(this).data('alamat');
        var noTelp        = $(this).data('no_telp');
        var statusVal     = $(this).data('status');

        $('#id').val(id);
        $('#namaLengkap').val(namaLengkap);
        $('#namaPanggilan').val(namaPanggilan);
        $('.select2-jenis-kelamin').val(String(jenisKelamin)).trigger('change');
        $('#statusInput').val(statusVal !== undefined ? String(statusVal) : '1').prop('disabled', !canManageDivisiKelas);

        if (canManageDivisiKelas) {
            pendingKelasId = kelasId;
            pendingKelasNama = kelasNama;
            $('#divisiId').prop('disabled', false).val(String(divisiId)).trigger('change');
        } else {
            if (divisiId && $('#divisiId option[value="' + divisiId + '"]').length === 0) {
                $('#divisiId').append('<option value="' + escapeHtml(divisiId) + '">' + escapeHtml(divisiNama || ('Divisi #' + divisiId)) + '</option>');
            }
            $('#divisiId').val(divisiId ? String(divisiId) : null).prop('disabled', true).trigger('change');

            $('#kelasId').empty().append('<option value=""></option>');
            if (kelasId) {
                $('#kelasId').append('<option value="' + escapeHtml(kelasId) + '">' + escapeHtml(kelasNama || ('Kelas #' + kelasId)) + '</option>');
                $('#kelasId').val(String(kelasId));
            }
            $('#kelasId').prop('disabled', true).trigger('change');
        }

        $('#tempatLahir').val(tempatLahir);
        $('#tanggalLahir').val(tanggalLahir);
        $('#alamat').val(alamat);
        $('#noTelp').val(noTelp);

        $('.error-nama-lengkap').hide();
        $('.error-nama-panggilan').hide();
        $('.error-jenis-kelamin').hide();
        $('.error-divisi-id').hide();
        $('.error-kelas-id').hide();
    });

    @if ($canManageDivisiKelas)
    $(document).on('click', '.toggle-status', function (e) {
        e.preventDefault();

        const id = $(this).data('id');
        const namaLengkap = $(this).data('nama_lengkap');
        const currentStatus = Number($(this).data('status')) === 1;
        const actionText = $(this).data('next-action');

        const detailHtml = currentStatus
            ? 'Apakah Anda yakin ingin menonaktifkan murid <strong>' + escapeHtml(namaLengkap) + '</strong>?<br><small class="text-muted">Data murid serta riwayat absensi &amp; target tidak dihapus dan dapat diaktifkan kembali kapan saja.</small>'
            : 'Apakah Anda yakin ingin mengaktifkan kembali murid <strong>' + escapeHtml(namaLengkap) + '</strong>?';

        Swal.fire({
            title: currentStatus ? 'Nonaktifkan Murid?' : 'Aktifkan Murid?',
            html: detailHtml,
            icon: currentStatus ? 'warning' : 'question',
            showCancelButton: true,
            confirmButtonColor: currentStatus ? '#dc3545' : '#28a745',
            cancelButtonColor: '#6c757d',
            confirmButtonText: currentStatus
                ? '<i class="fas fa-user-slash mr-1"></i> Ya, Nonaktifkan'
                : '<i class="fas fa-user-check mr-1"></i> Ya, Aktifkan',
            cancelButtonText: '<i class="fas fa-times mr-1"></i> Batal',
        }).then((result) => {
            if (!result.isConfirmed) {
                return;
            }

            $.ajax({
                type: 'POST',
                url: toggleStatusBaseUrl + '/' + id,
                data: { _token: "{{ csrf_token() }}" },
                dataType: 'json',
                success: function (data) {
                    if (data.status === 'success') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: data.message || ('Berhasil ' + actionText + ' data murid ' + namaLengkap),
                            timer: 1600,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: data.message || ('Gagal ' + actionText + ' data murid ' + namaLengkap)
                        });
                    }
                },
                error: function (xhr) {
                    const errMsg = (xhr.responseJSON && xhr.responseJSON.message)
                        ? xhr.responseJSON.message
                        : 'Terjadi kesalahan saat mengubah status murid.';
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: errMsg
                    });
                }
            });
        });
    });

    // ==========================================
    // Logika Fitur Kenaikan Kelas
    // ==========================================
    const kenaikanGetMuridUrl = "{{ route('murid.kenaikan_kelas.get_murid') }}";
    const kenaikanProcessUrl = "{{ route('murid.kenaikan_kelas.process') }}";
    let kenaikanKelasXhr = null;
    let kenaikanMuridXhr = null;

    function resetKenaikanKelasDropdowns() {
        $('#kenaikanKelasAsalId').empty().append('<option value=""></option>').prop('disabled', true).val(null).trigger('change');
        $('#kenaikanKelasTujuanId').empty().append('<option value=""></option>').prop('disabled', true).val(null).trigger('change');
    }

    function resetKenaikanMuridTable(messageHtml) {
        $('#checkAllMurid').prop('checked', false).prop('disabled', true);
        $('#kenaikanSearchMurid').val('');
        $('#kenaikanMuridTbody').html(
            '<tr><td colspan="6" class="text-center text-muted py-4">' + messageHtml + '</td></tr>'
        );
        updateKenaikanSelectedCount();
    }

    function updateKenaikanSelectedCount() {
        const selectedCount = $('.kenaikan-murid-checkbox:checked').length;
        const totalCount = $('.kenaikan-murid-checkbox').length;
        $('#kenaikanSelectedBadge').text(selectedCount + ' dipilih');

        if (totalCount > 0) {
            const visibleCheckboxes = $('.kenaikan-murid-row:visible .kenaikan-murid-checkbox');
            const checkedVisible = $('.kenaikan-murid-row:visible .kenaikan-murid-checkbox:checked');
            $('#checkAllMurid').prop('disabled', visibleCheckboxes.length === 0);
            $('#checkAllMurid').prop('checked', visibleCheckboxes.length > 0 && checkedVisible.length === visibleCheckboxes.length);
        } else {
            $('#checkAllMurid').prop('checked', false).prop('disabled', true);
        }
    }

    function clearKenaikanErrors() {
        $('#errorKenaikanDivisi').addClass('d-none');
        $('#errorKenaikanKelasAsal').addClass('d-none');
        $('#errorKenaikanKelasTujuan').addClass('d-none').text('Harap pilih kelas tujuan.');
    }

    $('#btnKenaikanKelas').on('click', function () {
        clearKenaikanErrors();
        $('#kenaikanLoadingOverlay').hide();
        $('#kenaikanDivisiId').val(null).trigger('change');
        resetKenaikanKelasDropdowns();
        resetKenaikanMuridTable('Silakan pilih <strong>Divisi</strong> dan <strong>Kelas Asal</strong> untuk menampilkan daftar murid.');
    });

    $('#kenaikanDivisiId').on('change', function () {
        const divisiId = $(this).val();
        clearKenaikanErrors();
        resetKenaikanKelasDropdowns();
        resetKenaikanMuridTable('Silakan pilih <strong>Kelas Asal</strong> untuk menampilkan daftar murid.');

        if (kenaikanKelasXhr && kenaikanKelasXhr.readyState !== 4) {
            kenaikanKelasXhr.abort();
        }
        if (kenaikanMuridXhr && kenaikanMuridXhr.readyState !== 4) {
            kenaikanMuridXhr.abort();
        }

        if (!divisiId) {
            resetKenaikanMuridTable('Silakan pilih <strong>Divisi</strong> dan <strong>Kelas Asal</strong> untuk menampilkan daftar murid.');
            return;
        }

        $('#kenaikanLoadingOverlay').show();
        kenaikanKelasXhr = $.ajax({
            url: getKelasUrl,
            type: 'GET',
            data: { divisi_id: divisiId },
            dataType: 'json',
            success: function (response) {
                $('#kenaikanLoadingOverlay').hide();
                const $asal = $('#kenaikanKelasAsalId');
                const $tujuan = $('#kenaikanKelasTujuanId');

                $asal.empty().append('<option value=""></option>');
                $tujuan.empty().append('<option value=""></option>');

                if (Array.isArray(response) && response.length > 0) {
                    response.forEach(function (kelas) {
                        const opt = '<option value="' + escapeHtml(kelas.id) + '">' + escapeHtml(kelas.nama) + '</option>';
                        $asal.append(opt);
                        $tujuan.append(opt);
                    });
                    $asal.prop('disabled', false).val(null).trigger('change');
                    $tujuan.prop('disabled', true).val(null).trigger('change');
                } else {
                    $asal.prop('disabled', true).val(null).trigger('change');
                    $tujuan.prop('disabled', true).val(null).trigger('change');
                    resetKenaikanMuridTable('Tidak ada kelas aktif pada divisi yang dipilih.');
                }
            },
            error: function (xhr, status) {
                $('#kenaikanLoadingOverlay').hide();
                if (status === 'abort') {
                    return;
                }
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal',
                    text: 'Gagal memuat daftar kelas pada divisi tersebut.'
                });
            }
        });
    });

    $('#kenaikanKelasAsalId').on('change', function () {
        const divisiId = $('#kenaikanDivisiId').val();
        const kelasAsalId = $(this).val();
        clearKenaikanErrors();

        if (kenaikanMuridXhr && kenaikanMuridXhr.readyState !== 4) {
            kenaikanMuridXhr.abort();
        }

        if (!divisiId || !kelasAsalId) {
            $('#kenaikanKelasTujuanId').prop('disabled', true).val(null).trigger('change');
            resetKenaikanMuridTable('Silakan pilih <strong>Kelas Asal</strong> untuk menampilkan daftar murid.');
            return;
        }

        $('#kenaikanKelasTujuanId').prop('disabled', false);
        $('#kenaikanLoadingOverlay').show();

        kenaikanMuridXhr = $.ajax({
            url: kenaikanGetMuridUrl,
            type: 'GET',
            data: {
                divisi_id: divisiId,
                kelas_id: kelasAsalId
            },
            dataType: 'json',
            success: function (res) {
                $('#kenaikanLoadingOverlay').hide();
                $('#kenaikanSearchMurid').val('');

                const murids = res.data || [];
                if (murids.length === 0) {
                    resetKenaikanMuridTable('Tidak ada murid aktif di kelas asal yang dipilih.');
                    return;
                }

                let rowsHtml = '';
                murids.forEach(function (murid, index) {
                    const jkBadge = Number(murid.jenis_kelamin) === 1
                        ? '<span class="badge badge-info">Laki - laki</span>'
                        : '<span class="badge badge-danger" style="background-color:#e83e8c;">Perempuan</span>';

                    rowsHtml += '<tr class="kenaikan-murid-row" data-search="' + escapeHtml((murid.nama_lengkap + ' ' + murid.nama_panggilan).toLowerCase()) + '">'
                        + '<td class="text-center align-middle">'
                        + '<div class="custom-control custom-checkbox">'
                        + '<input type="checkbox" class="custom-control-input kenaikan-murid-checkbox" id="muridCheck_' + escapeHtml(murid.id) + '" value="' + escapeHtml(murid.id) + '">'
                        + '<label class="custom-control-label" for="muridCheck_' + escapeHtml(murid.id) + '"></label>'
                        + '</div>'
                        + '</td>'
                        + '<td class="text-center align-middle">' + (index + 1) + '</td>'
                        + '<td class="align-middle font-weight-medium">' + escapeHtml(murid.nama_lengkap) + '</td>'
                        + '<td class="align-middle">' + escapeHtml(murid.nama_panggilan) + '</td>'
                        + '<td class="text-center align-middle">' + jkBadge + '</td>'
                        + '<td class="text-center align-middle"><span class="badge badge-secondary">' + escapeHtml(murid.kelas_nama) + '</span></td>'
                        + '</tr>';
                });

                $('#kenaikanMuridTbody').html(rowsHtml);
                $('#checkAllMurid').prop('disabled', false).prop('checked', false);
                updateKenaikanSelectedCount();
            },
            error: function (xhr, status) {
                $('#kenaikanLoadingOverlay').hide();
                if (status === 'abort') {
                    return;
                }
                const errMsg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Gagal mengambil data murid.';
                resetKenaikanMuridTable(escapeHtml(errMsg));
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal',
                    text: errMsg
                });
            }
        });
    });

    $('#kenaikanSearchMurid').on('input', function () {
        const keyword = $(this).val().trim().toLowerCase();
        $('.kenaikan-murid-row').each(function () {
            const text = String($(this).data('search') || '');
            $(this).toggle(text.indexOf(keyword) !== -1);
        });
        updateKenaikanSelectedCount();
    });

    $('#checkAllMurid').on('change', function () {
        const checked = $(this).is(':checked');
        $('.kenaikan-murid-row:visible .kenaikan-murid-checkbox').prop('checked', checked);
        updateKenaikanSelectedCount();
    });

    $(document).on('change', '.kenaikan-murid-checkbox', function () {
        updateKenaikanSelectedCount();
    });

    $(document).on('click', '.kenaikan-murid-row', function (e) {
        if ($(e.target).closest('.custom-control').length > 0) {
            return;
        }
        const $cb = $(this).find('.kenaikan-murid-checkbox');
        $cb.prop('checked', !$cb.is(':checked')).trigger('change');
    });

    $('#btnProsesKenaikanKelas').on('click', function () {
        clearKenaikanErrors();

        const divisiId = $('#kenaikanDivisiId').val();
        const kelasAsalId = $('#kenaikanKelasAsalId').val();
        const kelasTujuanId = $('#kenaikanKelasTujuanId').val();
        const selectedMuridIds = $('.kenaikan-murid-checkbox:checked').map(function () {
            return $(this).val();
        }).get();

        let hasError = false;
        if (!divisiId) {
            $('#errorKenaikanDivisi').removeClass('d-none');
            hasError = true;
        }
        if (!kelasAsalId) {
            $('#errorKenaikanKelasAsal').removeClass('d-none');
            hasError = true;
        }
        if (!kelasTujuanId) {
            $('#errorKenaikanKelasTujuan').removeClass('d-none').text('Harap pilih kelas tujuan.');
            hasError = true;
        } else if (kelasAsalId && String(kelasAsalId) === String(kelasTujuanId)) {
            $('#errorKenaikanKelasTujuan').removeClass('d-none').text('Kelas asal dan kelas tujuan tidak boleh sama.');
            hasError = true;
        }

        if (hasError) {
            if (kelasAsalId && kelasTujuanId && String(kelasAsalId) === String(kelasTujuanId)) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Validasi Gagal',
                    text: 'Kelas asal dan kelas tujuan tidak boleh sama.'
                });
            }
            return;
        }

        if (selectedMuridIds.length === 0) {
            Swal.fire({
                icon: 'warning',
                title: 'Belum Ada Murid Dipilih',
                text: 'Pilih minimal satu murid yang akan dinaikkan kelasnya.'
            });
            return;
        }

        const divisiNama = $('#kenaikanDivisiId option:selected').text();
        const kelasAsalNama = $('#kenaikanKelasAsalId option:selected').text();
        const kelasTujuanNama = $('#kenaikanKelasTujuanId option:selected').text();

        Swal.fire({
            title: 'Konfirmasi Kenaikan Kelas',
            html: 'Anda akan memindahkan <strong>' + selectedMuridIds.length + ' murid</strong> pada divisi <strong>' + escapeHtml(divisiNama) + '</strong><br>dari kelas <strong>' + escapeHtml(kelasAsalNama) + '</strong> ke kelas <strong>' + escapeHtml(kelasTujuanNama) + '</strong>.<br><br>Lanjutkan proses ini?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '<i class="fas fa-check"></i> Ya, Proses Kenaikan Kelas',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (!result.isConfirmed) {
                return;
            }

            const $btn = $('#btnProsesKenaikanKelas');
            $btn.prop('disabled', true);
            $('#kenaikanLoadingOverlay').show();

            $.ajax({
                url: kenaikanProcessUrl,
                type: 'POST',
                data: {
                    _token: "{{ csrf_token() }}",
                    divisi_id: divisiId,
                    kelas_asal_id: kelasAsalId,
                    kelas_tujuan_id: kelasTujuanId,
                    murid_ids: selectedMuridIds
                },
                dataType: 'json',
                success: function (response) {
                    $('#kenaikanLoadingOverlay').hide();
                    $btn.prop('disabled', false);

                    $('#modalKenaikanKelas').modal('hide');
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: response.message || 'Kenaikan kelas berhasil diproses.',
                        confirmButtonText: 'OK'
                    }).then(() => {
                        location.reload();
                    });
                },
                error: function (xhr) {
                    $('#kenaikanLoadingOverlay').hide();
                    $btn.prop('disabled', false);

                    let msg = 'Terjadi kesalahan saat memproses kenaikan kelas.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }

                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: msg
                    });
                }
            });
        });
    });
    @endif
</script>
@endsection
