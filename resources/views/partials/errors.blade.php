@if ($errors->any())
    <div class="container pt-3">
        <div class="alert alert-danger mb-0" role="alert">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    </div>
@endif
