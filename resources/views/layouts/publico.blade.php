@extends('layouts.base')

@section('contenido')
<header class="bg-green-800 text-white p-4">
    <p class="text-xs uppercase tracking-wide text-green-100">Campeonato</p>
    <a href="{{ route('publico.campeonato', $campeonato->slug) }}" class="text-2xl font-bold">{{ $campeonato->nombre }}</a>
</header>
<p id="actualizado" class="max-w-2xl mx-auto px-4 pt-2 text-xs text-gray-600">Esta pantalla se actualiza sola cada 45 segundos.</p>

<main class="p-4 pb-28 max-w-2xl mx-auto space-y-3">
    @yield('publico')
</main>

<nav aria-label="Secciones" class="fixed bottom-0 inset-x-0 bg-white border-t border-gray-300 flex">
    <a href="{{ route('publico.campeonato', $campeonato->slug) }}"
       @if (request()->routeIs('publico.campeonato', 'publico.equipo')) aria-current="page" @endif
       class="flex-1 text-center py-4 px-1 text-xs sm:text-sm font-semibold {{ request()->routeIs('publico.campeonato', 'publico.equipo') ? 'bg-green-100 text-green-900' : 'text-gray-700' }}">
        Equipos
    </a>
    <a href="{{ route('publico.partidos', $campeonato->slug) }}"
       @if (request()->routeIs('publico.partidos', 'publico.partido')) aria-current="page" @endif
       class="flex-1 text-center py-4 px-1 text-xs sm:text-sm font-semibold {{ request()->routeIs('publico.partidos', 'publico.partido') ? 'bg-green-100 text-green-900' : 'text-gray-700' }}">
        Partidos
    </a>
    <a href="{{ route('publico.tabla', $campeonato->slug) }}"
       @if (request()->routeIs('publico.tabla')) aria-current="page" @endif
       class="flex-1 text-center py-4 px-1 text-xs sm:text-sm font-semibold {{ request()->routeIs('publico.tabla') ? 'bg-green-100 text-green-900' : 'text-gray-700' }}">
        Tabla
    </a>
    <a href="{{ route('publico.llaves', $campeonato->slug) }}"
       @if (request()->routeIs('publico.llaves')) aria-current="page" @endif
       class="flex-1 text-center py-4 px-1 text-xs sm:text-sm font-semibold {{ request()->routeIs('publico.llaves') ? 'bg-green-100 text-green-900' : 'text-gray-700' }}">
        Llaves
    </a>
    <a href="{{ route('publico.goleadores', $campeonato->slug) }}"
       @if (request()->routeIs('publico.goleadores')) aria-current="page" @endif
       class="flex-1 text-center py-4 px-1 text-xs sm:text-sm font-semibold {{ request()->routeIs('publico.goleadores') ? 'bg-green-100 text-green-900' : 'text-gray-700' }}">
        Goleadores
    </a>
</nav>
<script>
(function () {
    var INTERVALO = 45000; // milisegundos: 45 segundos
    var main = document.querySelector('main');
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
                var nuevo = new DOMParser().parseFromString(html, 'text/html').querySelector('main');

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