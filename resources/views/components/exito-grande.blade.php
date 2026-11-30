@props(['titulo'])

{{-- Aviso verde de que algo salió bien. No desaparece solo: el usuario lo ve con calma. --}}
<div {{ $attributes->merge(['class' => 'exito-grande']) }} role="status" tabindex="-1" x-data x-init="$el.scrollIntoView({ behavior: 'smooth', block: 'center' }); $el.focus()">
    <x-icono nombre="exito" stroke-width="2" />
    <div>
        <h3>{{ $titulo }}</h3>
        <p class="text-base">{{ $slot }}</p>
    </div>
</div>
