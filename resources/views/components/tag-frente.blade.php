@props(['frente'])

{{-- Frente de trabajo junto al número: cada frente tiene su propia numeración. --}}
@if ($frente)
    <span {{ $attributes->merge(['class' => 'tag frente']) }} title="{{ $frente->nombre }}">{{ $frente->nombreCorto() }}</span>
@endif
