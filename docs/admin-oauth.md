# Login do administrador (GitHub e Google)

O painel do master fica em `http://localhost:5173/#/admin`. Só entra quem estiver na lista do `.env`, e o código do autenticador (2FA) é sempre pedido depois.

## 1. Quem é master (`api/.env`)

```
ADMIN_GITHUB_USERS=OGuedes
ADMIN_EMAILS=seu-email@gmail.com
```

Vários: separe por vírgula. Depois de mudar o `.env`: `docker compose exec api php artisan config:clear`.

## 2. App OAuth do GitHub

1. GitHub → Settings → Developer settings → OAuth Apps → New OAuth App.
2. Homepage URL: `http://localhost:5173`
3. Authorization callback URL: `http://localhost:8000/api/v1/admin/auth/github/callback`
4. Copie o Client ID e gere um Client secret para `GITHUB_CLIENT_ID` e `GITHUB_CLIENT_SECRET`.

## 3. App OAuth do Google

1. console.cloud.google.com → crie um projeto → APIs e serviços → Tela de consentimento OAuth: tipo Externo, em modo Teste, e adicione o seu Gmail em Usuários de teste.
2. Credenciais → Criar credenciais → ID do cliente OAuth → Aplicativo da Web.
3. URI de redirecionamento autorizado: `http://localhost:8000/api/v1/admin/auth/google/callback`
4. Copie para `GOOGLE_CLIENT_ID` e `GOOGLE_CLIENT_SECRET`.

## 4. Primeira entrada

1. Abra `#/admin`, clique em Entrar com GitHub ou Google.
2. Na primeira vez o app pede para configurar o autenticador (QR code) e mostra os códigos de recuperação: guarde-os.
3. Depois disso, cada entrada pede o código. A sessão dura 8 horas e não existe "confiar neste aparelho" para o master.

Em produção, troque `localhost` pelos domínios reais nos dois apps e no `.env` (`FRONTEND_URL` e os `*_REDIRECT_URI`).

## 5. Só você é master

- Só entram as contas em `ADMIN_GITHUB_USERS` e `ADMIN_EMAILS` do `.env` **do servidor**. Nenhuma tela ou API do app transforma alguém em master.
- O `.env` não vai para o GitHub. Quem tiver acesso ao servidor pode mudar a lista: proteja esse acesso (chave SSH, sem senha).
- Mantenha o 2FA ligado também na sua conta do GitHub e do Google.
- Toda entrada, tentativa negada e ação do master fica em `admin_audit_logs`.

## 6. Se eu perder o acesso

O master não tem senha no Compasso: o acesso é a conta GitHub/Google **mais** o código do autenticador.

| Perdi… | O que fazer |
|---|---|
| O celular com o autenticador | Em "Segunda etapa", use **Usar código de recuperação**. Cada código vale uma vez. Depois reconfigure o autenticador. |
| A conta do GitHub | Entre com o Google (e vice-versa). Por isso vale deixar os dois na lista. |
| Celular **e** códigos de recuperação | No servidor: `docker compose exec api php artisan admin:reset-2fa` (confirma antes). Zera o 2FA e encerra todas as sessões; na próxima entrada o app pede para configurar o autenticador e mostra códigos novos. Fica registrado. |
| As duas contas (GitHub e Google) | No servidor, troque `ADMIN_GITHUB_USERS`/`ADMIN_EMAILS` pela conta nova e rode `php artisan config:clear`. A conta nova vira master no primeiro login (com 2FA novo). |

Guarde os códigos de recuperação fora do celular: num gerenciador de senhas ou impressos.

## 7. Sessão e novo pedido do código

- Cada entrada pede o código do autenticador. Não existe "confiar neste aparelho" para o master.
- A sessão dura 8 horas. Depois disso qualquer ação no painel volta para `#/admin` com o aviso "A sessão de administrador expirou".
- "Sair" encerra a sessão na hora.
