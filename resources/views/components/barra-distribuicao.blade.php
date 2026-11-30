{{-- Barra empilhada com a parte de cada classe (0–1) e a legenda por baixo.
     Uso: <x-barra-distribuicao :dist="['good' => 0.6, 'poor' => 0.4]" :nomes="IamgrApi::CONDICOES" :cores="IamgrApi::CORES_CONDICAO" /> --}}
@props(['dist' => [], 'nomes' => [], 'cores' => [], 'legenda' => true, 'altura' => 14])

@php
    $dist = collect($dist)->filter(fn ($v) => $v > 0)->sortDesc();
@endphp

@if($dist->isEmpty())
    <div class="text-muted small">Sem dados</div>
@else
    <div class="progress-stacked" style="height: {{ $altura }}px;">
        @foreach($dist as $classe => $parte)
            <div class="progress" role="progressbar" style="width: {{ $parte * 100 }}%"
                 title="{{ $nomes[$classe] ?? $classe }}: {{ round($parte * 100) }}%">
                <div class="progress-bar" style="background-color: {{ $cores[$classe] ?? '#6c757d' }}"></div>
            </div>
        @endforeach
    </div>
    @if($legenda)
        <div class="d-flex flex-wrap column-gap-3 mt-1 small">
            @foreach($dist as $classe => $parte)
                <span class="text-nowrap">
                    <span class="legenda-ponto" style="background-color: {{ $cores[$classe] ?? '#6c757d' }}"></span>
                    {{ $nomes[$classe] ?? $classe }} <strong>{{ round($parte * 100) }}%</strong>
                </span>
            @endforeach
        </div>
    @endif
@endif
