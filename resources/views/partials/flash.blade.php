@if(session('status'))
    <div class="alert alert-success" role="status">
        <div class="alert-body">{{ session('status') }}</div>
    </div>
@endif

@foreach(['flash_success' => 'success', 'flash_warning' => 'warning', 'flash_danger' => 'error'] as $key => $type)
    @if(session($key))
        <div class="alert alert-{{ $type }}" role="{{ $type === 'success' ? 'status' : 'alert' }}">
            <div class="alert-body">{{ session($key) }}</div>
        </div>
    @endif
@endforeach

@if($errors->any() && ! $__env->hasSection('own-errors'))
    <div class="alert alert-error" role="alert">
        <div class="alert-body">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    </div>
@endif
