@section('title', 'Dashboard')
<div>
    <div>
        <h1 class="mb-4">Dashboard</h1>
        <div class="row">
            <div class="col-3">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Nº de Viagens</h5>
                        <p class="card-text">120</p>
                    </div>
                </div>
            </div>
            <div class="col-3">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Nº de Viagens</h5>
                        <p class="card-text">120</p>
                    </div>
                </div>
            </div>
            <div class="col-3">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Nº de Viagens</h5>
                        <p class="card-text">120</p>
                    </div>
                </div>
            </div>
            <div class="col-3">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Nº de Viagens</h5>
                        <p class="card-text">120</p>
                    </div>
                </div>
            </div>
        </div>
        <h1>Mapa:</h1>
        <select class="form-select mb-3" aria-label="Selecione uma estrada" wire:change="changeRoad" wire:model="selectedRoad">
            <option selected>Selecione uma estrada</option>
            @forelse($roads as $road)
                <option value="{{ $road }}">{{ $road }}</option>
            @empty
                <option value="">Nenhuma estrada encontrada</option>
            @endforelse
        </select>
        @if($selectedRoad)
            @forelse($pontos as $ponto)
                <div class="card mb-2" wire:click="selecionarJanela('{{ $ponto['session_id'] }}')">
                    <div class="card-body">
                        <h5 class="card-title">Sessão {{ $ponto['session_id'] }}</h5>
                        <p class="card-text">
                            Início: {{ $ponto['inicio'] }} ·
                            {{ $ponto['dist_km'] }} km
                        </p>
                    </div>
                </div>
            @empty
                <div class="alert alert-warning" role="alert">
                    Nenhuma sessão encontrada para a estrada selecionada.
                </div>
            @endforelse

            @if($totalSessoes > $porPagina)
                @php
                    $ultima = $this->totalPaginas();
                    $inicioJanela = max(1, $pagina - 2);
                    $fimJanela = min($ultima, $pagina + 2);
                @endphp
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <small class="text-muted">
                        {{ ($pagina - 1) * $porPagina + 1 }}–{{ min($pagina * $porPagina, $totalSessoes) }}
                        de {{ $totalSessoes }} sessões
                    </small>
                    <nav>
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
                            @if($fimJanela < $ultima)
                                @if($fimJanela < $ultima - 1)<li class="page-item disabled"><span class="page-link">…</span></li>@endif
                                <li class="page-item"><button class="page-link" wire:click="irParaPagina({{ $ultima }})">{{ $ultima }}</button></li>
                            @endif
                            <li class="page-item {{ $pagina >= $ultima ? 'disabled' : '' }}">
                                <button class="page-link" wire:click="irParaPagina({{ $pagina + 1 }})">&raquo;</button>
                            </li>
                        </ul>
                    </nav>
                </div>
            @endif
        @endif
        <div wire:ignore>
            <div id="busca" style="margin-bottom: 8px;"></div>
            <div id="mapa" style="height: 500px;"></div>
        </div>
    </div>
</div>
@push('script')
    <script type="module">
        (async () => {
            const {
                Map,
                InfoWindow
            } = await importLibrary('maps');
            const {
                AdvancedMarkerElement
            } = await importLibrary('marker');
            const {
                PlaceAutocompleteElement
            } = await importLibrary('places');

            const mapa = new Map(document.getElementById('mapa'), {
                center: {
                    lat: 39.4889393,
                    lng: -8.2670314
                },
                zoom: 10,
                mapId: 'DEMO_MAP_ID',
            });

            const info = new InfoWindow();

            const desenhar = (p) => {
                const marcador = new AdvancedMarkerElement({
                    map: mapa,
                    position: {
                        lat: p.lat,
                        lng: p.lng
                    },
                    title: p.nome,
                });
                marcador.addListener('click', () => {
                    info.setContent(p.nome);
                    info.open({
                        map: mapa,
                        anchor: marcador
                    });
                });
            };
            @json($pontos).forEach(desenhar);

            let linhas = [];

            const cores = { good: '#198754', fair: '#ffc107', poor: '#dc3545' };
            const corBase = (j) => cores[j.condicao] ?? '#0d6efd';

            const conteudo = (j) => {
                const div = document.createElement('div');
                const linhasInfo = [
                    // ['Janela', j.janela_key],
                    ['Estrada', j.estrada],
                    ['Início', new Date(j.inicio).toLocaleString('pt-PT')],
                    ['Fim', new Date(j.fim).toLocaleString('pt-PT')],
                    ['Distância', `${j.dist_m} m`],
                    ['Velocidade média', `${j.velocidade} km/h`],
                    ['Limite', j.limite ? `${j.limite} km/h` : '—'],
                    ['Condição', j.condicao ?? '—'],
                    ['Piso', j.piso ?? '—'],
                    ['Conformidade de velocidade', j.speed_compliance_label ?? '—'],
                    ['Fluxo de tráfego', j.traffic_flow_label ?? '—'],
                ];
                linhasInfo.forEach(([rotulo, valor]) => {
                    const p = document.createElement('div');
                    const b = document.createElement('strong');
                    b.textContent = rotulo + ': ';
                    p.append(b, String(valor));
                    div.append(p);
                });
                return div;
            };

            Livewire.on('mostrar-janelas', ({ janelas }) => {
                linhas.forEach((l) => l.setMap(null)); // apaga a sessão anterior
                linhas = [];
                info.close();
                if (!janelas.length) return;

                const limites = new google.maps.LatLngBounds();

                janelas.forEach((j) => {
                    const linha = new google.maps.Polyline({
                        path: j.trajeto,
                        map: mapa,
                        strokeColor: corBase(j),
                        strokeWeight: 6,
                    });

                    linha.addListener('mouseover', () => linha.setOptions({ strokeWeight: 10 }));
                    linha.addListener('mouseout', () => linha.setOptions({ strokeWeight: 6 }));

                    linha.addListener('click', (e) => {
                        info.setContent(conteudo(j));
                        info.setPosition(e.latLng);
                        info.open({ map: mapa });
                    });

                    j.trajeto.forEach((p) => limites.extend(p));
                    linhas.push(linha);
                });

                mapa.fitBounds(limites);
            });
        })();
    </script>
@endpush
