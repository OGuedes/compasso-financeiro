# Prompt para o agente prototipar o Compasso 2.0

> Como usar: depois que o opencode gerar as specs (veja `01-prompt-opencode-specs.md`) e você revisar, abra o agente (Claude Code ou opencode) em `~/projetos/compasso` e cole o bloco abaixo.

---

```text
Você vai criar o PROTÓTIPO do Compasso 2.0 do zero, nesta pasta (`~/projetos/compasso`). Trabalhe em português do Brasil nas mensagens e na interface. Código (classes, métodos, tabelas, rotas) fica em inglês.

O objetivo é ter algo funcionando rápido para o dono e alguns conhecidos testarem, não um sistema pronto para produção. Velocidade com base sólida: o que for construído agora não pode precisar ser jogado fora depois.

## Contexto

- `specs/00-briefing-decisoes.md`: decisões que não se rediscutem.
- `specs/10-arquitetura.md`, `specs/11-seguranca-lgpd.md`, `specs/12-modelo-de-dados.md`, `specs/20-etapa1-fundacao.md`: o que construir.
- `specs/90-plano-de-implementacao.md`: a ordem e quais tarefas entram no protótipo.
- `../compasso-financeiro/`: o Compasso antigo, SÓ PARA LEITURA. Use como referência das regras de negócio (Services PHP), da interface React e do visual (`DESIGN.md`). Copie o que servir, mas nunca altere nada nessa pasta.

Se `specs/90-plano-de-implementacao.md` não existir, NÃO comece: avise que as specs precisam ser geradas primeiro.

## O que entra no protótipo

Só as tarefas marcadas como "protótipo" no plano. Em geral:
1. Fundação: Laravel em `api/`, React em `web/`, Docker Compose (api, nginx, postgres, redis, mailpit).
2. Cadastro, login e 2FA.
3. Perfis (PF e PJ) com isolamento.
4. As funções do Compasso antigo funcionando por perfil: renda, gastos, compras, dívidas, meta, resumo, alertas, mês de referência.
5. Um fluxo de IR (cadastrar um bem e um dedutível com comprovante).
6. Um fluxo de DAS (faturamento do mês, estimativa e status).

Fica fora do protótipo: escritório, leitura de comprovantes por IA, cobrança, apps Android e Windows, exportação e exclusão de conta, importação dos dados antigos, CI, deploy na VPS.

## Como trabalhar

- Siga a ordem do plano, uma tarefa por vez, e diga em uma linha qual está começando.
- Ao fim de cada tarefa, rode os testes e mostre que a funcionalidade funciona (comando ou passo a passo para abrir no navegador).
- **Git:** `git init` na primeira tarefa, só uma branch (`main`), sem pull request. Um commit local por **marco** (fundação pronta, login pronto, perfis prontos…), não por arquivo. Mensagens no padrão Conventional Commits. Não faça push sem o dono pedir.
- Atualize `specs/90-plano-de-implementacao.md`, marcando o que ficou feito.
- Testes: escreva os que protegem o que não pode quebrar, sem buscar cobertura total:
  - isolamento (um usuário não vê dados de outro trocando o ID);
  - 2FA não pode ser pulado;
  - as regras de negócio portadas do antigo (resumo do mês, saldo descontando a meta, parcelas, recorrentes), portando os cenários de `../compasso-financeiro/backend/tests/api_test.php`.

## O que não se negocia, nem no protótipo

- Isolamento por perfil (escopo global + policy) desde o primeiro model financeiro.
- 2FA de verdade, não simulado.
- Dinheiro em centavos (inteiro), nunca float.
- Valores fiscais (limite do MEI, DAS) em configuração, nunca no código, marcados "a confirmar".
- Nenhum segredo no repositório: `.env` no `.gitignore` e `.env.example` sem valores reais.
- Campos sensíveis com cast criptografado, como a spec de dados manda.
- Não invente regra de negócio. Faltou algo que bloqueia? Pare e pergunte.

## Ponto de partida (confirme com `10-arquitetura.md`; se divergir, a spec vence)

    git init
    composer create-project laravel/laravel api
    cd api
    composer require laravel/sanctum pragmarx/google2fa-laravel
    composer require --dev pestphp/pest pestphp/pest-plugin-laravel larastan/larastan laravel/pint
    php artisan install:api
    cd ..
    cp -r ../compasso-financeiro/frontend web    # depois remova localApi.js, android/ e o modo offline
    # docker-compose.yml na raiz: api (php-fpm), nginx, postgres, redis, mailpit

## Ao fim de cada marco, responda com

- o que ficou pronto e como testar;
- os testes que passaram;
- o que mudou em relação à spec, se algo mudou;
- o próximo passo.
```

---

## Ordem de uso

1. Instalar o opencode e abrir em `~/projetos/compasso`.
2. Gerar as specs com o prompt de `01-prompt-opencode-specs.md`.
3. Revisar as specs e responder às "Questões para o dono".
4. Colar o prompt deste arquivo para o agente montar o protótipo.
