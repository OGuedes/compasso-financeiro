# Prompt para o opencode gerar as specs do Compasso 2.0

> Como usar: abra o opencode na pasta do projeto novo (`~/projetos/compasso`) e cole o bloco abaixo inteiro. O código antigo fica em `~/projetos/compasso-financeiro` e serve só de referência.

---

```text
Você é o arquiteto de software responsável por especificar o Compasso 2.0 antes de qualquer código ser escrito. Trabalhe em português do Brasil. Identificadores de código (classes, tabelas, colunas, rotas) ficam em inglês.

## Contexto obrigatório (leia antes de tudo)

1. `specs/00-briefing-decisoes.md`: a FONTE DE VERDADE. Todas as decisões de produto, negócio, técnica e segurança já foram tomadas com o dono do produto e estão ali, com IDs D1 a D19. Não reabra essas decisões. Se achar que alguma está errada ou incompleta, registre na seção "Questões para o dono" da spec, mas escreva a spec seguindo a decisão como está.
2. O código antigo, em `../compasso-financeiro/` (só leitura, NUNCA altere essa pasta). Os caminhos abaixo são relativos a ela:
   - `backend/`: PHP puro (Controller → Service → Repository), PDO, sem autenticação. Rotas em `backend/routes/api.php`, esquema em `backend/database/schema.sql`, testes em `backend/tests/api_test.php`.
   - `frontend/`: React 18 + Vite + React Router + axios + Recharts. Mês de referência em `src/context/MonthContext.jsx`, cliente de API em `src/services/api.js`, modo offline em `src/services/localApi.js` (que vai ser removido).
   - `desktop/`: Electron com PHP e SQLite embutidos (vai virar uma casca online).
   - `frontend/android/`: Capacitor (vai virar uma casca online).
   - `DESIGN.md` e `PRODUCT.md`: identidade visual e princípios de produto, que continuam valendo.
3. Leia as regras de negócio dos Services PHP atuais (resumo do mês, saldo disponível descontando a meta, parcelas de dívida, cópia de recorrentes, alertas de vencimento) e preserve exatamente esse comportamento na nova versão.

## O que entregar

Crie os arquivos em `specs/`, um por etapa e um por área transversal, nesta ordem:

1. `specs/10-arquitetura.md`: visão geral do sistema.
   - Diagrama dos componentes: API Laravel, React, Android, Windows, PostgreSQL, Redis, armazenamento de comprovantes, filas.
   - Estrutura de pastas do projeto novo nesta pasta (`~/projetos/compasso`), que começa vazia: monorepo com `api/` (Laravel), `web/` (React, copiado e adaptado do antigo), `desktop/` e `android/`, ou outra estrutura justificada.
   - Convenções: versionamento da API (`/api/v1`), formato de erro, paginação, datas e dinheiro (centavos em inteiro, nunca float), fuso horário America/Sao_Paulo.
   - Docker Compose para desenvolvimento e para produção na VPS. CI com lint, análise estática, testes e build.
2. `specs/11-seguranca-lgpd.md`: tudo das decisões D11 a D14, detalhado.
   - Modelo de ameaças: quem pode atacar o quê, e como cada controle mitiga.
   - Autenticação: cadastro, verificação de e-mail, login, 2FA TOTP obrigatório, códigos de recuperação, aparelhos confiáveis, reautenticação a cada 30 ou 7 dias, ações sensíveis que pedem o código de novo. Liste cada ação sensível.
   - Autorização: escopo global por perfil, policies, matriz completa de permissões (usuário dono do perfil, dono do escritório, assistente do escritório, sem vínculo) para cada recurso e ação.
   - Criptografia: quais colunas são criptografadas, como funciona a busca nelas (hash cego, se precisar), rotação de chave e onde a chave fica.
   - Comprovantes: tipos e tamanhos aceitos, verificação de conteúdo real (não só a extensão), armazenamento criptografado, links assinados com validade curta.
   - Limite de requisições: valores por rota.
   - Registro de acessos: esquema, o que é registrado, imutabilidade, o que o cliente vê.
   - LGPD: exportação de dados, exclusão em 30 dias, apagamento dos backups, anonimização, aceite versionado de termos.
   - Headers de segurança, CORS, proteção CSRF para o web.
   - Seção "Testes de segurança obrigatórios", com cenários concretos: IDOR, acesso após revogação, assistente vendo cliente não atribuído, bypass do 2FA, força bruta.
3. `specs/12-modelo-de-dados.md`: todas as tabelas, colunas, tipos, índices, chaves estrangeiras, restrições únicas (todas escopadas por perfil) e quais colunas são criptografadas.
   - Inclua: users, profiles (tipo PF ou PJ, CPF ou CNPJ), profile_tools (ferramentas escolhidas), devices, firm (escritório), firm_members, firm_client_assignments, profile_firm_links (vínculo e consentimento, com histórico), pending_requests (pendências), access_logs, attachments (comprovantes).
   - Migre as tabelas atuais (categories, incomes, expenses, purchases, savings_goals, debts) para ficarem escopadas por perfil.
   - Tabelas de IR no formato da declaração da Receita: bens e direitos com grupo e código, situação em 31/12 de cada ano e aquisição; dedutíveis com CPF ou CNPJ de quem recebeu; rendimentos por fonte pagadora.
   - Tabelas de PJ: faturamento mensal e guias DAS.
   - Diagrama ER em Mermaid.
4. `specs/20-etapa1-fundacao.md`: a etapa 1 completa, quebrada nos itens 1.1 a 1.12 do grafo de dependências do briefing. Para cada item:
   - Objetivo.
   - Histórias de usuário.
   - Endpoints (método, rota, corpo, resposta, erros, quem pode chamar).
   - Telas (o que aparece, estados de carregando, vazio e erro, com rascunho em texto).
   - Regras de negócio.
   - Critérios de aceite numerados (CA-1.x-NN), testáveis e sem ambiguidade.
   - Casos de borda.

   Pontos obrigatórios:
   - **Primeiro acesso:** o passo a passo de escolha de finalidade e ferramentas, e como isso esconde ou mostra partes do app.
   - **DAS:** como a estimativa é calculada e de onde vêm os valores do ano (configuração versionada por ano, nunca fixos no código). O alerta de limite do MEI, com os percentuais em que avisa.
   - **IR:** as telas simples ("Comprei um carro") e o mapeamento para o código da Receita de cada tipo de bem.
   - **Importação dos dados antigos:** o comando Artisan que lê o MySQL ou SQLite antigo, ou o JSON exportado do Android, e importa para um perfil.
   - **Apps:** o que muda no Capacitor e no Electron, e o comportamento sem internet (último dado em cache, só leitura, aviso claro).
5. `specs/30-etapa2-leitura-comprovantes.md`: a IA lê foto ou PDF e sugere um lançamento. O cliente sempre confirma antes de salvar.
   - Qual provedor de IA usar e por quê.
   - Como não mandar dado sensível além do necessário.
   - Custo por documento, limites por usuário e o que fazer quando a IA falhar ou tiver baixa confiança.
6. `specs/40-etapa3-escritorio.md`: cadastro do escritório, equipe, atribuição de clientes, convite e código, aceite do cliente por perfil, revogação imediata, painel com todos os clientes, pendências (criar, responder, resolver), downloads com registro e aviso ao cliente.
7. `specs/50-etapa4-planos-cobranca.md`: planos do escritório e do usuário sozinho (3 meses grátis), cliente de escritório sem custo, o que acontece quando o pagamento falha, troca de plano e qual gateway de pagamento brasileiro usar (justifique).
8. `specs/60-etapa5-open-finance.md`: só um estudo. Intermediários possíveis no Brasil, custo, exigências regulatórias e recomendação. Não detalhe implementação.
9. `specs/90-plano-de-implementacao.md`: a lista ordenada de tarefas da etapa 1, cada uma pequena o bastante para um agente fazer num pull request.
   - Para cada tarefa: ID (T-001…), título, dependências, arquivos que cria ou altera, critérios de aceite que cobre (CA-…), testes que precisa escrever e definição de pronto.

## Regras para escrever

- Toda spec começa com a linha `> Status: draft · Created: AAAA-MM-DD · Updated: AAAA-MM-DD`.
- Toda spec termina com `## Decisions Log` e `## Dependency Graph & Implementation Order`, com essas grafias exatas. O Decisions Log tem as colunas `| ID | Topic | Decision | Rationale | Source | Date |`, e os IDs continuam a numeração do briefing (D20 em diante).
- Todo critério de aceite deve virar ao menos um teste automatizado (Pest no backend, Vitest ou Playwright no frontend). Escreva os critérios pensando nisso.
- Não invente valores fiscais (alíquotas, limite do MEI, valores da DAS). Coloque-os como configuração e marque "valor a confirmar com fonte oficial".
- Não invente preços dos planos: deixe como parâmetro.
- Quando faltar uma informação que só o dono sabe e que bloqueia a spec, liste em "Questões para o dono" no fim do arquivo, em vez de chutar.
- O primeiro objetivo é um **protótipo funcionando** da etapa 1, não a etapa 1 completa. Em `90-plano-de-implementacao.md`, marque quais tarefas entram no protótipo (fundação, login com 2FA, perfis, funções migradas, um fluxo de IR e um de DAS) e quais ficam para depois.
- Prefira simplicidade: nada de microserviços, nada de Kubernetes. Um monólito Laravel bem organizado.
- Use diagramas Mermaid sempre que um fluxo ficar mais claro desenhado: login com 2FA, vínculo e revogação, pendência, exclusão de conta.

## Quando terminar

Mostre um resumo com:
- os arquivos criados;
- quantos critérios de aceite e quantas tarefas existem;
- a lista consolidada de "Questões para o dono" de todas as specs, ordenada da mais bloqueante para a menos.
```
