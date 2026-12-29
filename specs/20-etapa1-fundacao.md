> Status: draft · Created: 2026-12-29 · Updated: 2026-12-29

# 20. Etapa 1 — Fundação PF + PJ — Compasso 2.0

Fonte de verdade: `specs/00-briefing-decisões.md` (grafo de dependência 1.1 a 1.12) e `specs/12-modelo-de-dados.md`. Interface e mensagens em português do Brasil; código em inglês.

## Escopo do protótipo

Conforme `specs/90-plano-de-implementacao.md`, entram no protótipo: fundação (Laravel + React + Docker), cadastro/login/2FA, perfis com isolamento, funções migradas (renda, gastos, compras, dívidas, meta, resumo, alertas, mês de referência), um fluxo de IR (bem + dedutível com comprovante) e um fluxo de DAS (faturamento, estimativa, status).

Fica fora do protótipo: escritório, leitura de comprovantes por IA, cobrança, apps Android/Windows, exportação e exclusão de conta, importação dos dados antigos, CI, deploy na VPS. Esses itens estão listados abaixo para completude da spec, mas não serão implementados no protótipo.

---

## 1.1 Laravel + Docker + PostgreSQL + Redis + CI (parte CI fora do protótipo)

**Objetivo:** colocar a API Laravel rodando em Docker Compose com Postgres, Redis e Mailpit, conectada ao React.

**Histórias de usuário:**
- Como desenvolvedor, quero subir todo o stack com um comando para desenvolver e testar.

**Endpoints:** nenhum novo (usa os da API).

**Telas:** nenhuma.

**Regras de negócio:**
- Docker Compose sobe: `api` (php-fpm), `nginx`, `postgres`, `redis`, `mailpit`.
- `.env` não versionado; `.env.example` sem valores reais.
- Banco de teste: SQLite em memória (Pest) para isolamento de testes.

**Critérios de aceite:**
- CA-1.1-1: `docker compose up` sobe os 5 containers e a API responde em `http://localhost:8000`.
- CA-1.1-2: Mailpit acessível em `http://localhost:8025` captura e-mails de teste.

**Casos de borda:** Postgres não inicia → logs mostram erro de conexão; `.env` ausente → copia de `.env.example` com aviso.

---

## 1.2 Auth: cadastro, verificação de e-mail, login, 2FA, aparelhos

**Objetivo:** autenticação segura com 2FA TOTP obrigatório.

**Histórias de usuário:**
- Como usuário novo, quero me cadastrar com e-mail e senha e verificar meu e-mail.
- Como usuário, quero fazer login com e-mail e senha.
- Como usuário, quero configurar o 2FA com um aplicativo autenticador (TOTP).
- Como usuário, quero receber códigos de recuperação ao ativar o 2FA.
- Como usuário, não consigo acessar funções protegidas sem completar o 2FA.

**Endpoints (POST /api/v1/auth/...):**

| Método | Rota | Corpo | Resposta | Erros | Quem chama |
|--------|------|-------|----------|-------|------------|
| POST | /register | { name, email, password } | 201 { user } | 422 validação, 409 e-mail existente | visitante |
| POST | /login | { email, password } | 200 { token, requires_2fa } | 401 credenciais inválidas | visitante |
| POST | /2fa/setup | (autenticado) | 200 { qr_code_uri, recovery_codes } | 403 sem auth | usuário logado |
| POST | /2fa/verify | { code } | 200 { token, device_trusted_until } | 401 código inválido | usuário logado |
| POST | /2fa/recovery | { recovery_code } | 200 { token } | 401 código inválido | usuário logado |
| POST | /logout | (autenticado) | 204 | | usuário logado |
| GET | /email/verify/{id}/{hash} | | 200 verificado | 410 link expirado | visitante (e-mail) |

**Telas:**
- Cadastro: campos nome, e-mail, senha; estados carregando/vazio/erro.
- Login: e-mail, senha; se 2FA não configurado → redireciona para setup do 2FA.
- Setup 2FA: QR code (TOTP), campo para confirmar código, exibição dos códigos de recuperação (mostrar uma vez).
- Verificação 2FA: campo de código de 6 dígitos; link "usar código de recuperação".

**Regras de negócio:**
- 2FA obrigatório para todos (não simulado).
- Senha mínima 8 caracteres.
- E-mail deve ser verificado antes de liberar funções financeiras (no protótipo, o cadastro já pode criar perfil; a verificação é exigida para operações sensíveis — fora do protótipo o bloqueio total).
- Dispositivo confiável expira em 30 dias (7 dias para escritório — fora do protótipo).

**Critérios de aceite:**
- CA-1.2-1: cadastro cria usuário com `email_verified_at` nulo e envia e-mail de verificação (capturado pelo Mailpit).
- CA-1.2-2: login sem senha ou senha errada retorna 401.
- CA-1.2-3: login com 2FA não configurado retorna `requires_2fa: true`.
- CA-1.2-4: setup 2FA gera secret TOTP, QR code e códigos de recuperação.
- CA-1.2-5: verificação de código TOTP válido libera o token e marca dispositivo confiável.
- CA-1.2-6: rotas financeiras retornam 403 se o usuário não completou o 2FA na sessão.

**Casos de borda:** código TOTP expirado → 401; código de recuperação usado → invalida aquele código; múltiplos dispositivos → cada um com seu próprio `expires_at`.

---

## 1.3 Perfis + escopo por perfil + policies + testes de isolamento

**Objetivo:** um login tem vários perfis (PF/PJ); todo dado financeiro pertence a um perfil; isolamento testado.

**Histórias de usuário:**
- Como usuário, quero criar um perfil "Pessoal (CPF)" e um perfil "Empresa (CNPJ)".
- Como usuário, quero trocar de perfil no topo da tela.
- Como usuário, só vejo meus próprios dados; nunca dados de outro perfil.

**Endpoints (autenticado):**

| Método | Rota | Corpo | Resposta | Erros |
|--------|------|-------|----------|-------|
| POST | /profiles | { type, name, cpf?, cnpj? } | 201 { profile } | 422 validação |
| GET | /profiles | | 200 [profiles] | |
| GET | /profiles/{id} | | 200 { profile } | 404 |
| PATCH | /profiles/{id} | { name?, type? } | 200 { profile } | 403, 404 |
| DELETE | /profiles/{id} | | 204 | 403, 404 |
| POST | /profiles/{id}/switch | | 200 { token, active_profile_id } | 403 |

**Telas:**
- Lista de perfis: card por perfil com tipo (PF/PJ), nome, status; botão "Trocar perfil".
- Criar perfil: seleção PF/PJ, campo CPF ou CNPJ (máscara), nome do perfil.

**Regras de negócio:**
- Global scope `ProfileScope` em todo model financeiro: filtra por `profile_id` do perfil ativo.
- Policy em cada model financeiro: só o dono do perfil (via usuário) acessa.
- Um perfil PF tem CPF; um PJ tem CNPJ. Não pode ter ambos.
- Trocar perfil gera novo token de sessão com o `active_profile_id`.

**Critérios de aceite:**
- CA-1.3-1: usuário cria perfil PF com CPF e perfil PJ com CNPJ.
- CA-1.3-2: usuário não pode criar dois perfis com o mesmo CPF/CNPJ.
- CA-1.3-3: usuário A não consegue ler dados financeiros do usuário B trocando o ID na URL (IDOR).
- CA-1.3-4: trocar de perfil isola os dados — gastos do perfil 1 não aparecem no perfil 2.

**Casos de borda:** CPF/CNPJ com máscara ou sem máscara deve ser normalizado; excluir perfil com dados financeiros → impede ou faz soft delete (protótipo: impede se houver dados).

---

## 1.4 Registro de acessos (access_logs)

**Objetivo:** registrar quem viu, baixou ou mudou o quê, e quando. Usado por tudo daqui pra frente.

**Histórias de usuário:**
- Como sistema, quero registrar cada acesso autenticado a dados financeiros.

**Endpoints:** nenhum público (interno, gravado por middleware).

**Telas:** nenhuma no protótipo (vista do access_log fica para o escritório, etapa 3).

**Regras de negócio:**
- Tabela imutável: sem soft delete, sem update após insert.
- Registra: user_id, profile_id, action, resource_type, resource_id, ip, user_agent, created_at.
- Middleware grava log em rotas financeiras (GET, POST, PUT, PATCH, DELETE).

**Critérios de aceite:**
- CA-1.4-1: toda requisição autenticada a um recurso financeiro grava uma linha em access_logs.
- CA-1.4-2: access_logs não pode ser atualizado nem excluído via API.

**Casos de borda:** falha ao gravar log não derruba a requisição principal (log best-effort no protótipo).

---

## 1.5 Migrar funções atuais (renda, gastos, compras, dívidas, meta, resumo, alertas)

**Objetivo:** portar as regras de negócio do Compasso antigo (Services PHP) preservando exatamente o comportamento.

**Histórias de usuário:**
- Como usuário, quero cadastrar minha renda do mês.
- Como usuário, quero cadastrar gastos fixos e compras eventuais.
- Como usuário, quero marcar gastos como pagos.
- Como usuário, quero copiar gastos recorrentes para o próximo mês.
- Como usuário, quero cadastrar dívidas com parcelas e pagar parcelas.
- Como usuário, quero definir uma meta de economia (percentual da renda).
- Como usuário, quero ver o resumo do mês com saldo disponível (renda - gastos - compras - meta).
- Como usuário, quero ver alertas de contas vencendo nos próximos 5 dias.
- Como usuário, o mês de referência é compartilhado entre todas as telas.

### Regras de negócio portadas (do Compasso antigo)

**Renda:** única por descrição e mês (upsert). Valor >= 0.
**Gasto fixo:** nome, valor, pago (bool), dia_vencimento (1-31), categoria, mês de referência, recorrente. Valor > 0. Mês YYYY-MM.
**Compra:** nome, valor, data (YYYY-MM-DD), categoria, observação. Valor > 0.
**Dívida:** nome, credor, valor_total > 0, total_parcelas (1-600), parcelas_pagas (<= total), valor_pago (0 a total), dia_vencimento. Saldo devedor = total - pago. Parcela = total / total_parcelas. Pagar parcela incrementa parcelas_pagas e soma valor_pago; se quitar, valor_pago = total.
**Meta:** percentual 0-100, padrão 20%. Valor da meta = renda * percentual / 100.
**Resumo do mês:** saldo_disponível = salario_total - total_gastos_fixos - total_compras_eventuais - valor_meta. Situação: 'ok' se >= 0, 'estourado' se < 0.
**Cópia de recorrentes:** copia gastos recorrentes de um mês para outro; ignora se já existe no destino; meses devem ser diferentes.
**Alertas:** despesas não pagas com vencimento nos próximos 5 dias.

### Endpoints (autenticado, escopo por perfil)

| Método | Rota | Quem chama |
|--------|------|------------|
| GET/POST | /api/v1/incomes | dono do perfil |
| GET | /api/v1/categories | dono do perfil |
| POST | /api/v1/categories | dono do perfil |
| GET/PUT/PATCH(pay)/DELETE | /api/v1/expenses | dono do perfil |
| POST | /api/v1/expenses/copy | dono do perfil |
| GET/PUT/DELETE | /api/v1/purchases | dono do perfil |
| GET/PUT | /api/v1/savings-goal | dono do perfil |
| GET | /api/v1/summary?mes=YYYY-MM | dono do perfil |
| GET | /api/v1/alerts | dono do perfil |
| GET/PUT/PATCH(pay-installment)/DELETE | /api/v1/debts?status=open | dono do perfil |

### Telas (React, copiadas/adaptadas do antigo)

- **Dashboard:** resumo do mês, MonthFlow (entrada, compromissos, reserva, saldo livre), gastos por categoria, alertas de vencimento. Estados: carregando, vazio, erro.
- **Renda e Meta:** formulário de renda (descrição, valor, mês) + slider de percentual da meta. Mostra reserva e renda após reserva.
- **Gastos:** lista de gastos fixos com toggle pago, edição, exclusão, cópia de recorrentes.
- **Compras:** lista de compras eventuais, CRUD.
- **Dívidas:** lista com status aberta/quitada, pagamento de parcela, edição, exclusão.
- **Mês de referência:** seletor no topo (persistido), compartilhado entre telas.

**Critérios de aceite:**
- CA-1.5-1: criar renda valor 5000 mês 2026-10; cadastrar mesma descrição no mesmo mês atualiza (upsert), não duplica.
- CA-1.5-2: criar gasto Aluguel 1600 recorrente; editar valor preserva outros campos; toggle pago alterna pago.
- CA-1.5-3: resumo do mês com renda 5000, gasto fixo 1600, compra 420, meta 25% → saldo_disponível = 5000 - 1600 - 420 - 1250 = 1730. (Ajustado aos valores do teste do antigo: o teste usa gasto 1650 e meta 20% → saldo 1980.)
- CA-1.5-4: dívida 1200 em 12 parcelas, 2 pagas, 200 pago → saldo_devedor 1000. Pagar parcela → parcelas_pagas 3.
- CA-1.5-5: copiar recorrentes de 2026-10 para 2026-11 copia 1; repetir copia 0.
- CA-1.5-6: alertas lista contas vencendo nos próximos 5 dias.
- CA-1.5-7: validação retorna 422 com campos detalhados (nome, valor, mes_referencia).

**Casos de borda:** valor negativo → 422; mês inválido → 422; categoria inexistente → 422; dívida já quitada → 422 ao pagar parcela; excluir compra/gasto/dívida → 204.

---

## 1.6 Comprovantes (upload criptografado, links assinados)

**Objetivo:** anexar comprovantes a itens de IR e DAS, armazenados criptografados e servidos por link temporário.

**Histórias de usuário:**
- Como usuário, quero anexar um comprovante (foto/PDF) a um bem do IR.
- Como usuário, quero baixar o comprovante por um link temporário.

**Endpoints (autenticado):**

| Método | Rota | Corpo | Resposta | Erros |
|--------|------|-------|----------|-------|
| POST | /api/v1/attachments | multipart (file, attachable_type, attachable_id) | 201 { attachment } | 413 tamanho, 415 tipo, 403 |
| GET | /api/v1/attachments/{id}/download | | redirect URL assinada (15 min) | 403, 404 |

**Regras de negócio:**
- Tipos: PDF, PNG, JPG, JPEG. Máximo 10 MB.
- Verificação de mime type real (finfo), não só extensão.
- Arquivo armazenado criptografado no disco local (protótipo).
- Download via URL assinada com TTL de 15 minutos.
- Só o dono do perfil acessa o comprovante.

**Critérios de aceite:**
- CA-1.6-1: upload de PDF válido cria attachment e retorna 201.
- CA-1.6-2: upload de arquivo .exe ou >10 MB retorna 415/413.
- CA-1.6-3: download retorna URL assinada com expiração curta.

**Casos de borda:** arquivo corrompido → 422; link expirado → 403/410.

---

## 1.7 IR: bens, investimentos, dedutíveis, rendimentos

**Objetivo:** fluxo simples de IR ("Comprei um carro") guardado no formato da declaração da Receita.

**Histórias de usuário:**
- Como usuário, quero cadastrar um bem (ex: carro) com valor de aquisição e comprovante.
- Como usuário, quero cadastrar um dedutível (saúde/educação) com CPF/CNPJ de quem recebeu e comprovante.

**Endpoints (autenticado):**

| Método | Rota | Quem chama |
|--------|------|------------|
| GET/POST | /api/v1/ir/assets | dono do perfil |
| GET/PUT/DELETE | /api/v1/ir/assets/{id} | dono do perfil |
| GET/POST | /api/v1/ir/deductibles | dono do perfil |
| GET/PUT/DELETE | /api/v1/ir/deductibles/{id} | dono do perfil |

**Telas:**
- "Meus bens": lista de bens cadastrados; botão "Adicionar bem" abre formulário simples (tipo de bem, descrição, valor, data da aquisição, anexar comprovante).
- "Dedutíveis": lista de dedutíveis; formulário (tipo saúde/educação, descrição, valor, ano, CPF/CNPJ do recebedor, comprovante).

**Mapeamento bem → código da Receita (exemplos):**
- Carro: grupo 1, código 1101.
- Imóvel residencial: grupo 1, código 1103.
- Móveis: grupo 1, código 1105.
- Ações: grupo 2, código 2101.

**Regras de negócio:**
- Valor de aquisição em centavos, criptografado.
- Situação em 31/12 de cada ano (jsonb).
- Comprovante opcional no fluxo simples, obrigatório para valores acima de um limite (configurável — fora do protótipo, opcional sempre).
- CPF/CNPJ do titular criptografados.

**Critérios de aceite:**
- CA-1.7-1: cadastrar bem "Meu carro", código 1101, valor 5000000 (R$ 50.000,00), cria ir_asset com comprovante opcional.
- CA-1.7-2: cadastrar dedutível "Escola", tipo educação, valor 300000 (R$ 3.000,00), ano 2026, CPF do recebedor criptografado.
- CA-1.7-3: usuário não vê bens/dedutíveis de outro perfil (isolamento).

**Casos de borda:** valor zero ou negativo → 422; código de bem inexistente → aceito (tabela livre, validação de formato apenas); excluir bem com comprovante → exclui anexo também.

---

## 1.8 DAS + faturamento + limite do MEI

**Objetivo:** MEI registra faturamento, sistema estima DAS, mostra vencimento e status, avisa proximidade do limite anual.

**Histórias de usuário:**
- Como MEI, quero registrar o faturamento do mês.
- Como MEI, quero ver a estimativa da DAS e o status (pendente/paga).
- Como MEI, quero ser avisado quando o faturamento acumulado se aproximar do limite anual do MEI.

**Endpoints (autenticado, apenas perfil PJ):**

| Método | Rota | Quem chama |
|--------|------|------------|
| GET/POST | /api/v1/pj/revenue | dono do perfil PJ |
| GET | /api/v1/pj/das | dono do perfil PJ |
| PATCH | /api/v1/pj/das/{id}/pay | dono do perfil PJ |

**Regras de negócio (valores em configuração, "a confirmar com fonte oficial"):**
- `fiscal_config` por ano: `mei_annual_limit_cents` (limite anual MEI), `mei_das_percentual` (% do salário mínimo para DAS).
- Estimativa DAS = faturamento do mês * alíquota (config).
- Status: 'pending' ou 'paid'. Pagamento marca `paid_at` e opcional anexo de comprovante.
- Alerta de limite: quando faturamento acumulado do ano >= 80% do limite anual MEI → aviso (percentual configurável).

**Telas:**
- "Faturamento": formulário para informar faturamento do mês; lista de meses; estimativa da DAS; status; botão "Marcar como paga" com anexo de comprovante.
- Alerta visual quando próximo do limite anual do MEI.

**Critérios de aceite:**
- CA-1.8-1: perfil PJ registra faturamento de R$ 5.000,00 (500000 centavos) no mês 2026-10.
- CA-1.8-2: sistema estima DAS com base na configuração do ano e retorna estimated_das_cents.
- CA-1.8-3: marcar DAS como paga muda status para 'paid' e registra paid_at.
- CA-1.8-4: faturamento acumulado >= 80% do limite anual MEI gera alerta.
- CA-1.8-5: perfil PF não acessa rotas de DAS (403).

**Casos de borda:** faturamento negativo → 422; mês já cadastrado → upsert (atualiza); limite anual não configurado para o ano → erro de configuração (aviso ao dev).

---

## 1.9 Primeiro acesso + ferramentas

**Objetivo:** no primeiro login, o usuário escolhe finalidade (pessoal, empresa ou ambas) e marca ferramentas. O app mostra só o marcado.

**Histórias de usuário:**
- Como usuário novo, após criar o primeiro perfil, escolho quais ferramentas quero usar.
- Como usuário, posso mudar as ferramentas escolhidas em Configurações.

**Endpoints (autenticado):**

| Método | Rota | Corpo | Resposta |
|--------|------|-------|----------|
| GET | /onboarding | | 200 { profile, tools } |
| PUT | /onboarding/tools | { planning, ir, das, receipts_ai, banking, accountant_sharing } | 200 { profile_tools } |

**Telas:**
- Tela de boas-vindas: "Para quem é este Compasso?" (Pessoal / Empresa / Ambos).
- "Quais ferramentas você quer usar?" (checkboxes: planejamento do mês, preparar IR, DAS e faturamento, ler comprovantes, conectar bancos, compartilhar com contador).
- Após concluir, redireciona para o dashboard com apenas as telas marcadas visíveis na navegação.

**Regras de negócio:**
- `profile_tools` grava as escolhas; `planning` é sempre true (base).
- Navegação do React esconde telas de ferramentas não marcadas.

**Critérios de aceite:**
- CA-1.9-1: primeiro acesso mostra tela de onboarding antes do dashboard.
- CA-1.9-2: ferramentas não marcadas ficam escondidas na navegação.
- CA-1.9-3: alterar ferramentas em Configurações reflete na navegação.

**Casos de borda:** usuário acessa URL direta de tela não marcada → redireciona para dashboard ou mostra aviso "ativar em Configurações".

---

## 1.10 Exportação e exclusão de conta (LGPD) — FORA DO PROTÓTIFO

Conforme o plano de implementação, fica para depois. Modelado na espec de dados (`access_logs` anonimizado na exclusão), não implementado no protótipo.

---

## 1.11 React conectado à API + apps como cascas online — parcialmente no protótipo

**Objetivo:** React consumindo a API Laravel com autenticação Sanctum.

**Escopo no protótipo:** web (`web/`) conectada à API. Android (`frontend/android/`) e Windows (`desktop/`) ficam para depois (cascas online).

**Histórias de usuário:**
- Como usuário, uso o React no navegador conectado à API Laravel.

**Regras de negócio:**
- Axios com base URL da API e token Sanctum no header.
- Interceptor de erro traduz mensagens para português.
- Mês de referência persistido (localStorage), compartilhado entre telas.

**Critérios de aceite:**
- CA-1.11-1: React login autentica na API Laravel e exibe dashboard.
- CA-1.11-2: mês selecionado persiste entre recargas de página.

**Casos de borda:** API offline → mensagem de erro amigável; token expirado → redireciona para login.

---

## 1.12 Importar dados do Compasso antigo — FORA DO PROTÓTIFO

Comando Artisan para ler MySQL/SQLite antigo ou JSON do Android. Fica para etapa posterior. Não implementado no protótipo.

---

## Decisions Log

| ID | Topic | Decision | Rationale | Source | Date |
|----|-------|----------|-----------|--------|------|
| D31 | Protótipo | Fundeção + login 2FA + perfis + funções migradas + 1 fluxo IR + 1 fluxo DAS | Entregar rápido para dono e conhecidos | Briefing D18 | 2026-12-29 |
| D32 | Fora do protótipo | Escritório, IA de comprovantes, cobrança, apps, exportação/exclusão, importação antiga, CI, deploy | Foco no MVP testável | Briefing | 2026-12-29 |
| D33 | Regras portadas | Resumo, saldo descontando meta, parcelas, recorrentes, alertas — exatamente como o antigo | Preservar comportamento do usuário | Briefing | 2026-12-29 |

## Dependency Graph & Implementation Order

```
specs/20-etapa1-fundacao.md  ◄── 12-modelo-de-dados.md
specs/90-plano-de-implementacao.md  ◄── 20-etapa1-fundacao.md
  1.1  ◄──
  1.2  ◄── 1.1
  1.3  ◄── 1.2
  1.4  ◄── 1.3
  1.5  ◄── 1.3
  1.6  ◄── 1.3, 1.4
  1.7  ◄── 1.5, 1.6
  1.8  ◄── 1.5, 1.6
  1.9  ◄── 1.3
  1.10 ◄── 1.6, 1.7, 1.8  (fora do protótipo)
  1.11 ◄── 1.2, 1.5
  1.12 ◄── 1.5  (fora do protótipo)
```
