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
