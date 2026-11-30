{{-- Calendário em que só os dias com dados (rodeados a azul) podem ser escolhidos.
     modelo: propriedade Livewire com a escolha (string 'Y-m-d' ou null quando max = 1; array de dias quando max > 1)
     disponiveis: propriedade Livewire com a lista dos dias que têm dados ('Y-m-d')
     max: quantos dias se podem escolher; cores: cor de cada dia escolhido, pela ordem
     Uso: <x-calendario modelo="dia" disponiveis="diasDisponiveis" /> --}}
@props(['modelo', 'disponiveis', 'max' => 1, 'cores' => ['#0d6efd']])

<div x-data="{
        sel: $wire.entangle('{{ $modelo }}').live,
        disponiveis: $wire.entangle('{{ $disponiveis }}'),
        cores: @js($cores),
        max: {{ (int) $max }},
        ano: new Date().getFullYear(),
        mes: new Date().getMonth(),
        nomesMeses: ['Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'],
        init() { this.irParaUltimo(); this.$watch('disponiveis', () => this.irParaUltimo()); },
        lista() { return this.max === 1 ? (this.sel ? [this.sel] : []) : [...(this.sel || [])].sort(); },
        irParaUltimo() {
            const alvo = this.lista().at(-1) || [...(this.disponiveis || [])].sort().at(-1);
            if (!alvo) return;
            const [a, m] = alvo.split('-').map(Number);
            this.ano = a; this.mes = m - 1;
        },
        iso(d) { return `${this.ano}-${String(this.mes + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`; },
        vazios() { return (new Date(this.ano, this.mes, 1).getDay() + 6) % 7; },
        total() { return new Date(this.ano, this.mes + 1, 0).getDate(); },
        temDados(d) { return (this.disponiveis || []).includes(this.iso(d)); },
        indice(d) { return this.lista().indexOf(this.iso(d)); },
        cheio() { return this.max > 1 && this.lista().length >= this.max; },
        mudarMes(n) { const dt = new Date(this.ano, this.mes + n, 1); this.ano = dt.getFullYear(); this.mes = dt.getMonth(); },
        alternar(d) {
            const dia = this.iso(d);
            if (!this.temDados(d)) return;
            if (this.max === 1) { this.sel = this.sel === dia ? null : dia; return; }
            const atual = this.lista();
            if (atual.includes(dia)) this.sel = atual.filter((x) => x !== dia);
            else if (!this.cheio()) this.sel = [...atual, dia].sort();
        },
     }">
    <div class="border rounded p-2" :class="!(disponiveis || []).length && 'opacity-50 pe-none'">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <button type="button" class="btn btn-sm btn-light" @click="mudarMes(-1)">&laquo;</button>
            <strong class="small" x-text="`${nomesMeses[mes]} ${ano}`"></strong>
            <button type="button" class="btn btn-sm btn-light" @click="mudarMes(1)">&raquo;</button>
        </div>
        <div class="d-grid text-center small" style="grid-template-columns: repeat(7, 1fr); gap: 2px;">
            <template x-for="s in ['S','T','Q','Q','S','S','D']"><div class="text-muted fw-bold" x-text="s"></div></template>
            <template x-for="i in vazios()"><div></div></template>
            <template x-for="d in total()" :key="iso(d)">
                <button type="button" class="btn btn-sm p-0 rounded-circle mx-auto"
                        style="width: 30px; height: 30px;"
                        :style="indice(d) >= 0 ? `background:${cores[indice(d) % cores.length]};color:#fff` : ''"
                        :class="indice(d) >= 0 ? 'fw-bold'
                            : (temDados(d) ? 'border border-2 border-primary text-primary fw-bold' : 'text-muted opacity-50')"
                        :disabled="!temDados(d) || (indice(d) < 0 && cheio())"
                        @click="alternar(d)"
                        x-text="d"></button>
            </template>
        </div>
    </div>
</div>
