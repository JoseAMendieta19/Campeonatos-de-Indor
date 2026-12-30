@csrf

@if ($controlada ?? false)
    <p data-estado-edicion hidden class="rounded-lg px-3 py-2 text-sm font-semibold"></p>
    <div data-mensaje-global hidden aria-live="polite"></div>
@endif

<div>
    <label for="nombre" class="block text-sm font-medium">Nombre del campeonato</label>
    <input id="nombre" name="nombre" type="text" maxlength="100" required
           value="{{ old('nombre', $campeonato->nombre) }}"
           class="mt-1 w-full rounded-lg border border-gray-300 p-3 disabled:bg-gray-100 disabled:text-gray-700">
    <p data-error-para="nombre" class="mt-1 text-sm text-red-700 empty:hidden">@error('nombre'){{ $message }}@enderror</p>
</div>

@if ($campeonato->exists)
    <div>
        <label class="block text-sm font-medium">Enlace público (no cambia)</label>
        <p class="mt-1 rounded-lg bg-gray-100 p-3 text-gray-700">/c/{{ $campeonato->slug }}</p>
    </div>
@endif

<div class="grid grid-cols-2 gap-3">
    <div>
        <label for="precio_amarilla" class="block text-sm font-medium">Tarjeta amarilla ($)</label>
        <input id="precio_amarilla" name="precio_amarilla" type="number" step="0.01" min="0" required
               value="{{ old('precio_amarilla', $campeonato->precio_amarilla) }}"
               class="mt-1 w-full rounded-lg border border-gray-300 p-3 disabled:bg-gray-100 disabled:text-gray-700">
        <p data-error-para="precio_amarilla" class="mt-1 text-sm text-red-700 empty:hidden">@error('precio_amarilla'){{ $message }}@enderror</p>
    </div>
    <div>
        <label for="precio_roja" class="block text-sm font-medium">Tarjeta roja ($)</label>
        <input id="precio_roja" name="precio_roja" type="number" step="0.01" min="0" required
               value="{{ old('precio_roja', $campeonato->precio_roja) }}"
               class="mt-1 w-full rounded-lg border border-gray-300 p-3 disabled:bg-gray-100 disabled:text-gray-700">
        <p data-error-para="precio_roja" class="mt-1 text-sm text-red-700 empty:hidden">@error('precio_roja'){{ $message }}@enderror</p>
    </div>
</div>

<div>
    <label for="valor_inscripcion" class="block text-sm font-medium">Valor de la inscripción por equipo ($)</label>
    <input id="valor_inscripcion" name="valor_inscripcion" type="number" step="0.01" min="0" required
           value="{{ old('valor_inscripcion', $campeonato->valor_inscripcion) }}"
           class="mt-1 w-full rounded-lg border border-gray-300 p-3 disabled:bg-gray-100 disabled:text-gray-700">
    <p class="mt-1 text-xs text-gray-600">
        @if ($campeonato->exists)
            Es igual para todos los equipos. Si lo cambias, se recalcula lo que debe cada equipo. No puede ser menor a lo que algún equipo ya pagó.
        @else
            Es igual para todos los equipos. Podrás cambiarlo después.
        @endif
    </p>
    <p data-error-para="valor_inscripcion" class="mt-1 text-sm text-red-700 empty:hidden">@error('valor_inscripcion'){{ $message }}@enderror</p>
</div>

<div class="flex flex-wrap gap-3">
    @if ($controlada ?? false)
        <button type="button" data-accion="editar" hidden class="rounded-lg bg-orange-700 text-white px-5 py-3 font-semibold">Editar</button>
    @endif

    <button type="submit" data-accion="guardar" class="rounded-lg bg-green-800 text-white px-5 py-3 font-semibold disabled:opacity-60">Guardar</button>

    <a href="{{ $campeonato->exists ? route('admin.campeonatos.show', $campeonato) : route('admin.campeonatos.index') }}"
       data-accion="cancelar"
       class="rounded-lg border border-gray-400 px-5 py-3 font-semibold">Cancelar</a>
</div>