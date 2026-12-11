@if (session('success') || session('error') || session('warning') || session('info'))
    <div class="flash-stack">
        @foreach (['success', 'error', 'warning', 'info'] as $type)
            @if (session($type))
                <div class="flash {{ $type }}" role="alert">
                    <i class="bi {{ $type === 'success' ? 'bi-check-circle-fill' : ($type === 'error' ? 'bi-x-circle-fill' : ($type === 'warning' ? 'bi-exclamation-triangle-fill' : 'bi-info-circle-fill')) }}"></i>
                    <div class="flash-body">{{ session($type) }}</div>
                    <button type="button" class="btn-close" aria-label="Close"></button>
                </div>
            @endif
        @endforeach
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger d-flex gap-2 align-items-start mb-3" role="alert" style="border-radius:10px;font-size:.82rem">
        <i class="bi bi-exclamation-octagon-fill mt-1"></i>
        <div>
            <strong>Please correct the following:</strong>
            <ul class="mb-0 mt-1 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
