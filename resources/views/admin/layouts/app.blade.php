<!DOCTYPE html>
<html lang="id">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title', 'Admin Panel') - Antrian Online</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
        <style>
            .sidebar {
                min-height: 100vh;
                background: #212529
            }

            .sidebar .nav-link {
                color: rgba(255, 255, 255, .8);
                padding: .75rem 1rem;
                border-radius: .25rem;
                margin: .25rem 0
            }

            .sidebar .nav-link:hover,
            .sidebar .nav-link.active {
                background: rgba(255, 255, 255, .1);
                color: #fff
            }

            .main-content {
                min-height: 100vh;
                background: #f8f9fa
            }

            .card {
                border: none;
                box-shadow: 0 .125rem .25rem rgba(0, 0, 0, .075)
            }

            .stat-card {
                transition: transform .2s
            }

            .stat-card:hover {
                transform: translateY(-2px)
            }
        </style>
        @stack('styles')
    </head>

    <body>
        <div class="container-fluid">
            <div class="row">
                <nav class="col-md-2 d-none d-md-block sidebar py-3">
                    <div class="text-center mb-4">
                        <h4 class="text-white mb-0">Antrian Online</h4>
                        <small class="text-muted">Admin Panel</small>
                    </div>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"
                                href="{{ route('admin.dashboard') }}">
                                <i class="bi bi-speedometer2 me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.queues.*') ? 'active' : '' }}"
                                href="{{ route('admin.queues.index') }}">
                                <i class="bi bi-people me-2"></i>Kelola Antrian
                            </a>
                        </li>
                        <li class="nav-item mt-4">
                            <form action="{{ route('admin.logout') }}" method="POST">
                                @csrf
                                <button type="submit"
                                    class="nav-link text-danger border-0 bg-transparent w-100 text-start">
                                    <i class="bi bi-box-arrow-right me-2"></i>Logout
                                </button>
                            </form>
                        </li>
                    </ul>
                </nav>

                <main class="col-md-10 ms-sm-auto main-content p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2 class="mb-0">@yield('page-title', 'Dashboard')</h2>
                        <span class="text-muted">{{ auth('admin')->user()->name }}</span>
                    </div>

                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show">
                            {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @yield('content')
                </main>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
        <script>
            document.querySelectorAll('form[data-confirm]').forEach(form => {
                form.addEventListener('submit', function(e) {
                    if (!confirm(this.dataset.confirm)) e.preventDefault();
                });
            });
        </script>
        @stack('scripts')
    </body>

</html>
