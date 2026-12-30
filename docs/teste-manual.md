# Teste manual de ponta a ponta

Roteiro para conferir o Compasso à mão, do zero. Leva uns 20 minutos.
Ao lado de cada passo está o que deve acontecer. Se algo sair diferente, anote o passo e o que apareceu.

## 0. Preparar

1. Suba a API e o banco:
   ```bash
   docker compose up -d
   docker compose exec api php artisan migrate --seed
   ```
   O `--seed` cria o usuário de teste (só em ambiente local).
2. Suba o site:
   ```bash
   npm --prefix web run dev
   ```
3. Abra **http://localhost:5173**.
4. Tenha no celular um app autenticador (Google Authenticator, Authy, Microsoft Authenticator…).
5. E-mails que o app envia (verificação de cadastro) aparecem no Mailpit: **http://localhost:8026**.

**Usuário de teste:** `admin@compasso.test` / `admin`. Já tem um perfil pessoal (CPF) e um MEI (CNPJ), com o primeiro acesso concluído.
Se quiser começar o 2FA do zero de novo: `docker compose exec api php artisan tinker --execute="App\Models\User::where('email','admin@compasso.test')->update(['two_factor_enabled'=>false,'two_factor_secret'=>null]); App\Models\Device::query()->delete();"`

## 1. Telas de entrada

| # | Faça | Deve acontecer |
|---|------|----------------|
| 1.1 | Abra o site | Tela "Entrar no Compasso" centralizada, com a marca em cima |
| 1.2 | Clique em **Criar conta** | Abre o cadastro (centralizado) |
| 1.3 | Clique em **Fazer login** | Volta para o login |
| 1.4 | Entre com senha errada | Mensagem "Credenciais inválidas" |
| 1.5 | Erre a senha 6 vezes seguidas | Na 6ª, aviso de muitas tentativas (espere 1 minuto) |

## 2. Cadastro de conta nova (opcional)

| # | Faça | Deve acontecer |
|---|------|----------------|
| 2.1 | Crie uma conta com um e-mail qualquer (ex.: `voce@teste.com`) e senha de 8+ caracteres | Aviso de conta criada |
| 2.2 | Abra o Mailpit | Chegou o e-mail de verificação |
| 2.3 | Tente criar outra conta com o mesmo e-mail | "Este e-mail já está cadastrado." |

## 3. Primeiro login e 2FA

| # | Faça | Deve acontecer |
|---|------|----------------|
| 3.1 | Entre com `admin@compasso.test` / `admin` | Vai para "Configurar o app autenticador" com QR code e 8 códigos de recuperação |
| 3.2 | Escaneie o QR no app do celular | Aparece "Compasso" no app com um código de 6 dígitos |
| 3.3 | Digite um código errado | "Código inválido" |
| 3.4 | Digite o código certo | Entra e vai para "Seus perfis" |

## 4. Perfis e primeiro acesso

| # | Faça | Deve acontecer |
|---|------|----------------|
| 4.1 | Clique em **Usar perfil** no "MEI (admin)" | Abre a Visão geral, com a abertura animada |
| 4.2 | Recarregue a página (F5) na Visão geral | A abertura toca de novo |
| 4.3 | Vá para outra tela e recarregue | Sem abertura (ela é só da Visão geral) |
| 4.4 | Clique em **Novo perfil** (menu do perfil, no topo) e crie um PF com um CPF válido | O perfil novo abre direto em "Boas-vindas" |
| 4.5 | Nas Boas-vindas, marque só "Preparar o IR" e clique em **Começar** | Vai para a Visão geral; o dock mostra Meus bens e Dedutíveis, e não mostra DAS |

## 5. Navegação e visual

| # | Faça | Deve acontecer |
|---|------|----------------|
| 5.1 | Passe o mouse nos ícones do dock (embaixo) | Aparece o nome de cada tela; a bolinha colorida desliza até a tela ativa |
| 5.2 | Aperte **Ctrl+K**, digite "dív" e Enter | Abre Dívidas |
| 5.3 | Clique em **Mês** no topo e escolha outro mês | Abre a grade de meses; o mês muda em todas as telas |
| 5.4 | Clique na lua (topo) | Tema escuro; clique de novo para voltar |
| 5.5 | Em **Configurações → Visual**, troque a cor de destaque e mexa nos cantos | O app inteiro muda na hora; "Desfazer" no aviso volta |
| 5.6 | Clique em **Repetir abertura** | A abertura aparece com a cor escolhida |

## 6. Planejamento do mês

| # | Faça | Deve acontecer |
|---|------|----------------|
| 6.1 | **Renda e meta**: renda `5.000,00`, meta 20%, salvar | Valores salvos |
| 6.2 | **Gastos fixos**: "Aluguel", `1.600,50`, dia 10, salvar | Aparece **R$ 1.600,50** (confira os centavos) |
| 6.3 | Marque o aluguel como pago | Fica riscado/pago |
| 6.4 | **Compras**: "Mercado", `250,90`, data de hoje | Aparece R$ 250,90 |
| 6.5 | **Dívidas**: total `1.200,00`, 12 parcelas, 0 pagas, dia 15; depois "pagar parcela" | Saldo devedor diminui R$ 100,00 |
| 6.6 | Volte à **Visão geral** | Renda, gastos, compras, meta e saldo livre batem com o que você lançou |

## 7. Importar extrato

| # | Faça | Deve acontecer |
|---|------|----------------|
| 7.1 | **Importar extrato** → escolha `docs/exemplos/extrato-exemplo.csv` | Prévia com 3 lançamentos: 2 saídas (Compra) e 1 entrada (Renda) |
| 7.2 | Mude a Uber para **Ignorar** e escolha uma categoria para a padaria; **Importar** | "Importados: 1 compra(s) e 1 renda(s). 1 ignorado(s)" |
| 7.3 | Importe o mesmo arquivo de novo | Os 3 aparecem como "Já importado" e o botão fica em "Importar 0" |
| 7.4 | Se tiver, teste um extrato OFX ou CSV de verdade do seu banco | A prévia reconhece datas, descrições e valores |

## 8. IR e DAS

| # | Faça | Deve acontecer |
|---|------|----------------|
| 8.1 | **Meus bens**: "Carro", valor `50.000,00`, anexe um PDF | O grupo/código 02/01 é preenchido sozinho; o bem aparece com o anexo |
| 8.2 | Clique no anexo | Baixa o mesmo PDF |
| 8.3 | **Dedutíveis**: educação, `3.000,00`, CNPJ da escola | Aparece na lista |
| 8.4 | No perfil MEI, **DAS e faturamento**: escolha a atividade e lance faturamentos até passar de 80% do limite (ex.: `65.000,00` num mês) | Alerta de limite; DAS estimada com vencimento dia 20 do mês seguinte |
| 8.5 | Marque uma DAS como paga, com comprovante | Fica como paga |

## 9. Segurança e aparelhos

| # | Faça | Deve acontecer |
|---|------|----------------|
| 9.1 | Menu da conta (bolinha no canto) → **Sair**; entre de novo | Entra **sem** pedir o código (aparelho confiável por 30 dias) |
| 9.2 | **Configurações → Aparelhos confiáveis** | Mostra "Chrome no Linux" (ou o seu navegador) e a validade |
| 9.3 | **Desconfiar de todos** → Confirmar; saia e entre de novo | Agora pede o código do autenticador |
| 9.4 | Num perfil PF, digite na barra `…/#/das` | Aviso de ferramenta desligada |
| 9.5 | Abra o site numa janela anônima e vá direto em `…/#/gastos` | Manda para o login |

## 10. Celular

| # | Faça | Deve acontecer |
|---|------|----------------|
| 10.1 | No navegador, abra as ferramentas de desenvolvedor e use o modo celular (375px), ou acesse pelo celular na mesma rede | Nada corta para o lado; o dock rola de lado; os formulários cabem na tela |

## 11. Privacidade e dados (LGPD)

1. Cadastro: o botão "Criar conta" só libera depois de marcar o aceite dos termos.
2. Configurações → Privacidade e dados → Baixar meus dados: digite o código do autenticador e confira o arquivo JSON baixado.
3. Excluir minha conta: digite EXCLUIR e o código. A tela mostra a data em que a conta será apagada (30 dias).
4. Clique em "Cancelar a exclusão": a conta volta ao normal.
5. Para testar uma nova versão dos termos: mude `terms_version` em `api/config/legal.php`, rode `php artisan config:clear` e recarregue o app; ele pede o novo aceite.
