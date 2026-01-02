@extends('admin.layouts.app')
@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card stat-card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title mb-0">Total Hari Ini</h6>
                            <h2 class="mb-0">{{ $stats['total_today'] }}</h2>
                        </div>
                        <i class="bi bi-calendar-check fs-1 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card bg-warning text-dark">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title mb-0">Menunggu</h6>
                            <h2 class="mb-0">{{ $stats['waiting'] }}</h2>
                        </div>
                        <i class="bi bi-hourglass-split fs-1 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title mb-0">Dilayani</h6>
                            <h2 class="mb-0">{{ $stats['serving'] }}</h2>
                        </div>
                        <i class="bi bi-person-check fs-1 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title mb-0">Selesai</h6>
                            <h2 class="mb-0">{{ $stats['completed'] }}</h2>
                        </div>
                        <i class="bi bi-check-circle fs-1 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Antrian Saat Ini</h5>
                </div>
                <div class="card-body">
                    @if ($currentQueue)
                        <div class="text-center py-4">
                            <h1 class="display-1 fw-bold text-primary">{{ $currentQueue->queue_number }}</h1>
                            <p class="lead mb-2">{{ $currentQueue->serviceCategory->name ?? '-' }}</p>
                            <span
                                class="badge bg-{{ $currentQueue->status_badge }} fs-6">{{ $currentQueue->status_label }}</span>
                            @if ($currentQueue->counter)
                                <p class="mt-3 mb-0"><strong>Loket:</strong> {{ $currentQueue->counter->name }}</p>
                            @endif
                        </div>
                    @else
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-inbox fs-1"></i>
                            <p class="mt-2">Tidak ada antrian aktif</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Antrian Berikutnya</h5>
                </div>
                <div class="card-body">
                    @if ($nextQueues->count() > 0)
                        <ul class="list-group list-group-flush">
                            @foreach ($nextQueues as $queue)
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span><strong>{{ $queue->queue_number }}</strong> -
                                        {{ $queue->serviceCategory->name ?? '-' }}</span>
                                    <span class="badge bg-{{ $queue->status_badge }}">{{ $queue->status_label }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-list-check fs-1"></i>
                            <p class="mt-2">Tidak ada antrian menunggu</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
