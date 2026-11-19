@foreach (['success' => 'success', 'error' => 'danger'] as $estado => $estilo)
    @if (session($seccion.'_'.$estado))
        <div class="alert alert-{{ $estilo }}" role="{{ $estado === 'error' ? 'alert' : 'status' }}">
            {{ session($seccion.'_'.$estado) }}
        </div>
    @endif
@endforeach
