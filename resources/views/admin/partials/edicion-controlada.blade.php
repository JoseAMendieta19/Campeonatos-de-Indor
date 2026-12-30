<script>
(function () {
    document.querySelectorAll('form[data-edicion-controlada]').forEach(function (form) {
        var campos = Array.prototype.filter.call(form.elements, function (el) {
            return el.name && ['hidden', 'submit', 'button'].indexOf(el.type) === -1;
        });
        var btnEditar = form.querySelector('[data-accion="editar"]');
        var btnGuardar = form.querySelector('[data-accion="guardar"]');
        var btnCancelar = form.querySelector('[data-accion="cancelar"]');
        var estado = form.querySelector('[data-estado-edicion]');
        var mensaje = form.querySelector('[data-mensaje-global]');
        var textoGuardar = btnGuardar.textContent;
        var copia = null;
        var guardando = false;

        function leer() {
            var valores = {};
            campos.forEach(function (el) {
                valores[el.name] = el.type === 'checkbox' ? el.checked : el.value;
            });
            return valores;
        }

        function escribir(valores) {
            campos.forEach(function (el) {
                if (!(el.name in valores)) { return; }
                if (el.type === 'checkbox') { el.checked = !!valores[el.name]; } else { el.value = valores[el.name]; }
            });
        }

        function limpiarErrores() {
            form.querySelectorAll('[data-error-para]').forEach(function (p) { p.textContent = ''; });
            campos.forEach(function (el) { el.removeAttribute('aria-invalid'); });
        }

        function avisar(texto, esError) {
            if (!texto) {
                mensaje.hidden = true;
                mensaje.textContent = '';
                return;
            }
            mensaje.textContent = texto;
            mensaje.setAttribute('role', esError ? 'alert' : 'status');
            mensaje.className = esError
                ? 'rounded-lg border border-red-700 bg-red-100 p-3 text-sm'
                : 'rounded-lg border border-green-800 bg-green-100 p-3 text-sm';
            mensaje.hidden = false;
        }

        function mostrarEstado(texto, clases) {
            estado.textContent = texto;
            estado.className = 'rounded-lg px-3 py-2 text-sm font-semibold ' + clases;
            estado.hidden = false;
        }

        function bloquear() {
            campos.forEach(function (el) { el.disabled = true; });
            btnEditar.hidden = false;
            btnGuardar.hidden = true;
            btnCancelar.hidden = true;
            form.dataset.modo = 'bloqueado';
            mostrarEstado('Solo lectura: pulsa Editar para cambiar los datos.', 'bg-gray-100 text-gray-700');
        }

        function habilitar() {
            campos.forEach(function (el) { el.disabled = false; });
            btnEditar.hidden = true;
            btnGuardar.hidden = false;
            btnCancelar.hidden = false;
            form.dataset.modo = 'edicion';
            mostrarEstado('Editando: guarda o cancela los cambios.', 'bg-orange-100 text-orange-900');
        }

        btnEditar.addEventListener('click', function () {
            copia = leer();
            limpiarErrores();
            avisar('');
            habilitar();
            if (campos[0]) { campos[0].focus(); }
        });

        btnCancelar.addEventListener('click', function (e) {
            if (form.dataset.modo !== 'edicion' || form.dataset.nuevo === '1') { return; }
            e.preventDefault();
            if (guardando) { return; }
            escribir(copia);
            limpiarErrores();
            avisar('');
            bloquear();
        });

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (form.dataset.modo !== 'edicion' || guardando) { return; }

            guardando = true;
            limpiarErrores();
            avisar('');
            btnGuardar.disabled = true;
            btnGuardar.textContent = 'Guardando…';

            fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            })
                .then(function (respuesta) {
                    return respuesta.json().catch(function () { return {}; }).then(function (datos) {
                        return { respuesta: respuesta, datos: datos };
                    });
                })
                .then(function (x) {
                    if (x.respuesta.ok) {
                        if (x.datos.valores) { escribir(x.datos.valores); }
                        copia = leer();
                        var textos = x.datos.actualizar || {};
                        if (x.datos.nombre !== undefined) { textos.nombre = x.datos.nombre; }
                        Object.keys(textos).forEach(function (clave) {
                            document.querySelectorAll('[data-actualizar="' + clave + '"]').forEach(function (el) {
                                el.textContent = textos[clave];
                            });
                        });
                        form.dataset.nuevo = '0';
                        bloquear();
                        avisar(x.datos.mensaje || 'Cambios guardados.', false);
                    } else if (x.respuesta.status === 422) {
                        var errores = x.datos.errors || {};
                        var primero = null;
                        Object.keys(errores).forEach(function (campo) {
                            var p = form.querySelector('[data-error-para="' + campo + '"]');
                            var el = form.elements[campo];
                            if (p) { p.textContent = errores[campo][0]; }
                            if (el) { el.setAttribute('aria-invalid', 'true'); if (!primero) { primero = el; } }
                        });
                        avisar('No se guardó. Revisa los campos marcados.', true);
                        if (primero) { primero.focus(); }
                    } else if (x.respuesta.status === 419 || x.respuesta.status === 401) {
                        avisar('Tu sesión expiró. Copia lo que escribiste, recarga la página e ingresa de nuevo.', true);
                    } else {
                        avisar('No se pudo guardar (error ' + x.respuesta.status + '). Tus datos siguen aquí: inténtalo de nuevo.', true);
                    }
                })
                .catch(function () {
                    avisar('No hay conexión con el servidor. Tus datos siguen aquí: inténtalo de nuevo.', true);
                })
                .then(function () {
                    guardando = false;
                    btnGuardar.disabled = false;
                    btnGuardar.textContent = textoGuardar;
                });
        });
        // Botones que rellenan los campos (por ejemplo "Usar la recomendación"): abren la edición si hacía falta.
        document.querySelectorAll('[data-rellenar]').forEach(function (boton) {
            boton.addEventListener('click', function () {
                if (form.dataset.modo !== 'edicion') { btnEditar.click(); }
                escribir(JSON.parse(boton.dataset.rellenar));
            });
        });

        // Estado inicial que manda el servidor: bloqueado si el registro ya existe.
        copia = leer();
        if (form.dataset.inicio === 'bloqueado') { bloquear(); } else { habilitar(); }
    });
})();
</script>