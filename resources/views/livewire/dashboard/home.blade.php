@section('title', 'Dashboard')
@use('App\Services\IamgrApi')
@php
    $e = $estrada;
    $kpis = $e ? [
        ['Sessões', number_format($e['session_count'], 0, ',', ' '), 'bi-car-front', 'primary'],
        ['Veículos', $e['vehicle_count'], 'bi-truck', 'info'],
        ['Velocidade mediana', $e['median_speed_kmh'] !== null ? round($e['median_speed_kmh']).' km/h' : '—', 'bi-speedometer2', 'warning'],
        ['Estado do piso', IamgrApi::condicao($e['main_road_condition'])
            .' · '.round(($e['road_condition'][$e['main_road_condition']] ?? 0) * 100).'%', 'bi-cone-striped',
            $e['main_road_condition'] === 'poor' ? 'danger' : ($e['main_road_condition'] === 'fair' ? 'warning' : 'success')],
    ] : [
        ['Estradas', count($roads), 'bi-signpost-split', 'primary'],
        ['Segmentos classificados', number_format(collect($roads)->sum('segment_count'), 0, ',', ' '), 'bi-bounding-box', 'info'],
        ['Passagens', number_format(collect($roads)->sum('pass_count'), 0, ',', ' '), 'bi-arrow-left-right', 'warning'],
        ['Última leitura', $roads ? \Carbon\Carbon::parse(collect($roads)->max('last_seen'))->setTimezone('Europe/Lisbon')->format('d-m-Y H:i') : '—', 'bi-clock-history', 'success'],
    ];
@endphp
<div>
    {{-- Cabeçalho --}}
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
            <h1 class="h3 mb-0">Dashboard</h1>
            <span class="text-muted">
                @if($e)
                    {{ $selectedRoad }} · {{ implode(', ', array_slice($e['street_names'] ?? [], 0, 2)) ?: 'sem nome' }}
                @else
                    Visão geral de todas as estradas
                @endif
            </span>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <div wire:loading wire:target="selectedRoad" class="spinner-border spinner-border-sm text-primary"></div>
            <select class="form-select" style="min-width: 260px" aria-label="Estrada" wire:model.live="selectedRoad">
                <option value="">Todas as estradas</option>
                @foreach($roads as $ref => $r)
                    <option value="{{ $ref }}">{{ $ref }} — {{ $r['session_count'] }} sessões</option>
                @endforeach
            </select>
            @if($e)
                <a href="{{ route('comparar', ['estrada' => $selectedRoad]) }}" class="btn btn-outline-primary text-nowrap">
                    <i class="bi bi-calendar-range me-1"></i> Comparar dias
                </a>
            @endif
        </div>
    </div>

    {{-- Indicadores --}}
    <div class="row g-3 mb-4">
        @foreach($kpis as [$titulo, $valor, $icone, $cor])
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

    <div class="row g-3">
        {{-- Mapa --}}
        <div class="{{ $e ? 'col-xl-8' : 'col-12' }}">
            <div class="card card-painel h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-map me-1"></i> Mapa</span>
                    <span class="small fw-normal">
                        @foreach(['good', 'fair', 'poor'] as $c)
                            <span class="ms-2"><span class="legenda-ponto" style="background: {{ IamgrApi::CORES_CONDICAO[$c] }}"></span>{{ IamgrApi::condicao($c) }}</span>
                        @endforeach
                    </span>
                </div>
                <div class="card-body p-0 position-relative">
                    <div wire:ignore>
                        <div id="mapa" style="height: 520px;" class="rounded-bottom"></div>
                    </div>
                    @unless($e)
                        <div class="position-absolute top-50 start-50 translate-middle bg-white rounded shadow-sm px-4 py-3 text-center">
                            <i class="bi bi-signpost-split fs-3 text-primary"></i>
                            <div>Escolha uma estrada para ver os seus segmentos</div>
                        </div>
                    @endunless
                </div>
            </div>
        </div>

        {{-- Perfil da estrada --}}
        @if($e)
            @php
                $v = $e['speed_kmh'];
                $p = $e['road_condition_profile'];
                $horas = collect($e['traffic_by_hour'] ?? [])->keyBy('hour');
                $maxHora = max(1, $horas->max('pass_count'));
            @endphp
            <div class="col-xl-4">
                <div class="card card-painel h-100">
                    <div class="card-header"><i class="bi bi-clipboard-data me-1"></i> Perfil da estrada</div>
                    <div class="card-body d-flex flex-column gap-4">
                        <div>
                            <div class="d-flex justify-content-between mb-1">
                                <strong>Estado do piso</strong>
                                <span class="small text-muted">confiança {{ round($p['median_confidence'] * 100) }}%</span>
                            </div>
                            <x-barra-distribuicao :dist="$p['classes']" :nomes="IamgrApi::CONDICOES" :cores="IamgrApi::CORES_CONDICAO" />
                            @if($p['pass_agreement'] !== null)
                                <div class="small text-muted mt-1">
                                    {{ round($p['pass_agreement'] * 100) }}% das passagens concordam com o segmento
                                </div>
                            @endif
                        </div>

                        <div>
                            <strong class="d-block mb-1">Tráfego</strong>
                            <x-barra-distribuicao :dist="$e['traffic_flow']" :nomes="IamgrApi::TRAFEGO" :cores="IamgrApi::CORES_TRAFEGO" />
                        </div>

                        <div>
                            <strong class="d-block mb-2">Velocidade (km/h)</strong>
                            <div class="row text-center g-2">
                                @foreach([
                                    ['Mediana', $v['median'] !== null ? round($v['median']) : null],
                                    ['Limite', $v['limit_kmh'] !== null ? round($v['limit_kmh']) : null],
                                ] as [$rotulo, $valor])
                                    <div class="col-3">
                                        <div class="bg-light rounded py-2">
                                            <div class="fw-bold">{{ $valor ?? '—' }}</div>
                                            <div class="small text-muted">{{ $rotulo }}</div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            @if($v['time_over_limit_share'] !== null)
                                <div class="small mt-2">
                                    <i class="bi bi-exclamation-triangle text-warning"></i>
                                    {{ round($v['time_over_limit_share'] * 100) }}% do tempo acima do limite
                                </div>
                            @endif
                        </div>

                        <div>
                            <strong class="d-block mb-1">Passagens por hora</strong>
                            <div class="d-flex align-items-end gap-1" style="height: 70px;">
                                @for($h = 0; $h < 24; $h++)
                                    @php $n = $horas[$h]['pass_count'] ?? 0; @endphp
                                    <div class="flex-fill bg-primary rounded-top {{ $n ? '' : 'opacity-25' }}"
                                         style="height: {{ $n ? max(4, $n / $maxHora * 100) : 2 }}%"
                                         title="{{ $h }}h: {{ $n }} passagens"></div>
                                @endfor
                            </div>
                            <div class="d-flex justify-content-between small text-muted"><span>0h</span><span>12h</span><span>23h</span></div>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>

@push('script')
    <script type="module">
        (async () => {
            const { Map, InfoWindow } = await importLibrary('maps');
            const { AdvancedMarkerElement } = await importLibrary('marker');

            const mapa = new Map(document.getElementById('mapa'), {
                center: { lat: 39.5, lng: -8.2 },
                zoom: 7,
                mapId: 'DEMO_MAP_ID',
                streetViewControl: false,
                mapTypeControl: false,
            });

            const info = new InfoWindow();
            let marcadores = [];

            const conteudo = (s) => {
                const div = document.createElement('div');
                div.style.minWidth = '200px';
                const titulo = document.createElement('strong');
                titulo.textContent = s.nome;
                div.append(titulo);
                [
                    ['Estado do piso', `${s.condicao_nome} (${s.confianca}% de confiança)`],
                    ['Sessões no perfil', s.sessoes],
                    ['Tráfego mais comum', s.trafego],
                ].forEach(([rotulo, valor]) => {
                    const p = document.createElement('div');
                    p.className = 'small';
                    const b = document.createElement('span');
                    b.className = 'text-muted';
                    b.textContent = rotulo + ': ';
                    p.append(b, String(valor));
                    div.append(p);
                });
                return div;
            };

            const ponto = (s) => {
                const el = document.createElement('div');
                el.style.cssText = `width:14px;height:14px;border-radius:50%;background:${s.cor};border:2px solid #fff;box-shadow:0 0 3px rgba(0,0,0,.5);cursor:pointer`;
                return el;
            };

            const limparMapa = () => {
                marcadores.forEach((m) => (m.map = null));
                marcadores = [];
                info.close();
            };

            Livewire.on('limpar-mapa', () => {
                limparMapa();
                mapa.setCenter({ lat: 39.5, lng: -8.2 });
                mapa.setZoom(7);
            });

            // cada segmento classificado de ~200 m da estrada, no seu ponto central, com a cor do estado do piso
            Livewire.on('mostrar-segmentos', ({ segmentos }) => {
                limparMapa();
                if (!segmentos.length) return;

                const limites = new google.maps.LatLngBounds();

                segmentos.forEach((s) => {
                    const m = new AdvancedMarkerElement({
                        map: mapa,
                        position: { lat: s.lat, lng: s.lng },
                        title: `${s.nome} · ${s.condicao_nome}`,
                        content: ponto(s),
                    });
                    m.addListener('click', () => {
                        info.setContent(conteudo(s));
                        info.open({ map: mapa, anchor: m });
                    });
                    limites.extend({ lat: s.lat, lng: s.lng });
                    marcadores.push(m);
                });

                mapa.fitBounds(limites, 40);
            });
        })();
    </script>
@endpush
