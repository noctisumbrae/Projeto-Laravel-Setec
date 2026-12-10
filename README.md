# Sistema de Gestão da Semana de Tecnologia — Fatec Presidente Prudente

Aplicação web desenvolvida em **Laravel 12** para apoiar a organização da Semana de Tecnologia da Fatec Presidente Prudente. O projeto integra os módulos produzidos pelas equipes da turma de **Análise e Desenvolvimento de Sistemas**, cobrindo desde o cadastro de participantes até a emissão de certificados e o controle de presença por QR Code.

> Módulo em destaque nesta branch: **Equipe 4 — presenças e check-in por QR Code**, com painel administrativo, geração de QR Codes offline e exportação CSV.

---

## Sumário

- [Funcionalidades](#funcionalidades)
- [Tecnologias e requisitos](#tecnologias-e-requisitos)
- [Configuração do projeto](#configuração-do-projeto)
- [Dados de demonstração](#dados-de-demonstração)
- [Check-in por QR Code (Equipe 4)](#check-in-por-qr-code-equipe-4)
- [Testes](#testes)
- [Estrutura do projeto](#estrutura-do-projeto)
- [Fluxo de branches](#fluxo-de-branches)
- [Solução de problemas](#solução-de-problemas)

---

## Funcionalidades

| Módulo | Principais recursos |
| --- | --- |
| **Participantes e inscrições** | Cadastro com CPF, login, recuperação de senha, inscrição na edição vigente, escolha de palestras/minicursos com validação de conflito de horário, limite por tipo e vagas. |
| **Edições, locais e atividades** | CRUD administrativo de edições (planejada/ativa/encerrada), locais (sala/laboratório/auditório), atividades e palestrantes. |
| **Presenças e QR Code** | Check-in do participante por link/QR Code, painel administrativo por atividade, marcação manual, exportação CSV e regeneração de token. |
| **Certificados** | Histórico do participante, emissão com carga horária válida (somente presenças confirmadas), download em PDF e validação pública por código. |
| **Relatórios** | Inscrições, atividades, presenças, carga horária, certificados e ocupação, com filtros e exportação CSV. |

---

## Tecnologias e requisitos

- PHP **8.2+** (testado com PHP 8.5)
- Composer 2
- MySQL/MariaDB **ou** SQLite (para demonstração rápida)
- Laravel 12
- Git
- Node.js/npm apenas se for necessário trabalhar com assets do Vite

Dependências relevantes já incluídas no `composer.json`:

- `barryvdh/laravel-dompdf` — geração dos certificados em PDF;
- `bacon/bacon-qr-code` — geração dos QR Codes em SVG, sem depender de serviços externos.

---

## Configuração do projeto

### 1. Clonar e instalar dependências

```bash
git clone <URL_DO_REPOSITORIO>
cd <NOME_DA_PASTA>
composer install
```

### 2. Criar o arquivo de ambiente

No Windows (Prompt de Comando):

```bat
copy .env.example .env
```

No PowerShell, Linux ou macOS:

```bash
cp .env.example .env
```

Gere a chave da aplicação:

```bash
php artisan key:generate
```

### 3. Configurar o banco de dados

O `.env.example` já vem preparado para MySQL/MariaDB:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=semana_tecnologia
DB_USERNAME=root
DB_PASSWORD=
```

Crie o banco `semana_tecnologia` e ajuste usuário/senha conforme o ambiente local.

**Alternativa com SQLite** (útil para demonstrações e testes):

```env
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
```

Crie o arquivo do banco:

```bash
# PowerShell
New-Item -ItemType File -Force database/database.sqlite

# Linux/macOS
touch database/database.sqlite
```

> **Nunca envie o arquivo `.env` para o GitHub.** O `database/database.sqlite` também está no `.gitignore`.

### 4. Executar migrations e dados de demonstração

```bash
php artisan migrate --seed
```

Para recriar tudo do zero:

```bash
php artisan migrate:fresh --seed
```

### 5. Iniciar a aplicação

```bash
php artisan serve
```

Acesse: <http://127.0.0.1:8000>

### 6. Assets front-end (opcional)

O layout principal usa `public/css/sistema.css`, servido diretamente, sem necessidade de build. O Vite permanece disponível para necessidades futuras:

```bash
npm install
npm run dev
```

---

## Dados de demonstração

O `DatabaseSeeder` executa o `Equipe2DemoSeeder`, que cria a edição 2026, locais, atividades e usuários de teste. Senha de todos os usuários de demonstração: **`senha1234`**.

| Perfil | E-mail | Observação |
| --- | --- | --- |
| Administrador | `admin@fatec.test` | Acesso aos módulos administrativos, presenças/QR Code e relatórios. |
| Aluno da Fatec | `aluno@fatec.test` | Pode criar inscrição e escolher atividades. |
| Público externo | `externo@teste.test` | Inscrição habilitada para externos na edição demo. |
| Participante confirmado | `ocupante@teste.test` | Já possui vaga confirmada na atividade de vaga única (mesa-redonda), útil para testar o check-in. |

> As senhas são armazenadas com hash pelo cast `hashed` do model `User`.

---

## Check-in por QR Code (Equipe 4)

### Como funciona

1. Cada atividade possui um `qr_token` único (migration `add_qr_token_to_atividades_table`).
2. O administrador abre **Presenças/QR** no menu e escolhe a atividade.
3. A tela de QR Code exibe o SVG e o link de check-in, que pode ser impresso.
4. O participante escaneia o código, autentica-se e confirma a presença.
5. O registro é gravado em `presencas`, vinculado à linha confirmada de `inscricao_atividade`.

### Regras aplicadas

- O check-in exige **login** e **vaga confirmada** na atividade (`inscricao_atividade.status = confirmada`).
- A presença só pode ser registrada dentro da janela da atividade:
  - abre **1 hora antes** do início;
  - fecha **2 horas após** o término.
- Cada vínculo `inscricao_atividade` possui **no máximo uma** presença (índice único).
- Regenerar o token invalida imediatamente todos os QR Codes impressos anteriormente.
- O administrador também pode marcar/desmarcar presença manualmente na lista da atividade.

### Ajuste para demonstrações

Para ignorar a janela de horário durante uma apresentação local, configure no `.env`:

```env
PRESENCA_SEM_JANELA=true
```

E limpe o cache de configuração:

```bash
php artisan config:clear
```

### Rotas principais

| Rota | Descrição |
| --- | --- |
| `GET /presenca/{token}` | Tela de check-in do participante. |
| `POST /presenca/{token}` | Confirma a presença. |
| `GET /minhas-presencas` | Histórico de presenças do participante. |
| `GET /admin/presencas` | Painel administrativo por edição. |
| `GET /admin/presencas/{atividade}` | Lista de confirmados e marcação manual. |
| `GET /admin/presencas/{atividade}/qrcode` | QR Code e link de check-in. |
| `POST /admin/presencas/{atividade}/qrcode/regenerar` | Gera novo token. |
| `GET /admin/presencas/{atividade}/csv` | Exporta a lista em CSV. |

---

## Testes

A suíte cobre o fluxo de certificados, inscrições, navegação geral e o módulo de presenças/QR Code:

```bash
php artisan test
```

Testes do módulo Equipe 4:

```bash
php artisan test --filter=PresencaQrCodeTest
```

Os testes usam SQLite em memória, conforme `phpunit.xml`, e não alteram o banco local.

---

## Estrutura do projeto

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── Admin/PresencaAdminController.php   # Equipe 4 - painel
│   │   ├── PresencaController.php              # Equipe 4 - check-in
│   │   ├── InscricaoController.php             # Equipe 2
│   │   ├── InscricaoAtividadeController.php    # Equipe 2
│   │   └── ...
│   ├── Middleware/SomenteAdministrador.php
│   └── Requests/                               # Validações por entidade
├── Models/
│   ├── Atividade.php  Edicao.php  Local.php
│   ├── Inscricao.php  InscricaoAtividade.php  Presenca.php
│   └── Speaker.php  User.php
├── Policies/InscricaoPolicy.php
└── Services/
    ├── CalculadoraCargaHoraria.php
    └── QrCodeService.php                       # Equipe 4

database/
├── migrations/                                 # Estrutura versionada
└── seeders/
    ├── DatabaseSeeder.php
    ├── Equipe2DemoSeeder.php
    └── CertificadosTesteSeeder.php

public/css/sistema.css                          # Estilos do projeto

resources/views/
├── layouts/app.blade.php
├── admin/presencas/                            # Equipe 4
├── presencas/                                  # Equipe 4
├── inscricoes/  atividades/  locais/  edicoes/
├── certificados/  relatorios/  auth/ ...
└── partials/

routes/web.php                                  # Rotas integradas
```

---

## Fluxo de branches

```text
branch pessoal
      ↓ Pull Request
branch da equipe
      ↓ Pull Request
    develop
      ↓ Pull Request
      main
```

Branches compartilhadas: `main`, `develop`, `equipe-1` … `equipe-6`.

Crie sua branch pessoal **a partir da branch da sua equipe**:

```bash
git fetch origin
git switch equipe-4
git pull origin equipe-4
git switch -c equipe-4/seu-nome
```

Prefixos sugeridos para commits: `feat:`, `fix:`, `refactor:`, `test:`, `docs:`, `chore:`.

Antes de abrir um Pull Request, confirme que:

- o projeto inicia sem erros (`php artisan serve`);
- `php artisan migrate:fresh --seed` executa com sucesso;
- `php artisan test` passa;
- `.env` e bancos locais não foram incluídos no commit;
- as alterações pertencem ao escopo da sua equipe.

---

## Solução de problemas

### Erro `Please provide a valid cache path`

As pastas de storage não existem. Crie a estrutura:

```bash
mkdir -p storage/framework/{cache/data,sessions,testing,views} storage/logs
```

No PowerShell:

```powershell
New-Item -ItemType Directory -Force storage/framework/cache/data, storage/framework/sessions, storage/framework/testing, storage/framework/views, storage/logs
```

Depois execute `php artisan optimize:clear`.

### Erro de tabela inexistente

Execute as migrations:

```bash
php artisan migrate:fresh --seed
```

### Alterações no `.env` não surtem efeito

```bash
php artisan config:clear
php artisan cache:clear
php artisan view:clear
```

### QR Code não abre no celular

O link gerado usa o `APP_URL`. Para testar em outro dispositivo na mesma rede, ajuste:

```env
APP_URL=http://IP_DA_MAQUINA:8000
```

E inicie o servidor aceitando conexões externas:

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

---

## Licença

Este projeto utiliza a licença MIT.
