/**
 * Prueba E2E de acceso y seguridad en Microsoft Edge real (rúbrica: pruebas funcionales/E2E y de seguridad).
 *
 * Verifica, contra la aplicación corriendo:
 *   1. una ruta protegida manda al invitado al inicio de sesión;
 *   2. una contraseña incorrecta muestra un mensaje genérico;
 *   3. al entrar, el empleado regresa a la página que había pedido y una pantalla de gerente le responde 403;
 *   4. al cerrar sesión, el panel vuelve a pedir inicio de sesión;
 *   5. un formulario enviado sin token CSRF se rechaza (419);
 *   6. tras 5 intentos fallidos la cuenta se bloquea temporalmente;
 *   7. las respuestas llevan los encabezados de seguridad;
 *   8. la recuperación de contraseña por pregunta secreta funciona de principio a fin.
 *
 * Para el punto 8 configura una pregunta secreta en la cuenta indicada con --recuperar (por omisión `cocina`) y
 * restablece su contraseña con la misma contraseña de demostración, así la cuenta queda igual que antes.
 *
 * Uso: node tests/Rendimiento/probar-acceso.mjs --url=http://127.0.0.1:8000
 * Opciones: --empleado (cajero), --recuperar (cocina), --password, --edge, --puerto
 */
import { esperar, Navegador, opciones, SesionHttp, URL_BASE } from './escenario-kds.mjs';

const EMPLEADO = opciones.empleado ?? 'cajero';
const RECUPERAR = opciones.recuperar ?? 'cocina';
const PASSWORD = opciones.password ?? process.env.SEED_DEMO_PASSWORD ?? 'CafeSync#2026';
const PREGUNTA = '¿Cómo se llama la cafetería de la prueba E2E?';
const RESPUESTA = 'CafeSync E2E';
const resultados = [];

function comprobar(descripcion, cumple, detalle = '') {
    resultados.push(cumple);
    console.log(`${cumple ? 'PASA ' : 'FALLA'} · ${descripcion}${detalle ? ` (${detalle})` : ''}`);
}

async function enviar(nav, selector, campos = {}) {
    const cargada = nav.unaVez('Page.loadEventFired');
    await nav.evaluar(`(() => {
        const formulario = document.querySelector(${JSON.stringify(selector)});
        for (const [nombre, valor] of Object.entries(${JSON.stringify(campos)})) {
            const campo = formulario.querySelector('[name="' + nombre + '"]');
            campo.type === 'radio' ? formulario.querySelector('[name="' + nombre + '"][value="' + valor + '"]').checked = true : (campo.value = valor);
        }
        formulario.submit();
    })()`);
    await cargada;
}

const ruta = (nav) => nav.evaluar('location.pathname');
const texto = (nav) => nav.evaluar('document.body.innerText');

async function iniciarSesion(nav, usuario, password) {
    await nav.ir('/login');
    await enviar(nav, 'form', { login: usuario, password });

    if ((await ruta(nav)) === '/mfa/desafio') {
        throw new Error(`«${usuario}» tiene activa la verificación en dos pasos; indica otro usuario con --empleado o --recuperar.`);
    }
}

async function cerrarSesion(nav) {
    const cargada = nav.unaVez('Page.loadEventFired');
    await nav.evaluar(`[...document.querySelectorAll('form')].find((f) => f.action.endsWith('/logout')).submit()`);
    await cargada;
}

async function principal() {
    const nav = await Navegador.abrir();

    try {
        console.log(`Entorno: ${nav.version} · Node ${process.version} · ${URL_BASE}\n`);

        await nav.ir('/pos');
        comprobar('Una ruta protegida manda al invitado al inicio de sesión', (await ruta(nav)) === '/login');

        await enviar(nav, 'form', { login: EMPLEADO, password: 'Incorrecta-123' });
        comprobar('Una contraseña incorrecta muestra un mensaje genérico', (await texto(nav)).includes('Usuario o contraseña incorrectos.'));

        await iniciarSesion(nav, EMPLEADO, PASSWORD);
        comprobar('Al entrar, el empleado regresa a la página que había pedido (el POS)', (await ruta(nav)) === '/pos');

        await nav.ir('/admin/usuarios');
        comprobar('Una pantalla de gerente le responde 403 sin mostrar datos', (await texto(nav)).includes('No tienes permiso') && !(await texto(nav)).includes('Nuevo usuario'));

        await nav.ir('/panel');
        await cerrarSesion(nav);
        await nav.ir('/panel');
        comprobar('Al cerrar sesión el panel vuelve a pedir inicio de sesión', (await ruta(nav)) === '/login');

        const anonimo = new SesionHttp();
        await anonimo.pedir('/login');
        const sinToken = await anonimo.pedir('/login', { metodo: 'POST', formulario: { login: EMPLEADO, password: PASSWORD } });
        comprobar('Un formulario sin token CSRF se rechaza', sinToken.status === 419, `HTTP ${sinToken.status}`);

        const intruso = `intruso-${Date.now()}`;
        let ultimo = '';
        for (let intento = 1; intento <= 6; intento++) {
            const { token } = await anonimo.tokenDe('/login');
            await anonimo.pedir('/login', { metodo: 'POST', formulario: { _token: token, login: intruso, password: 'x' } });
            ultimo = await (await anonimo.pedir('/login')).text();
        }
        comprobar('Tras 5 intentos fallidos la cuenta se bloquea temporalmente', ultimo.includes('Demasiados intentos'));

        const encabezados = (await anonimo.pedir('/login')).headers;
        comprobar('Las respuestas llevan encabezados de seguridad', encabezados.get('x-frame-options') === 'DENY' && encabezados.get('x-content-type-options') === 'nosniff',
            `X-Frame-Options=${encabezados.get('x-frame-options')}, X-Content-Type-Options=${encabezados.get('x-content-type-options')}`);

        // Recuperación de contraseña por pregunta secreta, de principio a fin.
        await iniciarSesion(nav, RECUPERAR, PASSWORD);
        await nav.ir('/cuenta/seguridad');
        await enviar(nav, 'form[action$="/cuenta/recuperacion"]', { pregunta_secreta: PREGUNTA, respuesta_secreta: RESPUESTA, password_actual: PASSWORD });
        comprobar('La cuenta guarda su pregunta secreta', (await texto(nav)).includes('Datos de recuperación actualizados.'));
        await cerrarSesion(nav);

        await nav.ir('/recuperar');
        await enviar(nav, 'form', { identificador: RECUPERAR, canal: 'pregunta' });
        comprobar('La recuperación muestra la pregunta de la cuenta', (await texto(nav)).includes(PREGUNTA));

        await enviar(nav, 'form', { entrada: 'respuesta equivocada' });
        comprobar('Una respuesta equivocada se rechaza', (await ruta(nav)) === '/recuperar/verificar');

        await enviar(nav, 'form', { entrada: `  ${RESPUESTA.toUpperCase()} ` });
        comprobar('La respuesta correcta (sin importar mayúsculas ni espacios) lleva a la contraseña nueva', (await ruta(nav)) === '/recuperar/nueva-contrasena');

        await enviar(nav, 'form', { password: PASSWORD, password_confirmation: PASSWORD });
        comprobar('La contraseña se restablece y regresa al inicio de sesión', (await ruta(nav)) === '/login');

        await iniciarSesion(nav, RECUPERAR, PASSWORD);
        comprobar('Se puede entrar con la contraseña restablecida', (await ruta(nav)) === '/panel');
        await cerrarSesion(nav);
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
