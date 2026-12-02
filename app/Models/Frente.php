<?php

namespace App\Models;

use Database\Factories\FrenteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Frente de trabajo (mina) de la empresa. Su nombre, teléfonos y texto legal
 * (título minero y licencia ambiental) salen impresos en la remisión.
 */
#[Table('frentes')]
#[Fillable(['nombre', 'telefonos', 'legal', 'orden', 'activo'])]
class Frente extends Model
{
    /** @use HasFactory<FrenteFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'orden' => 'integer',
            'activo' => 'boolean',
        ];
    }

    /**
     * Nombre sin "Mina" para etiquetas cortas junto al número: "La Vaca", "Cantera Lajitas".
     */
    public function nombreCorto(): string
    {
        return (string) preg_replace('/^Mina\s+/iu', '', $this->nombre);
    }

    /**
     * @return HasMany<Remision, $this>
     */
    public function remisiones(): HasMany
    {
        return $this->hasMany(Remision::class);
    }

    /**
     * Frentes que se pueden elegir al emitir una remisión, en el orden de la pantalla.
     *
     * @param  Builder<Frente>  $query
     */
    #[Scope]
    protected function activos(Builder $query): void
    {
        $query->where('activo', true)->orderBy('orden')->orderBy('nombre');
    }
}
