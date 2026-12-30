# Colocar o Compasso num servidor (T-106)

Tudo roda com Docker num servidor Linux (VPS). O site e a API ficam no mesmo domínio, com HTTPS automático.

```
internet ──► Caddy (HTTPS, site React)  ──/api──►  nginx ──► PHP (Laravel)
                                                              ├─ Postgres (banco)
                                                              ├─ Redis (cache, filas)
                                                              ├─ scheduler (fiscal:check 08h, accounts:purge 03h)
                                                              └─ queue (e-mails em fila)
```

## O que você precisa antes

1. **Uma VPS** com Ubuntu 24.04, pelo menos 2 GB de RAM e 20 GB de disco (ex.: Hetzner, DigitalOcean, Contabo, Hostinger VPS).
2. **Um domínio ou subdomínio** apontando para o IP da VPS: no painel do domínio, crie um registro **A** (ex.: `app` → IP da VPS). Pode ser provisório.
3. **Um serviço de e-mail** com SMTP (ex.: Resend, Brevo, Amazon SES; todos têm plano gratuito). Anote host, porta, usuário e senha.

## 1. Preparar a VPS (uma vez)

Entre por SSH e rode:

```bash
curl -fsSL https://get.docker.com | sh
sudo usermod -aG docker $USER   # saia e entre de novo no SSH depois disso
sudo ufw allow OpenSSH && sudo ufw allow 80 && sudo ufw allow 443 && sudo ufw enable
```

Use chave SSH e desative o login por senha (`PasswordAuthentication no` em `/etc/ssh/sshd_config`). Quem tem acesso ao servidor pode mudar a lista de administradores.

## 2. Baixar o projeto

```bash
sudo mkdir -p /opt/compasso && sudo chown $USER /opt/compasso
git clone https://github.com/OGuedes/compasso-financeiro.git /opt/compasso
cd /opt/compasso
```

## 3. Configurar

```bash
cp .env.production.example .env.production
cp api/.env.production.example api/.env.production
```

Em `.env.production`:
- `SITE_ADDRESS`: o domínio, ex.: `app.seudominio.com.br`
- `DB_PASSWORD`: gere com `openssl rand -base64 32`

Em `api/.env.production`:
- troque todos os `SEU-DOMINIO` pelo domínio;
- `MAIL_*`: dados do serviço de e-mail;
- `ADMIN_*`, `GITHUB_*`, `GOOGLE_*`: os mesmos do seu `.env` local, mas nos apps OAuth (GitHub e Google) adicione as URLs novas:
  - `https://SEU-DOMINIO/api/v1/admin/auth/github/callback`
  - `https://SEU-DOMINIO/api/v1/admin/auth/google/callback`
  - e no Google a origem `https://SEU-DOMINIO`.

Gere a chave do app (depois do primeiro build):

```bash
docker compose -f docker-compose.prod.yml --env-file .env.production build
docker run --rm compasso-api:prod php artisan key:generate --show
```

Cole o resultado em `APP_KEY=` no `api/.env.production`. **Guarde essa chave fora do servidor**: sem ela, os campos criptografados (CPF, CNPJ, dados do IR, 2FA) não podem ser lidos, nem num backup.

## 4. Subir

```bash
docker compose -f docker-compose.prod.yml --env-file .env.production up -d
docker compose -f docker-compose.prod.yml --env-file .env.production ps
```

Na primeira subida o banco é criado e os valores fiscais são carregados. Abra `https://SEU-DOMINIO`: o certificado HTTPS sai sozinho em alguns segundos.

## 5. Backup (obrigatório)

Agende o backup diário (banco + comprovantes, guarda 14 dias):

```bash
mkdir -p /opt/compasso/backups
crontab -e
# adicione a linha:
30 2 * * * cd /opt/compasso && ./deploy/backup.sh >> backups/backup.log 2>&1
```

Copie a pasta `backups/` para fora do servidor (outro provedor, Google Drive com `rclone` etc.). Backup no mesmo disco não salva de uma pane no servidor.

Restaurar (apaga os dados atuais e pede confirmação):

```bash
./deploy/restore.sh backups/db_AAAA-MM-DD_HHMM.dump backups/arquivos_AAAA-MM-DD_HHMM.tar.gz
```

Teste uma restauração pelo menos uma vez antes de ter usuários reais.

## 6. Atualizar para uma versão nova

```bash
cd /opt/compasso
git pull
docker compose -f docker-compose.prod.yml --env-file .env.production up -d --build
```

As migrações do banco rodam sozinhas quando o serviço `api` reinicia.

## Comandos úteis

```bash
C="docker compose -f docker-compose.prod.yml --env-file .env.production"
$C logs -f api                                  # erros da API
$C exec api php artisan fiscal:check           # avisos dos valores fiscais
$C exec api php artisan admin:reset-2fa        # recuperar o 2FA do master
$C exec api php artisan accounts:purge         # exclusões vencidas (roda sozinho às 03h)
```

## O que já vem configurado

- HTTPS automático (Caddy) e cabeçalhos de segurança (HSTS, X-Frame-Options, nosniff, Referrer-Policy).
- `APP_DEBUG=false`: erros não mostram detalhes internos.
- CORS só para o domínio do site.
- IP real dos usuários nos limites de tentativas e no registro de acessos.
- Banco e Redis sem porta aberta para a internet.
- Cadastro não quebra se o serviço de e-mail cair (o erro vai para o log).
- CI no GitHub: a cada push roda os testes da API, o build do site e o build das imagens de produção.
