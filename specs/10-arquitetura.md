> Status: draft · Created: 2026-12-29 · Updated: 2026-12-29

# 10. Arquitetura — Compasso 2.0

Fonte de verdade: `specs/00-briefing-decisões.md` (decisões D1 a D19). Código em inglês; interface e mensagens em português do Brasil.

## 1. Visão geral

O Compasso 2.0 é uma plataforma de organização financeira pessoal (PF) e de pequena empresa (PJ/MEI) com ponte para escritórios de contabilidade. O protótipo entrega a fundação: autenticação com 2FA, perfis isolados, funções financeiras migradas do Compasso antigo, fluxo simplificado de IR e fluxo de DAS.

## 2. Diagrama de componentes

```mermaid
flowchart LR
    subgraph Cliente
        W[Web React + Vite]
        A[Android Capacitor - fora do protótipo]
        D[Windows Electron - fora do protótipo]
    end

    subgraph Edge
        N[Nginx]
    end

    subgraph API Laravel (api/)
        S[Sanctum + API routes]
        C[Controllers]
        SV[Services - regras de negócio]
        M[Eloquent Models + Global Scope por perfil]
        Q[Jobs + Queues (Redis)]
    end

    subgraph Data
        PG[(PostgreSQL)]
        RX[(Redis - cache/filas/sessions)]
        FS[Armazenamento de comprovantes (local/S3)]
    end

    subgraph DevOps
        MP[Mailpit - e-mails de teste]
        DC[Docker Compose]
    end

    W --> N
    A --> N
    D --> N
    N --> S
    S --> C
    C --> SV
    SV --> M
    M --> PG
    SV --> Q
    Q --> RX
    S --> RX
    S --> FS
    DC -.-> N
    DC -.-> PG
    DC -.-> RX
    DC -.-> MP
```

## 3. Estrutura de pastas (monorepo)

```
~/projetos/compasso/
├── specs/                # especificações (este conjunto)
├── api/                  # Laravel (API REST, Sanctum, PostgreSQL)
│   ├── app/
│   ├── config/
│   ├── database/
│   ├── routes/
│   ├── tests/
│   ├── docker/
│   └── ...
├── web/                  # React + Vite (React Router, Recharts, axios)
│   ├── src/
│   └── ...
├── docker-compose.yml    # api, nginx, postgres, redis, mailpit
├── .env.example
├── .gitignore
└── README.md
```

## 4. Convenções de código

| Item | Convenção |
|------|-----------|
| Classes, métodos, tabelas, colunas, rotas | inglês, `StudlyCase` para classes, `camelCase` para métodos/colunas, `snake_case` para rotas |
| Interface, mensagens, e-mails | português do Brasil |
| API | versionada `/api/v1`, JSON, erros no formato `{ error: { message, fields? } }` |
| Dinheiro | **centavos (inteiro)**, nunca float, nunca DECIMAL com casas |
| Datas | fuso `America/Sao_Paulo`, mês de referência `YYYY-MM` |
| Paginação | Laravel `paginate()` com `?page=` e `?per_page=` |
| Campos sensíveis | cast criptografado (`encrypted`), conforme `12-modelo-de-dados.md` |
| Versionamento fiscal | valores do MEI/DAS em configuração por ano, marcados "a confirmar com fonte oficial" |

## 5. Docker Compose

Serviços: `api` (php-fpm), `nginx`, `postgres`, `redis`, `mailpit`. Rede interna, variáveis de ambiente via `.env` (não versionado). Porta da API exposta para o React.

## 6. CI (fora do protótipo)

Conforme o briefing, CI, lint, análise estática e deploy na VPS ficam para etapas posteriores. O protótipo roda localmente via Docker Compose.

## Decisions Log

| ID | Topic | Decision | Rationale | Source | Date |
|----|-------|----------|-----------|--------|------|
| D20 | Estrutura | Monorepo com `api/` (Laravel) e `web/` (React) | Simplicidade, base sólida, nada descartável depois | Briefing D4, D5 | 2026-12-29 |
| D21 | Banco | PostgreSQL + Redis | Decisão do dono; já usa este stack | Briefing | 2026-12-29 |
| D22 | Dinheiro | Centavos inteiros, nunca float | Precisão fiscal; evita erros de arredondamento | Briefing D14 | 2026-12-29 |
| D23 | API | `/api/v1`, JSON, erro padronizado | Consistência e versionamento futuro | Briefing | 2026-12-29 |

## Dependency Graph & Implementation Order

```
specs/10-arquitetura.md  ◄── 00-briefing-decisoes.md
specs/11-seguranca-lgpd.md  ◄── 10-arquitetura.md
specs/12-modelo-de-dados.md  ◄── 10-arquitetura.md, 11-seguranca-lgpd.md
specs/20-etapa1-fundacao.md  ◄── 12-modelo-de-dados.md
specs/90-plano-de-implementacao.md  ◄── 20-etapa1-fundacao.md
```
