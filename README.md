# IAMGR Dashboard

> Dashboard do projeto **IAMGR** (Inteligência Artificial aplicada à Mobilidade Rodoviária): mostra o estado do
> piso, o tráfego e a velocidade das estradas portuguesas, calculados a partir dos dados que um sensor instalado
> nos carros recolhe durante as viagens.

## Sobre o projeto

Cada veículo da frota tem um sensor (telemático) que, durante as viagens, envia para um servidor a posição GPS, a
velocidade, as acelerações e outros sinais do carro. Juntando as viagens de vários veículos pela mesma estrada,
modelos de IA aprendem, **sem labels**, como está essa estrada: se o piso está bom ou mau e como costuma ser o
tráfego. Este dashboard é a parte visível do projeto: mostra esses resultados num mapa e permite explorar e
comparar as viagens.

### Como os dados chegam aqui

```text
 Sensor no carro ──► Servidor ──► research-lab ──────────────► API ──────────────► Dashboard
 (GPS, velocidade,   (export de    (pipeline de IA: divide as     (FastAPI +           (este repositório:
  acelerações, ...)   sessões)      viagens em janelas, treina     PostgreSQL:          mapa, perfis das
                                    TS2Vec / GRU autoencoder,      /roads,              estradas, sessões
                                    K-means, e prevê o piso e      /roads/{road_ref})   e comparações)
                                    o tráfego por estrada)
```

| Repositório | O que faz |
| ----------- | --------- |
| `research-lab` | Pipeline de IA: das sessões em bruto às previsões de cada janela (treino não supervisionado) |
| [`api`](https://github.com/LAI-IAMGR/api) | Guarda as previsões em PostgreSQL e serve-as por estrada |
| `dashboard` (este) | Interface web que consome a API |

O dashboard **não tem dados próprios**: tudo vem da API, por isso ela tem de estar a correr.

### Funcionalidades

- **Dashboard** (`/`)
  - Indicadores gerais: estradas, segmentos classificados, passagens e última leitura.
  - Ao escolher uma estrada: mapa com cada segmento de ~200 m colorido pelo estado do piso (bom / razoável / mau).
  - Perfil da estrada: partes do piso e do tráfego, velocidade (mediana, p25–p75, p85, limite e tempo acima do
    limite) e passagens por hora do dia.
- **Sessões** (`/sessoes`)
  - Viagem a viagem, com as estradas por onde passou, a distância, a duração, a velocidade e o estado do piso.
  - Filtros por dia (calendário só com os dias que têm viagens), hora de início, veículo e estrada.
  - Detalhe de cada sessão, estrada a estrada.
- **Comparar dias** (`/comparar`)
  - A mesma estrada em até 4 dias diferentes, lado a lado.
  - Filtros por veículo e hora, e escolha das métricas a mostrar.
  - Diferença de cada métrica face ao primeiro dia (em km, km/h, %, ...).

### Glossário

| Termo | Significado |
| ----- | ----------- |
| **Sessão** | Uma viagem de um veículo (identificada por `session_id`) |
| **Janela / passagem** | Um troço de ~200 m de uma sessão: um veículo a passar num bocado de estrada |
| **Segmento** | Um troço fixo de ~200 m de uma estrada; junta as passagens de todas as sessões por ali |
| **Estrada** | Uma estrada com referência (`road_ref`: A1, IC2, EN103, ...) do OpenStreetMap |
| **Estado do piso** | `good` (bom), `fair` (razoável), `poor` (mau) ou `unknown`, decidido por segmento |
| **Tráfego** | `stopped`, `stop_and_go`, `slow`, `urban_flow`, `road_flow`, `highway_flow` ou `unknown` |
| **Concordância** | Parte das passagens cuja classe sozinha já era a do segmento (quanto as sessões concordam) |
| **p25 / p75 / p85** | Percentis: 25 %, 75 % ou 85 % das passagens ficam abaixo desse valor. O p85 é a *velocidade de operação* |

## Tecnologias

- [Laravel 13](https://laravel.com/docs) (PHP 8.3+) com [Livewire 3](https://livewire.laravel.com) e Alpine.js
- Bootstrap 5 + Sass, Bootstrap Icons e Tailwind CSS 4
- [Google Maps JavaScript API](https://developers.google.com/maps/documentation/javascript) para o mapa
- [Vite](https://vite.dev) para compilar os assets
- PostgreSQL para as sessões de utilizador e a cache (opcional: ver [passo 5](#5-base-de-dados))
- Docker (opcional)

---

## Tutorial: correr o projeto localmente

### 1. Pré-requisitos

Instala e confirma as versões:

```sh
php -v        # 8.3 ou superior
composer -V
node -v       # 20 ou superior
npm -v
psql --version   # só se usares PostgreSQL (passo 5)
```

Se ainda não tiveres PHP e Composer no macOS, o mais rápido é:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.4)"
```

### 2. Clonar o repositório

```sh
git clone https://github.com/LAI-IAMGR/dashboard.git
cd dashboard
```

### 3. Instalar as dependências

```sh
composer install
npm install
```

### 4. Configurar o ambiente

Copia o ficheiro de exemplo e gera a chave da aplicação:

```sh
cp .env.example .env
php artisan key:generate
```

Depois confirma no `.env`:

| Variável | O que é |
| -------- | ------- |
| `API_ENDPOINT` | Endereço da API IAMGR, por exemplo `http://127.0.0.1:8000` |
| `VITE_GOOGLE_MAPS_KEY` | Chave do Google Maps, para o mapa |

> **Cuidado com as portas:** a API e o `php artisan serve` usam os dois a porta 8000 por omissão. Se correres os
> dois no mesmo computador, põe um deles noutra porta (ver [Problemas comuns](#problemas-comuns)).

### 5. Base de dados

O dashboard só usa a base de dados para as sessões de utilizador e a cache. Tens duas opções:

**Sem base de dados (mais simples):** no `.env`, guarda tudo em ficheiro:

```dotenv
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
```

**Com PostgreSQL:** cria a base de dados, preenche o `.env` e corre as migrations:

```sh
createdb IAMGR
```

```dotenv
DB_CONNECTION=pgsql
DB_HOST=localhost
DB_PORT=5432
DB_DATABASE=IAMGR
DB_USERNAME=o_teu_utilizador
DB_PASSWORD=a_tua_palavra_passe
```

```sh
php artisan migrate
```

> **Atenção:** o `.env.example` vem configurado para MySQL (`DB_CONNECTION=mysql`, porta `3306`). Se usares
> PostgreSQL, troca para `pgsql` e a porta para `5432`.

### 6. Pôr a API a correr

Segue o README da [API](https://github.com/LAI-IAMGR/api). Com Docker, na pasta da API:

```sh
docker compose up -d --build
```

Confirma que responde em http://localhost:8000/health/db (`"status": "ok"`).

### 7. Iniciar o dashboard

Como a API já está na porta 8000, arranca o dashboard noutra porta. Em dois terminais:

```sh
php artisan serve --port=8080   # terminal 1
npm run dev                     # terminal 2
```

Abre **http://localhost:8080**.

> Sempre que alterares o `.env`, reinicia o servidor (`Ctrl+C` e corre de novo).
> Se mesmo assim não funcionar, corre `php artisan config:clear`.

---

## Tutorial: correr com Docker

Com Docker não é preciso instalar PHP, Composer, Node nem PostgreSQL: a imagem já traz tudo e compila os
assets sozinha. Só precisas do [Docker](https://docs.docker.com/get-started/get-docker/) (Docker Desktop no macOS e
no Windows).

### 1. Pôr a API a correr

Tal como no [passo 6](#6-pôr-a-api-a-correr) do tutorial local: com Docker, na pasta da API,
`docker compose up -d --build`, e confirma http://localhost:8000/health/db.

### 2. Configurar o `.env`

O contentor lê as variáveis do mesmo `.env` do tutorial local. Se ainda não tiveres um:

```sh
cp .env.example .env
```

Preenche pelo menos estas variáveis:

| Variável | Para quê |
| -------- | -------- |
| `APP_KEY` | Chave da aplicação (`base64:...`). Vê abaixo como a gerar |
| `VITE_GOOGLE_MAPS_KEY` | Chave do Google Maps, usada pelo mapa |

Para gerar a `APP_KEY` sem ter PHP instalado, constrói a imagem e pede-lhe a chave:

```sh
docker compose build
docker run --rm --entrypoint php iamgr-dashboard artisan key:generate --show
```

Copia o resultado (`base64:...`) para `APP_KEY=` no `.env`. Se tiveres PHP, `php artisan key:generate --show`
faz o mesmo.

Não precisas de mexer na base de dados nem no `API_ENDPOINT`: o `compose.yaml` já guarda as sessões e a cache em
ficheiro e aponta a API para `http://host.docker.internal:8000` (a API a correr no teu computador).

### 3. Arrancar o dashboard

Na pasta do dashboard:

```sh
docker compose up -d --build
```

A primeira vez demora alguns minutos (descarrega as imagens, instala as dependências e compila os assets).
Depois abre **http://localhost:8080**.

| Comando | O que faz |
| ------- | --------- |
| `docker compose up -d --build` | Constrói a imagem e arranca o contentor em segundo plano |
| `docker compose logs -f` | Mostra os logs (Laravel e Apache) |
| `docker compose ps` | Mostra se o contentor está a correr |
| `docker compose down` | Para e remove o contentor |

> O código **não** é atualizado sozinho dentro do contentor: depois de mudares código, views, assets ou a
> `VITE_GOOGLE_MAPS_KEY`, corre `docker compose up -d --build` outra vez. Para desenvolver, o tutorial local é
> mais prático.

### API noutra porta ou noutro servidor

Se a API não estiver em `localhost:8000`, passa o endereço em `DOCKER_API_ENDPOINT`:

```sh
DOCKER_API_ENDPOINT=http://host.docker.internal:8001 docker compose up -d   # API noutra porta
DOCKER_API_ENDPOINT=https://api.exemplo.pt docker compose up -d             # API publicada
```



**Docker: `exec /usr/local/bin/entrypoint: no such file or directory` (normalmente no Windows)**
O Git no Windows fez checkout do `docker/entrypoint.sh` com fins de linha `CRLF`. O `Dockerfile` já os limpa e o
`.gitattributes` obriga os `.sh` a LF, por isso basta fazer `git pull` e reconstruir:
`docker compose build --no-cache && docker compose up -d`.
