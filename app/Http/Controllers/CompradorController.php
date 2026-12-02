<?php

namespace App\Http\Controllers;

use App\Enums\FormaPago;
use App\Http\Requests\GuardarCompradorRequest;
use App\Models\Auditoria;
use App\Models\Comprador;
use App\Support\Formato;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CompradorController extends Controller
{
    /**
     * Directorio de compradores. Con ?ver={id} se abre el panel con su historial.
     * El vendedor ve las compras que él registró; el administrador, todas.
     */
    public function index(Request $request): View
    {
        $usuario = $request->user();
        $busqueda = trim((string) $request->query('q', ''));
        $remisionesVisibles = fn (Builder $q) => $q->emitidas()->visiblesPara($usuario);
        $verEliminados = $usuario->isAdmin() && $request->boolean('eliminados');

        $compradores = Comprador::query()
            ->when($verEliminados, fn (Builder $q) => $q->onlyTrashed())
            ->buscar($busqueda)
            ->conSaldos()
            ->withCount(['remisiones as compras' => $remisionesVisibles])
            ->withSum(['remisiones as total_comprado' => fn (Builder $q) => $remisionesVisibles($q)->where('forma_pago', '!=', FormaPago::Donacion)], 'total')
            ->orderBy('nombre')
            ->paginate(25)
            ->withQueryString();

        $seleccionado = null;

        if ($request->filled('ver') && ! $verEliminados) {
            $seleccionado = Comprador::query()
                ->conSaldos()
                ->withCount(['remisiones as compras' => $remisionesVisibles])
                ->withSum(['remisiones as total_comprado' => fn (Builder $q) => $remisionesVisibles($q)->where('forma_pago', '!=', FormaPago::Donacion)], 'total')
                ->find($request->integer('ver'));

            $seleccionado?->setRelation('historial', $seleccionado->remisiones()
                ->emitidas()
                ->visiblesPara($usuario)
                ->with(['frente', 'lineas.material'])
                ->latest('emitida_en')
                ->limit(15)
                ->get());
        }

        return view('compradores.index', [
            'compradores' => $compradores,
            'busqueda' => $busqueda,
            'seleccionado' => $seleccionado,
            'verEliminados' => $verEliminados,
            'eliminados' => $usuario->isAdmin() ? Comprador::onlyTrashed()->count() : 0,
        ]);
    }

    public function store(GuardarCompradorRequest $request): RedirectResponse
    {
        $comprador = Comprador::query()->create($request->datosComprador());

        Auditoria::registrar('comprador.creado', $comprador, $comprador->only(['nombre', 'documento']));

        return to_route('compradores.index', ['ver' => $comprador->id])->with('ok', 'Comprador "'.$comprador->nombre.'" guardado.');
    }

    public function update(GuardarCompradorRequest $request, Comprador $comprador): RedirectResponse
    {
        $comprador->fill($request->datosComprador());
        $cambios = collect($comprador->getDirty())->map(fn ($nuevo, $campo) => ['antes' => $comprador->getOriginal($campo), 'despues' => $nuevo]);
        $comprador->save();

        if ($cambios->isNotEmpty()) {
            Auditoria::registrar('comprador.editado', $comprador, $cambios->all());
        }

        return to_route('compradores.index', ['ver' => $comprador->id])->with('ok', 'Datos de "'.$comprador->nombre.'" actualizados.');
    }

    /**
     * Quita un comprador del directorio. No se puede si debe dinero o tiene anticipo a
     * favor. Si tiene historial se conserva marcado como eliminado (sus remisiones siguen
     * mostrando su nombre); si se creó por error y no tiene nada, se borra del todo.
     */
    public function destroy(Comprador $comprador): RedirectResponse
    {
        $deuda = $comprador->saldoCredito();
        $anticipo = $comprador->saldoAnticipo();

        if ($deuda > 0 || $anticipo > 0) {
            return to_route('compradores.index', ['ver' => $comprador->id])->withErrors(['eliminar' => $deuda > 0
                ? '"'.$comprador->nombre.'" debe '.Formato::dinero($deuda).'. Primero registra sus abonos en Cartera.'
                : '"'.$comprador->nombre.'" tiene '.Formato::dinero($anticipo).' de anticipo a favor. Primero se debe gastar o devolver con "Devolver anticipo" en Cartera.',
            ], 'eliminar');
        }

        $definitivo = ! $comprador->tieneHistorial();

        DB::transaction(function () use ($comprador, $definitivo): void {
            Auditoria::registrar('comprador.eliminado', $comprador, [
                'nombre' => $comprador->nombre,
                'documento' => $comprador->documentoCompleto(),
                'definitivo' => $definitivo,
            ]);

            $definitivo ? $comprador->forceDelete() : $comprador->delete();
        });

        return to_route('compradores.index')->with('ok', '"'.$comprador->nombre.'" fue eliminado de Compradores.'.($definitivo ? '' : ' Sus remisiones conservan su nombre. Si fue un error, restáuralo desde "Compradores eliminados".'));
    }

    /**
     * Devuelve a la lista a un comprador eliminado, con todo su historial.
     */
    public function restaurar(Comprador $comprador): RedirectResponse
    {
        $comprador->restore();

        Auditoria::registrar('comprador.restaurado', $comprador, ['nombre' => $comprador->nombre]);

        return to_route('compradores.index', ['ver' => $comprador->id])->with('ok', '"'.$comprador->nombre.'" volvió a la lista de compradores.');
    }
}
