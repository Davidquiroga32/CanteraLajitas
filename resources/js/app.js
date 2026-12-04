import Alpine from 'alpinejs';
import nuevaRemision from './remision';
import filtroEnVivo from './filtro-en-vivo';
import actualizacionEnVivo from './actualizacion-en-vivo';
import exportarRemisiones from './exportar-remisiones';
import miles from './miles';
import recordarIngreso from './recordar-ingreso';

window.Alpine = Alpine;

Alpine.data('nuevaRemision', nuevaRemision);
Alpine.data('filtroEnVivo', filtroEnVivo);
Alpine.data('actualizacionEnVivo', actualizacionEnVivo);
Alpine.data('exportarRemisiones', exportarRemisiones);
Alpine.data('recordarIngreso', recordarIngreso);
Alpine.directive('miles', miles);

Alpine.start();

// App instalable: el service worker solo muestra "No hay conexión" cuando falta internet.
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
}
