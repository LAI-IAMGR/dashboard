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
        <select class="form-select mb-3" aria-label="Selecione uma estrada">
            <option selected>Selecione uma estrada</option>
            @forelse($roads as $road)
                <option value="{{ $road }}">{{ $road }}</option>
            @empty
                <option value="">Nenhuma estrada encontrada</option>
            @endforelse
        </select>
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
        })();
    </script>
@endpush
