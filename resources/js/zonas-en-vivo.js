/**
 * Reemplaza en la página actual las zonas marcadas con data-vivo="nombre" por las de
 * otra versión de la misma página, sin recargar.
 */
export function reemplazarZonas(pagina) {
    document.querySelectorAll('[data-vivo]').forEach((zona) => {
        const nueva = pagina.querySelector(`[data-vivo="${zona.dataset.vivo}"]`);
        if (nueva) zona.replaceWith(document.importNode(nueva, true));
    });
}

export function leerPagina(html) {
    return new DOMParser().parseFromString(html, 'text/html');
}
