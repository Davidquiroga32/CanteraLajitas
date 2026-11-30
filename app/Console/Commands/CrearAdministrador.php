<?php

namespace App\Console\Commands;

use App\Enums\Rol;
use App\Models\Auditoria;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Crea el primer administrador en producción con una contraseña aleatoria que
 * se muestra una sola vez. Los datos se pasan en el servidor, no quedan en el código.
 */
#[Signature('cantera:administrador {nombre : Nombre completo} {cedula : Cédula, con o sin puntos} {correo : Correo con el que entra}')]
#[Description('Crea un administrador con una contraseña temporal')]
class CrearAdministrador extends Command
{
    public function handle(): int
    {
        $digitos = preg_replace('/\D/', '', (string) $this->argument('cedula'));
        $cedula = number_format((int) $digitos, 0, '', '.');
        $correo = mb_strtolower(trim((string) $this->argument('correo')));

        if ($digitos === '' || ! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $this->error('Revisa la cédula y el correo.');

            return self::FAILURE;
        }

        if (User::withTrashed()->where('email', $correo)->orWhere('cedula', $cedula)->exists()) {
            $this->error('Ya existe un usuario con ese correo o esa cédula.');

            return self::FAILURE;
        }

        $contrasena = Str::password(14, symbols: false);

        $usuario = User::query()->forceCreate([
            'name' => trim((string) $this->argument('nombre')),
            'cedula' => $cedula,
            'cargo' => 'Administración',
            'role' => Rol::Admin,
            'email' => $correo,
            'activo' => true,
            'password' => $contrasena,
            'email_verified_at' => now(),
        ]);

        Auditoria::registrar('usuario.creado', $usuario, $usuario->only(['name', 'cedula', 'role']));

        $this->info('Administrador creado: '.$usuario->name.' ('.$correo.')');
        $this->line('Contraseña temporal (se muestra una sola vez): '.$contrasena);
        $this->line('Pídele que la cambie en "Mi perfil" al entrar por primera vez.');

        return self::SUCCESS;
    }
}
