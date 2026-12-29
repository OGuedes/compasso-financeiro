> Status: draft · Created: 2026-12-29 · Updated: 2026-12-29

# 12. Modelo de Dados — Compasso 2.0

Fonte de verdade: `specs/00-briefing-decisões.md` (D6, D14, D16, D17). Código e identificadores em inglês.

## 1. Convenções gerais

- Todas as tabelas financeiras têm `profile_id` com escopo global (global scope no Eloquent).
- Dinheiro armazenado em **centavos (inteiro)**, nunca float, nunca DECIMAL com casas decimais.
- Chave primária: `id` (bigserial / BIGINT UNSIGNED).
- Timestamps: `created_at`, `updated_at` (timestamptz). `deleted_at` apenas onde soft delete fizer sentido (não em `access_logs`).
- Fuso horário: `America/Sao_Paulo`.
- Mês de referência: `CHAR(7)` no formato `YYYY-MM`.
- Colunas sensíveis criptografadas com o cast `encrypted` do Laravel (chave `APP_KEY`, no `.env`, não versionado).
- Índices únicos e FKs escopadas por `profile_id` quando a regra exigir isolamento.
- Valores fiscais (limite MEI, alíquotas DAS) ficam em tabela de configuração versionada por ano (`fiscal_config`), nunca hardcados. **A confirmar com fonte oficial.**

## 2. Tabelas

### 2.1 users

Usuário da plataforma (login). Um usuário pode ter vários perfis.

| Coluna | Tipo | Nulo | Detalhes |
|--------|------|------|----------|
| id | bigserial | PK | |
| name | varchar(255) | NOT NULL | |
| email | varchar(255) | NOT NULL, unique | |
| email_verified_at | timestamptz | | verificação de e-mail |
| password | varchar(255) | NOT NULL | hash bcrypt |
| two_factor_enabled | boolean | NOT NULL default false | |
| two_factor_secret | varchar(255) | | **criptografado** (secret TOTP) |
| recovery_codes | text | | **criptografado**, JSON array de códigos |
| remembers_2fa_until | timestamptz | | expiração do dispositivo confiável (30d / 7d) |
| created_at | timestamptz | | |
| updated_at | timestamptz | | |

Índice único: `email`.

### 2.2 profiles

Perfil financeiro (PF ou PJ) dentro de um usuário.

| Coluna | Tipo | Nulo | Detalhes |
|--------|------|------|----------|
| id | bigserial | PK | |
| user_id | bigserial | NOT NULL, FK users(id) | |
| type | varchar(3) | NOT NULL | 'pf' ou 'pj' |
| name | varchar(100) | NOT NULL | apelido do perfil, ex: "Pessoal", "Empresa X" |
| cpf | varchar(14) | | **criptografado**, único quando preenchido |
| cnpj | varchar(18) | | **criptografado**, único quando preenchido |
| is_active | boolean | NOT NULL default true | |
| created_at | timestamptz | | |
| updated_at | timestamptz | | |

FK: `user_id` references `users(id)` on delete cascade.
Check: type in ('pf','pj').
Índice: `(user_id, type)`.

### 2.3 profile_tools

Ferramentas escolhidas no primeiro acesso (planejamento, IR, DAS, leitura comprovantes, bancos, contador).

| Coluna | Tipo | Nulo | Detalhes |
|--------|------|------|----------|
| id | bigserial | PK | |
| profile_id | bigserial | NOT NULL, FK profiles(id) | unique |
| planning | boolean | NOT NULL default false | |
| ir | boolean | NOT NULL default false | |
| das | boolean | NOT NULL default false | |
| receipts_ai | boolean | NOT NULL default false | |
| banking | boolean | NOT NULL default false | |
| accountant_sharing | boolean | NOT NULL default false | |
| created_at | timestamptz | | |
| updated_at | timestamptz | | |

FK: `profile_id` references `profiles(id)` on delete cascade.
Unique: `profile_id`.

### 2.4 devices

Dispositivos confiáveis para 2FA.

| Coluna | Tipo | Nulo | Detalhes |
|--------|------|------|----------|
| id | bigserial | PK | |
| user_id | bigserial | NOT NULL, FK users(id) | |
| name | varchar(100) | | nome do dispositivo |
| fingerprint | varchar(255) | NOT NULL | identificação do dispositivo |
| last_used_at | timestamptz | | |
| expires_at | timestamptz | NOT NULL | expiração da confiança (30d ou 7d) |
| created_at | timestamptz | | |

FK: `user_id` references `users(id)` on delete cascade.

### 2.5 firms

Escritório de contabilidade.

| Coluna | Tipo | Nulo | Detalhes |
|--------|------|------|----------|
| id | bigserial | PK | |
| name | varchar(150) | NOT NULL | |
| cnpj | varchar(18) | | **criptografado** |
| email | varchar(255) | | |
| created_at | timestamptz | | |
| updated_at | timestamptz | | |

Fora do protótipo (etapa 3), mas modelada desde o início.

### 2.6 firm_members

Equipe do escritório.

| Coluna | Tipo | Nulo | Detalhes |
|--------|------|------|----------|
| id | bigserial | PK | |
| firm_id | bigserial | NOT NULL, FK firms(id) | |
| user_id | bigserial | NOT NULL, FK users(id) | |
| role | varchar(20) | NOT NULL default 'assistant' | 'owner' ou 'assistant' |
| created_at | timestamptz | | |
| updated_at | timestamptz | | |

Fora do protótipo.

### 2.7 firm_client_assignments

Atribuição de clientes a assistentes.

| Coluna | Tipo | Nulo | Detalhes |
|--------|------|------|----------|
| id | bigserial | PK | |
| firm_id | bigserial | NOT NULL, FK firms(id) | |
| member_id | bigserial | NOT NULL, FK firm_members(id) | |
| client_user_id | bigserial | NOT NULL, FK users(id) | |
| created_at | timestamptz | | |

Fora do protótipo.

### 2.8 profile_firm_links

Vínculo e consentimento entre perfil e escritório, com histórico.

| Coluna | Tipo | Nulo | Detalhes |
|--------|------|------|----------|
| id | bigserial | PK | |
| profile_id | bigserial | NOT NULL, FK profiles(id) | |
| firm_id | bigserial | NOT NULL, FK firms(id) | |
| status | varchar(20) | NOT NULL default 'pending' | 'pending', 'active', 'revoked' |
| invited_by_user_id | bigserial | FK users(id) | quem convidou |
| invited_email | varchar(255) | | e-mail do convidado |
| accepted_at | timestamptz | | |
| revoked_at | timestamptz | | |
| revoked_by_user_id | bigserial | FK users(id) | |
| created_at | timestamptz | | |
| updated_at | timestamptz | | |

FKs com on delete cascade. Índice: `(profile_id, firm_id)`.

Fora do protótipo.

### 2.9 pending_requests

Pendências abertas pelo escritório para o cliente.

| Coluna | Tipo | Nulo | Detalhes |
|--------|------|------|----------|
| id | bigserial | PK | |
| profile_id | bigserial | NOT NULL, FK profiles(id) | perfil ao qual a pendência se refere |
| firm_id | bigserial | NOT NULL, FK firms(id) | |
| member_id | bigserial | FK firm_members(id) | assistente que abriu |
| title | varchar(200) | NOT NULL | |
| description | text | | |
| status | varchar(20) | NOT NULL default 'open' | 'open', 'answered', 'resolved' |
| client_answer | text | | resposta do cliente |
| answered_at | timestamptz | | |
| created_at | timestamptz | | |
| updated_at | timestamptz | | |

Fora do protótipo.

### 2.10 access_logs

Registro imutável de acessos. Sem soft delete, sem atualização.

| Coluna | Tipo | Nulo | Detalhes |
|--------|------|------|----------|
| id | bigserial | PK | |
| user_id | bigserial | NOT NULL, FK users(id) | |
| profile_id | bigserial | FK profiles(id) | |
| action | varchar(50) | NOT NULL | ex: 'view_profile', 'download_attachment' |
| resource_type | varchar(50) | | ex: 'expense', 'ir_asset' |
| resource_id | bigserial | | |
| ip | varchar(45) | | |
| user_agent | text | | |
| created_at | timestamptz | NOT NULL | index |

Índice: `(user_id, created_at)`, `(profile_id, created_at)`.

### 2.11 attachments

Comprovantes (arquivos criptografados no armazenamento).

| Coluna | Tipo | Nulo | Detalhes |
|--------|------|------|----------|
| id | bigserial | PK | |
| profile_id | bigserial | NOT NULL, FK profiles(id) | |
| attachable_type | varchar(100) | NOT NULL | polymorphic: 'ir_asset', 'ir_deductible', 'das_return' |
| attachable_id | bigserial | NOT NULL | |
| file_name | varchar(255) | NOT NULL | nome original |
| file_path | varchar(500) | NOT NULL | caminho criptografado no disco |
| mime_type | varchar(100) | NOT NULL | tipo real verificado |
| file_size | integer | NOT NULL | bytes |
| disk | varchar(50) | NOT NULL default 'local' | |
| created_at | timestamptz | | |

Índice: `(attachable_type, attachable_id)`.

### 2.12 categories (migra do antigo, escopo por perfil)

| Coluna | Tipo | Nulo | Detalhes |
|--------|------|------|----------|
| id | bigserial | PK | |
| profile_id | bigserial | NOT NULL, FK profiles(id) | |
| name | varchar(100) | NOT NULL | |
| created_at | timestamptz | | |
| updated_at | timestamptz | | |

Unique: `(profile_id, name)`. FK on delete cascade.

### 2.13 incomes (migra do antigo, escopo por perfil)

| Coluna | Tipo | Nulo | Detalhes |
|--------|------|------|----------|
| id | bigserial | PK | |
| profile_id | bigserial | NOT NULL, FK profiles(id) | |
| description | varchar(150) | NOT NULL | |
| amount_cents | integer | NOT NULL | valor em centavos, >= 0 |
| month_reference | char(7) | NOT NULL | formato YYYY-MM |
| created_at | timestamptz | | |
| updated_at | timestamptz | | |

Unique: `(profile_id, description, month_reference)`.
Check: `amount_cents >= 0`.
Check: `month_reference ~ '^\d{4}-(0[1-9]|1[0-2])$'`.
Índice: `(profile_id, month_reference)`.

### 2.14 expenses (migra do antigo, escopo por perfil)

| Coluna | Tipo | Nulo | Detalhes |
|--------|------|------|----------|
| id | bigserial | PK | |
| profile_id | bigserial | NOT NULL, FK profiles(id) | |
| name | varchar(150) | NOT NULL | |
| amount_cents | integer | NOT NULL | centavos, >= 0 |
| paid | boolean | NOT NULL default false | |
| due_day | smallint | | 1 a 31 |
| category_id | bigserial | FK categories(id) on delete set null | |
| month_reference | char(7) | NOT NULL | formato YYYY-MM |
| recurring | boolean | NOT NULL default false | |
| created_at | timestamptz | | |
| updated_at | timestamptz | | |

Check: `amount_cents >= 0`.
Check: `due_day IS NULL OR due_day BETWEEN 1 AND 31`.
Check: `month_reference ~ '^\d{4}-(0[1-9]|1[0-2])$'`.
Índices: `(profile_id, month_reference)`, `(profile_id, paid, month_reference, due_day)`, `(profile_id, month_reference, recurring)`.

### 2.15 purchases (migra do antigo, escopo por perfil)

| Coluna | Tipo | Nulo | Detalhes |
|--------|------|------|----------|
| id | bigserial | PK | |
| profile_id | bigserial | NOT NULL, FK profiles(id) | |
| name | varchar(150) | NOT NULL | |
| amount_cents | integer | NOT NULL | centavos, >= 0 |
| date | date | NOT NULL | |
| category_id | bigserial | FK categories(id) on delete set null | |
| observation | text | | |
| created_at | timestamptz | | |
| updated_at | timestamptz | | |

Check: `amount_cents >= 0`.
Índices: `(profile_id, date)`, `(profile_id, category_id)`.

### 2.16 savings_goals (migra do antigo, escopo por perfil)

| Coluna | Tipo | Nulo | Detalhes |
|--------|------|------|----------|
| id | bigserial | PK | |
| profile_id | bigserial | NOT NULL, FK profiles(id) | |
| month_reference | char(7) | NOT NULL | formato YYYY-MM |
| percentage | numeric(5,2) | NOT NULL default 20.00 | 0 a 100 |
| created_at | timestamptz | | |
| updated_at | timestamptz | | |

Unique: `(profile_id, month_reference)`.
Check: `percentage BETWEEN 0 AND 100`.
Check: `month_reference ~ '^\d{4}-(0[1-9]|1[0-2])$'`.

### 2.17 debts (migra do antigo, escopo por perfil)

| Coluna | Tipo | Nulo | Detalhes |
|--------|------|------|----------|
| id | bigserial | PK | |
| profile_id | bigserial | NOT NULL, FK profiles(id) | |
| name | varchar(150) | NOT NULL | |
| creditor | varchar(150) | | |
| total_amount_cents | integer | NOT NULL | > 0 |
| total_installments | smallint | NOT NULL default 1 | >= 1 |
| installments_paid | smallint | NOT NULL default 0 | <= total_installments |
| amount_paid_cents | integer | NOT NULL default 0 | entre 0 e total |
| due_day | smallint | | 1 a 31 |
| observation | text | | |
| created_at | timestamptz | | |
| updated_at | timestamptz | | |

Check: `total_amount_cents > 0`.
Check: `total_installments >= 1`.
Check: `installments_paid <= total_installments`.
Check: `amount_paid_cents BETWEEN 0 AND total_amount_cents`.
Check: `due_day IS NULL OR due_day BETWEEN 1 AND 31`.
Índices: `(profile_id, installments_paid, total_installments)`, `(profile_id, due_day)`.

## 3. Tabelas de IR (formato da declaração da Receita)

### 3.1 ir_assets (bens e direitos)

| Coluna | Tipo | Nulo | Detalhes |
|--------|------|------|----------|
| id | bigserial | PK | |
| profile_id | bigserial | NOT NULL, FK profiles(id) | |
| group | varchar(20) | NOT NULL | grupo da Receita (ex: '1' Bens de Direito) |
| code | varchar(10) | NOT NULL | código do bem (ex: '1101' carro) |
| description | varchar(255) | NOT NULL | descrição simples, ex: "Meu carro" |
| acquisition_date | date | | data de aquisição |
| acquisition_amount_cents | integer | | **criptografado**, valor de aquisição em centavos |
| situation_dec_31 | jsonb | | situação em 31/12 de cada ano, ex: {"2025": 5000000} |
| owner_cpf_cnpj | varchar(18) | | **criptografado**, CPF/CNPJ do titular |
| created_at | timestamptz | | |
| updated_at | timestamptz | | |

Índices: `(profile_id, group, code)`, `(profile_id, acquisition_date)`.

### 3.2 ir_deductibles (dedutíveis)

| Coluna | Tipo | Nulo | Detalhes |
|--------|------|------|----------|
| id | bigserial | PK | |
| profile_id | bigserial | NOT NULL, FK profiles(id) | |
| type | varchar(30) | NOT NULL | 'saude', 'educacao', 'dependente', 'pension' |
| description | varchar(255) | | **criptografado** |
| recipient_cpf_cnpj | varchar(18) | | **criptografado**, CPF/CNPJ de quem recebeu |
| amount_cents | integer | NOT NULL | centavos |
| year | smallint | NOT NULL | ano de referência |
| created_at | timestamptz | | |
| updated_at | timestamptz | | |

Índices: `(profile_id, type, year)`, `(profile_id, recipient_cpf_cnpj)`.

### 3.3 ir_income_sources (rendimentos por fonte pagadora)

| Coluna | Tipo | Nulo | Detalhes |
|--------|------|------|----------|
| id | bigserial | PK | |
| profile_id | bigserial | NOT NULL, FK profiles(id) | |
| source_name | varchar(255) | NOT NULL | nome da fonte pagadora |
| source_cnpj | varchar(18) | | **criptografado** |
| year | smallint | NOT NULL | ano de referência |
| amount_cents | integer | NOT NULL | centavos |
| created_at | timestamptz | | |
| updated_at | timestamptz | | |

Índices: `(profile_id, year)`, `(profile_id, source_name)`.

## 4. Tabelas de PJ (DAS e faturamento)

### 4.1 monthly_revenue (faturamento mensal)

| Coluna | Tipo | Nulo | Detalhes |
|--------|------|------|----------|
| id | bigserial | PK | |
| profile_id | bigserial | NOT NULL, FK profiles(id) | |
| month_reference | char(7) | NOT NULL | formato YYYY-MM |
| revenue_cents | integer | NOT NULL default 0 | faturamento do mês em centavos |
| created_at | timestamptz | | |
| updated_at | timestamptz | | |

Unique: `(profile_id, month_reference)`.
Check: `revenue_cents >= 0`.

### 4.2 das_returns (guias DAS)

| Coluna | Tipo | Nulo | Detalhes |
|--------|------|------|----------|
| id | bigserial | PK | |
| profile_id | bigserial | NOT NULL, FK profiles(id) | |
| month_reference | char(7) | NOT NULL | formato YYYY-MM |
| estimated_das_cents | integer | NOT NULL default 0 | estimativa em centavos |
| status | varchar(20) | NOT NULL default 'pending' | 'pending', 'paid' |
| paid_at | timestamptz | | |
| attachment_id | bigserial | FK attachments(id) on delete set null | comprovante de pagamento |
| created_at | timestamptz | | |
| updated_at | timestamptz | | |

Unique: `(profile_id, month_reference)`.
Check: `estimated_das_cents >= 0`.

### 4.3 fiscal_config (valores fiscais por ano — a confirmar com fonte oficial)

| Coluna | Tipo | Nulo | Detalhes |
|--------|------|------|----------|
| id | bigserial | PK | |
| year | smallint | NOT NULL unique | ano de referência |
| mei_annual_limit_cents | integer | NOT NULL | limite anual MEI (a confirmar) |
| mei_das_percentual | numeric(5,2) | NOT NULL | % do salário mínimo para DAS MEI (a confirmar) |
| simples_percentual | numeric(5,2) | | % para Simples (a confirmar) |
| created_at | timestamptz | | |
| updated_at | timestamptz | | |

## 5. Diagrama ER (Mermaid)

```mermaid
erDiagram
    users ||--o{ profiles : has
    users ||--o{ devices : owns
    users ||--o{ profile_firm_links : invites
    users ||--o{ access_logs : generates

    profiles ||--o{ profile_tools : configures
    profiles ||--o{ categories : has
    profiles ||--o{ incomes : has
    profiles ||--o{ expenses : has
    profiles ||--o{ purchases : has
    profiles ||--o{ savings_goals : has
    profiles ||--o{ debts : has
    profiles ||--o{ ir_assets : has
    profiles ||--o{ ir_deductibles : has
    profiles ||--o{ ir_income_sources : has
    profiles ||--o{ monthly_revenue : has
    profiles ||--o{ das_returns : has
    profiles ||--o{ attachments : owns
    profiles ||--o{ access_logs : generates
    profiles ||--o{ profile_firm_links : links_to

    categories ||--o{ expenses : classifies
    categories ||--o{ purchases : classifies

    firms ||--o{ firm_members : has
    firms ||--o{ firm_client_assignments : assigns
    firms ||--o{ profile_firm_links : links_to
    firms ||--o{ pending_requests : opens

    firm_members ||--o{ firm_client_assignments : attends
    firm_members ||--o{ pending_requests : opens

    profile_firm_links ||--o{ pending_requests : relates

    attachments ||--o{ ir_assets : attaches_to
    attachments ||--o{ ir_deductibles : attaches_to
    attachments ||--o{ das_returns : attaches_to
```

## 6. Questões para o dono

Nenhuma bloqueante para o protótipo. Valores fiscais (limite MEI, alíquotas DAS) serão inseridos como configuração na tabela `fiscal_config` e marcados "a confirmar com fonte oficial" — não bloqueiam o desenvolvimento.

## Decisions Log

| ID | Topic | Decision | Rationale | Source | Date |
|----|-------|----------|-----------|--------|------|
| D28 | Dinheiro | Centavos inteiros em todas as tabelas financeiras | Precisão fiscal, evita float | Briefing D14 | 2026-12-29 |
| D29 | Campos sensíveis | Cast `encrypted` do Laravel em CPF, CNPJ, valores de bens, descrições dedutíveis | LGPD | Briefing D14 | 2026-12-29 |
| D30 | Fiscal em config | Tabela `fiscal_config` versionada por ano | Nunca hardcode valores fiscais | Briefing | 2026-12-29 |

## Dependency Graph & Implementation Order

```
specs/12-modelo-de-dados.md  ◄── 10-arquitetura.md, 11-seguranca-lgpd.md
specs/20-etapa1-fundacao.md  ◄── 12-modelo-de-dados.md
specs/90-plano-de-implementacao.md  ◄── 20-etapa1-fundacao.md
```
