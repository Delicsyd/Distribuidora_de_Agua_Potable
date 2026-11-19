<div class="row g-3">
    @foreach ([
        'nombres' => ['Nombres', 'text', 'given-name', 255],
        'apellidos' => ['Apellidos', 'text', 'family-name', 255],
        'correo' => ['Correo electrónico', 'email', 'email', 255],
        'telefono' => ['Teléfono', 'tel', 'tel', 10],
    ] as $campo => [$etiqueta, $tipo, $autocompletar, $longitud])
        @php($valor = old($campo, $cliente[$campo] ?? ''))
        <div class="col-sm-6">
            <label class="form-label" for="{{ $campo }}">{{ $etiqueta }} @if ($campo === 'telefono') <span class="text-secondary">(opcional)</span> @endif</label>
            <input @class(['form-control', 'is-invalid' => $errors->has($campo)]) id="{{ $campo }}" name="{{ $campo }}" type="{{ $tipo }}"
                value="{{ is_scalar($valor) ? $valor : '' }}" autocomplete="{{ $autocompletar }}" maxlength="{{ $longitud }}"
                @if ($campo === 'telefono') inputmode="numeric" pattern="[0-9]{10}" title="10 dígitos" @else required @endif>
            @error($campo) <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    @endforeach
</div>
