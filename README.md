# Compasso 2.0

Monorepo: `api/` (Laravel 13, API em `/api/v1`) e `web/` (React + Vite). Specs em `specs/`.

## Subir o ambiente

    cp .env.example .env            # troque DB_PASSWORD
    cp api/.env.example api/.env    # use a mesma senha em DB_PASSWORD
    docker compose up -d --build
    docker compose exec api php artisan key:generate
    docker compose exec api php artisan migrate
    cd web && npm install && npm run dev

- API: http://localhost:8000/api/v1/health
- Mailpit: http://localhost:8026
- Postgres no host: porta 5434

As portas ficam no `.env` da raiz. Testes: `cd api && ./vendor/bin/pest` (SQLite em memória).
