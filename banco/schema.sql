-- Banco da Plataforma Juvenis (MySQL 5.7+ ou MariaDB 10.2+)
-- Normalmente você não roda este arquivo na mão: use  php banco/instalar.php

SET NAMES utf8mb4;

-- Igrejas (bases) que usam a plataforma. Cada uma tem seus professores e seus juvenis.
-- As lições são as mesmas para todas.
CREATE TABLE IF NOT EXISTS igrejas (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  campo        VARCHAR(20) NOT NULL DEFAULT '',   -- sigla do campo (ex.: ACP)
  nome         VARCHAR(120) NOT NULL,             -- nome da igreja
  base         VARCHAR(120) NOT NULL DEFAULT '',  -- nome da base
  cidade       VARCHAR(80) NOT NULL DEFAULT '',
  uf           CHAR(2) NOT NULL DEFAULT '',
  responsavel  VARCHAR(100) NOT NULL DEFAULT '',  -- líder da base
  telefone     VARCHAR(30) NOT NULL DEFAULT '',
  email        VARCHAR(150) NOT NULL DEFAULT '',
  logo         VARCHAR(64) NULL,                  -- arquivo em armazenamento/logos
  ativo        TINYINT(1) NOT NULL DEFAULT 1,
  criado_em    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_igrejas_campo_nome_base (campo, nome, base)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Professores e auxiliares que entram na plataforma e na área administrativa
CREATE TABLE IF NOT EXISTS usuarios (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome        VARCHAR(100) NOT NULL,
  login       VARCHAR(150) NOT NULL,      -- nome de usuário (ou e-mail) para entrar
  senha_hash  VARCHAR(255) NOT NULL,
  classe      VARCHAR(10) NULL,           -- 'pre' ou 'adol' (NULL = professor das duas classes)
  igreja_id   INT UNSIGNED NULL,          -- igreja do professor (NULL só para o administrador geral)
  papel       VARCHAR(10) NOT NULL DEFAULT 'professor', -- 'professor' ou 'admin' (cadastra igrejas e logins)
  telefone    VARCHAR(30) NOT NULL DEFAULT '',          -- contato do professor
  email_contato VARCHAR(150) NOT NULL DEFAULT '',       -- contato (não se chama "email" por causa de uma migração antiga)
  ativo       TINYINT(1) NOT NULL DEFAULT 1,            -- 0 = não entra mais, mas o cadastro fica guardado
  criado_em   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_usuarios_login (login),
  KEY idx_usuarios_igreja (igreja_id),
  CONSTRAINT fk_usuarios_igreja FOREIGN KEY (igreja_id) REFERENCES igrejas (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- "Manter conectado neste aparelho" (a TV fica logada sem digitar a senha toda semana)
CREATE TABLE IF NOT EXISTS acessos_lembrados (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario_id      INT UNSIGNED NOT NULL,
  seletor         CHAR(24) NOT NULL,
  validador_hash  CHAR(64) NOT NULL,
  expira_em       DATETIME NOT NULL,
  criado_em       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_acessos_seletor (seletor),
  KEY idx_acessos_usuario (usuario_id),
  CONSTRAINT fk_acessos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Trimestre da revista de cada classe (data/capa.json e data/adolescentes/capa.json).
-- As classes ficam em app/classes.php: 'pre' (Pré-adolescentes) e 'adol' (Adolescentes).
CREATE TABLE IF NOT EXISTS trimestres (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  classe      VARCHAR(10) NOT NULL DEFAULT 'pre',
  ano         SMALLINT UNSIGNED NOT NULL,
  periodo     VARCHAR(40) NOT NULL,
  titulo      VARCHAR(150) NOT NULL,
  introducao  TEXT NOT NULL,
  ativo       TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uk_trimestres_classe_ano_periodo (classe, ano, periodo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Lições (antigo data/lNN.json). O conteúdo completo da lição (perguntas, palavras,
-- desafios do jogo etc.) fica em "conteudo", no formato descrito em data/SCHEMA.md.
CREATE TABLE IF NOT EXISTS licoes (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  trimestre_id  INT UNSIGNED NOT NULL,
  numero        TINYINT UNSIGNED NOT NULL,
  data_texto    VARCHAR(40) NOT NULL,
  titulo        VARCHAR(150) NOT NULL,
  conteudo      LONGTEXT NOT NULL,
  atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_licoes_trimestre_numero (trimestre_id, numero),
  CONSTRAINT fk_licoes_trimestre FOREIGN KEY (trimestre_id) REFERENCES trimestres (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cadastro dos adolescentes e pré-adolescentes
CREATE TABLE IF NOT EXISTS juvenis (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  igreja_id        INT UNSIGNED NOT NULL,
  classe           VARCHAR(10) NOT NULL DEFAULT 'pre',
  nome             VARCHAR(80) NOT NULL,
  data_nascimento  DATE NULL,
  foto             VARCHAR(64) NULL,          -- nome do arquivo em armazenamento/fotos
  avatar           VARCHAR(80) NULL,          -- código do avatar ilustrado (ver app/avatar.php)
  mostrar          VARCHAR(10) NOT NULL DEFAULT 'avatar', -- 'avatar' ou 'foto': o que aparece na plataforma
  equipados        VARCHAR(255) NULL,         -- itens da loja vestidos, separados por hífen
  codigo_hash      CHAR(64) NULL,             -- sha256 do código de acesso do juvenil (área "eu/")
  ativo            TINYINT(1) NOT NULL DEFAULT 1,
  criado_em        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_juvenis_igreja_nome (igreja_id, nome),
  KEY idx_juvenis_classe (classe),
  UNIQUE KEY uk_juvenis_codigo (codigo_hash),
  CONSTRAINT fk_juvenis_igreja FOREIGN KEY (igreja_id) REFERENCES igrejas (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Chamada do dia. Sem linha para o juvenil = presente (a turma começa toda marcada,
-- e a professora toca em quem faltou, como antes).
CREATE TABLE IF NOT EXISTS presencas (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  data        DATE NOT NULL,
  juvenil_id  INT UNSIGNED NOT NULL,
  presente    TINYINT(1) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_presencas_data_juvenil (data, juvenil_id),
  KEY idx_presencas_juvenil (juvenil_id),
  CONSTRAINT fk_presencas_juvenil FOREIGN KEY (juvenil_id) REFERENCES juvenis (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Visitantes adicionados na hora, valem só para o dia
CREATE TABLE IF NOT EXISTS visitantes (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  igreja_id  INT UNSIGNED NOT NULL,
  data       DATE NOT NULL,
  classe     VARCHAR(10) NOT NULL DEFAULT 'pre',
  nome       VARCHAR(80) NOT NULL,
  presente   TINYINT(1) NOT NULL DEFAULT 1,
  criado_em  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_visitantes_igreja_data_classe_nome (igreja_id, data, classe, nome),
  CONSTRAINT fk_visitantes_igreja FOREIGN KEY (igreja_id) REFERENCES igrejas (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sábados de cada igreja e classe registrados pelo professor na tela "Pontos do sábado" (contam presença e sequência)
CREATE TABLE IF NOT EXISTS aulas (
  igreja_id      INT UNSIGNED NOT NULL,
  classe         VARCHAR(10) NOT NULL DEFAULT 'pre',
  data           DATE NOT NULL,
  registrado_em  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (igreja_id, classe, data),
  CONSTRAINT fk_aulas_igreja FOREIGN KEY (igreja_id) REFERENCES igrejas (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- O que cada juvenil fez no sábado. O XP é calculado a partir daqui (ver app/xp.php)
CREATE TABLE IF NOT EXISTS pontuacao (
  juvenil_id     INT UNSIGNED NOT NULL,
  data           DATE NOT NULL,
  biblia         TINYINT(1) NOT NULL DEFAULT 0,
  dias_estudo    TINYINT UNSIGNED NOT NULL DEFAULT 0,
  verso          TINYINT(1) NOT NULL DEFAULT 0,
  desafio        TINYINT(1) NOT NULL DEFAULT 0,
  visitantes     TINYINT UNSIGNED NOT NULL DEFAULT 0,
  acertos        SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  atualizado_em  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (juvenil_id, data),
  KEY idx_pontuacao_data (data),
  CONSTRAINT fk_pontuacao_juvenil FOREIGN KEY (juvenil_id) REFERENCES juvenis (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dias em que o juvenil marcou "Estudei hoje" na lição da semana (publico/eu/licao.php).
-- Não vale XP sozinho: o professor vê a contagem na tela de Pontos e lança os dias de estudo.
CREATE TABLE IF NOT EXISTS estudos (
  juvenil_id  INT UNSIGNED NOT NULL,
  data        DATE NOT NULL,
  criado_em   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (juvenil_id, data),
  CONSTRAINT fk_estudos_juvenil FOREIGN KEY (juvenil_id) REFERENCES juvenis (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Lembrete diário de estudo (Web Push, app/lembretes.php): uma linha por aparelho inscrito.
-- hora = hora do dia (6 a 21) do aviso. ultimo_envio evita avisar duas vezes no mesmo dia.
CREATE TABLE IF NOT EXISTS lembretes (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  juvenil_id    INT UNSIGNED NOT NULL,
  endpoint      VARCHAR(1000) NOT NULL,
  endpoint_hash CHAR(64) NOT NULL,
  hora          TINYINT UNSIGNED NOT NULL DEFAULT 19,
  ultimo_envio  DATE NULL,
  criado_em     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_lembretes_endpoint (endpoint_hash),
  KEY idx_lembretes_hora (hora),
  CONSTRAINT fk_lembretes_juvenil FOREIGN KEY (juvenil_id) REFERENCES juvenis (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Itens da loja comprados com talentos (o catálogo fica em app/loja.php)
CREATE TABLE IF NOT EXISTS compras (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  juvenil_id  INT UNSIGNED NOT NULL,
  item        VARCHAR(40) NOT NULL,
  preco       INT UNSIGNED NOT NULL,
  criado_em   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_compras_juvenil_item (juvenil_id, item),
  CONSTRAINT fk_compras_juvenil FOREIGN KEY (juvenil_id) REFERENCES juvenis (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Meta de XP de cada igreja e classe em cada mês (mes = AAAA-MM)
CREATE TABLE IF NOT EXISTS metas (
  igreja_id  INT UNSIGNED NOT NULL,
  classe     VARCHAR(10) NOT NULL DEFAULT 'pre',
  mes        CHAR(7) NOT NULL,
  alvo       INT UNSIGNED NOT NULL,
  premio     VARCHAR(120) NOT NULL DEFAULT '',
  PRIMARY KEY (igreja_id, classe, mes),
  CONSTRAINT fk_metas_igreja FOREIGN KEY (igreja_id) REFERENCES igrejas (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
