> Status: draft · Created: 2026-12-29 · Updated: 2026-12-29

# 90. Plano de Implementação — Compasso 2.0 (Protótipo)

Fonte de verdade: `specs/00-briefing-decisões.md` (grafo 1.1 a 1.12), `specs/20-etapa1-fundacao.md`, `specs/12-modelo-de-dados.md`, `specs/11-seguranca-lgpd.md`, `specs/10-arquitetura.md`.

## Como ler

- Cada tarefa tem ID `T-NNN`, título, dependências, arquivos que cria ou altera, critérios de aceite que cobre (CA-…), testes que precisa escrever e definição de pronto.
- Tarefas marcadas **(PROTÓTIPO)** entram no primeiro release testável pelo dono e conhecidos.
- Tarefas marcadas **(FORA DO PROTÓTIPO)** são listadas para completude, mas não implementadas agora.
- Ordem: seguir de cima para baixo, uma tarefa por vez. Não pular dependências.
- Ao concluir um marco (grupo de tarefas), commit local no padrão Conventional Commits, sem push.

---

## Marco A — Fundação (T-001 a T-004)

### T-001: Git init + estrutura de pastas (PROTÓTIPO) — ✅ feito

**Dependências:** nenhuma.
**Arquivos que cria:**
- `/.gitignore`
- `/.env.example`
- `/README.md`
- `/specs/` (já existentes)
**Critérios de aceite:** CA-1.1-1.
**Testes:** nenhum (estrutura).
**Definição de pronto:** `git init` feito, `main` branch, `.gitignore` ignora `.env`, `vendor/`, `node_modules/`, `.env`.

### T-002: Docker Compose (api, nginx, postgres, redis, mailpit) (PROTÓTIPO) — ✅ feito

**Dependências:** T-001.
**Arquivos que cria:**
- `/docker-compose.yml`
- `/api/docker/Dockerfile`
- `/api/docker/php.ini`
- `/api/docker/nginx.conf`
**Critérios de aceite:** CA-1.1-1, CA-1.1-2.
**Testes:** `docker compose up` sobe os 5 containers; `curl http://localhost:8000` responde; Mailpit em `http://localhost:8025`.
**Definição de pronto:** todos os containers saudáveis e API acessível.

### T-003: Laravel API base + Sanctum (PROTÓTIPO) — ✅ feito

**Dependências:** T-002.
**Arquivos que cria/altera:**
- `api/` via `composer create-project laravel/laravel api`
- `composer require laravel/sanctum pragmarx/google2fa-laravel`
- `composer require --dev pestphp/pest pestphp/pest-plugin-laravel larastan/larastan laravel/pint`
- `php artisan install:api`
- `api/config/sanctum.php`, `api/config/session.php` (stateful, domain, secure false em dev)
- `api/.env` (a partir do .env.example, sem segredos no repo)
**Critérios de aceite:** CA-1.1-1.
**Testes:** pest passa (suíte vazia inicial).
**Definição de pronto:** `php artisan serve` (ou via Docker) responde; Sanctum instalado; Pest configurado.

### T-004: React base (cópia do antigo, sem localApi.js/offline/android) (PROTÓTIPO) — ✅ feito

**Dependências:** T-003.
**Arquivos que cria/altera:**
- `cp -r ../compasso-financeiro/frontend web`
- Remover `web/android/`, `web/src/services/localApi.js`, modo offline
- Ajustar `web/src/services/api.js` para apontar para a API Laravel (Sanctum)
- `web/vite.config.js`, `web/package.json` (manter Vite, React Router, Recharts, Axios)
**Critérios de aceite:** CA-1.11-1, CA-1.11-2.
**Testes:** `npm run dev` sobe em `http://localhost:5173`; app carrega sem erro de build.
**Definição de pronto:** React roda no navegador e está pronto para consumir a API.

**Commit do marco A:** `feat: fundação Laravel + React + Docker Compose`

---

## Marco B — Autenticação e 2FA (T-005 a T-009)

### T-005: Tabela users + migrations + seed (PROTÓTIPO) — ✅ feito

**Dependências:** T-003.
**Arquivos que cria:**
- `api/database/migrations/xxxx_create_users_table.php`
- `api/database/migrations/xxxx_create_password_reset_tokens_table.php`
- `api/database/migrations/xxxx_create_personal_access_tokens_table.php`
- `api/app/Models/User.php`
**Critérios de aceite:** CA-1.2-1 (email_verified_at nulo no cadastro).
**Testes:** Pest: migration cria tabela users com colunas esperadas.
**Definição de pronto:** `php artisan migrate` cria as tabelas; User model com Sanctum HasApiTokens.

### T-006: Cadastro, login, verificação de e-mail (PROTÓTIPO) — ✅ feito

**Dependências:** T-005.
**Arquivos que cria/altera:**
- `api/routes/api.php` (auth routes: /register, /login, /logout, /email/verify/{id}/{hash})
- `api/app/Http/Controllers/Auth/RegisterController.php`
- `api/app/Http/Controllers/Auth/LoginController.php`
- `api/app/Http/Controllers/Auth/VerificationController.php`
- `api/app/Http/Middleware/EnsureEmailVerified.php` (esqueleto, aplicado fora do protótipo completo)
- Requests: `RegisterRequest`, `LoginRequest`
**Critérios de aceite:** CA-1.2-1, CA-1.2-2.
**Testes:**
- Pest: cadastro retorna 201, email_verified_at nulo, e-mail disparado (Mailpit).
- Pest: login senha errada retorna 401.
- Pest: login sem corpo retorna 422.
**Definição de pronto:** cadastro e login funcionam via API; Mailpit captura o e-mail de verificação.

### T-007: 2FA TOTP obrigatório (setup, verify, recovery) (PROTÓTIPO) — ✅ feito

**Dependências:** T-006.
**Arquivos que cria/altera:**
- Migração: adicionar `two_factor_enabled`, `two_factor_secret` (encrypted), `recovery_codes` (encrypted), `remembers_2fa_until` em users
- `api/app/Http/Controllers/Auth/TwoFactorController.php` (setup, verify, recovery)
- Rotas: `/2fa/setup`, `/2fa/verify`, `/2fa/recovery`
- Middleware: `EnsureTwoFactor` (bloqueia rotas financeiras se 2FA não completado)
**Critérios de aceite:** CA-1.2-3, CA-1.2-4, CA-1.2-5, CA-1.2-6.
**Testes:**
- Pest: setup 2FA gera secret + recovery codes (200).
- Pest: verify com código TOTP válido retorna token e dispositivo confiável.
- Pest: verify com código inválido retorna 401.
- Pest: rota financeira sem 2FA retorna 403.
- Pest: 2FA não pode ser pulado (request direto a rota protegida sem token de 2FA → 403).
**Definição de pronto:** 2FA TOTP de verdade (pragmarx/google2fa-laravel), não simulado; rotas financeiras bloqueadas sem 2FA.

### T-008: Dispositivos confiáveis (30 dias / 7 dias escritório) (PROTÓTIPO — 30 dias) — ✅ feito

**Dependências:** T-007.
**Arquivos que cria/altera:**
- Migração: `devices` table
- `api/app/Models/Device.php`
- Lógica ao verificar 2FA: grava device com `expires_at` (30 dias)
**Critérios de aceite:** CA-1.2-5.
**Testes:** Pest: dispositivo confiável expira em 30 dias (verifica `expires_at`).
**Definição de pronto:** dispositivo marcado como confiável após 2FA, com expiração.

### T-009: Frontend: telas de cadastro, login, 2FA (PROTÓTIPO) — ✅ feito

**Dependências:** T-006, T-007, T-004.
**Arquivos que cria/altera:**
- `web/src/pages/Login.jsx`, `web/src/pages/Register.jsx`, `web/src/pages/TwoFactorSetup.jsx`, `web/src/pages/TwoFactorVerify.jsx`
- `web/src/services/api.js` (interceptor Sanctum token, 401 → logout)
- `web/src/App.jsx` (rotas de auth)
**Critérios de aceite:** CA-1.2-1 a CA-1.2-6 (via interface).
**Testes:** nenhum automatizado no frontend no protótipo (teste manual no navegador).
**Definição de pronto:** abre `http://localhost:5173`, cadastra, faz login, configura 2FA, acessa dashboard.

**Commit do marco B:** `feat: autenticação com cadastro, login, verificação de e-mail e 2FA TOTP obrigatório`

---

## Marco C — Perfis com isolamento (T-010 a T-013)

### T-010: Tabelas profiles, profile_tools + migrations (PROTÓTIPO) — ✅ feito

**Dependências:** T-005.
**Arquivos que cria:**
- `api/database/migrations/xxxx_create_profiles_table.php` (cpf, cnpj encrypted)
- `api/database/migrations/xxxx_create_profile_tools_table.php`
- `api/app/Models/Profile.php`
- `api/app/Models/ProfileTool.php`
- Global scope `ProfileScope`
**Critérios de aceite:** CA-1.3-1, CA-1.3-2.
**Testes:** Pest: perfil PF com CPF, perfil PJ com CNPJ; unique de CPF/CNPJ.
**Definição de pronto:** migrations rodam; Profile tem global scope por profile_id.

### T-011: CRUD de perfis + switch de perfil (PROTÓTIPO) — ✅ feito

**Dependências:** T-010.
**Arquivos que cria/altera:**
- `api/routes/api.php` (/profiles, /profiles/{id}, /profiles/{id}/switch)
- `api/app/Http/Controllers/ProfileController.php`
- `api/app/Policies/ProfilePolicy.php`
**Critérios de aceite:** CA-1.3-1, CA-1.3-3, CA-1.3-4.
**Testes:**
- Pest: criar perfil PF e PJ.
- Pest: usuário A não lê perfil do usuário B (IDOR) → 403/404.
- Pest: switch de perfil isola dados (gastos do perfil 1 não aparecem no perfil 2).
**Definição de pronto:** CRUD de perfis com policy; switch de perfil gera novo token com active_profile_id.

### T-012: access_logs table + middleware de registro (PROTÓTIPO) — ✅ feito

**Dependências:** T-010.
**Arquivos que cria:**
- `api/database/migrations/xxxx_create_access_logs_table.php`
- `api/app/Models/AccessLog.php`
- `api/app/Http/Middleware/LogAccess.php`
**Critérios de aceite:** CA-1.4-1, CA-1.4-2.
**Testes:**
- Pest: requisição a recurso financeiro grava access_log.
- Pest: access_log não pode ser update/delete via API.
**Definição de pronto:** access_logs gravado em rotas financeiras; imutável.

### T-013: Frontend: lista de perfis, criar perfil, trocar perfil (PROTÓTIPO) — ✅ feito

**Dependências:** T-011, T-004.
**Arquivos que cria/altera:**
- `web/src/pages/Profiles.jsx`, `web/src/pages/CreateProfile.jsx`
- Navegação com seletor de perfil ativo
**Critérios de aceite:** CA-1.3-1 a CA-1.3-4 (via interface).
**Testes:** teste manual no navegador.
**Definição de pronto:** usuário vê seus perfis, cria novo, troca de perfil e os dados mudam conforme o perfil ativo.

**Commit do marco C:** `feat: perfis PF/PJ com isolamento por escopo global e policy`

---

## Marco D — Funções financeiras migradas (T-014 a T-020)

### T-014: Tabelas categories, incomes, expenses, purchases, savings_goals, debts (PROTÓTIPO) — ✅ feito

**Dependências:** T-010.
**Arquivos que cria:**
- Migrações para as 6 tabelas escopadas por profile_id
- Modelos: Category, Income, Expense, Purchase, SavingsGoal, Debt
- Global scope ProfileScope em cada modelo
**Critérios de aceite:** CA-1.5-1 a CA-1.5-7.
**Testes:** Pest: cada tabela tem profile_id, índices, checks (valor >= 0, mês YYYY-MM, etc.).
**Definição de pronto:** migrations rodam; modelos com escopo de perfil.

### T-015: Renda (CRUD + upsert por descrição/mês) (PROTÓTIPO) — ✅ feito

**Dependências:** T-014.
**Arquivos que cria/altera:**
- `api/routes/api.php` (/incomes)
- `api/app/Http/Controllers/IncomeController.php`
- `api/app/Services/IncomeService.php`
- `api/app/Http/Requests/IncomeRequest.php`
**Critérios de aceite:** CA-1.5-1.
**Testes:**
- Pest: criar renda 5000 mês 2026-10 → 201.
- Pest: mesma descrição mesmo mês atualiza (upsert), não duplica.
- Pest: isolamento — usuário A não vê renda de usuário B.
**Definição de pronto:** renda funciona com upsert por (descrição, mês) e isolamento de perfil.

### T-016: Gastos fixos (CRUD, toggle pago, cópia de recorrentes) (PROTÓTIPO) — ✅ feito

**Dependências:** T-014.
**Arquivos que cria/altera:**
- `api/routes/api.php` (/expenses, /expenses/copy, /expenses/{id}/pay)
- `api/app/Http/Controllers/ExpenseController.php`
- `api/app/Services/ExpenseService.php`
**Critérios de aceite:** CA-1.5-2, CA-1.5-5.
**Testes:**
- Pest: criar gasto, editar preservando campos, toggle pago.
- Pest: copiar recorrentes de 2026-10 para 2026-11 copia 1; repetir copia 0.
- Pest: isolamento.
**Definição de pronto:** gastos fixos com toggle pago, edição e cópia de recorrentes sem duplicar.

### T-017: Compras eventuais (CRUD) (PROTÓTIPO) — ✅ feito

**Dependências:** T-014.
**Arquivos que cria/altera:**
- `api/routes/api.php` (/purchases)
- `api/app/Http/Controllers/PurchaseController.php`
- `api/app/Services/PurchaseService.php`
**Critérios de aceite:** CA-1.5-3 (compras no resumo).
**Testes:**
- Pest: criar compra, listar por mês, editar, excluir (204).
- Pest: isolamento.
**Definição de pronto:** compras eventuais CRUD com isolamento.

### T-018: Meta de economia + Resumo do mês + Alertas (PROTÓTIPO) — ✅ feito

**Dependências:** T-014, T-015, T-016, T-017.
**Arquivos que cria/altera:**
- `api/routes/api.php` (/savings-goal, /summary, /alerts)
- `api/app/Http/Controllers/SavingsGoalController.php`, `SummaryController.php`
- `api/app/Services/SavingsGoalService.php`, `SummaryService.php`
- `api/app/Http/Controllers/ExpenseController.php` (método alerts)
**Critérios de aceite:** CA-1.5-3, CA-1.5-6, CA-1.5-7.
**Testes:**
- Pest: resumo com renda 5000, gasto 1650, compra 420, meta 20% → saldo_disponível 1980 (cenário do teste antigo).
- Pest: meta padrão 20% quando não configurada.
- Pest: alertas lista contas vencendo nos próximos 5 dias.
- Pest: isolamento.
**Definição de pronto:** resumo calcula saldo descontando a meta; situação 'ok'/'estourado'; alertas de vencimento.

### T-019: Dívidas (CRUD, pagamento de parcela, saldo devedor) (PROTÓTIPO) — ✅ feito

**Dependências:** T-014.
**Arquivos que cria/altera:**
- `api/routes/api.php` (/debts, /debts/{id}/pay-installment)
- `api/app/Http/Controllers/DebtController.php`
- `api/app/Services/DebtService.php`
**Critérios de aceite:** CA-1.5-4.
**Testes:**
- Pest: dívida 1200 em 12 parcelas, 2 pagas, 200 pago → saldo_devedor 1000.
- Pest: pagar parcela → parcelas_pagas 3.
- Pest: dívida já quitada → 422 ao pagar parcela.
- Pest: isolamento.
**Definição de pronto:** dívidas com parcelas, saldo devedor, pagamento de parcela e situação aberta/quitada.

### T-020: Frontend: Dashboard, Renda/Meta, Gastos, Compras, Dívidas, mês de referência (PROTÓTIPO) — ✅ feito

**Dependências:** T-015 a T-019, T-004.
**Arquivos que cria/altera (copiar e adaptar do antigo):**
- `web/src/pages/Dashboard.jsx` (resumo, MonthFlow, alertas)
- `web/src/pages/IncomeGoal.jsx` (renda + meta)
- `web/src/pages/Expenses.jsx` (gastos fixos + cópia recorrentes)
- `web/src/pages/Purchases.jsx` (compras)
- `web/src/pages/Debts.jsx` (dívidas)
- `web/src/context/MonthContext.jsx` (mês de referência persistido)
- `web/src/services/api.js` (token Sanctum)
**Critérios de aceite:** CA-1.5-1 a CA-1.5-7 (via interface); CA-1.11-2.
**Testes:** teste manual no navegador para cada tela.
**Definição de pronto:** todas as telas financeiras funcionam conectadas à API, com mês de referência compartilhado.

**Commit do marco D:** `feat: funções financeiras migradas (renda, gastos, compras, dívidas, meta, resumo, alertas)`

---

## Marco E — Comprovantes (T-021 a T-023)

### T-021: Tabela attachments + modelo (PROTÓTIPO) — ✅ feito

**Dependências:** T-010.
**Arquivos que cria:**
- `api/database/migrations/xxxx_create_attachments_table.php`
- `api/app/Models/Attachment.php`
**Critérios de aceite:** CA-1.6-1.
**Testes:** Pest: attachment tem profile_id, mime_type, file_size, file_path.
**Definição de pronto:** tabela attachments criada.

### T-022: Upload de comprovante + download por link assinado (PROTÓTIPO) — ✅ feito

**Dependências:** T-021.
**Arquivos que cria/altera:**
- `api/routes/api.php` (/attachments, /attachments/{id}/download)
- `api/app/Http/Controllers/AttachmentController.php`
- Validação: mime real (finfo), tipos PDF/PNG/JPG/JPEG, max 10 MB
- Armazenamento criptografado no disco local
- URL assinada com TTL 15 min
**Critérios de aceite:** CA-1.6-1, CA-1.6-2, CA-1.6-3.
**Testes:**
- Pest: upload PDF válido → 201.
- Pest: upload .exe → 415; arquivo >10 MB → 413.
- Pest: download retorna URL assinada.
- Pest: usuário não baixa anexo de outro perfil.
**Definição de pronto:** upload e download de comprovantes funcionam, com validação de tipo/tamanho e link assinado.

### T-023: Frontend: anexar comprovante (usado no IR e DAS) (PROTÓTIPO) — ✅ feito

**Dependências:** T-022.
**Arquivos que cria/altera:**
- Componente `web/src/components/AttachmentUploader.jsx`
- Usado nas telas de IR e DAS (T-027, T-030)
**Critérios de aceite:** CA-1.6-1 a CA-1.6-3 (via interface).
**Testes:** teste manual no navegador.
**Definição de pronto:** usuário pode anexar comprovante a um bem do IR ou guia DAS.

**Commit do marco E:** `feat: comprovantes criptografados com upload e link assinado`

---

## Marco F — Fluxo de IR (bem + dedutível com comprovante) (T-024 a T-027)

### T-024: Tabelas ir_assets, ir_deductibles, ir_income_sources (PROTÓTIPO) — ✅ feito

**Dependências:** T-010.
**Arquivos que cria:**
- Migrações: ir_assets (valor_aquisicao encrypted, owner_cpf_cnpj encrypted), ir_deductibles (descricao encrypted, recipient_cpf_cnpj encrypted), ir_income_sources (source_cnpj encrypted)
- Modelos: IrAsset, IrDeductible, IrIncomeSource
**Critérios de aceite:** CA-1.7-1, CA-1.7-2.
**Testes:** Pest: colunas criptografadas existem; isolamento por profile_id.
**Definição de pronto:** tabelas de IR criadas com campos sensíveis criptografados.

### T-025: IR: bens (CRUD) (PROTÓTIPO) — ✅ feito

**Dependências:** T-024, T-022.
**Arquivos que cria/altera:**
- `api/routes/api.php` (/ir/assets, /ir/assets/{id})
- `api/app/Http/Controllers/IrAssetController.php`
- `api/app/Services/IrAssetService.php`
**Critérios de aceite:** CA-1.7-1, CA-1.7-3.
**Testes:**
- Pest: cadastrar bem carro código 1101 valor 5000000 → 201.
- Pest: isolamento (usuário não vê bem de outro perfil).
**Definição de pronto:** CRUD de bens do IR com código da Receita e comprovante opcional.

### T-026: IR: dedutíveis (CRUD) (PROTÓTIPO) — ✅ feito

**Dependências:** T-024, T-022.
**Arquivos que cria/altera:**
- `api/routes/api.php` (/ir/deductibles, /ir/deductibles/{id})
- `api/app/Http/Controllers/IrDeductibleController.php`
- `api/app/Services/IrDeductibleService.php`
**Critérios de aceite:** CA-1.7-2, CA-1.7-3.
**Testes:**
- Pest: cadastrar dedutível educação valor 300000 ano 2026 CPF recebedor → 201.
- Pest: isolamento.
**Definição de pronto:** CRUD de dedutíveis do IR com CPF/CNPJ do recebedor criptografado.

### T-027: Frontend: telas de IR (bem + dedutível com comprovante) (PROTÓTIPO) — ✅ feito

**Dependências:** T-025, T-026, T-023.
**Arquivos que cria/altera:**
- `web/src/pages/IrAssets.jsx`, `web/src/pages/IrDeductibles.jsx`
- Formulário simples ("Comprei um carro") com mapeamento código da Receita
- Anexo de comprovante
**Critérios de aceite:** CA-1.7-1, CA-1.7-2, CA-1.7-3 (via interface).
**Testes:** teste manual no navegador.
**Definição de pronto:** usuário cadastra um bem e um dedutível com comprovante, visíveis apenas no seu perfil.

**Commit do marco F:** `feat: fluxo de IR — bens e dedutíveis com comprovante`

---

## Marco G — Fluxo de DAS (faturamento, estimativa, status) (T-028 a T-031)

### T-028: Tabela fiscal_config (valores fiscais por ano, a confirmar) (PROTÓTIPO) — ✅ feito

**Dependências:** T-010.
**Arquivos que cria:**
- `api/database/migrations/xxxx_create_fiscal_config_table.php`
- `api/config/fiscal.php` (ler da tabela, com valores padrão marcados "a confirmar com fonte oficial")
- `api/app/Models/FiscalConfig.php`
**Critérios de aceite:** CA-1.8-2 (estimativa usa config, não hardcode).
**Testes:** Pest: fiscal_config tem mei_annual_limit_cents e mei_das_percentual para o ano.
**Definição de pronto:** valores fiscais vêm de configuração, nunca hardcados; marcados "a confirmar com fonte oficial".

### T-029: Tabelas monthly_revenue, das_returns (PROTÓTIPO) — ✅ feito

**Dependências:** T-010, T-021.
**Arquivos que cria:**
- Migrações: monthly_revenue, das_returns (status pending/paid, attachment_id)
- Modelos: MonthlyRevenue, DasReturn
**Critérios de aceite:** CA-1.8-1, CA-1.8-3.
**Testes:** Pest: unique (profile_id, month_reference); check revenue_cents >= 0.
**Definição de pronto:** tabelas de faturamento e DAS criadas.

### T-030: DAS: faturamento mensal + estimativa + status + pagamento (PROTÓTIPO) — ✅ feito

**Dependências:** T-028, T-029, T-022.
**Arquivos que cria/altera:**
- `api/routes/api.php` (/pj/revenue, /pj/das, /pj/das/{id}/pay)
- `api/app/Http/Controllers/PjRevenueController.php`, `DasReturnController.php`
- `api/app/Services/DasService.php`
- Policy: apenas perfil PJ acessa
**Critérios de aceite:** CA-1.8-1 a CA-1.8-5.
**Testes:**
- Pest: perfil PJ registra faturamento 500000 centavos mês 2026-10 → 201.
- Pest: estimativa DAS calculada pela config do ano.
- Pest: marcar DAS paga → status paid, paid_at.
- Pest: perfil PF acessa /pj/das → 403.
- Pest: isolamento.
**Definição de pronto:** fluxo DAS completo para perfil PJ com estimativa, status e pagamento com comprovante.

### T-031: Alerta de limite do MEI (80% do limite anual) (PROTÓTIPO) — ✅ feito

**Dependências:** T-028, T-029.
**Arquivos que cria/altera:**
- Lógica em DasService: verificar faturamento acumulado do ano >= 80% do mei_annual_limit_cents
- Retornar alerta na resposta de DAS
**Critérios de aceite:** CA-1.8-4.
**Testes:**
- Pest: faturamento acumulado >= 80% do limite → alerta de proximidade do limite MEI.
**Definição de pronto:** alerta de limite do MEI funciona quando atingido o percentual configurado.

### T-032: Frontend: telas de DAS (faturamento, estimativa, status, alerta limite MEI) (PROTÓTIPO) — ✅ feito

**Dependências:** T-030, T-031, T-023.
**Arquivos que cria/altera:**
- `web/src/pages/Das.jsx` (formulário faturamento, lista, estimativa, status, marcar paga, anexo comprovante)
- Alerta visual quando próximo do limite anual MEI
- Navegação mostra DAS apenas se perfil PJ e ferramenta das marcada
**Critérios de aceite:** CA-1.8-1 a CA-1.8-5 (via interface).
**Testes:** teste manual no navegador.
**Definição de pronto:** usuário MEI registra faturamento, vê estimativa da DAS, status, marca como paga e recebe alerta de limite.

**Commit do marco G:** `feat: fluxo de DAS — faturamento, estimativa, status e alerta de limite MEI`

---

## Marco H — Primeiro acesso / onboarding (T-033 a T-034)

### T-033: Tela de onboarding (escolha de finalidade e ferramentas) (PROTÓTIPO) — ✅ feito

**Dependências:** T-010 (profile_tools), T-011.
**Arquivos que cria/altera:**
- `api/routes/api.php` (/onboarding, /onboarding/tools)
- `api/app/Http/Controllers/OnboardingController.php`
- `web/src/pages/Onboarding.jsx`
**Critérios de aceite:** CA-1.9-1, CA-1.9-2, CA-1.9-3.
**Testes:**
- Pest: primeiro acesso retorna onboarding pendente.
- Pest: salvar ferramentas grava profile_tools.
- Pest: ferramenta não marcada esconde tela na navegação.
**Definição de pronto:** onboarding mostra escolhas, grava profile_tools e navegação reflete as marcações.

### T-034: Frontend: navegação condicional pelas ferramentas (PROTÓTIPO) — ✅ feito

**Dependências:** T-033.
**Arquivos que cria/altera:**
- `web/src/App.jsx` (rotas condicionais por profile_tools)
- `web/src/components/Layout.jsx` (menu lateral / barra inferior com itens condicionais)
**Critérios de aceite:** CA-1.9-2.
**Testes:** teste manual no navegador.
**Definição de pronto:** o app mostra apenas as telas das ferramentas escolhidas no onboarding.

**Commit do marco H:** `feat: primeiro acesso com escolha de finalidade e ferramentas`

---

## Marco I — Testes de segurança e isolamento (T-035)

### T-035: Testes de segurança obrigatórios (PROTÓTIPO) — ✅ feito

**Dependências:** T-007 a T-034.
**Arquivos que cria:**
- `api/tests/SecurityTest.php` (ou Pest feature tests)
**Critérios de aceite:** CA-1.3-3, CA-1.3-4, CA-1.2-6.
**Testes:**
- Pest: IDOR — usuário A não lê/edita/exclui dados do usuário B trocando ID.
- Pest: 2FA não pulável — rota financeira sem 2FA retorna 403.
- Pest: rate limiting no login (5 req/min) e 2FA (5 req/min).
- Pest: acesso após revogação (esqueleto, perfil sem vínculo ativo não vê dados).
**Definição de pronto:** todos os testes de segurança passam.

**Commit do marco I:** `test: testes de isolamento, 2FA e segurança`

---

## Marcos fora do protótipo (não implementar agora)

- T-100: Escritório (firms, firm_members, firm_client_assignments, profile_firm_links, pending_requests) — etapa 3.
- T-101: Exportação e exclusão de conta (LGPD) — **feito (D29)**: exportação JSON com 2FA, exclusão com 30 dias e cancelamento, apagamento definitivo diário com acessos anonimizados, termos e política com aceite versionado. Falta, antes do lançamento: revisão jurídica dos textos e preencher responsável, contato, fornecedores e foro.
- T-102: Importação dos dados antigos (comando Artisan) — etapa 1.12 (fora do protótipo).
- T-103: Leitura de comprovantes por IA — etapa 2.
- T-104: Apps Android/Windows como cascas online — etapa 1.11 (apenas web no protótipo).
- T-105: Cobrança/planos — etapa 4.
- T-106: CI, deploy VPS — **preparado**: imagens de produção, compose com Caddy (HTTPS), agendador e fila, CORS e cabeçalhos, backup/restauração testados localmente e CI no GitHub (docs/deploy.md). Falta: o dono escolher VPS, domínio e serviço de e-mail e subir o servidor.
- T-107: Admin master — **feito (D27, D28)**: login GitHub/Google + 2FA, avisos, valores fiscais, usuários (bloquear, zerar 2FA, encerrar sessões), leitura dos lançamentos com motivo, uso do app normal e tela do registro de ações. Pendente ligado à T-101: incluir o acesso do administrador nos termos de uso e na política de privacidade antes de usuários reais.

---

## Critérios de aceite consolidados (CA)

| ID | Descrição | Coberto por |
|----|-----------|-------------|
| CA-1.1-1 | `docker compose up` sobe containers; API responde | T-002, T-003 |
| CA-1.1-2 | Mailpit acessível em :8025 | T-002 |
| CA-1.2-1 | Cadastro cria user com email_verified_at nulo + e-mail | T-006 |
| CA-1.2-2 | Login senha errada → 401 | T-006 |
| CA-1.2-3 | Login 2FA não configurado → requires_2fa | T-007 |
| CA-1.2-4 | Setup 2FA gera secret + recovery codes | T-007 |
| CA-1.2-5 | Código TOTP válido libera token + device confiável | T-007, T-008 |
| CA-1.2-6 | Rota financeira sem 2FA → 403 | T-007, T-035 |
| CA-1.3-1 | Criar perfil PF com CPF e PJ com CNPJ | T-010, T-011 |
| CA-1.3-2 | Não duplicar CPF/CNPJ | T-010 |
| CA-1.3-3 | IDOR → 403/404 | T-011, T-035 |
| CA-1.3-4 | Switch de perfil isola dados | T-011, T-035 |
| CA-1.4-1 | Acesso financeiro grava access_log | T-012 |
| CA-1.4-2 | access_log imutável | T-012 |
| CA-1.5-1 | Renda upsert por descrição/mês | T-015 |
| CA-1.5-2 | Gasto fixo CRUD + toggle pago + cópia recorrentes | T-016 |
| CA-1.5-3 | Resumo: saldo descontando meta | T-018 |
| CA-1.5-4 | Dívida: saldo devedor, pagamento parcela | T-019 |
| CA-1.5-5 | Cópia recorrentes não duplica | T-016 |
| CA-1.5-6 | Alertas vencimento 5 dias | T-018 |
| CA-1.5-7 | Validação 422 campos detalhados | T-015 a T-019 |
| CA-1.6-1 | Upload PDF válido → 201 | T-022 |
| CA-1.6-2 | Arquivo inválido/tamanho → 415/413 | T-022 |
| CA-1.6-3 | Download URL assinada 15 min | T-022 |
| CA-1.7-1 | Cadastrar bem IR com código Receita | T-025 |
| CA-1.7-2 | Cadastrar dedutível com CPF recebedor | T-026 |
| CA-1.7-3 | Isolamento IR | T-025, T-026 |
| CA-1.8-1 | Faturamento PJ mês | T-030 |
| CA-1.8-2 | Estimativa DAS por config (não hardcode) | T-028, T-030 |
| CA-1.8-3 | Marcar DAS paga | T-030 |
| CA-1.8-4 | Alerta limite MEI 80% | T-031 |
| CA-1.8-5 | PF não acessa DAS → 403 | T-030 |
| CA-1.9-1 | Onboarding antes do dashboard | T-033 |
| CA-1.9-2 | Ferramentas não marcadas escondidas | T-033, T-034 |
| CA-1.9-3 | Mudar ferramentas reflete na navegação | T-033 |
| CA-1.11-1 | React login na API Laravel | T-009, T-020, T-032 |
| CA-1.11-2 | Mês de referência persistido | T-020 |

Total: 34 critérios de aceite.

## Definição de pronto do protótipo

Todas as tarefas T-001 a T-035 concluídas, commits locais por marco, testes de segurança passando, e o dono consegue:
1. Abrir `http://localhost:5173`
2. Cadastrar, fazer login, configurar 2FA
3. Criar perfil PF e PJ, trocar de perfil
4. Usar renda, gastos, compras, dívidas, meta, resumo, alertas
5. Cadastrar um bem e um dedutível de IR com comprovante
6. Registrar faturamento de DAS, ver estimativa e status

## Decisions Log

| ID | Topic | Decision | Rationale | Source | Date |
|----|-------|----------|-----------|--------|------|
| D34 | Tarefas do protótipo | T-001 a T-035 entram; escritório, IA, cobrança, apps, exportação/exclusão, importação antiga, CI, deploy ficam para depois | Foco em MVP testável rápido | Briefing D18 | 2026-12-29 |

## Dependency Graph & Implementation Order

```
T-001  ◄──
T-002  ◄── T-001
T-003  ◄── T-002
T-004  ◄── T-003
T-005  ◄── T-003
T-006  ◄── T-005
T-007  ◄── T-006
T-008  ◄── T-007
T-009  ◄── T-006, T-007, T-004
T-010  ◄── T-005
T-011  ◄── T-010
T-012  ◄── T-010
T-013  ◄── T-011, T-004
T-014  ◄── T-010
T-015  ◄── T-014
T-016  ◄── T-014
T-017  ◄── T-014
T-018  ◄── T-014, T-015, T-016, T-017
T-019  ◄── T-014
T-020  ◄── T-015..T-019, T-004
T-021  ◄── T-010
T-022  ◄── T-021
T-023  ◄── T-022
T-024  ◄── T-010
T-025  ◄── T-024, T-022
T-026  ◄── T-024, T-022
T-027  ◄── T-025, T-026, T-023
T-028  ◄── T-010
T-029  ◄── T-010, T-021
T-030  ◄── T-028, T-029, T-022
T-031  ◄── T-028, T-029
T-032  ◄── T-030, T-031, T-023
T-033  ◄── T-010, T-011
T-034  ◄── T-033
T-035  ◄── T-007..T-034
```

**Commit final do protótipo:** `feat: protótipo Compasso 2.0 — fundação, login 2FA, perfis, funções financeiras, IR e DAS`
