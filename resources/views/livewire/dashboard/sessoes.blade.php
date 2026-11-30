@section('title', 'Sessões')
@use('App\Services\IamgrApi')
<div wire:init="carregar">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
            <h1 class="h3 mb-0">Sessões</h1>
            <span class="text-muted">Cada viagem, com as estradas por onde passou</span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <div wire:loading class="spinner-border spinner-border-sm text-primary"></div>
            {{-- @if($carregado)
                <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="atualizar" title="Voltar a pedir as sessões à API">
                    <i class="bi bi-arrow-clockwise me-1"></i> Atualizar
                </button>
            @endif --}}
        </div>
    </div>

    @if(! $carregado)
        <div class="d-flex flex-column align-items-center justify-content-center text-muted" style="min-height: 50vh">
            <div class="spinner-border text-primary mb-3"></div>
            <div>A juntar as sessões de todas as estradas…</div>
        </div>
    @else
        <div class="row g-3">
            {{-- Filtros --}}
            <div class="col-lg-4 col-xl-3">
                <div class="card card-painel">
                    <div class="card-header"><i class="bi bi-funnel me-1"></i> Filtros</div>
                    <div class="card-body d-flex flex-column gap-4">
                        <div>
                            <label class="form-label fw-bold d-flex justify-content-between align-items-center">
                                Dia
                                @if($dia)
                                    <button type="button" class="btn btn-link btn-sm p-0" wire:click="$set('dia', null)">todos os dias</button>
                                @else
                                    <span class="fw-normal text-muted small">todos</span>
                                @endif
                            </label>
                            <x-calendario modelo="dia" disponiveis="diasDisponiveis" />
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

                        <div>
                            <label class="form-label fw-bold">Passou pela estrada</label>
                            <select class="form-select form-select-sm" wire:model.live="estrada">
                                <option value="">Qualquer estrada</option>
                                @foreach($estradasDisponiveis as $r)
                                    <option value="{{ $r }}">{{ $r }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="form-label fw-bold">Ordenar por</label>
                            <select class="form-select form-select-sm" wire:model.live="ordem">
                                <option value="recentes">Mais recentes</option>
                                <option value="antigas">Mais antigas</option>
                                <option value="distancia">Maior distância</option>
                                <option value="duracao">Maior duração</option>
                            </select>
                        </div>

                        <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="limparFiltros">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Repor filtros
                        </button>
                    </div>
                </div>
            </div>

            {{-- Resultados --}}
            <div class="col-lg-8 col-xl-9">
                <div class="row g-3 mb-3">
                    @foreach([
                        ['Sessões', number_format($total, 0, ',', ' '), 'bi-car-front', 'primary'],
                        ['Veículos', $resumo['veiculos'], 'bi-truck', 'info'],
                        ['Distância', number_format($resumo['km'], 0, ',', ' ').' km', 'bi-signpost-2', 'warning'],
                        ['Passagens', number_format($resumo['passagens'], 0, ',', ' '), 'bi-arrow-left-right', 'success'],
                    ] as [$titulo, $valor, $icone, $cor])
                        <div class="col-sm-6 col-xl-3">
                            <div class="card kpi-card h-100">
                                <div class="card-body d-flex align-items-center gap-3">
                                    <div class="kpi-icone bg-{{ $cor }}-subtle text-{{ $cor }}"><i class="bi {{ $icone }}"></i></div>
                                    <div>
                                        <div class="text-muted small">{{ $titulo }}</div>
                                        <div class="kpi-valor">{{ $valor }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="card card-painel">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Início</th>
                                    <th>Veículo</th>
                                    <th class="text-end">Duração</th>
                                    <th class="text-end">Distância</th>
                                    <th class="text-end">Velocidade</th>
                                    <th>Estradas</th>
                                    <th style="width: 140px">Piso</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($sessoes as $s)
                                    @php $aberto = $aberta === $s['session_id']; @endphp
                                    <tr wire:key="sessao-{{ $s['session_id'] }}" wire:click="abrir({{ $s['session_id'] }})"
                                        style="cursor: pointer" class="{{ $aberto ? 'table-active' : '' }}">
                                        <td>
                                            <div class="fw-semibold">{{ $s['inicio_local']->format('d-m-Y') }}</div>
                                            <div class="small text-muted">{{ $s['inicio_local']->format('H:i') }}–{{ $s['fim_local']->format('H:i') }} · #{{ $s['session_id'] }}</div>
                                        </td>
                                        <td><span class="badge text-bg-light border">{{ $s['vehicle_id'] }}</span></td>
                                        <td class="text-end text-nowrap">
                                            {{ $s['duracao_min'] >= 60 ? intdiv($s['duracao_min'], 60).'h'.sprintf('%02d', $s['duracao_min'] % 60) : $s['duracao_min'].' min' }}
                                        </td>
                                        <td class="text-end text-nowrap">{{ number_format($s['dist_km'], 1, ',', ' ') }} km</td>
                                        <td class="text-end text-nowrap">{{ $s['velocidade'] !== null ? $s['velocidade'].' km/h' : '—' }}</td>
                                        <td>
                                            @foreach(collect($s['estradas'])->pluck('road_ref')->unique()->take(4) as $r)
                                                <span class="badge rounded-pill {{ $r === $estrada ? 'text-bg-primary' : 'text-bg-secondary' }}">{{ $r }}</span>
                                            @endforeach
                                            @if(($n = collect($s['estradas'])->pluck('road_ref')->unique()->count()) > 4)
                                                <span class="small text-muted">+{{ $n - 4 }}</span>
                                            @endif
                                        </td>
                                        <td><x-barra-distribuicao :dist="$s['piso']" :nomes="IamgrApi::CONDICOES" :cores="IamgrApi::CORES_CONDICAO" :legenda="false" :altura="8" /></td>
                                        <td class="text-end"><i class="bi bi-chevron-{{ $aberto ? 'up' : 'down' }} text-muted"></i></td>
                                    </tr>

                                    @if($aberto)
                                        <tr wire:key="detalhe-{{ $s['session_id'] }}" class="table-active">
                                            <td colspan="8" class="p-3">
                                                <div class="row g-3 mb-3">
                                                    <div class="col-md-6">
                                                        <strong class="d-block mb-1 small">Estado do piso (por distância)</strong>
                                                        <x-barra-distribuicao :dist="$s['piso']" :nomes="IamgrApi::CONDICOES" :cores="IamgrApi::CORES_CONDICAO" />
                                                    </div>
                                                    <div class="col-md-6">
                                                        <strong class="d-block mb-1 small">Tráfego (por distância)</strong>
                                                        <x-barra-distribuicao :dist="$s['trafego']" :nomes="IamgrApi::TRAFEGO" :cores="IamgrApi::CORES_TRAFEGO" />
                                                    </div>
                                                </div>
                                                <table class="table table-sm bg-white mb-0 small">
                                                    <thead>
                                                        <tr>
                                                            <th>Estrada</th>
                                                            <th>Horas</th>
                                                            <th class="text-end">Passagens</th>
                                                            <th class="text-end">Distância</th>
                                                            <th class="text-end">Velocidade</th>
                                                            <th>Piso</th>
                                                            <th class="text-end">Concordância</th>
                                                            <th>Tráfego</th>
                                                            <th></th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach($s['estradas'] as $e)
                                                            <tr>
                                                                <td class="fw-semibold">{{ $e['road_ref'] }}</td>
                                                                <td class="text-nowrap">
                                                                    {{ \Carbon\Carbon::parse($e['inicio'])->setTimezone('Europe/Lisbon')->format('H:i') }}–{{ \Carbon\Carbon::parse($e['fim'])->setTimezone('Europe/Lisbon')->format('H:i') }}
                                                                </td>
                                                                <td class="text-end">{{ $e['passagens'] }}</td>
                                                                <td class="text-end text-nowrap">{{ number_format($e['dist_m'] / 1000, 1, ',', ' ') }} km</td>
                                                                <td class="text-end text-nowrap">{{ $e['velocidade'] !== null ? round($e['velocidade']).' km/h' : '—' }}</td>
                                                                <td class="text-nowrap">
                                                                    <span class="legenda-ponto" style="background: {{ IamgrApi::CORES_CONDICAO[$e['condicao']] ?? '#6c757d' }}"></span>{{ IamgrApi::condicao($e['condicao']) }}
                                                                </td>
                                                                <td class="text-end">{{ $e['concordancia'] !== null ? round($e['concordancia'] * 100).'%' : '—' }}</td>
                                                                <td class="text-nowrap">{{ IamgrApi::trafego($e['trafego']) }}</td>
                                                                <td class="text-end">
                                                                    <a href="{{ route('comparar', ['estrada' => $e['road_ref']]) }}" wire:click.stop
                                                                       class="btn btn-link btn-sm p-0" title="Comparar os dias desta estrada">
                                                                        <i class="bi bi-calendar-range"></i>
                                                                    </a>
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </td>
                                        </tr>
                                    @endif
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-5">
                                            <i class="bi bi-search fs-3 d-block mb-2"></i>
                                            Nenhuma sessão com estes filtros.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($totalPaginas > 1)
                        @php
                            $inicioJanela = max(1, $pagina - 2);
                            $fimJanela = min($totalPaginas, $pagina + 2);
                        @endphp
                        <div class="card-footer bg-transparent d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <small class="text-muted">
                                {{ ($pagina - 1) * $porPagina + 1 }}–{{ min($pagina * $porPagina, $total) }} de {{ $total }} sessões
                            </small>
                            <ul class="pagination pagination-sm mb-0">
                                <li class="page-item {{ $pagina <= 1 ? 'disabled' : '' }}">
                                    <button class="page-link" wire:click="irParaPagina({{ $pagina - 1 }})">&laquo;</button>
                                </li>
                                @if($inicioJanela > 1)
                                    <li class="page-item"><button class="page-link" wire:click="irParaPagina(1)">1</button></li>
                                    @if($inicioJanela > 2)<li class="page-item disabled"><span class="page-link">…</span></li>@endif
                                @endif
                                @for($p = $inicioJanela; $p <= $fimJanela; $p++)
                                    <li class="page-item {{ $p === $pagina ? 'active' : '' }}">
                                        <button class="page-link" wire:click="irParaPagina({{ $p }})">{{ $p }}</button>
                                    </li>
                                @endfor
                                @if($fimJanela < $totalPaginas)
                                    @if($fimJanela < $totalPaginas - 1)<li class="page-item disabled"><span class="page-link">…</span></li>@endif
                                    <li class="page-item"><button class="page-link" wire:click="irParaPagina({{ $totalPaginas }})">{{ $totalPaginas }}</button></li>
                                @endif
                                <li class="page-item {{ $pagina >= $totalPaginas ? 'disabled' : '' }}">
                                    <button class="page-link" wire:click="irParaPagina({{ $pagina + 1 }})">&raquo;</button>
                                </li>
                            </ul>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
