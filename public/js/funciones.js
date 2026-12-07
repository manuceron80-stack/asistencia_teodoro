/**
 * Funciones de interfaz del Sistema de control de asistencia.
 * 1) Confirmación de formularios, 2) foco en errores, 3) cierre automático de alertas,
 * 4) pase de lista: guardado por lote con fetch (JSON + token CSRF).
 */
document.addEventListener('DOMContentLoaded', function () {
    var btnMenu = document.getElementById('btnMenu');
    if (btnMenu) {
        btnMenu.addEventListener('click', function () {
            document.getElementById('sidebar').classList.toggle('abierto');
        });
    }

    // Filtrado en cliente según data-formato (la validación real sigue en el servidor).
    var filtros = {
        nombre: function (v) { return v.replace(/[^\p{L} '\-]/gu, ''); },
        alfanum: function (v) { return v.replace(/[^\p{L}\p{N} .\-]/gu, ''); },
        usuario: function (v) { return v.replace(/[^A-Za-z0-9._\-]/g, ''); },
        telefono: function (v) { return v.replace(/\D/g, ''); },
        curp: function (v) { return v.toUpperCase().replace(/[^A-Z0-9]/g, ''); },
        texto: function (v) { return v.replace(/[<>]/g, ''); }
    };
    document.querySelectorAll('input[data-formato], textarea[data-formato]').forEach(function (campo) {
        var filtro = filtros[campo.getAttribute('data-formato')];
        if (!filtro) { return; }
        campo.addEventListener('input', function () {
            var limpio = filtro(campo.value);
            if (limpio !== campo.value) { campo.value = limpio; }
        });
    });

    document.querySelectorAll('form[data-confirm]').forEach(function (formulario) {
        formulario.addEventListener('submit', function (evento) {
            const mensaje = formulario.getAttribute('data-confirm') || '¿Desea continuar con esta acción?';
            if (!window.confirm(mensaje)) {
                evento.preventDefault();
            }
        });
    });

    const primerCampoInvalido = document.querySelector('.is-invalid');
    if (primerCampoInvalido) {
        primerCampoInvalido.focus();
    }

    document.querySelectorAll('.alert[data-auto-dismiss="true"]').forEach(function (alerta) {
        window.setTimeout(function () {
            if (typeof bootstrap !== 'undefined' && bootstrap.Alert) {
                bootstrap.Alert.getOrCreateInstance(alerta).close();
            } else {
                alerta.remove();
            }
        }, 6000);
    });

    iniciarPaseLista();
});

function mostrarMensajePase(tipo, texto) {
    const caja = document.getElementById('mensaje-pase');
    if (!caja) {
        return;
    }
    caja.className = 'alert alert-' + tipo;
    caja.textContent = texto;
    caja.classList.remove('d-none');
    caja.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function iniciarPaseLista() {
    const formulario = document.getElementById('form-pase');
    if (!formulario) {
        return;
    }
    const url = formulario.getAttribute('data-url');
    const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const boton = document.getElementById('btn-guardar-pase');

    // Atajos para marcar todo el grupo con un mismo estado.
    document.querySelectorAll('[data-marcar-todos]').forEach(function (b) {
        b.addEventListener('click', function () {
            const estado = b.getAttribute('data-marcar-todos');
            formulario.querySelectorAll('.fila-pase:not(.fila-bloqueada) input[type=radio][value="' + estado + '"]').forEach(function (r) {
                r.checked = true;
            });
        });
    });

    // Una fila solo se envía si ya existía una captura distinta de "Justificada" o el usuario eligió un estado.
    function armarRegistros() {
        const registros = [];
        formulario.querySelectorAll('.fila-pase:not(.fila-bloqueada)').forEach(function (fila) {
            const marcado = fila.querySelector('input[type=radio]:checked');
            if (marcado) {
                registros.push({
                    idInscripciones: parseInt(fila.getAttribute('data-inscripcion'), 10),
                    estado: marcado.value,
                    observacion: fila.querySelector('input[type=text]').value.trim() || null,
                });
            }
        });
        return registros;
    }

    async function enviar(confirmar) {
        const registros = armarRegistros();
        if (registros.length === 0) {
            mostrarMensajePase('warning', 'Seleccione al menos un estado antes de guardar.');
            return;
        }
        const cuerpo = {
            idGrupos: parseInt(formulario.getAttribute('data-grupo'), 10),
            fecha: formulario.getAttribute('data-fecha'),
            registros: registros,
        };
        if (confirmar) {
            cuerpo.confirmar_cambio_justificada = true;
        }

        boton.disabled = true;
        try {
            const respuesta = await fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token,
                },
                body: JSON.stringify(cuerpo),
            });
            const datos = await respuesta.json().catch(function () { return {}; });

            if (respuesta.ok) {
                const d = datos.datos || {};
                mostrarMensajePase('success', (datos.mensaje || 'Asistencia guardada') +
                    ' (nuevos: ' + (d.creados || 0) + ', actualizados: ' + (d.actualizados || 0) + ').');
                window.setTimeout(function () { window.location.reload(); }, 1200);
                return;
            }
            if (respuesta.status === 409 && datos.errores && datos.errores.requiere_confirmacion) {
                if (window.confirm(datos.mensaje)) {
                    await enviar(true);
                }
                return;
            }
            let texto = datos.mensaje || datos.message || 'No se pudo guardar el pase de lista.';
            if (respuesta.status === 419) {
                texto = 'La sesión expiró. Recargue la página e intente de nuevo.';
            }
            const errores = datos.errores || datos.errors;
            if (errores && typeof errores === 'object') {
                const detalle = Object.values(errores).flat().slice(0, 3).join(' ');
                texto += ' ' + detalle;
            }
            mostrarMensajePase('danger', texto);
        } catch (e) {
            mostrarMensajePase('danger', 'Error de red al guardar. Intente de nuevo.');
        } finally {
            boton.disabled = false;
        }
    }

    formulario.addEventListener('submit', function (evento) {
        evento.preventDefault();
        enviar(false);
    });
}
