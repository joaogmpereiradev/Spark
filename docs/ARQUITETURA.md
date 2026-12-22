# Arquitetura do Spark

Este documento resume como o Spark está organizado, o caminho de uma requisição e o modelo de dados. Decisões pontuais estão nos [ADRs](adr/README.md).

## Visão geral

O Spark é uma aplicação PHP 8 procedural, sem framework, servida por Apache (XAMPP/Docker) ou pelo servidor embutido do PHP. O navegador recebe HTML/CSS/JS e conversa com endpoints PHP que usam `mysqli` com prepared statements para falar com MariaDB/MySQL. Mapas e Places vêm da Google Maps JavaScript API; chaves e credenciais ficam fora do repositório.

```mermaid
flowchart LR
    subgraph Cliente
        B[Navegador<br/>HTML + CSS único + JS]
    end

    subgraph Aplicação PHP
        R[index.php / auth/login]
        G[verificacao.php<br/>guard de sessão]
        T[telas/*<br/>páginas e endpoints JSON]
        L[includes/<br/>config, conexao, csrf,<br/>upload, email, http]
        S[storage/<br/>mail .eml + logs JSONL]
    end

    subgraph Dados e Serviços
        DB[(MariaDB<br/>banco Spark)]
        U[uploads/<br/>avatars, eventos, avaliações]
        GM[Google Maps / Places API]
        SMTP[SMTP / mail]
    end

    B -->|HTTP + cookie de sessão| R
    B -->|fetch JSON + X-CSRF-Token| T
    R --> G
    G --> T
    T --> L
    L --> DB
    T --> DB
    T --> U
    L --> S
    L -->|email.php| SMTP
    B -->|Maps JS SDK| GM
    T -->|place_id / reviews| DB
```

## Camadas e responsabilidades

| Camada | Arquivos | Responsabilidade |
| --- | --- | --- |
| Entrada | `index.php`, `csrf-token.php`, `auth/` | Roteamento inicial, login/logout, cadastros, recuperação de senha e token CSRF |
| Sessão | `auth/verificacao.php` | Bloqueia telas privadas quando não há `$_SESSION['id_usuario']` |
| Telas e endpoints | `telas/**` | Renderização HTML, ações de eventos/perfil/mapa/favoritos/denúncias e respostas JSON |
| Bibliotecas | `includes/` | `config.php` (`BASE_URL`, chave do Maps), `conexao.php`, `csrf.php`, `upload.php`, `email.php`, `http.php` |
| Apresentação | `assets/css/style.css`, `assets/js/`, `*.js` | Folha de estilo única (tokens, foco visível e estilos de todas as telas), modal acessível de denúncia, CSRF automático em formulários |
| Persistência | `database/banco-oficial.sql`, `uploads/` | Schema + seed oficial e arquivos de runtime |
| Qualidade | `scripts/check.mjs`, `scripts/check-a11y.mjs`, `tests/` | Lint estático, acessibilidade, testes unitários PHP, suíte funcional HTTP e performance smoke |

## Ciclo de uma requisição autenticada

1. O navegador envia a requisição com o cookie `PHPSESSID`.
2. A página inclui `auth/verificacao.php` (ou verifica a sessão diretamente em endpoints JSON) e redireciona para o login se necessário.
3. Para escritas, `spark_csrf_exigir()` valida o token recebido por campo `csrf_token` ou cabeçalho `X-CSRF-Token`; ausência/invalidade retorna 403.
4. A página carrega `includes/conexao.php` e executa prepared statements com `bind_param`.
5. Uploads passam por `includes/upload.php` (extensão, tamanho de 5 MB e `getimagesize`); os diretórios de upload bloqueiam execução de scripts via `.htaccess`.
6. Respostas JSON usam `Content-Type: application/json; charset=utf-8`; erros internos são registrados por `includes/http.php` e devolvem 500 genérico com `X-Request-Id`.
7. Eventos relevantes viram linhas JSON em `storage/logs/app-AAAA-MM-DD.log`, com redação de chaves sensíveis.

## Segurança em pontos-chave

| Risco | Mitigação |
| --- | --- |
| CSRF | Token por sessão validado em todo POST de escrita (formulários e endpoints JSON); exclusões e moderação só via POST |
| Injeção de SQL | Prepared statements em todas as entradas; sem concatenação de valores |
| IDOR / autorização | Endpoints filtram por `idUsuario` da sessão; recursos de terceiros não são editados/removidos; moderação exige `tipo = 'admin'` no servidor (403 para os demais) |
| Força bruta / enumeração | Resposta genérica na recuperação de senha, rate limit de 3 solicitações/15 min, token de 64 hex com hash SHA-256, expiração de 30 min e uso único |
| XSS | `htmlspecialchars`/escape na saída, `textContent` no JS e sanitização de dados dinâmicos |
| Upload malicioso | Validação de tipo real, limite de tamanho, nome aleatório e bloqueio de execução por `.htaccess` |
| Vazamento de segredos | Credenciais lidas de variáveis de ambiente/`config.local.php` (não versionado); logs redigem segredos; `storage/` e `includes/` bloqueados na web |
| Erros expostos | Handler central em `includes/http.php` com resposta genérica e log correlacionado por `X-Request-Id` |

## Modelo de dados (ER)

```mermaid
erDiagram
    USUARIO {
        int idUsuario PK
        string nome
        string username UK
        string email UK
        string senha
        enum tipo "comum|instituicao|admin"
        string avatar_path
        string cpf UK
        string status
    }
    INSTITUICAO {
        int idInstituicao PK
        int idUsuario FK
        string nome UK
        string email UK
        string cnpj UK
        enum tipo
    }
    PARQUE {
        int idParque PK
        string nome
        string endereco
        string cep
        string place_id UK
    }
    EVENTO {
        int idEvento PK
        int idParque FK
        int idInstituicao FK
        int idUsuario FK
        int idCategoria FK
        string nome
        date dia
        time horario_inicio
        time horario_termino
        string imagem_path
    }
    CATEGORIA {
        int idCategoria PK
        string nome UK
        string imagem_url
        string cor_fundo
    }
    PARTICIPANTE {
        int idParticipantes PK
        int idUsuario FK
        int idEvento FK
        date dataInscricao
        date dataParticipacao
        enum status "inscrito|ativo|participou"
    }
    AVALIACAO_EVENTO {
        int idAvaliacao PK
        int idEvento FK
        int idUsuario FK
        int nota
        text comentario
        string imagem_path
    }
    AVALIACAO_PARQUE {
        int idAvaliacao PK
        int idUsuario FK
        int idParque FK
        int nota
        string comentario
        timestamp created_at
    }
    SEGUIDORES {
        int id PK
        int idSeguidor FK
        int idSeguido FK
    }
    AMIZADES {
        int idAmizade PK
        int idUsuarioSolicitante FK
        int idUsuarioRecebedor FK
        enum status "pendente|aceita|recusada"
    }
    FAVORITOS {
        int idFavorito PK
        int idUsuario FK
        string place_id
        string nome
        string endereco
    }
    RECUPERACAO_SENHA {
        int idRecuperacao PK
        int idUsuario FK
        char token_hash UK
        datetime expira_em
        datetime usado_em
        string ip_solicitante
    }
    DENUNCIAS {
        int idDenuncia PK
        enum tipoAvaliacao "evento|parque"
        int idAvaliacao
        int idUsuarioDenunciante FK
        string motivo
        string detalhes
        enum status "pendente|em_analise|aceita|rejeitada"
        int resolvido_por FK
    }
    AMENITIES {
        int id_amenity PK
        string amenity_name UK
    }
    PARK_AMENITIES {
        string place_id PK
        int id_amenity PK
        int votes
    }

    USUARIO ||--o| INSTITUICAO : "perfil institucional"
    USUARIO ||--o{ EVENTO : "cria"
    INSTITUICAO ||--o{ EVENTO : "organiza"
    PARQUE ||--o{ EVENTO : "recebe"
    CATEGORIA ||--o{ EVENTO : "classifica"
    USUARIO ||--o{ PARTICIPANTE : "inscreve-se"
    EVENTO ||--o{ PARTICIPANTE : "tem inscritos"
    USUARIO ||--o{ AVALIACAO_EVENTO : "avalia"
    EVENTO ||--o{ AVALIACAO_EVENTO : "recebe avaliação"
    USUARIO ||--o{ AVALIACAO_PARQUE : "avalia"
    PARQUE ||--o{ AVALIACAO_PARQUE : "recebe avaliação"
    USUARIO ||--o{ SEGUIDORES : "segue"
    USUARIO ||--o{ AMIZADES : "solicita/recebe"
    USUARIO ||--o{ FAVORITOS : "salva"
    USUARIO ||--o{ RECUPERACAO_SENHA : "solicita"
    USUARIO ||--o{ DENUNCIAS : "denuncia"
    USUARIO ||--o{ DENUNCIAS : "modera"
    AMENITIES ||--o{ PARK_AMENITIES : "votada em"
```

### Observações do schema

- `Denuncias` guarda uma referência polimórfica (`tipoAvaliacao` + `idAvaliacao`) para `Avaliacao_evento` ou `Avaliacao_parque`; a validação de existência e a remoção são feitas na API/tela admin, e a chave única evita denúncia duplicada do mesmo usuário.
- `Participantes` não possui FK declarada no SQL histórico, mas a aplicação valida `idUsuario`/`idEvento` antes de inserir e a suíte funcional cobre evento inexistente.
- `Denuncias.resolvido_por` usa `ON DELETE SET NULL`; demais relações de usuário em favoritos, amizades, seguidores e recuperação usam `ON DELETE CASCADE`.
- O banco oficial é recriado/importado a partir de `database/banco-oficial.sql` (schema + parques, categorias e amenidades, sem contas/eventos de demonstração); o README do banco explica o cadastro local e a fixture sintética usada apenas nos testes.

## Testes e qualidade

- **Estáticos:** `npm run check` (PHP lint, sintaxe JS/MJS, links Markdown e guarda de chaves Maps).
- **Acessibilidade estática:** `npm run check:a11y` (audita `lang`, `title`, `alt`, labels/aria, folha única e foco visível no CSS).
- **Unitários PHP:** `npm run test:unit` (runner próprio em `tests/unit/`, sem Composer/PHPUnit).
- **Funcionais:** `npm test` (HTTP real com cookies, CSRF, MariaDB, uploads e e-mails em `storage/mail/`).
- **Performance smoke:** `npm run test:perf` (latência/throughput/erros em endpoints de leitura, sem escrita de negócio).
- **CI:** `.github/workflows/ci.yml` executa todos acima; `.github/workflows/deploy.yml` publica imagem GHCR e deploy SSH opcional.
