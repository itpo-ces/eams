<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'Electronic Assessment Management System') }}</title>

    <link rel="shortcut icon" href="{{ asset('images/logo.jpg') }}">

    <!-- Google Font -->
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

    <!-- Bootstrap 4 CSS (explicit) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">

    <!-- AdminLTE CSS (depends on Bootstrap, so load after) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/admin-lte/3.1.0/css/adminlte.min.css">

    <!-- Toastr (optional) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/css/toastr.min.css">

    <!-- SweetAlert2 (optional) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

    <style>
        body {
            background-color: #343a40;
        }

        .assessment-box {
            max-width: 500px;
            margin: auto;
        }

        .btn-primary:hover {
            background-color: #0056b3;
            border-color: #004085;
        }
    </style>
</head>

<body class="d-flex flex-column min-vh-100 justify-content-center align-items-center">

    <!-- Header -->
    <header class="w-100 text-end p-3">
        @if (Route::has('login'))
            @auth
                <a href="{{ url('/dashboard') }}" class="btn btn-outline-dark btn-sm">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="btn btn-outline-dark btn-sm">Log in</a>
                @if (Route::has('register'))
                    <a href="{{ route('register') }}" class="btn btn-dark btn-sm">Register</a>
                @endif
            @endauth
        @endif
    </header>

    <!-- Main Content -->
    <main class="assessment-box bg-white p-5 shadow rounded">
        <div class="text-center mb-4">
            <img src="{{ asset('images/logo.jpg') }}" alt="Logo" class="img-fluid mb-3" style="max-width: 150px;">
        </div>
        <h1 class="h3 mb-3 text-center">Welcome to the <br>Electronic Assessment System</h1>
        <p class="text-muted text-center">This assessment will test your knowledge of the course content.</p>
        <div class="text-center mt-4">
            <a href="{{ route('exam.start') }}" class="btn btn-primary btn-lg">Start Assessment</a>
        </div>
        <div class="text-center mt-3">
            <button type="button" class="btn btn-outline-secondary" id="downloadResultBtn">
                <i class="fas fa-download"></i> Download Your Result
            </button>
        </div>
    </main>

    <!-- Modal -->
    <div class="modal fade" id="downloadModal" tabindex="-1" role="dialog" aria-labelledby="downloadModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form action="{{ route('result.download.by.token') }}" method="POST" target="_blank">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="downloadModalLabel">Download Exam Result</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="tokenInput">Enter your examination token</label>
                            <input type="text" class="form-control" id="tokenInput" name="token"
                                placeholder="e.g. ABC123" required>
                            <small class="form-text text-muted">The token you received before starting the exam.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-file-pdf"></i> Download PDF
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="text-muted mt-auto p-3 small text-center">
        &copy; {{ date('Y') }} Electronic Assessment System
    </footer>

    <!-- ========== REQUIRED SCRIPTS ========== -->
    <!-- jQuery first -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>

    <!-- Bootstrap 4 JS bundle (includes Popper + Bootstrap plugins) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

    <!-- AdminLTE JS (depends on Bootstrap, load after) -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/admin-lte/3.1.0/js/adminlte.min.js"></script>

    <!-- Toastr & SweetAlert (optional) -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/js/toastr.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $(document).ready(function() {
            @if (session('success'))
                Swal.fire({
                    icon: 'success',
                    title: 'Success',
                    text: "{{ session('success') }}"
                });
            @endif
            @if (session('error'))
                Swal.fire({
                    icon: 'info',
                    title: 'Admin Notice',
                    text: "{{ session('error') }}"
                });
            @endif

            // Open the modal using Bootstrap's native API (no jQuery dependency)
            $('#downloadResultBtn').on('click', function(e) {
                e.preventDefault();
                var modal = new bootstrap.Modal(document.getElementById('downloadModal'));
                modal.show();
            });
        });
    </script>

</body>

</html>
