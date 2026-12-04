<?php

namespace App\Policies;

use App\Models\Remision;
use App\Models\User;

class RemisionPolicy
{
    /**
     * El administrador ve todas las remisiones; el vendedor solo las suyas.
     */
    public function view(User $user, Remision $remision): bool
    {
        return $user->isAdmin() || $remision->vendedor_id === $user->id;
    }

    /**
     * El administrador anula cualquier remisión. El vendedor solo las suyas y el
     * mismo día en que las emitió (la remisión solo es válida ese día); después, la
     * anula el administrador.
     */
    public function anular(User $user, Remision $remision): bool
    {
        if ($remision->estaAnulada()) {
            return false;
        }

        return $user->isAdmin()
            || ($remision->vendedor_id === $user->id && $remision->emitida_en->isToday());
    }
}
