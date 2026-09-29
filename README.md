# IAMGR Dashboard

> _Descreva aqui, em uma ou duas frases, o que é o projeto e para quem ele é._

## Sobre o projeto

<!-- Preencha esta seção com os detalhes do seu projeto. -->

**Objetivo:** _qual problema o dashboard resolve?_

**Funcionalidades principais:**

- [x] Autenticação de usuários (login, registro, recuperação de senha)
- [ ] _Funcionalidade 2_
- [ ] _Funcionalidade 3_

**Equipe:**

| Nome | Função | GitHub |
| ---- | ------ | ------ |
| _Nome_ | _Função_ | [@usuario](https://github.com/usuario) |

## Tecnologias

- [Laravel 13](https://laravel.com/docs) (PHP 8.3+)
- [Laravel UI](https://github.com/laravel/ui) (autenticação com Bootstrap)
- Bootstrap 5 + Sass e Tailwind CSS 4
- [Vite](https://vite.dev) para compilar os assets
- PostgreSQL (ou MySQL/MariaDB)

---

## Tutorial: rodando o projeto localmente

### 1. Pré-requisitos

Instale e confira as versões:

```sh
php -v        # 8.3 ou superior
composer -V
node -v       # 20 ou superior
npm -v
psql --version
```

Se ainda não tiver PHP e Composer no macOS, o jeito mais rápido é:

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

Copie o arquivo de exemplo e gere a chave da aplicação:

```sh
cp .env.example .env
php artisan key:generate
```

### 5. Criar e configurar o banco de dados

Crie o banco no PostgreSQL:

```sh
createdb IAMGR
```

Depois edite o `.env` com os dados da sua base de dados:

```dotenv
DB_CONNECTION=pgsql
DB_HOST=localhost
DB_PORT=5432
DB_DATABASE=IAMGR
DB_USERNAME=seu_usuario
DB_PASSWORD=sua_senha

SESSION_CONNECTION=pgsql
```

> **Atenção:** o `.env.example` vem configurado para MySQL (`DB_CONNECTION=mysql`, porta `3306`).
> Se usar PostgreSQL, troque **também** o `SESSION_CONNECTION` para `pgsql`, senão aparece
> o erro `Unknown database` ao abrir o site.

### 6. Rodar as migrations

```sh
php artisan migrate
```

Isso cria as tabelas `users`, `sessions`, `cache`, `jobs` etc.

### 7. Iniciar o servidor

Em um terminal, suba o Laravel e o Vite juntos:

```sh
composer run dev
```

Ou, se preferir, em dois terminais separados:

```sh
php artisan serve   # terminal 1
npm run dev         # terminal 2
```

Acesse **http://localhost:8000**. Crie uma conta em `/register` e, depois do login, você será levado a `/home`.

> Sempre que alterar o `.env`, reinicie o servidor (`Ctrl+C` e rode de novo).
> Se mesmo assim não funcionar, rode `php artisan config:clear`.

---

## Comandos úteis

| Comando | O que faz |
| ------- | --------- |
| `composer run dev` | Sobe servidor, fila, logs e Vite |
| `composer run test` | Roda os testes |
| `npm run build` | Compila os assets para produção |
| `php artisan migrate:fresh --seed` | Recria o banco do zero com dados de exemplo |
| `php artisan route:list` | Lista todas as rotas |
| `php artisan tinker` | Console interativo do Laravel |
| `./vendor/bin/pint` | Formata o código PHP |

## Estrutura de pastas

```
app/
  Http/Controllers/   # Controllers (HomeController, Auth/...)
  Models/             # Models Eloquent (User)
database/
  migrations/         # Estrutura das tabelas
  seeders/            # Dados iniciais
resources/
  views/              # Telas Blade (home, auth, layouts)
  sass/, js/, css/    # Assets compilados pelo Vite
routes/
  web.php             # Rotas da aplicação
tests/                # Testes Feature e Unit
```

## Problemas comuns

**`SQLSTATE[HY000] [1049] Unknown database`**
O Laravel está tentando conectar no MySQL em vez do PostgreSQL. Confira `DB_CONNECTION` e
`SESSION_CONNECTION` no `.env`, rode `php artisan config:clear` e reinicie o servidor.

**`Vite manifest not found`**
Rode `npm run dev` (desenvolvimento) ou `npm run build` (produção).

**`No application encryption key has been specified`**
Rode `php artisan key:generate`.


