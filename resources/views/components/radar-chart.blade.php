@props(['data', 'height' => 'h-80'])

<div x-data="radarChart(@js($data))" {{ $attributes->class(['relative', $height]) }}>
    <canvas x-ref="canvas" role="img" aria-label="Radar chart kesenjangan kompetensi: target proporsional dibandingkan capaian aktual per Capaian Pembelajaran"></canvas>
</div>
