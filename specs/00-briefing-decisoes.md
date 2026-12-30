# Compasso 2.0: briefing e decisões

> Status: draft · Created: 2026-12-29 · Updated: 2026-12-29
> Fonte: entrevista com o dono do produto (OGuedes) em 2026-12-29, sobre o código em `635597b`.
> Este arquivo é a **fonte de verdade** para gerar as specs e o plano. Se uma spec contradisser este arquivo, este arquivo vence até o dono decidir diferente.

## 1. Visão

O Compasso hoje é um planejador financeiro pessoal: renda, gastos fixos, compras, dívidas e meta de economia. Ele funciona na web, num app Windows e num app Android, sem login, e cada instalação guarda os próprios dados.

O **Compasso 2.0** vira uma plataforma com três públicos:

| Público | O que faz | Quanto paga (no lançamento) |
|---|---|---|
| **Usuário sozinho** (pessoa física e/ou MEI/Simples) | Organiza as finanças pessoais e da empresa, prepara o IR durante o ano, acompanha as DAS | 3 meses grátis com funções básicas, depois um valor baixo |
| **Cliente de escritório** | Faz o mesmo e compartilha com o escritório de contabilidade | Nada (o escritório paga) |
| **Escritório de contabilidade** (dono + equipe) | Vê todos os clientes organizados (bens, gastos, investimentos, dedutíveis, DAS), abre pendências e baixa relatórios | Um valor baixo |

Referência de mercado citada pelo dono: o app **Pierre** (organizador financeiro). O diferencial do Compasso é a ponte com o contador.

**Fase de teste:** tudo é gratuito. A cobrança só entra no lançamento (etapa 4), mas o sistema já nasce sabendo quem é escritório, cliente e usuário sozinho.

**Quem testa primeiro:** o dono e alguns conhecidos (PF e MEI). O feedback deles orienta a etapa 3.

## 2. Objetivos, não objetivos e antiobjetivos

**Objetivos**
- O contador para de pedir, um por um, documentos e informações ao cliente pelo WhatsApp.
- A pessoa chega à época do IR com tudo pronto, organizado no formato da declaração.
- O MEI sabe quanto vai pagar de DAS, quando vence e se está perto do limite de faturamento.
- Ser seguro o bastante para guardar dados financeiros e fiscais (LGPD).
- Funcionar também como projeto de portfólio: código limpo, testado e documentado.

**Não objetivos (por enquanto)**
- Gerar a guia DAS na Receita (PGMEI/PGDAS) ou guardar certificado digital.
- Gerar o arquivo da declaração do IR para importar no programa da Receita.
- Funcionar sem internet com sincronização.
- Open Finance (vem só na etapa 5).

**Antiobjetivos (seria um fracasso, mesmo funcionando)**
- Um usuário ou escritório conseguir ver dados de alguém que não o autorizou.
- O contador editar dados do cliente e a responsabilidade ficar confusa.
- Dados financeiros guardados sem criptografia, ou um apagamento que não apaga de verdade.
- Uma integração que pede o certificado digital do cliente.

## 3. Decisões

### Produto
- **Primeiro acesso:** a pessoa escolhe a finalidade (pessoal, empresa ou as duas) e marca as ferramentas que quer: planejamento do mês, preparar o IR, DAS e faturamento, ler comprovantes, conectar bancos (futuro) e compartilhar com o contador. O app mostra só o que foi marcado, e dá para mudar depois em Configurações.
- **Perfis:** um login tem vários perfis, por exemplo "Pessoal (CPF)" e "Empresa X (CNPJ)". Cada perfil tem os próprios dados, categorias e relatórios, e a troca fica no topo da tela. O acesso do escritório é liberado perfil por perfil.
- **Entrada de dados:** o lançamento manual existe sempre. A leitura de comprovantes por IA (foto ou PDF) é opcional e vem na etapa 2. A conexão com bancos vem na etapa 5.
- **Imposto de renda:** o cliente vê telas simples ("Comprei um carro"), mas o sistema guarda os dados no formato da declaração: grupo e código de Bens e Direitos, situação em 31/12 de cada ano, data e valor de aquisição, CPF ou CNPJ de quem recebeu nos dedutíveis (saúde, educação), rendimentos por fonte pagadora. O comprovante fica anexado a cada item.
- **DAS (MEI e Simples):** o cliente registra o faturamento do mês. O sistema estima o valor da DAS, mostra o vencimento e o status (pendente ou paga, com comprovante) e avisa quando o faturamento acumulado se aproxima do limite anual do MEI. Não há integração com a Receita. As regras e valores do MEI e do Simples ficam em configuração versionada por ano, nunca no código.

### Escritório de contabilidade
- O acesso é do **escritório**, não de uma pessoa. O dono do escritório convida assistentes e escolhe quais clientes cada um atende. Quem sai do escritório perde o acesso na hora.
- **Permissão:** o escritório **lê** e **abre pendências** para o cliente ("falta o comprovante da escola", "confirme a venda do carro"). Quem lança e corrige é sempre o cliente.
- **Vínculo:** o escritório convida por e-mail ou link, e o cliente aceita escolhendo quais perfis libera. O inverso também vale: o cliente informa o código do escritório.
- **Revogação:** o cliente retira o acesso quando quiser e o escritório perde a visão na hora. O histórico guarda o período em que o acesso valeu.
- **Downloads:** o escritório pode baixar o relatório do IR e os comprovantes. Cada download vai para o registro de acessos que o cliente vê, e o cliente é avisado. O termo de aceite diz que o arquivo baixado passa a ser responsabilidade do escritório.

### Técnica
- **Backend:** migrar de PHP puro para **Laravel** (versão estável atual), como API. Usar Sanctum, migrations, policies, filas, criptografia de campos e limite de requisições.
- **Frontend:** reaproveitar o **React atual** (Vite, React Router, Recharts) e a identidade visual (`DESIGN.md`), trocando o cliente de API para usar autenticação.
- **Apps:** Android (Capacitor) e Windows (Electron) passam a ser **cascas online** do mesmo React, conectadas à API. Sem internet, mostram o último dado carregado, só para leitura. O `localApi.js` e a lógica duplicada do modo offline são removidos. O app Windows deixa de embutir PHP e SQLite.
- **Dados atuais:** os dados que o dono já tem no Compasso (MySQL/SQLite local ou o JSON do Android) são importados para a conta dele por um comando de importação.
- **Banco:** PostgreSQL, com Redis para filas e cache.
- **Hospedagem:** servidor (VPS) no Brasil com Docker, rodando Laravel, PostgreSQL e Redis, com backup criptografado guardado em outro lugar.

### Autenticação
- Login com e-mail e senha, com verificação do e-mail.
- **Segunda etapa (2FA) obrigatória para todos**, por aplicativo autenticador (TOTP), com códigos de recuperação.
- O código é pedido em todo aparelho novo, de novo a cada 30 dias no mesmo aparelho (7 dias para usuários de escritório) e sempre antes de uma ação sensível: liberar acesso ao escritório, baixar dados, trocar senha ou e-mail, excluir conta, convidar membro da equipe.

### Segurança e LGPD
- **Isolamento:** todo dado pertence a um perfil. Cada consulta é filtrada pelo perfil ativo (escopo global no Eloquent) e por uma policy. O escritório só enxerga perfis com vínculo ativo, e o assistente só os clientes atribuídos a ele. Testes automáticos garantem que trocar um ID na URL não dá acesso a dados de outra pessoa.
- **Criptografia:** campos sensíveis (CPF, CNPJ, valores de bens e investimentos, descrições de dedutíveis) criptografados no banco. Comprovantes criptografados no armazenamento e servidos só por links temporários assinados. HTTPS sempre.
- **Limite de requisições:** no login, no 2FA, na recuperação de senha, nos convites e na API em geral.
- **Registro de acessos:** um registro que não pode ser alterado, com quem viu, baixou ou mudou o quê, e quando. O cliente vê os acessos aos próprios dados.
- **Exclusão de conta:** o app oferece exportar tudo (dados e comprovantes) e avisa que a Receita pode pedir comprovantes por 5 anos. A conta fica congelada 30 dias (dá para desistir) e depois é apagada de verdade, inclusive dos backups no ciclo seguinte. O registro de acessos fica anonimizado.
- **Exportação:** o cliente pode baixar todos os próprios dados a qualquer momento (portabilidade da LGPD).
- Termos de uso e política de privacidade com aceite registrado e versionado.

## 4. Etapas

Cada etapa é utilizável sozinha e só começa quando a anterior estiver estável.

1. **Fundação PF + PJ:** Laravel com login, 2FA, perfis, primeiro acesso, migração das funções atuais (renda, gastos, compras, dívidas, meta, resumo, alertas, mês de referência), bens e investimentos para o IR, dedutíveis e rendimentos, DAS com estimativa e limite do MEI, comprovantes, registro de acessos, exportação e exclusão de conta, apps como cascas online, importação dos dados atuais.
2. **Leitura de comprovantes por IA:** foto ou PDF de nota, recibo, DAS ou informe de rendimentos. A IA sugere o lançamento e o cliente confirma antes de salvar.
3. **Escritório:** cadastro do escritório, equipe e atribuição de clientes, convite e vínculo, visão de todos os clientes, pendências, downloads com registro.
4. **Planos e cobrança:** plano do escritório, plano do usuário sozinho com 3 meses grátis, cliente de escritório sem custo.
5. **Open Finance:** conexão com bancos por um intermediário. Avaliar custo e regulação antes.

## Decisions Log (Registro de Decisões)

| ID | Topic | Decision | Rationale | Source | Date |
|---|---|---|---|---|---|
| D1 | Público | Organizador PF/PJ + painel para escritórios de contabilidade | O dono quer organizar o IR e ajudar quem faz IR para clientes | Interview | 2026-12-29 |
| D2 | Modelo de negócio | Escritório paga valor baixo; clientes dele grátis; usuário sozinho tem 3 meses grátis e depois paga valor baixo; tudo grátis no teste | Escritório ganha tempo e traz os clientes | Interview | 2026-12-29 |
| D3 | Primeiro acesso | Escolha de finalidade e de ferramentas; o app mostra só o marcado | Simplicidade para quem quer pouco; etapas entregues de forma independente | Interview | 2026-12-29 |
| D4 | Base técnica | Laravel API + React atual | O PHP puro não tem auth, migrations nem auditoria; o dono já trabalha com Laravel | Interview | 2026-12-29 |
| D5 | Apps | Android e Windows online, conectados à API; leitura do último dado sem internet | O offline conflita com o contador, com o backup e com a segurança; remove a lógica duplicada | Interview | 2026-12-29 |
| D6 | Contas | Perfis separados (CPF/CNPJ) no mesmo login | A lei separa PF e PJ; o acesso do escritório fica por perfil | Interview | 2026-12-29 |
| D7 | Permissão do contador | Lê e abre pendências; não edita | A responsabilidade pelos dados fica clara com o cliente | Interview | 2026-12-29 |
| D8 | Escritório | Acesso do escritório, com equipe e atribuição de clientes | Escritórios são boa parte de quem paga; quem sai perde o acesso sozinho | Interview | 2026-12-29 |
| D9 | Downloads | O escritório baixa, com registro e aviso ao cliente | Sem download o produto perde valor; a transparência compensa | Interview | 2026-12-29 |
| D10 | Vínculo e revogação | Convite do escritório ou código do escritório; revogação imediata | Sugestão do agente, não contestada | Interview | 2026-12-29 |
| D11 | Login | E-mail e senha + 2FA TOTP obrigatório para todos | Pedido do dono: segurança acima de conveniência | Interview | 2026-12-29 |
| D12 | Frequência do 2FA | Por aparelho; a cada 30 dias (7 para escritório) e em ações sensíveis | Equilíbrio entre segurança e uso diário | Interview | 2026-12-29 |
| D13 | Exclusão | Exportar, 30 dias congelada, depois apagar inclusive dos backups | Cumpre a LGPD e evita que um clique errado perca anos de comprovantes | Interview | 2026-12-29 |
| D14 | Segurança base | Campos criptografados, limite de requisições, isolamento testado, registro imutável | Padrão para dados financeiros; o dono não contestou | Interview | 2026-12-29 |
| D15 | Hospedagem | VPS no Brasil com Docker (Laravel, PostgreSQL, Redis) e backup criptografado externo | Custo baixo, dados no país, stack que o dono já usa | Interview | 2026-12-29 |
| D16 | Formato do IR | Telas simples, dados guardados no formato da declaração | O contador recebe pronto para digitar | Interview | 2026-12-29 |
| D17 | DAS | Acompanhar, estimar e alertar limite do MEI; sem integração com a Receita | A integração exige certificado digital e responsabilidade fiscal | Interview | 2026-12-29 |
| D18 | Teste | O dono e alguns conhecidos; a ordem das etapas se mantém | O feedback real orienta a etapa 3 | Interview | 2026-12-29 |
| D19 | Revisão adversária | Pulada; o dono vai gerar as specs com o opencode | Escolha do dono | Interview | 2026-12-29 |
| D20b | Cálculo da DAS (protótipo) | Todo perfil PJ é tratado como MEI: DAS fixa = salário mínimo × % INSS + ICMS e/ou ISS conforme a atividade (comércio, serviços ou ambos), tudo em `fiscal_config` do ano. O faturamento só alimenta o alerta do limite. Simples Nacional fica para depois | A spec dizia "faturamento × alíquota" e "% do salário mínimo" ao mesmo tempo; a DAS do MEI não depende do faturamento | Pergunta ao dono | 2026-12-30 |
| D21b | Vencimento da DAS | Dia `das_due_day` (20) do mês seguinte, guardado na config do ano; sábado/domingo passam para segunda; feriados fora do protótipo | O briefing pede vencimento e a spec não definia | Pergunta ao dono | 2026-12-30 |
| D22 | Valores fiscais confirmados | Códigos de bens do IR (carro 02/01, apartamento 01/11, casa 01/12, terreno 01/13, ações 03/01, poupança 04/01); salário mínimo 2026 R$ 1.621,00; limite MEI 2026 R$ 81.000,00. Demais valores (2025, % INSS, ICMS/ISS) seguem a confirmar | Estavam marcados "a confirmar" | Confirmação do dono | 2026-12-30 |
| D23 | Aparelho confiável (T-008) | Após o código 2FA o aparelho fica confiável por 30 dias (opção de recusar); nesse período o login nesse aparelho dispensa o código; só o hash da chave fica no banco; "desconfiar de todos" em DELETE /devices | A spec não dizia o efeito do dispositivo confiável | Pergunta ao dono | 2026-12-30 |
| D24 | Bancos e DAS sem integração paga até o lançamento | Open Finance (agregadores tipo Pluggy/Belvo) e Integra Contador (Serpro) ficam para depois do lançamento oficial. Até lá o usuário sobe os dados à mão: lançamentos e extratos manuais, guia e comprovante do DAS anexados e marcados como pagos | Integrações exigem contrato pago; o dono não quer custo antes de lançar e testar | Decisão do dono | 2026-12-30 |
| D25 | Valores fiscais: aviso em vez de busca automática | Sem API oficial gratuita; o único valor que muda todo ano é o salário mínimo. Ano sem config usa o do ano anterior e a tela avisa "a confirmar"; cada ano tem `confirmed_at`; `php artisan fiscal:check` (diário, 08h) avisa a partir de dezembro se o próximo ano falta e, a qualquer momento, se o ano atual falta ou não foi confirmado. Hoje vai para o log; depois vira aviso no painel do admin master (T-107) | Dono aprovou a sugestão | Decisão do dono | 2026-12-30 |
| D26 | Perfil de admin master (futuro) | Haverá um admin master que atualiza e valida os valores fiscais, vê os avisos do sistema e confere os usuários. Fica para depois (T-107). Pontos a decidir antes de construir: o que ele vê dos dados financeiros dos usuários (LGPD: só o necessário, com registro de cada acesso), se precisa de consentimento do usuário para abrir dados dele e como o acesso dele é protegido (2FA obrigatório, sem aparelho confiável) | Pedido do dono | Decisão do dono | 2026-12-30 |
| D27 | Admin master: primeira versão | Entra só com GitHub ou Google (contas listadas no `.env`), seguido do 2FA do Compasso, sempre; sem senha e sem aparelho confiável; sessão de 8 h. Vê avisos do sistema, edita e confirma valores fiscais e lista usuários (nome, e-mail, 2FA, quantidade de perfis), sem nenhum dado financeiro. Cada ação vai para `admin_audit_logs`. Login social fica só para o master. Recuperação: códigos de recuperação, a outra conta da lista, ou `php artisan admin:reset-2fa` (só no servidor, registrado) | Dono escolheu | Decisão do dono | 2026-12-30 |
| D28 | Master com acesso ampliado | Substitui o limite "sem dados financeiros" da D27. O master também usa o app normal com os próprios perfis; abre lançamentos de qualquer usuário só para leitura, por perfil e mês, com motivo obrigatório; bloqueia/desbloqueia contas, zera o 2FA e encerra sessões (nunca de outro master); e vê o registro de ações. Cada abertura e ação vai para `admin_audit_logs` com o motivo. **Antes de ter usuários reais:** os termos de uso e a política de privacidade precisam dizer que o administrador pode acessar dados para suporte e segurança (T-101) | Dono escolheu | Decisão do dono | 2026-12-30 |
| D29 | LGPD: exportação, exclusão e termos (T-101) | Exportação só em JSON (sem os arquivos dos comprovantes), pedindo o código do autenticador. Exclusão: digitar EXCLUIR + código; a conta congela 30 dias (sai de todos os aparelhos) e o titular pode desistir entrando de novo; depois `accounts:purge` (diário, 03h) apaga conta, perfis, lançamentos e arquivos, e anonimiza o registro de acessos. Termos e política com aceite versionado (`config/legal.php`): versão nova exige novo aceite para usar o app; sem aceite a pessoa só exporta ou exclui. Textos são rascunho com campos [a preencher] e precisam de revisão jurídica antes do lançamento | Dono escolheu | Decisão do dono | 2026-12-30 |

## Dependency Graph & Implementation Order

```
Etapa 1  Fundação PF + PJ
  1.1 Laravel + Docker + PostgreSQL + Redis + CI
  1.2 Auth: cadastro, verificação de e-mail, login, 2FA, aparelhos ──┐
  1.3 Perfis + escopo por perfil + policies + testes de isolamento ◄─┘
  1.4 Registro de acessos (usado por tudo daqui pra frente)  ◄── 1.3
  1.5 Migrar funções atuais (renda, gastos, compras, dívidas, meta, resumo, alertas) ◄── 1.3
  1.6 Comprovantes (upload criptografado, links assinados)  ◄── 1.3, 1.4
  1.7 IR: bens, investimentos, dedutíveis, rendimentos  ◄── 1.5, 1.6
  1.8 DAS + faturamento + limite do MEI  ◄── 1.5, 1.6
  1.9 Primeiro acesso + ferramentas  ◄── 1.3
  1.10 Exportação e exclusão de conta (LGPD)  ◄── 1.6, 1.7, 1.8
  1.11 React conectado à API + apps como cascas online  ◄── 1.2, 1.5
  1.12 Importar dados do Compasso antigo  ◄── 1.5
Etapa 2  Leitura de comprovantes por IA  ◄── 1.6, 1.7, 1.8
Etapa 3  Escritório (equipe, vínculo, pendências, downloads)  ◄── 1.3, 1.4, 1.7, 1.8
Etapa 4  Planos e cobrança  ◄── 3
Etapa 5  Open Finance  ◄── 1.5
```
