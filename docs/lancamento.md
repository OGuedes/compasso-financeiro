# O que falta para outras pessoas testarem e para lançar

Hoje o Compasso roda só no seu computador (`localhost`). Outras pessoas não conseguem abrir esse endereço; ele aponta para o computador de cada um.

## Situação atual

| Parte | Estado |
|---|---|
| Funcionalidades da etapa 1 (perfis PF/MEI, gastos, compras, renda e meta, dívidas, IR, DAS, comprovantes, importação de extrato) | Prontas |
| 2FA obrigatório, aparelho confiável, isolamento por perfil | Prontos |
| Admin master (GitHub e Google + 2FA) | Pronto, local |
| LGPD: exportar, excluir em 30 dias, aceite dos termos | Pronto |
| Termos de uso e política de privacidade | **Rascunho**, faltam dados e revisão jurídica |
| Servidor na internet (deploy) | **Não existe** |
| E-mail de verdade | **Não**: os e-mails caem no Mailpit local |

## Caminho A: teste rápido com poucas pessoas de confiança (sem servidor)

Serve para mostrar o app por algumas horas, com o seu computador ligado. Os dados ficam no seu banco local.

1. Instale o Cloudflare Tunnel (gratuito, sem conta para o modo rápido): `cloudflared`.
2. Abra dois túneis, um para o site e outro para a API:
   - `cloudflared tunnel --url http://localhost:5173`
   - `cloudflared tunnel --url http://localhost:8000`
   Cada um mostra um endereço `https://….trycloudflare.com`.
3. No `web/.env`, coloque `VITE_API_URL=<endereço da API>/api/v1` e reinicie o Vite.
4. No `api/.env`, coloque `FRONTEND_URL=<endereço do site>` e rode `php artisan config:clear`.
5. O login do admin pelo GitHub e pelo Google só funciona em `localhost`, a menos que você adicione os endereços do túnel nos dois apps OAuth. Para os testadores isso não importa: eles usam e-mail e senha.
6. Mande o endereço do site para os testadores. Cada um cria a própria conta e configura o 2FA com um app autenticador (Google Authenticator, Microsoft Authenticator, Authy etc.).

Cuidados:
- Os endereços mudam toda vez que o túnel reinicia.
- Deixe `APP_DEBUG=false` no `api/.env` enquanto o túnel estiver aberto, para que erros não mostrem detalhes internos.
- Avise que é um teste: os dados podem ser apagados.
- Os e-mails de verificação não chegam (vão para o Mailpit). O app funciona sem verificar o e-mail.

## Caminho B: servidor de teste na internet (recomendado antes de convidar mais gente)

É a tarefa T-106. **O servidor já está preparado: siga `docs/deploy.md`.** Você só precisa escolher:

1. **Onde hospedar:** uma VPS (ex.: Hetzner, DigitalOcean, Contabo, Hostinger VPS, Oracle Cloud gratuita). Com 2 GB de RAM já dá para começar.
2. **Domínio:** um provisório (ex.: um subdomínio de um domínio seu) ou o definitivo, depois de escolher o nome.
3. **E-mail:** um serviço de envio (ex.: Resend, Brevo, Amazon SES; todos têm plano gratuito) ou o SMTP de um e-mail que você já tenha.

Já vem pronto:
- `docker compose` de produção com HTTPS automático (Caddy), Postgres, Redis e o agendador (para `fiscal:check` e `accounts:purge`).
- `APP_ENV=production`, `APP_DEBUG=false`, CORS só para o domínio do site e cabeçalhos de segurança.
- Backup diário do banco e dos comprovantes.
- CI no GitHub rodando os testes a cada push.
- Falta só você adicionar o domínio novo nos apps OAuth do admin (passo 3 do docs/deploy.md).

## Antes do lançamento oficial (usuários reais)

- [ ] Preencher nos termos e na política: responsável (nome ou razão social e CPF ou CNPJ), e-mail de contato, cidade do foro e fornecedores (hospedagem e e-mail). Arquivo: `web/src/legal/content.jsx`.
- [ ] Revisão dos termos e da política por um advogado. Depois, tirar o aviso de rascunho e subir `terms_version` em `api/config/legal.php`.
- [ ] Servidor de produção (caminho B) com backup testado (restaurar um backup pelo menos uma vez).
- [ ] E-mail de verdade configurado e testado (verificação de conta).
- [ ] Nome oficial, domínio e consulta no INPI; trocar "Compasso" no app.
- [ ] Publicar o app do Google em produção (sair do modo teste) só se for usar o login do admin com outra conta além da sua; para você, o modo teste basta.
- [ ] Rodar o roteiro `docs/teste-manual.md` inteiro no servidor.
