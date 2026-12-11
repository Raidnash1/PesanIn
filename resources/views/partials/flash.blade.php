@foreach (['success' => 'success', 'error' => 'danger', 'danger' => 'danger', 'warning' => 'warning'] as $key => $warna)
    @if (session()->has($key))
        <div class="container pt-3">
            <div class="alert alert-{{ $warna }} mb-0" role="alert">{{ session($key) }}</div>
        </div>
    @endif
@endforeach
