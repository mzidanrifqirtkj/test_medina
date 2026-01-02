@extends('admin.layouts.app')
@section('title', 'Kelola Antrian')
@section('page-title', 'Kelola Antrian')

@section('content')
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Tambah Antrian Baru</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.queues.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Kategori Layanan</label>
                            <select name="service_category_id" class="form-select" required>
                                <option value="">Pilih Kategori</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }} ({{ $cat->code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nama (Opsional)</label>
                            <input type="text" name="customer_name" class="form-control">
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Buat Antrian</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Panggil Antrian</h5>
                    <form action="{{ route('admin.queues.callNext') }}" method="POST" class="d-inline">
                        @csrf
                        <select name="counter_id" class="form-select form-select-sm d-inline-block w-auto me-2">
                            @foreach ($counters as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-success btn-sm">Panggil Berikutnya</button>
                    </form>
                </div>
                <div class="card-body">
                    @if ($currentServing)
                        <div class="text-center py-3">
                            <span class="badge bg-info mb-2">Sedang Dilayani</span>
                            <h1 class="display-3 fw-bold text-primary">{{ $currentServing->queue_number }}</h1>
                            <p class="mb-1">{{ $currentServing->serviceCategory->name ?? '-' }}</p>
                            <p class="text-muted mb-3">Loket: {{ $currentServing->counter->name ?? '-' }}</p>
                            <div class="btn-group">
                                <form action="{{ route('admin.queues.complete', $currentServing) }}" method="POST"
                                    class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-success">Selesai</button>
                                </form>
                                <form action="{{ route('admin.queues.recall', $currentServing) }}" method="POST"
                                    class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-warning">Panggil Ulang</button>
                                </form>
                                <form action="{{ route('admin.queues.noShow', $currentServing) }}" method="POST"
                                    class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-secondary">Tidak Hadir</button>
                                </form>
                            </div>
                        </div>
                    @else
                        <div class="text-center py-4 text-muted">
                            <i class="bi bi-megaphone fs-1"></i>
                            <p class="mt-2">Tidak ada antrian yang sedang dilayani</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Daftar Antrian Hari Ini</h5>
            <form class="d-flex gap-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <option value="waiting" {{ request('status') == 'waiting' ? 'selected' : '' }}>Menunggu</option>
                    <option value="called" {{ request('status') == 'called' ? 'selected' : '' }}>Dipanggil</option>
                    <option value="serving" {{ request('status') == 'serving' ? 'selected' : '' }}>Dilayani</option>
                    <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>Selesai</option>
                    <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
                    <option value="no_show" {{ request('status') == 'no_show' ? 'selected' : '' }}>Tidak Hadir</option>
                </select>
                <button type="submit" class="btn btn-outline-secondary btn-sm">Filter</button>
            </form>
        </div>
        <div class="card-body p-0">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>No. Antrian</th>
                        <th>Kategori</th>
                        <th>Nama</th>
                        <th>Loket</th>
                        <th>Status</th>
                        <th>Waktu</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($queues as $q)
                        <tr>
                            <td><strong>{{ $q->queue_number }}</strong></td>
                            <td>{{ $q->serviceCategory->name ?? '-' }}</td>
                            <td>{{ $q->customer_name ?: '-' }}</td>
                            <td>{{ $q->counter->name ?? '-' }}</td>
                            <td><span class="badge bg-{{ $q->status_badge }}">{{ $q->status_label }}</span></td>
                            <td>{{ $q->created_at->format('H:i') }}</td>
                            <td>
                                @if ($q->status === 'waiting')
                                    <form action="{{ route('admin.queues.call', $q) }}" method="POST" class="d-inline">
                                        @csrf
                                        <select name="counter_id" class="form-select form-select-sm d-inline-block w-auto">
                                            @foreach ($counters as $c)
                                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-primary">Panggil</button>
                                    </form>
                                    <form action="{{ route('admin.queues.cancel', $q) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-danger">Batal</button>
                                    </form>
                                @elseif($q->status === 'called')
                                    <form action="{{ route('admin.queues.serve', $q) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-info">Layani</button>
                                    </form>
                                    <form action="{{ route('admin.queues.recall', $q) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-warning">Ulang</button>
                                    </form>
                                    <form action="{{ route('admin.queues.noShow', $q) }}" method="POST"
                                        class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-secondary">No Show</button>
                                    </form>
                                @elseif($q->status === 'serving')
                                    <form action="{{ route('admin.queues.complete', $q) }}" method="POST"
                                        class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success">Selesai</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">Belum ada antrian hari ini</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($queues->hasPages())
            <div class="card-footer bg-white">{{ $queues->links() }}</div>
        @endif
    </div>

    <div class="card mt-4">
        <div class="card-header bg-white">
            <h5 class="mb-0">Navigasi Antrian Sebelumnya</h5>
        </div>
        <div class="card-body">
            <form action="{{ route('admin.queues.skipToPrevious') }}" method="POST" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-4">
                    <label class="form-label">Pilih Antrian</label>
                    <select name="queue_id" class="form-select" required>
                        <option value="">Pilih No Antrian</option>
                        @foreach ($skippedQueues as $sq)
                            <option value="{{ $sq->id }}">{{ $sq->queue_number }} - {{ $sq->status_label }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Loket</label>
                    <select name="counter_id" class="form-select" required>
                        @foreach ($counters as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-warning w-100">Panggil Antrian Ini</button>
                </div>
            </form>
        </div>
    </div>
@endsection
