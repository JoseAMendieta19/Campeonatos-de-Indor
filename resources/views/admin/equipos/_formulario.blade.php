@csrf

<div>
    <label for="nombre" class="block text-sm font-medium">Nombre del equipo</label>
    <input id="nombre" name="nombre" type="text" maxlength="80" required
           value="{{ old('nombre', $equipo->nombre) }}"
           class="mt-1 w-full rounded-lg border border-gray-300 p-3">
    @error('nombre') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
</div>

<div>
    <label for="escudo" class="block text-sm font-medium">Escudo del equipo (opcional)</label>
    @if ($equipo->url_escudo)
        <div class="mt-1 flex items-center gap-3">
            <img src="{{ $equipo->url_escudo }}" alt="Escudo actual de {{ $equipo->nombre }}" class="h-16 w-16 rounded-full bg-gray-100 object-cover">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="quitar_escudo" value="1" class="h-5 w-5">
                Quitar el escudo
            </label>
        </div>
        <p class="mt-1 text-xs text-gray-600">Para cambiarlo, elige otra imagen.</p>
    @endif
    <input id="escudo" name="escudo" type="file" accept="image/jpeg,image/png,image/webp"
           class="mt-1 w-full rounded-lg border border-gray-300 bg-white p-3 text-sm">
    <p class="mt-1 text-xs text-gray-600">JPG, PNG o WEBP, máximo 2 MB. Si el equipo no tiene escudo, déjalo vacío.</p>
    @error('escudo') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
</div>

<div>
    <label for="dt_nombre" class="block text-sm font-medium">Nombre del DT</label>
    <input id="dt_nombre" name="dt_nombre" type="text" maxlength="100" required
           value="{{ old('dt_nombre', $equipo->dt_nombre) }}"
           class="mt-1 w-full rounded-lg border border-gray-300 p-3">
    @error('dt_nombre') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
</div>

<div>
    <label for="dt_fecha_nacimiento" class="block text-sm font-medium">Fecha de nacimiento del DT</label>
    <input id="dt_fecha_nacimiento" name="dt_fecha_nacimiento" type="date" required
           max="{{ now()->subYears(15)->format('Y-m-d') }}"
           value="{{ old('dt_fecha_nacimiento', $equipo->dt_fecha_nacimiento?->format('Y-m-d')) }}"
           class="mt-1 w-full rounded-lg border border-gray-300 p-3">
    @if ($equipo->dt_fecha_nacimiento)
        <p class="mt-1 text-xs text-gray-600">Edad actual: {{ $equipo->dt_edad }} años</p>
    @endif
    @error('dt_fecha_nacimiento') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
</div>

<div>
    <label for="dt_foto" class="block text-sm font-medium">Foto del DT (opcional)</label>
    @if ($equipo->url_dt_foto)
        <div class="mt-1 flex items-center gap-3">
            <img src="{{ $equipo->url_dt_foto }}" alt="Foto actual del DT {{ $equipo->dt_nombre }}" class="h-16 w-16 rounded-full bg-gray-100 object-cover">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="quitar_dt_foto" value="1" class="h-5 w-5">
                Quitar la foto
            </label>
        </div>
        <p class="mt-1 text-xs text-gray-600">Para cambiarla, elige otra imagen.</p>
    @endif
    <input id="dt_foto" name="dt_foto" type="file" accept="image/jpeg,image/png,image/webp"
           class="mt-1 w-full rounded-lg border border-gray-300 bg-white p-3 text-sm">
    <p class="mt-1 text-xs text-gray-600">JPG, PNG o WEBP, máximo 2 MB.</p>
    @error('dt_foto') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
</div>

<div id="bloque-pago" data-costo="{{ number_format((float) $campeonato->valor_inscripcion, 2, '.', '') }}">
    <p class="block text-sm font-medium">Inscripción</p>
    <p class="mt-1 rounded-lg bg-gray-100 p-3 text-gray-700">
        Cuesta ${{ number_format($campeonato->valor_inscripcion, 2) }}
        <span class="block text-xs">Igual para todos los equipos. Se cambia en la edición del campeonato.</span>
    </p>

    <label for="valor_pagado" class="mt-3 block text-sm font-medium">Cuánto pagó el equipo ($)</label>
    <div class="mt-1 flex gap-2">
        <input id="valor_pagado" name="valor_pagado" type="number" step="0.01" min="0"
               max="{{ number_format((float) $campeonato->valor_inscripcion, 2, '.', '') }}" inputmode="decimal"
               value="{{ old('valor_pagado', $equipo->valor_pagado ?? 0) }}"
               class="w-full rounded-lg border border-gray-300 p-3">
        <button type="button" id="pagar-completo" class="shrink-0 whitespace-nowrap rounded-lg border border-green-800 px-4 py-3 text-sm font-semibold text-green-800">Pagó todo</button>
    </div>
    <p id="estado-pago" aria-live="polite" class="mt-1 text-sm font-semibold"></p>
    @error('valor_pagado') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
</div>

<div>
    <label for="desempate" class="block text-sm font-medium">Orden de desempate (opcional)</label>
    <input id="desempate" name="desempate" type="number" min="1" max="99" inputmode="numeric"
           value="{{ old('desempate', $equipo->desempate) }}"
           class="mt-1 w-full rounded-lg border border-gray-300 p-3">
    <p class="mt-1 text-xs text-gray-600">Solo se usa si dos equipos quedan empatados en puntos, diferencia y goles a favor. Sale primero el número más bajo.</p>
    @error('desempate') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
</div>

<div class="flex gap-3">
    <button type="submit" class="rounded-lg bg-green-800 text-white px-5 py-3 font-semibold">Guardar</button>
    <a href="{{ route('admin.equipos.index', $campeonato) }}" class="rounded-lg border border-gray-400 px-5 py-3 font-semibold">Cancelar</a>
</div>

<script>
(function () {
    var bloque = document.getElementById('bloque-pago');
    var campo = document.getElementById('valor_pagado');
    var estado = document.getElementById('estado-pago');
    var boton = document.getElementById('pagar-completo');
    var costo = Math.round(parseFloat(bloque.dataset.costo) * 100);

    function dinero(centavos) {
        return '$' + (centavos / 100).toFixed(2);
    }

    function actualizar() {
        var texto = campo.value.trim();
        var pagado = texto === '' ? 0 : Math.round(parseFloat(texto) * 100);

        if (isNaN(pagado) || pagado < 0) {
            campo.setCustomValidity('Escribe un valor válido.');
            campo.setAttribute('aria-invalid', 'true');
            estado.textContent = 'Escribe un valor válido.';
            return;
        }

        if (pagado > costo) {
            var mensaje = 'No puede pagar más de lo que cuesta la inscripción (' + dinero(costo) + ').';
            campo.setCustomValidity(mensaje);
            campo.setAttribute('aria-invalid', 'true');
            estado.textContent = mensaje;
            return;
        }

        campo.setCustomValidity('');
        campo.removeAttribute('aria-invalid');

        if (costo === 0) {
            estado.textContent = 'La inscripción no tiene costo.';
        } else if (pagado === costo) {
            estado.textContent = 'Pagó la inscripción completa.';
        } else if (pagado === 0) {
            estado.textContent = 'Todavía no pagó. Debe ' + dinero(costo) + '.';
        } else {
            estado.textContent = 'Pagó ' + dinero(pagado) + ' y debe ' + dinero(costo - pagado) + '.';
        }
    }

    campo.addEventListener('input', actualizar);

    boton.addEventListener('click', function () {
        campo.value = (costo / 100).toFixed(2);
        actualizar();
        campo.focus();
    });

    actualizar();
})();
</script>