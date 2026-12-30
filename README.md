# ci-templates

[![Demo](https://github.com/MatheusPatricioo/ci-templates/actions/workflows/demo.yml/badge.svg?branch=main)](https://github.com/MatheusPatricioo/ci-templates/actions/workflows/demo.yml)

Workflows reutilizáveis do GitHub Actions que barram falhas de segurança e de qualidade antes do merge, em projetos Laravel e Python.

## O problema

Copiar a mesma esteira de CI para cada projeto faz as cópias divergirem: um repositório recebe a correção, o outro continua com o scanner antigo ou sem ele. Aqui as checagens ficam num lugar só, e cada projeto as chama em poucas linhas.

```mermaid
flowchart LR
    PR[Push ou pull request] --> S[security.yml]
    PR --> L[laravel.yml]
    PR --> P[python.yml]
    S --> S1[Gitleaks, Semgrep, Trivy]
    L --> L1[Pint, Larastan, Psalm, testes]
    P --> P1[Ruff, mypy, pip-audit, testes]
    S1 & L1 & P1 --> M{Tudo verde?}
    M -- sim --> OK[Merge liberado]
    M -- não --> NO[Merge bloqueado pelo ruleset]
```

## Como usar

Crie `.github/workflows/ci.yml` no seu projeto.

**Laravel**

```yaml
name: CI
on:
  push:
    branches: [main]
  pull_request:
permissions:
  contents: read
jobs:
  security:
    uses: MatheusPatricioo/ci-templates/.github/workflows/security.yml@v1
  laravel:
    uses: MatheusPatricioo/ci-templates/.github/workflows/laravel.yml@v1
```

**Python**

```yaml
name: CI
on:
  push:
    branches: [main]
  pull_request:
permissions:
  contents: read
jobs:
  security:
    uses: MatheusPatricioo/ci-templates/.github/workflows/security.yml@v1
    with:
      dockerfile: Dockerfile # opcional: também analisa a imagem
  python:
    uses: MatheusPatricioo/ci-templates/.github/workflows/python.yml@v1
```

Nenhum dos workflows usa secrets, então não é preciso `secrets: inherit`.

### O que o projeto precisa ter

| Projeto | Dependências de desenvolvimento | Configuração |
|---|---|---|
| Laravel | `laravel/pint`, `larastan/larastan`, `vimeo/psalm`, `psalm/plugin-laravel` | [`phpstan.neon`](examples/laravel/phpstan.neon) e [`psalm.xml`](examples/laravel/psalm.xml) |
| Python | `ruff`, `mypy` e o executor dos testes | [`pyproject.toml`](examples/python/pyproject.toml) |

Dois cuidados:

- **Psalm:** mantenha o plugin do Laravel e o `failOnInternalError` no `psalm.xml`. Sem eles, a checagem passa verde mesmo com código vulnerável.
- **Ruff:** libere a regra `S101` na pasta de testes, porque ela proíbe `assert`.

### Opções

| Workflow | Input | Padrão | Para que serve |
|---|---|---|---|
| `security.yml` | `semgrep-config` | `p/owasp-top-ten` | conjuntos de regras, separados por espaço |
| | `semgrep-severity` | `ERROR` | severidades que reprovam, separadas por vírgula |
| | `trivy-severity` | `HIGH,CRITICAL` | severidades que reprovam, separadas por vírgula |
| | `dockerfile` | vazio | Dockerfile a construir e analisar; vazio pula a imagem |
| | `docker-context` | `.` | contexto do build |
| `laravel.yml` | `php-version` | `8.4` | versão do PHP |
| | `working-directory` | `.` | pasta do projeto |
| | `larastan-level` | `6` | de 0 a 10; vale mais que o nível do `phpstan.neon` |
| | `test-command` | `php artisan test` | comando dos testes; vazio pula a etapa |
| `python.yml` | `python-version` | `3.14` | versão do Python |
| | `working-directory` | `.` | pasta do projeto |
| | `install-command` | `pip install -r requirements.txt --group dev` | comando de instalação |
| | `test-command` | `pytest` | comando dos testes; vazio pula a etapa |
| | `pip-audit-ignore` | vazio | falhas aceitas pelo pip-audit, separadas por espaço |

Se o projeto Python só tem `pyproject.toml`, use `install-command: pip install . --group dev`.

### Versões

- `@v1` recebe correções compatíveis. É a opção recomendada.
- `@v1.0.0` nunca muda.
- Uma mudança que quebra quem usa sai como `v2`.

## O que cada ferramenta pega

| Ferramenta | O que pega | Por que foi escolhida |
|---|---|---|
| [Gitleaks](https://github.com/gitleaks/gitleaks) | senhas e chaves no código e no histórico do Git | um segredo apagado num commit novo continua no histórico |
| [Semgrep](https://semgrep.dev) | padrões inseguros do OWASP Top 10 | cobre várias linguagens e, em pull request, só reprova o que é novo |
| [Trivy](https://trivy.dev) | dependências e imagens Docker com falha conhecida, e erros no Dockerfile | uma ferramenta só para lockfile, Dockerfile e imagem |
| [Pint](https://laravel.com/docs/pint) | estilo do código PHP | é o padrão do Laravel |
| [Larastan](https://github.com/larastan/larastan) | erros de tipo | entende o que o PHPStan puro não conhece do Laravel |
| [Psalm](https://psalm.dev) | dado do usuário que chega a SQL, HTML ou shell sem tratamento | segue o dado entre funções; nos testes, pegou injeções de SQL que o Semgrep não viu |
| [Ruff](https://docs.astral.sh/ruff/) | erros comuns e, com as regras `S`, código Python inseguro | rápido, e dispensa uma ferramenta separada de segurança |
| [mypy](https://mypy-lang.org) | erros de tipo | é o verificador de referência do Python |
| [pip-audit](https://github.com/pypa/pip-audit) | pacotes Python instalados com falha conhecida | vê as versões de fato instaladas, mesmo sem versão fixada no repositório |

As actions são fixadas por SHA, e os scanners em contêiner, por digest. Uma tag pode ser trocada por código malicioso; foi o que aconteceu com o [ecossistema do Trivy em março de 2026](https://github.com/advisories/GHSA-69fq-xp46-6x23).

### O que ficou de fora

- **Snyk, Checkmarx e Sonar pago:** são ferramentas de empresa, sem ganho que justifique o custo no tamanho destes projetos.
- **Auditoria profunda por agente de IA em todo pull request:** o custo em tokens se repete a cada push.
- **Bandit:** as regras `S` do Ruff reimplementam as dele.
- **Três scanners para a mesma coisa:** cada ferramenta precisa pegar algo que as outras não pegam. Alerta repetido ensina a ignorar alerta.

## Como tratar achados antigos

Num projeto que já existe, a primeira execução pode reprovar por problemas antigos. Corrija primeiro os de segurança. Para o resto:

| Ferramenta | O que fazer |
|---|---|
| Gitleaks | troque o segredo, porque ele já vazou; depois ponha a impressão digital (`Fingerprint`) do achado em `.gitleaksignore` |
| Semgrep | nada: em pull request, só reprova achado novo. Para um falso positivo, comente `nosemgrep: <regra>` na linha |
| Trivy | atualize o pacote. Sem correção disponível, ponha o código da CVE em `.trivyignore` |
| Pint | rode `vendor/bin/pint` uma vez e faça o commit |
| Larastan | rode `vendor/bin/phpstan analyse --level=6 --generate-baseline` e inclua o `phpstan-baseline.neon` no `phpstan.neon` |
| Psalm | corrija. Para um falso positivo, ponha `@psalm-suppress TaintedInput` no método (o nome do achado, como `TaintedSql`, pode não ter efeito) ou `@psalm-taint-escape <tipo>` na função que valida o dado. Evite o baseline: ele silencia a vulnerabilidade |
| Ruff | rode `ruff check --extend-select S --add-noqa` e revise as linhas marcadas. A lista `ignore` geral não vale para as regras `S`; use `per-file-ignores` |
| mypy | use `ignore_errors = true` em `[[tool.mypy.overrides]]` para os módulos antigos |
| pip-audit | atualize o pacote. Sem correção disponível, ponha o código da falha em `pip-audit-ignore` |

**Imagens `python:*-slim`:** o `pip` que vem nelas pode fazer o Trivy acusar a CVE-2025-47273, do `setuptools`. Se a aplicação não usa o `pip` para rodar, remova-o, como no [Dockerfile do exemplo](examples/python/Dockerfile).

## Avisos e limites

- **Check vermelho não bloqueia o merge sozinho.** Crie um ruleset na `main` (Settings → Rules) que exija os checks.
- **Não use com `pull_request_target`:** esse evento analisaria a branch base, e não o código do pull request.
- Não há serviços como MySQL, PostgreSQL ou Redis. Se os testes precisam deles, use `test-command: ""` e mantenha um job de testes no próprio projeto.
- Não há acesso a pacotes privados.
- Não há cache de dependências, matriz de versões nem envio de resultados para a aba Security.
- As regras do Semgrep são gratuitas, mas têm [licença própria](https://semgrep.dev/legal/rules-license).

## Exemplos

[`examples/laravel`](examples/laravel) e [`examples/python`](examples/python) são aplicações mínimas. O workflow [`demo.yml`](.github/workflows/demo.yml) roda todas as checagens nelas a cada push.

As checagens também foram testadas com problemas plantados, em pull requests fechados sem merge: [segurança](https://github.com/MatheusPatricioo/ci-templates/pull/1), [Laravel](https://github.com/MatheusPatricioo/ci-templates/pull/2) e [Python](https://github.com/MatheusPatricioo/ci-templates/pull/3).

## Próximos passos

- **Agente que corrige o simples:** um agente autônomo na pipeline conserta o que é simples (lint, teste quebrado por bobagem, import faltando) e abre o pull request quando o CI passa. O que é crítico (segurança, arquitetura, algo fora do plano) ele não mexe e chama o Matheus. Ainda não implementado.

## Licença

[MIT](LICENSE)
