@if (session('status'))
    <div class="retro-alert retro-alert-success" role="status">
        <i class="bi bi-check2-square" aria-hidden="true"></i>
        <div>{{ session('status') }}</div>
    </div>
@endif

@if (session('warning'))
    <div class="retro-alert retro-alert-warning" role="status">
        <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
        <div>{{ session('warning') }}</div>
    </div>
@endif

@if (session('error'))
    <div class="retro-alert retro-alert-danger" role="alert">
        <i class="bi bi-exclamation-octagon" aria-hidden="true"></i>
        <div>{{ session('error') }}</div>
    </div>
@endif