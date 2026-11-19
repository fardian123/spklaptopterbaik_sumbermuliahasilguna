<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('code') @yield('title') — SPK Pemilihan Laptop</title>
    <link
        href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;700&family=Space+Grotesk:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/retro-tech.css') }}" rel="stylesheet">
</head>

<body class="retro-auth">
    {{-- Layout mandiri: tidak memakai sesi/CSRF karena error bisa terjadi sebelum sesi dimulai. --}}
    <main class="retro-auth-card">
        <section class="retro-panel">
            <header class="retro-panel-header">
                <span class="retro-dots" aria-hidden="true"><i></i><i></i><i></i></span>
                <h1 class="retro-panel-title">error_{{ $__env->yieldContent('code') }}.log</h1>
            </header>
            <div class="retro-panel-body text-center py-4">
                <div class="retro-error-code">@yield('code')</div>
                <h2 class="h4 mt-2">@yield('title')</h2>
                <p class="text-muted-rt mb-4">@yield('message')</p>
                <a href="{{ url('/') }}" class="btn btn-retro btn-retro-teal">
                    <i class="bi bi-house-door me-1" aria-hidden="true"></i> Kembali ke beranda
                </a>
            </div>
        </section>
    </main>
</body>

</html>