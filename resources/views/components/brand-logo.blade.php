@props(['variant' => 'dark'])

{{-- Logo vektor resmi Vokatia: Faceted Origami V-Crest --}}
<svg {{ $attributes->merge(['viewBox' => '0 0 80 80', 'fill' => 'none', 'aria-hidden' => 'true']) }}>
    @if ($variant === 'light')
        <polygon points="10,24 26,18 40,68 18,46" fill="#0E2623"/>
        <polygon points="70,24 54,18 40,68 62,46" fill="#2DD4BF"/>
        <polygon points="26,18 35,34 40,68" fill="#1B9989"/>
        <polygon points="54,18 45,34 40,68" fill="#5EEAD4"/>
        <polygon points="18,46 40,68 32,48" fill="#094D44"/>
        <polygon points="40,10 47,20 40,29 33,20" fill="#F59E0B"/>
    @else
        <polygon points="10,24 26,18 40,68 18,46" fill="#0B7A6C"/>
        <polygon points="70,24 54,18 40,68 62,46" fill="#2DD4BF"/>
        <polygon points="26,18 35,34 40,68" fill="#46B6A7"/>
        <polygon points="54,18 45,34 40,68" fill="#99F6E4"/>
        <polygon points="18,46 40,68 32,48" fill="#096156"/>
        <polygon points="40,10 47,20 40,29 33,20" fill="#FBBF24"/>
    @endif
</svg>
