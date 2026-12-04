import { leerPagina, reemplazarZonas } from './zonas-en-vivo';

/** Minutos sin tocar la pantalla tras los que deja de actualizar (no mantiene viva la sesión de un equipo olvidado). */
const MINUTOS_SIN_USO = 30;

/**
 * Vuelve a pedir la página cada cierto tiempo y reemplaza las zonas data-vivo, para que
 * los registros nuevos aparezcan solos. Las filas nuevas (data-fila con un id que no
 * estaba) se resaltan unos segundos. Se pausa con la pestaña oculta y se pone al día al volver.
 */
export default (segundos = 20) => ({
    actualizado: Date.now(),
    ahora: Date.now(),
    ultimoUso: Date.now(),
    pausado: false,
    temporizador: null,

    init() {
        setInterval(() => (this.ahora = Date.now()), 5000);

        const usar = () => {
            this.ultimoUso = Date.now();
            if (this.pausado && !document.hidden) this.actualizar();
        };
        ['pointerdown', 'keydown', 'scroll', 'touchstart'].forEach((evento) => window.addEventListener(evento, usar, { passive: true }));

        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                clearTimeout(this.temporizador);
            } else {
                this.ahora = Date.now();
                this.ahora - this.actualizado >= segundos * 1000 ? this.actualizar() : this.programar();
            }
        });

        this.programar();
    },

    programar() {
        clearTimeout(this.temporizador);
        this.temporizador = setTimeout(() => this.actualizar(), segundos * 1000);
    },

    async actualizar() {
        clearTimeout(this.temporizador);
        if (document.hidden) return;
        if (Date.now() - this.ultimoUso > MINUTOS_SIN_USO * 60_000) {
            this.pausado = true;
            return;
        }
        this.pausado = false;

        try {
            const respuesta = await fetch(window.location.href, { headers: { Accept: 'text/html' } });
            // Sesión vencida u otro error: se deja la página como está y se intenta en el siguiente turno.
            if (respuesta.ok && !respuesta.redirected) {
                const antes = new Set([...document.querySelectorAll('[data-fila]')].map((fila) => fila.dataset.fila));
                reemplazarZonas(leerPagina(await respuesta.text()));
                document.querySelectorAll('[data-fila]').forEach((fila) => {
                    if (!antes.has(fila.dataset.fila)) fila.classList.add('fila-nueva');
                });
                this.actualizado = this.ahora = Date.now();
            }
        } catch {
            // Sin conexión: se intenta de nuevo en el siguiente turno.
        }

        this.programar();
    },

    get estado() {
        if (this.pausado) return 'En pausa · toca la pantalla para seguir';
        const pasaron = Math.round((this.ahora - this.actualizado) / 1000);
        if (pasaron < 10) return 'En vivo · actualizado ahora';
        return pasaron < 60 ? `En vivo · hace ${pasaron} s` : `En vivo · hace ${Math.floor(pasaron / 60)} min`;
    },
});
