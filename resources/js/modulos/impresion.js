/**
 * Tickets y cortes de caja: el botón [data-imprimir] abre el diálogo de impresión del navegador, desde el que también
 * se puede «Guardar como PDF». Con [data-imprimir-auto] el diálogo se abre al cargar la página.
 */
export function iniciarImpresion() {
    document.querySelectorAll('[data-imprimir]').forEach((boton) => boton.addEventListener('click', () => window.print()));

    if (document.querySelector('[data-imprimir-auto]')) {
        window.addEventListener('load', () => setTimeout(() => window.print(), 300), { once: true });
    }
}
