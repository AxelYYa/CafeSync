const moneda = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });

/**
 * Punto de venta con orden abierta (Sprint 5A, B-54). El navegador solo arma la personalización: el servidor valida,
 * calcula el precio, guarda cada renglón y devuelve el panel de la orden ya actualizado.
 */
export function iniciarPos(raiz) {
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const panel = raiz.querySelector('[data-panel-orden]');
    const dialogo = document.querySelector('[data-dialogo-personalizar]');
    const contenido = dialogo.querySelector('[data-contenido-personalizar]');
    const aviso = document.querySelector('[data-aviso-pos]');

    const pedir = async (url, { metodo = 'GET', cuerpo = null, html = false } = {}) => {
        const respuesta = await fetch(url, {
            method: metodo,
            headers: { Accept: html ? 'text/html' : 'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' },
            body: cuerpo,
        });

        if (html) {
            if (!respuesta.ok) {
                throw new Error('No se pudo cargar el producto.');
            }

            return respuesta.text();
        }

        const datos = await respuesta.json().catch(() => ({}));

        if (!respuesta.ok) {
            throw new Error(datos.message ?? 'No se pudo completar la acción. Intenta de nuevo.');
        }

        return datos;
    };

    const avisar = (mensaje, error = false) => {
        if (!aviso || !mensaje) {
            return;
        }

        aviso.textContent = mensaje;
        aviso.className = `rounded-xl px-4 py-2 text-sm font-semibold ${error ? 'bg-red-50 text-red-800' : 'bg-emerald-50 text-emerald-800'}`;
        aviso.hidden = false;
        clearTimeout(aviso.temporizador);
        aviso.temporizador = setTimeout(() => (aviso.hidden = true), error ? 6000 : 3000);
    };

    const tarjetaOrden = () => panel.querySelector('[data-orden]');
    const idOrden = () => tarjetaOrden()?.dataset.orden || null;
    const canalElegido = () => panel.querySelector('[data-canal]:checked')?.value ?? 'mostrador';

    const pintarPanel = (datos) => {
        panel.innerHTML = datos.html;
        avisar(datos.mensaje);
    };

    const asegurarOrden = async () => {
        if (idOrden()) {
            return idOrden();
        }

        const cuerpo = new FormData();
        cuerpo.append('canal_origen', canalElegido());
        pintarPanel(await pedir(raiz.dataset.urlAbrir, { metodo: 'POST', cuerpo }));

        return idOrden();
    };

    // Catálogo: pestañas por categoría y búsqueda por nombre.
    raiz.querySelectorAll('[data-pestana]').forEach((pestana) => pestana.addEventListener('click', () => {
        raiz.querySelectorAll('[data-pestana]').forEach((otra) => otra.setAttribute('aria-selected', String(otra === pestana)));
        raiz.querySelectorAll('[data-panel-categoria]').forEach((seccion) => (seccion.hidden = seccion.dataset.panelCategoria !== pestana.dataset.pestana));
    }));

    raiz.querySelector('[data-buscar-producto]')?.addEventListener('input', (evento) => {
        const texto = normalizar(evento.target.value);
        raiz.querySelectorAll('[data-panel-categoria]').forEach((seccion) => {
            if (texto) {
                seccion.hidden = false;
            } else {
                seccion.hidden = seccion.dataset.panelCategoria !== raiz.querySelector('[data-pestana][aria-selected="true"]')?.dataset.pestana;
            }
        });
        raiz.querySelectorAll('[data-producto]').forEach((boton) => (boton.hidden = texto !== '' && !normalizar(boton.dataset.nombre).includes(texto)));
        raiz.querySelectorAll('[data-seccion]').forEach((seccion) => (seccion.hidden = ![...seccion.querySelectorAll('[data-producto]')].some((boton) => !boton.hidden)));
    });

    // Personalización en un diálogo dentro del POS.
    const abrirPersonalizacion = async (url, urlGuardar = null) => {
        try {
            contenido.innerHTML = await pedir(url, { html: true });
        } catch (error) {
            avisar(error.message, true);

            return;
        }

        const formulario = contenido.querySelector('[data-form-renglon]');
        formulario.dataset.urlGuardar = urlGuardar ?? '';
        iniciarFormulario(formulario);
        dialogo.showModal();
    };

    raiz.querySelectorAll('[data-producto]').forEach((boton) => boton.addEventListener('click', () => abrirPersonalizacion(boton.dataset.urlPersonalizar)));

    const iniciarFormulario = (formulario) => {
        const precio = formulario.querySelector('[data-precio-renglon]');
        const error = formulario.querySelector('[data-error-renglon]');
        const guardar = formulario.querySelector('[data-guardar-renglon]');
        let consulta = 0;

        const mostrarError = (mensaje) => {
            error.textContent = mensaje ?? '';
            error.classList.toggle('hidden', !mensaje);
        };

        const calcular = async () => {
            const numero = ++consulta;

            try {
                const datos = await pedir(raiz.dataset.urlCalcular, { metodo: 'POST', cuerpo: new FormData(formulario) });

                if (numero === consulta) {
                    precio.textContent = moneda.format(Number(datos.subtotal));
                    mostrarError(null);
                    guardar.disabled = false;
                }
            } catch (falla) {
                if (numero === consulta) {
                    precio.textContent = '—';
                    mostrarError(falla.message);
                    guardar.disabled = true;
                }
            }
        };

        let espera;
        const recalcular = () => {
            clearTimeout(espera);
            espera = setTimeout(calcular, 200);
        };

        const presentacionElegida = () => formulario.querySelector('[name="id_presentacion"]:checked') ?? formulario.querySelector('[name="id_presentacion"][type="hidden"]');

        const actualizarPresentacion = () => {
            const elegida = presentacionElegida();
            const combo = formulario.querySelector('[data-seccion-combo]');

            if (combo) {
                combo.hidden = elegida?.dataset.esCombo !== '1';
                combo.querySelectorAll('select, input, textarea').forEach((campo) => (campo.disabled = combo.hidden));

                if (!combo.hidden) {
                    combo.querySelectorAll('[data-sustituto]').forEach((selector) => !selector.dataset.cargado && cargarComponente(selector));
                }
            }

            formulario.querySelectorAll('[data-contador-piezas]').forEach((contador) => {
                const piezas = Number(elegida?.dataset.piezas || 0);
                const grupo = contador.closest('[data-grupo]');
                const suma = [...grupo.querySelectorAll('input[type="number"]')].reduce((total, campo) => total + Number(campo.value), 0);
                contador.textContent = piezas ? `(${suma} de ${piezas} piezas)` : '(elige las piezas)';
            });
        };

        const cargarComponente = async (selector) => {
            const opcion = selector.selectedOptions[0];
            const contenedor = selector.closest('[data-componente]').querySelector('[data-subformulario]');
            const parametros = new URLSearchParams({ prefijo: `componentes[${selector.closest('[data-componente]').dataset.componente}]` });

            if (selector.dataset.detalle && !selector.dataset.cargado) {
                parametros.set('detalle', selector.dataset.detalle);
            }

            selector.dataset.cargado = 'si';

            try {
                contenedor.innerHTML = await pedir(`${selector.dataset.urlBase}/${opcion.dataset.producto}/personalizar?${parametros}`, { html: true });
            } catch (falla) {
                contenedor.textContent = falla.message;
            }

            recalcular();
        };

        formulario.addEventListener('click', (evento) => {
            const paso = evento.target.closest('[data-paso], [data-cantidad-paso]');

            if (!paso) {
                return;
            }

            const campo = paso.dataset.cantidadPaso ? formulario.querySelector('[name="cantidad"]') : paso.closest('[data-contador]').querySelector('input');
            const valor = Number(campo.value) + Number(paso.dataset.paso ?? paso.dataset.cantidadPaso);
            campo.value = Math.max(Number(campo.min), Math.min(Number(campo.max), valor));
            actualizarPresentacion();
            recalcular();
        });

        formulario.addEventListener('change', (evento) => {
            if (evento.target.matches('[data-sustituto]')) {
                cargarComponente(evento.target);

                return;
            }

            actualizarPresentacion();
            recalcular();
        });

        formulario.addEventListener('input', (evento) => evento.target.matches('[type="text"]') && recalcular());

        formulario.addEventListener('submit', async (evento) => {
            evento.preventDefault();
            guardar.disabled = true;

            try {
                const cuerpo = new FormData(formulario);
                let url = formulario.dataset.urlGuardar;

                if (url) {
                    cuerpo.append('_method', 'PUT');
                } else {
                    url = `${raiz.dataset.urlOrden}/${await asegurarOrden()}/renglones`;
                }

                pintarPanel(await pedir(url, { metodo: 'POST', cuerpo }));
                dialogo.close();
            } catch (falla) {
                mostrarError(falla.message);
                guardar.disabled = false;
            }
        });

        formulario.querySelectorAll('[data-cerrar-personalizar]').forEach((boton) => boton.addEventListener('click', () => dialogo.close()));

        actualizarPresentacion();
        calcular();
    };

    // Acciones sobre la orden abierta (el panel se reemplaza después de cada una).
    const enviarDatosOrden = async () => {
        const tarjeta = tarjetaOrden();

        if (!idOrden()) {
            return;
        }

        const cuerpo = new FormData();
        cuerpo.append('_method', 'PATCH');
        cuerpo.append('canal_origen', canalElegido());
        cuerpo.append('nota', panel.querySelector('[data-nota-orden]')?.value ?? '');

        try {
            pintarPanel(await pedir(tarjeta.dataset.urlActualizar, { metodo: 'POST', cuerpo }));
        } catch (falla) {
            avisar(falla.message, true);
        }
    };

    // Cobro en el mismo panel: efectivo con cambio o tarjeta con la referencia de la terminal.
    const totalOrden = () => Number(panel.querySelector('[data-total-orden]')?.dataset.totalOrden ?? 0);

    const pintarCambio = () => {
        const recibido = panel.querySelector('[name="monto_recibido"]');
        const cambio = panel.querySelector('[data-cambio]');

        if (!recibido || !cambio) {
            return;
        }

        const diferencia = Number(recibido.value) - totalOrden();
        cambio.textContent = recibido.value === '' ? 'Cambio: —' : diferencia < 0 ? `Faltan ${moneda.format(-diferencia)}` : `Cambio: ${moneda.format(diferencia)}`;
        cambio.classList.toggle('text-red-700', diferencia < 0 && recibido.value !== '');
    };

    const mostrarCamposDePago = () => {
        const metodo = panel.querySelector('[name="metodo"]:checked')?.value;

        panel.querySelectorAll('[data-campos-metodo]').forEach((grupo) => {
            grupo.hidden = grupo.dataset.camposMetodo !== metodo;
            grupo.querySelectorAll('input').forEach((campo) => (campo.disabled = grupo.hidden));
        });
    };

    panel.addEventListener('input', (evento) => evento.target.matches('[name="monto_recibido"]') && pintarCambio());

    panel.addEventListener('submit', async (evento) => {
        const formulario = evento.target.closest('[data-form-cobro]');

        if (!formulario) {
            return;
        }

        evento.preventDefault();
        const boton = formulario.querySelector('[type="submit"]');
        boton.disabled = true;

        try {
            pintarPanel(await pedir(formulario.dataset.url, { metodo: 'POST', cuerpo: new FormData(formulario) }));
        } catch (falla) {
            boton.disabled = false;
            avisar(falla.message, true);
        }
    });

    panel.addEventListener('change', (evento) => {
        if (evento.target.matches('[data-canal], [data-nota-orden]')) {
            enviarDatosOrden();
        }

        if (evento.target.matches('[name="metodo"]')) {
            mostrarCamposDePago();
        }
    });

    panel.addEventListener('click', async (evento) => {
        const editar = evento.target.closest('[data-editar-renglon]');
        const quitar = evento.target.closest('[data-quitar-renglon]');
        const cancelar = evento.target.closest('[data-cancelar-orden]');
        const rapido = evento.target.closest('[data-monto-rapido]');

        if (evento.target.closest('[data-nueva-orden]')) {
            window.location.reload();

            return;
        }

        if (rapido) {
            const recibido = panel.querySelector('[name="monto_recibido"]');
            recibido.value = rapido.dataset.montoRapido === 'exacto' ? totalOrden().toFixed(2) : rapido.dataset.montoRapido;
            pintarCambio();

            return;
        }

        if (editar) {
            abrirPersonalizacion(editar.dataset.urlPersonalizar, editar.dataset.urlGuardar);

            return;
        }

        const accion = quitar ?? cancelar;

        if (!accion || (cancelar && !window.confirm(cancelar.dataset.confirmar))) {
            return;
        }

        const cuerpo = new FormData();
        cuerpo.append('_method', 'DELETE');
        accion.disabled = true;

        try {
            pintarPanel(await pedir(quitar ? quitar.dataset.url : tarjetaOrden().dataset.urlCancelar, { metodo: 'POST', cuerpo }));
        } catch (falla) {
            accion.disabled = false;
            avisar(falla.message, true);
        }
    });
}

function normalizar(texto) {
    return texto.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
}
