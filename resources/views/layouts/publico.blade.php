@extends('layouts.base')

@section('contenido')
@php
    $hayLlaves = $campeonato->fases()->where('tipo', 'eliminatoria')->exists();

    $pestanas = [
        ['texto' => 'Partidos', 'url' => route('publico.partidos', $campeonato->slug), 'activa' => request()->routeIs('publico.campeonato', 'publico.partidos', 'publico.partido')],
        ['texto' => 'Tabla', 'url' => route('publico.tabla', $campeonato->slug), 'activa' => request()->routeIs('publico.tabla')],
    ];

    if ($hayLlaves) {
        $pestanas[] = ['texto' => 'Llaves', 'url' => route('publico.llaves', $campeonato->slug), 'activa' => request()->routeIs('publico.llaves')];
    }

    $pestanas[] = ['texto' => 'Goleadores', 'url' => route('publico.goleadores', $campeonato->slug), 'activa' => request()->routeIs('publico.goleadores')];
    $pestanas[] = ['texto' => 'Equipos', 'url' => route('publico.equipos', $campeonato->slug), 'activa' => request()->routeIs('publico.equipos', 'publico.equipo')];
@endphp

<header class="bg-green-800 text-white p-4">
    <p class="text-xs uppercase tracking-wide text-green-100">Campeonato</p>
    <a href="{{ route('publico.campeonato', $campeonato->slug) }}" class="text-2xl font-bold">{{ $campeonato->nombre }}</a>
</header>

<nav id="menu" aria-label="Secciones" class="sticky top-0 z-10 flex border-b border-gray-300 bg-white">
    @foreach ($pestanas as $p)
        <a href="{{ $p['url'] }}"
           @if ($p['activa']) aria-current="page" @endif
           class="flex-1 border-b-4 px-1 py-3 text-center text-xs font-semibold sm:text-sm {{ $p['activa'] ? 'border-green-800 bg-green-50 text-green-900' : 'border-transparent text-gray-700' }}">
            {{ $p['texto'] }}
        </a>
    @endforeach
</nav>

<p id="actualizado" class="max-w-2xl mx-auto px-4 pt-2 text-xs text-gray-600">Esta pantalla se actualiza sola cada 45 segundos.</p>

<main class="p-4 pb-8 max-w-2xl mx-auto space-y-3">
    @yield('publico')
</main>

<script>
(function () {
    var INTERVALO = 45000; // milisegundos: 45 segundos
    var main = document.querySelector('main');
    var menu = document.getElementById('menu');
    var aviso = document.getElementById('actualizado');
    var ultimo = Date.now();
    var enCurso = false;

    function hora() {
        return new Date().toLocaleTimeString('es-EC', { hour: '2-digit', minute: '2-digit' });
    }

    function actualizar() {
        if (enCurso || document.hidden || !main) {
            return;
        }
        enCurso = true;

        fetch(window.location.href, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            cache: 'no-store',
            credentials: 'same-origin'
        })
            .then(function (respuesta) {
                if (!respuesta.ok) {
                    throw new Error('Respuesta ' + respuesta.status);
                }
                return respuesta.text();
            })
            .then(function (html) {
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var nuevo = doc.querySelector('main');
                var menuNuevo = doc.getElementById('menu');

                // El menú se actualiza para que aparezca "Llaves" cuando ya existan.
                if (menu && menuNuevo && menuNuevo.innerHTML !== menu.innerHTML) {
                    menu.innerHTML = menuNuevo.innerHTML;
                }

                if (nuevo && nuevo.innerHTML !== main.innerHTML) {
                    // Guardamos la posición de las filas que se deslizan (los días) para no perderla.
                    var posiciones = Array.prototype.map.call(
                        main.querySelectorAll('.overflow-x-auto'),
                        function (el) { return el.scrollLeft; }
                    );

                    main.innerHTML = nuevo.innerHTML;

                    main.querySelectorAll('.overflow-x-auto').forEach(function (el, i) {
                        if (posiciones[i] !== undefined) {
                            el.scrollLeft = posiciones[i];
                        }
                    });
                }

                ultimo = Date.now();
                if (aviso) {
                    aviso.textContent = 'Actualizado a las ' + hora() + '. Se actualiza solo cada 45 segundos.';
                }
            })
            .catch(function () {
                // Sin conexión o error del servidor: se deja lo que ya se ve y se reintenta después.
            })
            .then(function () {
                enCurso = false;
            });
    }

    setInterval(actualizar, INTERVALO);

    document.addEventListener('visibilitychange', function () {
        if (!document.hidden && Date.now() - ultimo > INTERVALO) {
            actualizar();
        }
    });
})();
</script>
@endsection