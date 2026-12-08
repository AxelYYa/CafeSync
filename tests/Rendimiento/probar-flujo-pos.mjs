/**
 * Prueba integral del Sprint 5A en Microsoft Edge real (B-58): personalización en el POS, comanda en el KDS,
 * cobro en el mismo panel, preparación, entrega, cierre y ticket.
 *
 * El cajero opera el POS en Edge (abre la caja si hace falta); la pantalla KDS de Barra fría se consulta con la
 * sesión de un barista. Verifica que:
 *   1. el panel calcule $125.00 para la bebida del ejemplo de la especificación;
 *   2. el renglón aparezca en el KDS en cuanto se agrega, con su personalización, su comentario y «Abierta · sin cobrar»;
 *   3. el cobro en efectivo con $200 muestre $75.00 de cambio y la orden quede cobrada;
 *   4. la comanda pase a «Pagada» sin recargar;
 *   5. el barista la prepare, el cajero la entregue y la cierre;
 *   6. el ticket muestre el folio, la personalización y el cambio, y se pueda guardar como PDF.
 *
 * Uso (con la aplicación corriendo y el catálogo de demostración cargado):
 *   node tests/Rendimiento/probar-flujo-pos.mjs --url=http://127.0.0.1:8000
 * Opciones: --pos (cajero), --kds (barista), --password, --edge, --puerto
 */
import { writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { esperar, Navegador, opciones, SesionHttp } from './escenario-kds.mjs';

const CAJERO = opciones.pos ?? 'cajero';
const BARISTA = opciones.kds ?? 'barista';
const PASSWORD = opciones.password ?? process.env.SEED_DEMO_PASSWORD ?? 'CafeSync#2026';
const resultados = [];

function comprobar(descripcion, cumple, detalle = '') {
    resultados.push(cumple);
    console.log(`${cumple ? 'PASA ' : 'FALLA'} · ${descripcion}${detalle ? ` (${detalle})` : ''}`);
}

async function enviarFormulario(nav, selector, campos = {}) {
    const cargada = nav.unaVez('Page.loadEventFired');
    await nav.evaluar(`(() => {
        const formulario = document.querySelector(${JSON.stringify(selector)});
        for (const [nombre, valor] of Object.entries(${JSON.stringify(campos)})) formulario.querySelector('[name="' + nombre + '"]').value = valor;
        formulario.submit();
    })()`);
    await cargada;
}

async function principal() {
    const barista = new SesionHttp();
    await barista.iniciarSesion(BARISTA);
    const listaKds = await (await barista.pedir('/kds')).text();
    const idBarraFria = opciones.estacion ?? [...listaKds.matchAll(/href="[^"]*\/kds\/(\d+)"[\s\S]*?<\/a>/g)].find((enlace) => enlace[0].includes('Barra fría'))?.[1];

    if (!idBarraFria) {
        throw new Error('No se encontró la pantalla KDS de «Barra fría».');
    }

    const comanda = async () => JSON.parse(await (await barista.pedir(`/kds/${idBarraFria}/datos`)).text());

    const nav = await Navegador.abrir();
    let folio = null;

    try {
        console.log(`Entorno: ${nav.version} · Node ${process.version} · Barra fría = estación ${idBarraFria}\n`);

        await nav.ir('/login');
        await enviarFormulario(nav, 'form', { login: CAJERO, password: PASSWORD });
        await nav.ir('/caja');

        if (!(await nav.evaluar(`document.body.innerText.includes('Caja abierta')`))) {
            await enviarFormulario(nav, 'form[action$="/caja/apertura"]', { monto_inicial: '500' });
        }

        await nav.ir('/pos');
        await nav.evaluar(`[...document.querySelectorAll('[data-producto]')].find((b) => b.dataset.nombre === 'Latte Helado Vainilla Cremosa').click()`);
        await nav.esperarQue(`document.querySelector('[data-precio-renglon]')?.textContent.includes('$')`, 10000);
        await nav.evaluar(`(() => {
            const f = document.querySelector('[data-form-renglon]');
            const elegir = (texto) => [...f.querySelectorAll('label')].find((l) => l.textContent.trim().startsWith(texto)).querySelector('input').click();
            const sumar = (texto, veces = 1) => { const c = [...f.querySelectorAll('[data-contador]')].find((x) => x.textContent.trim().startsWith(texto)); for (let i = 0; i < veces; i++) c.querySelector('[data-paso="1"]').click(); };
            elegir('Mediano'); elegir('Avena'); elegir('Cold Foam vainilla'); elegir('Poco hielo');
            sumar('Shot de espresso'); sumar('Vainilla', 2); sumar('Caramelo');
            f.querySelector('[name="comentario"]').value = 'Servir el caramelo aparte';
            f.querySelector('[name="comentario"]').dispatchEvent(new Event('input', { bubbles: true }));
        })()`);
        const precio = await nav.esperarQue(`document.querySelector('[data-precio-renglon]').textContent === '$125.00'`, 8000);
        comprobar('El panel calcula $125.00 para la bebida del ejemplo', precio !== null, await nav.evaluar(`document.querySelector('[data-precio-renglon]').textContent`));

        await nav.evaluar(`document.querySelector('[data-guardar-renglon]').click()`);
        await nav.esperarQue(`!!document.querySelector('[data-form-cobro]') || document.body.innerText.includes('Para cobrar hay que abrir la caja')`, 10000);
        folio = await nav.evaluar(`document.querySelector('[data-panel-orden] .font-mono')?.textContent.trim()`);

        const abierta = await comanda();
        const tarjeta = abierta.html.split('<article').find((parte) => parte.includes(folio)) ?? '';
        comprobar('El renglón llega al KDS en cuanto se agrega, «Abierta · sin cobrar»', tarjeta.includes('Abierta · sin cobrar'), folio);
        comprobar('La comanda trae tamaño, personalización y comentario', ['· Mediano', 'Avena', 'Cold Foam vainilla', 'Poco hielo', 'Servir el caramelo aparte'].every((texto) => tarjeta.includes(texto)));

        await nav.evaluar(`document.querySelector('[data-monto-rapido="200"]').click()`);
        comprobar('Con $200 el panel muestra $75.00 de cambio', (await nav.evaluar(`document.querySelector('[data-cambio]').textContent`)) === 'Cambio: $75.00');
        await nav.evaluar(`document.querySelector('[data-form-cobro] [type="submit"]').click()`);
        comprobar('La orden queda cobrada en el mismo panel', (await nav.esperarQue(`document.body.innerText.includes('Orden cobrada')`, 10000)) !== null);

        const pagada = await comanda();
        const tarjetaPagada = pagada.html.split('<article').find((parte) => parte.includes(folio)) ?? '';
        comprobar('La comanda pasa a «Pagada» con una versión nueva', tarjetaPagada.includes('data-cobro="pagada"') && pagada.version !== abierta.version);

        const idDetalle = tarjetaPagada.match(/kds\/detalles\/(\d+)\/estado/)?.[1];
        for (const estado of ['en_preparacion', 'lista']) {
            const { token } = await barista.tokenDe(`/kds/${idBarraFria}`);
            await barista.pedir(`/kds/detalles/${idDetalle}/estado`, { metodo: 'POST', formulario: { _token: token, _method: 'PATCH', estado } });
        }
        const lista = (await comanda()).html.split('<article').find((parte) => parte.includes(folio)) ?? '';
        comprobar('El barista la prepara y queda lista', lista.includes('Todo listo en esta estación'));

        await nav.ir('/pos/ordenes');
        await enviarFormulario(nav, `form[action$="/pos/ordenes/${folio.split('-').pop().replace(/^0+/, '')}/entregar"]`);
        await enviarFormulario(nav, `form[action$="/pos/ordenes/${folio.split('-').pop().replace(/^0+/, '')}/cerrar"]`);
        const historial = await (await barista.pedir(`/pos/ordenes/${folio.split('-').pop().replace(/^0+/, '')}`)).text();
        comprobar('El cajero la entrega y la cierra', historial.includes('Cerrada'));

        await nav.ir(`/pos/ordenes/${folio.split('-').pop().replace(/^0+/, '')}/ticket`);
        const ticket = await nav.evaluar(`document.querySelector('article').innerText`);
        comprobar('El ticket muestra folio, personalización y cambio', ticket.includes(folio) && ticket.includes('Avena') && ticket.includes('$75.00'));
        const { data } = await nav.enviar('Page.printToPDF', { paperWidth: 3.15, paperHeight: 8, printBackground: true });
        const pdf = join(tmpdir(), `ticket-${folio}.pdf`);
        writeFileSync(pdf, Buffer.from(data, 'base64'));
        comprobar('El ticket se guarda como PDF', data.length > 1000, pdf);
    } finally {
        await nav.cerrar();
    }

    const fallas = resultados.filter((cumple) => !cumple).length;
    console.log(`\n${resultados.length - fallas}/${resultados.length} verificaciones pasan.`);
    await esperar(100);
    process.exitCode = fallas === 0 ? 0 : 1;
}

principal().catch((error) => {
    console.error(`Error: ${error.message}`);
    process.exitCode = 1;
});
