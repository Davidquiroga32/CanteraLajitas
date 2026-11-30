<section>
    <header>
        <h2>Cambiar contraseña</h2>
        <p class="sub mt-1 text-sm">Usa una contraseña de al menos 8 caracteres que solo tú conozcas. Toca el ojo para ver lo que escribes.</p>
    </header>

    @if (session('status') === 'password-updated')
        <x-exito-grande class="mt-5" titulo="Contraseña cambiada con éxito">
            Desde ahora entras con tu contraseña nueva. Si tenías la sesión abierta en otro celular o computador, allí tendrás que volver a entrar.
        </x-exito-grande>
    @endif

    <form method="post" action="{{ route('password.update') }}" class="mt-5 grid gap-4">
        @csrf
        @method('put')

        <div class="field">
            <x-input-label for="update_password_current_password" value="Contraseña actual" />
            <x-campo-contrasena id="update_password_current_password" name="current_password" autocomplete="current-password" :error="$errors->updatePassword->has('current_password')" />
            <x-input-error :messages="$errors->updatePassword->get('current_password')" />
        </div>

        <div class="field">
            <x-input-label for="update_password_password" value="Contraseña nueva" />
            <x-campo-contrasena id="update_password_password" autocomplete="new-password" :error="$errors->updatePassword->has('password')" />
            <x-input-error :messages="$errors->updatePassword->get('password')" />
        </div>

        <div class="field">
            <x-input-label for="update_password_password_confirmation" value="Repite la contraseña nueva" />
            <x-campo-contrasena id="update_password_password_confirmation" name="password_confirmation" autocomplete="new-password" :error="$errors->updatePassword->has('password_confirmation')" />
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" />
        </div>

        <div>
            <x-primary-button>Cambiar contraseña</x-primary-button>
        </div>
    </form>
</section>
