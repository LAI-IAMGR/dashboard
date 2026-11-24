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
        {{-- Calendário: só os dias com viagens na estrada escolhida (rodeados a azul) podem ser escolhidos --}}
        <div class="position-relative mb-3" style="max-width: 320px;"
             x-data="{
                aberto: false,
                dias: $wire.entangle('diasDisponiveis'),
                data: $wire.entangle('data').live,
                ano: new Date().getFullYear(),
                mes: new Date().getMonth(),
                nomesMeses: ['Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'],
                init() {
                    this.irParaUltimoDia();
                    this.$watch('dias', () => this.irParaUltimoDia());
                },
                irParaUltimoDia() {
                    const alvo = this.data || (this.dias.length ? [...this.dias].sort().at(-1) : null);
                    if (!alvo) return;
                    const [a, m] = alvo.split('-').map(Number);
                    this.ano = a; this.mes = m - 1;
                },
                iso(d) { return `${this.ano}-${String(this.mes + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`; },
                vazios() { return (new Date(this.ano, this.mes, 1).getDay() + 6) % 7; },
                total() { return new Date(this.ano, this.mes + 1, 0).getDate(); },
                temViagens(d) { return this.dias.includes(this.iso(d)); },
                mudarMes(n) { const dt = new Date(this.ano, this.mes + n, 1); this.ano = dt.getFullYear(); this.mes = dt.getMonth(); },
                escolher(d) { if (!this.temViagens(d)) return; this.data = this.iso(d); this.aberto = false; },
                formatada() { return this.data ? this.data.split('-').reverse().join('-') : ''; },
             }"
             @click.outside="aberto = false">
            <div class="input-group">
                <input type="text" readonly class="form-control bg-white" style="cursor: pointer"
                       :placeholder="dias.length ? 'Todas as datas' : 'Selecione primeiro uma estrada'"
                       :value="formatada()"
                       :disabled="!dias.length"
                       @click="aberto = !aberto">
                <button type="button" class="btn btn-outline-secondary" x-show="data" @click="data = null">&times;</button>
            </div>

            <div x-show="aberto" style="display: none; z-index: 1000; width: 300px;"
                 class="position-absolute card shadow mt-1 p-2">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <button type="button" class="btn btn-sm btn-light" @click="mudarMes(-1)">&laquo;</button>
                    <strong x-text="`${nomesMeses[mes]} ${ano}`"></strong>
                    <button type="button" class="btn btn-sm btn-light" @click="mudarMes(1)">&raquo;</button>
                </div>
                <div class="d-grid text-center small" style="grid-template-columns: repeat(7, 1fr); gap: 2px;">
                    <template x-for="s in ['S','T','Q','Q','S','S','D']"><div class="text-muted fw-bold" x-text="s"></div></template>
                    <template x-for="i in vazios()"><div></div></template>
                    <template x-for="d in total()" :key="iso(d)">
                        <button type="button" class="btn btn-sm p-0 rounded-circle mx-auto"
                                style="width: 34px; height: 34px;"
                                :class="data === iso(d)
                                    ? 'btn-primary'
                                    : (temViagens(d) ? 'border border-2 border-primary text-primary fw-bold' : 'text-muted opacity-50')"
                                :disabled="!temViagens(d)"
                                @click="escolher(d)"
                                x-text="d"></button>
                    </template>
                </div>
                <small class="text-muted mt-2">
                    <span class="d-inline-block rounded-circle border border-2 border-primary align-middle" style="width: 12px; height: 12px;"></span>
                    dias com viagens
                </small>
            </div>
        </div>
        @if($selectedRoad)
            @forelse($pontos as $ponto)
                <div wire:key="sessao-{{ $ponto['session_id'] }}"
                     class="card mb-2 {{ $sessaoSelecionada === $ponto['session_id'] ? 'border-primary border-2' : '' }}"
                     style="cursor: pointer"
                     wire:click="selecionarJanela({{ $ponto['session_id'] }})">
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
        <div wire:loading wire:target="selecionarJanela" class="text-muted mb-2">A carregar o percurso…</div>
        <div wire:ignore id="mapa-wrapper" style="display: none;">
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
                    ['Regime', j.regime ?? '—'],
                    ['Condição', `${j.condicao} (${j.condicao_conf}%)`],
                    ['Fluxo de tráfego', `${j.trafego} (${j.trafego_conf}%)`],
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

            const wrapper = document.getElementById('mapa-wrapper');

            const limparMapa = () => {
                linhas.forEach((l) => l.setMap(null)); // apaga a sessão anterior
                linhas = [];
                info.close();
            };

            Livewire.on('limpar-mapa', () => {
                limparMapa();
                wrapper.style.display = 'none';
            });

            Livewire.on('mostrar-janelas', ({ janelas }) => {
                limparMapa();
                wrapper.style.display = 'block';
                wrapper.scrollIntoView({ behavior: 'smooth', block: 'start' });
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
