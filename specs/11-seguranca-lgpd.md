> Status: draft · Created: 2026-12-29 · Updated: 2026-12-29

# 11. Segurança e LGPD — Compasso 2.0

Fonte de verdade: `specs/00-briefing-decisões.md` (decisões D11 a D14).

## 1. Modelo de ameaças

| Ameaça | Quem pode atacar | Controle de mitigação |
|--------|------------------|----------------------|
| IDOR (trocar ID na URL) | Usuário malicioso | Escopo global por perfil + Policy em todo model financeiro |
| Acesso após revogação de 2FA | Usuário com dispositivo antigo | 2FA obrigatório, reautenticação a cada 30 dias (7 dias escritório), ações sensíveis pedem código novamente |
| Assistente vendo cliente não atribuído | Assistente do escritório | Policy restringe a clientes atribuídos ao assistente |
| Força bruta no login/2FA | Atacante externo | Limite de requisições (rate limiting) por rota |
| Vazamento de campos sensíveis | Ataque ao banco | Cast criptografado em CPF, CNPJ, valores de bens, descrições de dedutíveis |
| Comprovante acessível por URL adivinhada | Qualquer pessoa | Armazenamento criptografado, links assinados com TTL curto |
| Alteração não autorizada de registro | Usuário malicioso | Access logs imutáveis (soft delete proibido na tabela) |

## 2. Autenticação

- Cadastro com e-mail e senha, verificação de e-mail obrigatória.
- Login com e-mail + senha.
- **2FA TOTP obrigatório para todos** (pragmarx/google2fa-laravel), não simulado.
- Códigos de recuperação gerados no cadastro/ativação do 2FA.
- Dispositivos confiáveis: código pedido em todo aparelho novo, novamente a cada 30 dias (7 dias para usuários de escritório) e sempre antes de ações sensíveis.
- Ações sensíveis que pedem 2FA novamente: liberar acesso ao escritório, baixar dados/comprovantes, trocar senha ou e-mail, excluir conta, convidar membro da equipe.

## 3. Autorização

Modelo de permissões:

| Recurso | Usuário dono do perfil | Dono do escritório | Assistente do escritório | Sem vínculo |
|---------|----------------------|-------------------|----------------------|-------------|
| Próprio perfil (PF/PJ) | CRUD | Lê (se vinculado) | Lê (se atribuído) | — |
| Renda/gastos/compras/dívidas/meta do próprio perfil | CRUD | Lê (se vinculado) | Lê (se atribuído) | — |
| IR (bens, dedutíveis) do próprio perfil | CRUD | Lê (se vinculado) | Lê (se atribuído) | — |
| DAS/faturamento do próprio perfil PJ | CRUD | Lê (se vinculado) | Lê (se atribuído) | — |
| Vínculo escritório-cliente | Revogar | Criar/revogar | — | — |
| Pendências | Responder | Criar/resolver | Criar/resolver (clientes atribuídos) | — |

- Escopo global por perfil em todo model financeiro (`ProfileScope`).
- Policy para cada recurso, checando `profile_id` do authenticated user.

## 4. Criptografia

Colunas criptografadas (cast `encrypted` do Laravel):

| Tabela | Coluna | Motivo |
|--------|--------|--------|
| `profiles` | `cpf` | dado sensível LGPD |
| `profiles` | `cnpj` | dado sensível LGPD |
| `ir_assets` | `valor_aquisicao` | financeiro |
| `ir_deductibles` | `descricao` | pode conter dado de saúde/educação |
| `profile_firm_links` | `email_convidado` | dado de contato |

Chave de criptografia: `APP_KEY` do Laravel, armazenada apenas no `.env` (não versionado). Rotação de chave: fora do protótipo.

Busca em colunas criptografadas: não há busca textual nessas colunas no protótipo; são usadas para exibição, não para filtro.

## 5. Comprovantes

- Tipos aceitos: PDF, PNG, JPG, JPEG. Tamanho máximo: 10 MB.
- Verificação de conteúdo real (mime type real do arquivo, não só extensão).
- Armazenamento criptografado no disco local (protótipo) / S3 (produção).
- Servidos por URLs temporárias assinadas (validade curta, ex: 15 minutos).

## 6. Limite de requisições (rate limiting)

| Rota | Limite |
|------|--------|
| Login | 5 req/min por IP |
| 2FA (verificação) | 5 req/min por IP |
| Cadastro | 3 req/min por IP |
| Recuperação de senha | 3 req/min por IP |
| API geral | 60 req/min por usuário autenticado |

## 7. Registro de acessos (access_logs)

- Tabela imutável: sem soft delete, sem atualização após criação.
- Registra: usuário, perfil, ação, recurso, ID do recurso, IP, user_agent, timestamp.
- O cliente vê os acessos aos próprios dados.

## 8. LGPD

- Exportação de dados: cliente baixa todos os próprios dados a qualquer momento (fora do protótipo).
- Exclusão de conta: exportar → congelar 30 dias → apagar de verdade (fora do protótipo).
- Registro de acessos anonimizado na exclusão.
- Termos de uso e política de privacidade com aceite registrado e versionado (fora do protótipo).

## 9. Headers, CORS, CSRF

- CORS: apenas origem do frontend web (configurável via `FRONTEND_URL`).
- CSRF: proteção Laravel para o frontend web (Sanctum + cookies SameSite).
- Headers de segurança: X-Frame-Options, X-Content-Type-Options, HSTS (produção).

## 10. Testes de segurança obrigatórios

1. **IDOR:** usuário A não consegue ler/editar/excluir dados do usuário B trocando o ID na URL.
2. **2FA não pulável:** rota protegida retorna 403 se o usuário não completou o 2FA na sessão.
3. **Acesso após revogação:** vínculo escritório-cliente revogado → escritório não enxerga mais o perfil.
4. **Assistente vendo cliente não atribuído:** assistente do escritório X não vê clientes do escritório Y nem clientes não atribuídos a ele.
5. **Bypass do 2FA:** requests sem token de 2FA válido não atingem rotas sensíveis.
6. **Força bruta:** rate limiting aplicado no login e 2FA.

## Decisions Log

| ID | Topic | Decision | Rationale | Source | Date |
|----|-------|----------|-----------|--------|------|
| D24 | 2FA | TOTP obrigatório para todos, códigos de recuperação | Decisão do dono: segurança acima de conveniência | Briefing D11, D12 | 2026-12-29 |
| D25 | Criptografia | Cast `encrypted` do Laravel, chave em APP_KEY | Campos sensíveis protegidos no banco | Briefing D14 | 2026-12-29 |
| D26 | Isolamento | Escopo global por perfil + Policy | Toda consulta filtrada pelo perfil ativo | Briefing D14 | 2026-12-29 |
| D27 | Fiscal em config | Limite MEI, alíquotas DAS em config versionada por ano | Nunca hardcode valores fiscais | Briefing | 2026-12-29 |

## Dependency Graph & Implementation Order

```
specs/11-seguranca-lgpd.md  ◄── 10-arquitetura.md
specs/12-modelo-de-dados.md  ◄── 11-seguranca-lgpd.md
```
