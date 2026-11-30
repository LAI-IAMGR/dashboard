@section('title', 'Comparar dias')
@php
    $M = \App\Http\Livewire\Dashboard\Comparar::class;
    $CORES = $M::CORES_DIAS;
    $metricasVisiveis = array_intersect_key($M::METRICAS, array_flip($metricas));
    $diaBonito = fn ($d) => \Carbon\Carbon::parse($d)->locale('pt_PT')->isoFormat('ddd, D MMM YYYY');
    $base = $dias[0] ?? null;
@endphp
<div>
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
            <h1 class="h3 mb-0">Comparar dias</h1>
            <span class="text-muted">A mesma estrada em dias diferentes (até {{ $M::MAX_DIAS }})</span>
        </div>
        <div wire:loading class="spinner-border spinner-border-sm text-primary"></div>
    </div>

    <div class="row g-3">
        {{-- Filtros --}}
        <div class="col-lg-4 col-xl-3">
            <div class="card card-painel">
                <div class="card-header"><i class="bi bi-funnel me-1"></i> Filtros</div>
                <div class="card-body d-flex flex-column gap-4">

                    <div>
                        <label class="form-label fw-bold">Estrada</label>
                        <select class="form-select" wire:model.live="estrada">
                            <option value="">Escolha uma estrada</option>
                            @foreach($roads as $r)
                                <option value="{{ $r }}">{{ $r }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="form-label fw-bold d-flex justify-content-between">
                            Dias <span class="fw-normal text-muted small">{{ count($dias) }}/{{ $M::MAX_DIAS }}</span>
                        </label>
                        <x-calendario modelo="dias" disponiveis="diasDisponiveis" :max="$M::MAX_DIAS" :cores="$CORES" />
                        <div class="small text-muted mt-1">Clique num dia para o juntar ou tirar.</div>
                    </div>

                    <div>
                        <label class="form-label fw-bold">Hora de início</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text">das</span>
                            <select class="form-select" wire:model.live="horaDe">
                                @for($h = 0; $h < 24; $h++)<option value="{{ $h }}">{{ sprintf('%02d', $h) }}h</option>@endfor
                            </select>
                            <span class="input-group-text">às</span>
                            <select class="form-select" wire:model.live="horaAte">
                                @for($h = 0; $h < 24; $h++)<option value="{{ $h }}">{{ sprintf('%02d', $h) }}h59</option>@endfor
                            </select>
                        </div>
                    </div>

                    @if($veiculosDisponiveis)
                        <div>
                            <label class="form-label fw-bold d-flex justify-content-between">
                                Veículos <span class="fw-normal text-muted small">{{ $veiculos ? count($veiculos) : 'todos' }}</span>
                            </label>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach($veiculosDisponiveis as $v)
                                    <input type="checkbox" class="btn-check" id="veic-{{ $v }}" value="{{ $v }}" wire:model.live="veiculos">
                                    <label class="btn btn-sm btn-outline-secondary" for="veic-{{ $v }}">{{ $v }}</label>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div>
                        <label class="form-label fw-bold">Métricas</label>
                        @foreach($M::METRICAS as $chave => [$nome])
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="met-{{ $chave }}" value="{{ $chave }}" wire:model.live="metricas">
                                <label class="form-check-label" for="met-{{ $chave }}">{{ $nome }}</label>
                            </div>
                        @endforeach
                    </div>

                    <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="limparFiltros">
                        <i class="bi bi-arrow-counterclockwise me-1"></i> Repor filtros
                    </button>
                </div>
            </div>
        </div>

        {{-- Resultados --}}
        <div class="col-lg-8 col-xl-9">
            @if(! $estrada)
                <div class="card card-painel"><div class="card-body text-center py-5 text-muted">
                    <i class="bi bi-signpost-split fs-1 text-primary"></i>
                    <div class="mt-2">Escolha uma estrada para comparar os seus dias.</div>
                </div></div>
            @elseif(! $dias)
                <div class="card card-painel"><div class="card-body text-center py-5 text-muted">
                    <i class="bi bi-calendar-plus fs-1 text-primary"></i>
                    <div class="mt-2">Escolha pelo menos um dia no calendário.</div>
                </div></div>
            @else
                {{-- Um cartão por dia --}}
                <div class="row g-3 mb-3">
                    @foreach($resultados as $dia => $r)
                        <div class="col">
                            <div class="card kpi-card h-100" style="border-top: 4px solid {{ $CORES[$loop->index] }} !important;">
                                <div class="card-body py-2">
                                    <div class="fw-bold">{{ $diaBonito($dia) }}</div>
                                    <div class="small text-muted">{{ $r['sessoes'] }} sessões · {{ $r['veiculos'] }} veículos</div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Tabela de comparação --}}
                <div class="card card-painel mb-3">
                    <div class="card-header d-flex justify-content-between">
                        <span><i class="bi bi-bar-chart me-1"></i> {{ $estrada }}</span>
                        @if(count($dias) > 1)
                            <span class="small fw-normal text-muted">diferença face a {{ \Carbon\Carbon::parse($base)->format('d-m-Y') }}</span>
                        @endif
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 22%">Métrica</th>
                                    @foreach($dias as $dia)
                                        <th>
                                            <span class="legenda-ponto" style="background: {{ $CORES[$loop->index] }}"></span>
                                            {{ \Carbon\Carbon::parse($dia)->format('d-m-Y') }}
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($metricasVisiveis as $chave => [$nome, $tipo, $unidade])
                                    @php $max = $tipo === 'numero' ? max(1, collect($resultados)->max($chave) ?? 0) : null; @endphp
                                    <tr>
                                        <td class="fw-semibold">{{ $nome }}</td>
                                        @foreach($resultados as $dia => $r)
                                            <td style="min-width: 160px">
                                                @if($tipo === 'distribuicao')
                                                    <x-barra-distribuicao :dist="$r[$chave]" :altura="10"
                                                        :nomes="$chave === 'piso' ? \App\Services\IamgrApi::CONDICOES : \App\Services\IamgrApi::TRAFEGO"
                                                        :cores="$chave === 'piso' ? \App\Services\IamgrApi::CORES_CONDICAO : \App\Services\IamgrApi::CORES_TRAFEGO" />
                                                @elseif($r[$chave] === null)
                                                    <span class="text-muted">—</span>
                                                @else
                                                    @php
                                                        $valorBase = $resultados[$base][$chave];
                                                        // diferença face ao 1.º dia, na unidade da métrica (km, km/h, ...)
                                                        $variacao = ! $loop->first && $valorBase !== null ? $r[$chave] - $valorBase : null;
                                                    @endphp
                                                    <div class="d-flex align-items-baseline gap-2">
                                                        <span class="fs-5 fw-bold">{{ is_float($r[$chave]) ? number_format($r[$chave], 1, ',', ' ') : number_format($r[$chave], 0, ',', ' ') }}</span>
                                                        @if($variacao !== null && round($variacao, 1) != 0)
                                                            <span class="small text-nowrap {{ $variacao > 0 ? 'text-success' : 'text-danger' }}">
                                                                <i class="bi bi-arrow-{{ $variacao > 0 ? 'up' : 'down' }}"></i>{{ $variacao > 0 ? '+' : '−' }}{{ is_float($variacao) ? number_format(abs($variacao), 1, ',', ' ') : number_format(abs($variacao), 0, ',', ' ') }} {{ $unidade }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <div class="progress mt-1" style="height: 6px;">
                                                        <div class="progress-bar" style="width: {{ $r[$chave] / $max * 100 }}%; background: {{ $CORES[$loop->index] }}"></div>
                                                    </div>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @empty
                                    <tr><td colspan="{{ count($dias) + 1 }}" class="text-center text-muted py-4">Escolha pelo menos uma métrica.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Sessões de cada dia --}}
                <div class="card card-painel">
                    <div class="card-header"><i class="bi bi-list-ul me-1"></i> Sessões</div>
                    <div class="card-body">
                        <div class="row g-3">
                            @foreach($resultados as $dia => $r)
                                <div class="col-md">
                                    <div class="fw-bold mb-2">
                                        <span class="legenda-ponto" style="background: {{ $CORES[$loop->index] }}"></span>
                                        {{ \Carbon\Carbon::parse($dia)->format('d-m-Y') }}
                                    </div>
                                    @forelse($r['sessoes_lista'] as $s)
                                        <div class="border rounded px-2 py-1 mb-1 small" wire:key="s-{{ $dia }}-{{ $s['session_id'] }}">
                                            <div class="d-flex justify-content-between">
                                                <strong>{{ $s['inicio'] }} · #{{ $s['session_id'] }}</strong>
                                                <span class="text-muted">{{ $s['vehicle_id'] }}</span>
                                            </div>
                                            <div class="text-muted">
                                                {{ number_format($s['dist_m'] / 1000, 1, ',', ' ') }} km ·
                                                {{ $s['velocidade'] !== null ? round($s['velocidade']).' km/h' : '—' }} ·
                                                <span class="legenda-ponto" style="background: {{ \App\Services\IamgrApi::CORES_CONDICAO[$s['condicao']] ?? '#6c757d' }}"></span>{{ \App\Services\IamgrApi::condicao($s['condicao']) }}
                                            </div>
                                        </div>
                                    @empty
                                        <div class="text-muted small">Nenhuma sessão com estes filtros.</div>
                                    @endforelse
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
