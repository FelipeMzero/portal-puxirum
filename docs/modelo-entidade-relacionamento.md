# Modelo de Entidade e Relacionamento — Portal Puxirum

> **Projeto:** Portal Puxirum da TI — UFOPA  
> **Versão:** 1.0  
> **Data:** 20/05/2026  
> **Banco:** MySQL 8.0 — `puxirum_v2` — InnoDB — `utf8mb4_unicode_ci`

---

## Sumário

1. [Diagrama Geral (Descrição Textual)](#1-diagrama-geral)
2. [Entidades e Atributos](#2-entidades-e-atributos)
3. [Relacionamentos e Cardinalidades](#3-relacionamentos-e-cardinalidades)
4. [Diagrama Entidade-Relacionamento (DER)](#4-der)
5. [Regras de Negócio](#5-regras-de-negócio)
6. [Convenções](#6-convenções)

---

## 1. Diagrama Geral (Descrição Textual)

O sistema possui **25 tabelas** organizadas em 7 domínios:

| Domínio | Tabelas |
|---------|---------|
| **Autenticação e Acesso** | `admin_users`, `users` |
| **LMS — Cursos e Ensino** | `courses`, `categories`, `modules`, `lessons`, `lesson_completions`, `enrollments`, `certificates`, `course_ratings`, `materials`, `turmas` |
| **Fórum** | `forum_categories`, `forum_topics`, `forum_posts` |
| **Portal — Conteúdo Público** | `posts`, `gallery`, `media`, `contacts` |
| **Institucional** | `partners`, `team_members`, `testimonials` |
| **Suporte** | `password_reset_requests`, `student_documents` |
| **Auditoria** | `activity_logs` |

---

## 2. Entidades e Atributos

### 2.1 `admin_users` — Administradores do sistema

| Campo | Tipo | Restrição | Descrição |
|-------|------|-----------|-----------|
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT | Identificador único |
| `name` | VARCHAR(100) | NOT NULL | Nome completo |
| `email` | VARCHAR(150) | NOT NULL, UNIQUE | E-mail de login |
| `password` | VARCHAR(255) | NOT NULL | Hash bcrypt da senha |
| `temp_password` | TINYINT(1) | DEFAULT 0 | Flag de senha temporária |
| `temp_password_expires_at` | DATETIME | NULL | Expiração da senha temporária |
| `role` | ENUM('superadmin','editor') | NOT NULL, DEFAULT 'editor' | Nível de acesso |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Data de criação |

### 2.2 `users` — Alunos (estudantes)

| Campo | Tipo | Restrição | Descrição |
|-------|------|-----------|-----------|
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT | Identificador único |
| `name` | VARCHAR(150) | NOT NULL | Nome completo |
| `email` | VARCHAR(150) | NOT NULL, UNIQUE | E-mail de login |
| `password` | VARCHAR(255) | NOT NULL | Hash bcrypt da senha |
| `cpf` | VARCHAR(14) | UNIQUE, NULL | CPF (sem formatação) |
| `phone` | VARCHAR(20) | NULL | Telefone de contato |
| `photo_id` | INT UNSIGNED | FK → `media(id)`, NULL | Foto do perfil |
| `temp_password` | TINYINT(1) | DEFAULT 0 | Flag de senha temporária |
| `temp_password_expires_at` | DATETIME | NULL | Expiração da senha temporária |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Data de cadastro |
| `deleted_at` | TIMESTAMP | NULL | Soft delete |
| `deleted_reason` | VARCHAR(255) | NULL | Motivo da exclusão |
| `preferences` | JSON | NULL, VALIDATE JSON | Preferências do aluno |

### 2.3 `categories` — Categorias de cursos

| Campo | Tipo | Restrição | Descrição |
|-------|------|-----------|-----------|
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT | Identificador único |
| `name` | VARCHAR(100) | NOT NULL | Nome da categoria |
| `slug` | VARCHAR(100) | NOT NULL, UNIQUE | Slug URL |

### 2.4 `courses` — Cursos

| Campo | Tipo | Restrição | Descrição |
|-------|------|-----------|-----------|
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT | Identificador único |
| `category_id` | INT UNSIGNED | FK → `categories(id)`, NULL | Categoria do curso |
| `thumbnail_id` | INT UNSIGNED | FK → `media(id)`, NULL | Imagem de capa |
| `title` | VARCHAR(200) | NOT NULL | Título do curso |
| `slug` | VARCHAR(200) | NOT NULL, UNIQUE | Slug URL |
| `description` | TEXT | NULL | Descrição do curso |
| `level` | ENUM('iniciante','intermediario','avancado') | NOT NULL, DEFAULT 'iniciante' | Nível de dificuldade |
| `status` | ENUM('inscricoes_abertas','em_andamento','concluido') | NOT NULL, DEFAULT 'inscricoes_abertas' | Status do curso |
| `duration_h` | SMALLINT | NOT NULL, DEFAULT 20 | Carga horária estimada (horas) |
| `max_students` | SMALLINT | NOT NULL, DEFAULT 45 | Limite de alunos |
| `opens_at` | DATETIME | NULL | Data de abertura das inscrições |
| `featured` | TINYINT(1) | DEFAULT 0 | Curso em destaque |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Data de criação |
| `updated_at` | TIMESTAMP | ON UPDATE CURRENT_TIMESTAMP | Última atualização |

### 2.5 `modules` — Módulos de curso

| Campo | Tipo | Restrição | Descrição |
|-------|------|-----------|-----------|
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT | Identificador único |
| `course_id` | INT UNSIGNED | FK → `courses(id)` | Curso ao qual pertence |
| `title` | VARCHAR(255) | NOT NULL | Título do módulo |
| `sort_order` | SMALLINT | DEFAULT 0 | Ordem de exibição |

### 2.6 `lessons` — Aulas

| Campo | Tipo | Restrição | Descrição |
|-------|------|-----------|-----------|
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT | Identificador único |
| `module_id` | INT UNSIGNED | FK → `modules(id)` | Módulo ao qual pertence |
| `title` | VARCHAR(255) | NOT NULL | Título da aula |
| `content` | TEXT | NULL | Conteúdo HTML da aula |
| `video_url` | VARCHAR(255) | NULL | Link do vídeo (YouTube/Vimeo) |
| `sort_order` | SMALLINT | DEFAULT 0 | Ordem de exibição |

### 2.7 `lesson_completions` — Progresso do aluno nas aulas

| Campo | Tipo | Restrição | Descrição |
|-------|------|-----------|-----------|
| `user_id` | INT UNSIGNED | PK (composta), FK → `users(id)` | Aluno |
| `lesson_id` | INT UNSIGNED | PK (composta), FK → `lessons(id)` | Aula concluída |
| `completed_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Data da conclusão |
| `last_viewed_at` | TIMESTAMP | NULL | Última visualização |

### 2.8 `enrollments` — Matrículas

| Campo | Tipo | Restrição | Descrição |
|-------|------|-----------|-----------|
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT | Identificador único |
| `course_id` | INT UNSIGNED | FK → `courses(id)` | Curso |
| `turma_id` | INT UNSIGNED | FK → `turmas(id)`, NULL | Turma |
| `user_id` | INT UNSIGNED | FK → `users(id)`, NULL | Aluno (NULL para matrícula manual) |
| `name` | VARCHAR(150) | NOT NULL | Nome do aluno (desnormalizado) |
| `email` | VARCHAR(150) | NOT NULL | E-mail (desnormalizado) |
| `phone` | VARCHAR(20) | NULL | Telefone (desnormalizado) |
| `status` | ENUM('pendente','concluido') | NOT NULL, DEFAULT 'pendente' | Situação da matrícula |
| `blocked_until` | DATETIME | NULL | Bloqueio temporário |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Data da matrícula |

### 2.9 `turmas` — Turmas

| Campo | Tipo | Restrição | Descrição |
|-------|------|-----------|-----------|
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT | Identificador único |
| `course_id` | INT UNSIGNED | FK → `courses(id)` | Curso |
| `code` | VARCHAR(50) | NULL | Código da turma |
| `nome` | VARCHAR(200) | NOT NULL | Nome da turma |
| `is_archived` | TINYINT(1) | DEFAULT 0 | Turma arquivada |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Data de criação |

### 2.10 `certificates` — Certificados

| Campo | Tipo | Restrição | Descrição |
|-------|------|-----------|-----------|
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT | Identificador único |
| `user_id` | INT UNSIGNED | FK → `users(id)`, NULL | Aluno |
| `course_id` | INT UNSIGNED | FK → `courses(id)` | Curso |
| `enrollment_id` | INT UNSIGNED | FK → `enrollments(id)`, NULL | Matrícula relacionada |
| `code` | VARCHAR(50) | NOT NULL, UNIQUE | Código único de certificado |
| `file_id` | INT UNSIGNED | FK → `media(id)`, NULL | Arquivo PDF gerado |
| `issued_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Data de emissão |

### 2.11 `course_ratings` — Avaliações de cursos

| Campo | Tipo | Restrição | Descrição |
|-------|------|-----------|-----------|
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT | Identificador único |
| `course_id` | INT UNSIGNED | FK → `courses(id)` | Curso avaliado |
| `user_id` | INT UNSIGNED | FK → `users(id)` | Aluno |
| `rating` | TINYINT UNSIGNED | CHECK (1–5) | Nota (1 a 5) |
| `review` | TEXT | NULL | Texto da avaliação |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Data |
| `updated_at` | TIMESTAMP | NULL | Última atualização |
| **UNIQUE** | | `(course_id, user_id)` | Um voto por aluno por curso |

### 2.12 `materials` — Materiais complementares

| Campo | Tipo | Restrição | Descrição |
|-------|------|-----------|-----------|
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT | Identificador único |
| `course_id` | INT UNSIGNED | FK → `courses(id)`, NULL | Curso relacionado |
| `file_id` | INT UNSIGNED | FK → `media(id)`, NULL | Arquivo |
| `title` | VARCHAR(200) | NOT NULL | Título do material |
| `description` | TEXT | NULL | Descrição |
| `type` | ENUM('apostila','slides','exercicios','outro') | NOT NULL, DEFAULT 'apostila' | Tipo de material |
| `featured` | TINYINT(1) | DEFAULT 0 | Material em destaque |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Data de publicação |

### 2.13 `forum_categories` — Categorias do fórum

| Campo | Tipo | Restrição | Descrição |
|-------|------|-----------|-----------|
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT | Identificador único |
| `course_id` | INT UNSIGNED | FK → `courses(id)`, NULL | Curso vinculado |
| `title` | VARCHAR(200) | NOT NULL | Título da categoria |
| `description` | TEXT | NULL | Descrição |
| `sort_order` | SMALLINT UNSIGNED | DEFAULT 0 | Ordem |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Data de criação |

### 2.14 `forum_topics` — Tópicos do fórum

| Campo | Tipo | Restrição | Descrição |
|-------|------|-----------|-----------|
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT | Identificador único |
| `category_id` | INT UNSIGNED | FK → `forum_categories(id)` | Categoria |
| `user_id` | INT UNSIGNED | FK → `users(id)` | Autor |
| `title` | VARCHAR(255) | NOT NULL | Título |
| `content` | TEXT | NOT NULL | Conteúdo |
| `pinned` | TINYINT(1) | DEFAULT 0 | Fixado no topo |
| `views` | INT UNSIGNED | DEFAULT 0 | Contagem de visualizações |
| `last_post_at` | TIMESTAMP | NULL | Data da última postagem |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Data de criação |

### 2.15 `forum_posts` — Respostas do fórum

| Campo | Tipo | Restrição | Descrição |
|-------|------|-----------|-----------|
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT | Identificador único |
| `topic_id` | INT UNSIGNED | FK → `forum_topics(id)` | Tópico |
| `user_id` | INT UNSIGNED | FK → `users(id)` | Autor |
| `content` | TEXT | NOT NULL | Conteúdo |
| `is_solution` | TINYINT(1) | DEFAULT 0 | Marcação de solução |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Data |

### 2.16 `posts` — Notícias

| Campo | Tipo | Restrição | Descrição |
|-------|------|-----------|-----------|
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT | Identificador único |
| `title` | VARCHAR(250) | NOT NULL | Título |
| `slug` | VARCHAR(250) | NOT NULL | Slug URL |
| `summary` | TEXT | NULL | Resumo |
| `content` | LONGTEXT | NULL | Conteúdo completo |
| `thumbnail_id` | INT UNSIGNED | FK → `media(id)`, NULL | Imagem de capa |
| `published` | TINYINT(1) | DEFAULT 0 | Publicado |
| `published_at` | DATETIME | NULL | Data de publicação |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Data de criação |

### 2.17 `gallery` — Galeria de imagens

| Campo | Tipo | Restrição | Descrição |
|-------|------|-----------|-----------|
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT | Identificador único |
| `media_id` | INT UNSIGNED | FK → `media(id)` | Arquivo de imagem |
| `caption` | VARCHAR(255) | NULL | Legenda |
| `sort_order` | SMALLINT | DEFAULT 0 | Ordem |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Data |

### 2.18 `media` — Biblioteca de mídia (central)

| Campo | Tipo | Restrição | Descrição |
|-------|------|-----------|-----------|
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT | Identificador único |
| `filename` | VARCHAR(255) | NOT NULL | Nome do arquivo no servidor |
| `original_name` | VARCHAR(255) | NULL | Nome original do upload |
| `mime_type` | VARCHAR(100) | NULL | Tipo MIME |
| `type` | ENUM('image','video','document') | NOT NULL | Tipo |
| `size_bytes` | BIGINT | NULL | Tamanho em bytes |
| `path` | VARCHAR(500) | NOT NULL | Caminho relativo |
| `alt_text` | VARCHAR(255) | NULL | Texto alternativo |
| `uploaded_by` | INT UNSIGNED | FK → `admin_users(id)`, NULL | Admin que fez upload |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Data |

### 2.19 `contacts` — Mensagens de contato

| Campo | Tipo | Restrição | Descrição |
|-------|------|-----------|-----------|
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT | Identificador único |
| `name` | VARCHAR(150) | NOT NULL | Nome do remetente |
| `email` | VARCHAR(150) | NOT NULL | E-mail |
| `subject` | VARCHAR(200) | NULL | Assunto |
| `message` | TEXT | NOT NULL | Mensagem |
| `read_at` | DATETIME | NULL | Lido em |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Data |

### 2.20 `partners` — Parceiros institucionais

| Campo | Tipo | Restrição | Descrição |
|-------|------|-----------|-----------|
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT | Identificador único |
| `name` | VARCHAR(200) | NOT NULL | Nome do parceiro |
| `url` | VARCHAR(500) | NULL | Site |
| `logo_id` | INT UNSIGNED | FK → `media(id)`, NULL | Logo |
| `sort_order` | SMALLINT | DEFAULT 0 | Ordem |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Data |

### 2.21 `team_members` — Equipe

| Campo | Tipo | Restrição | Descrição |
|-------|------|-----------|-----------|
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT | Identificador único |
| `name` | VARCHAR(255) | NOT NULL | Nome |
| `category` | VARCHAR(50) | NOT NULL | Categoria/função |
| `role` | VARCHAR(100) | NOT NULL | Cargo |
| `photo_id` | INT UNSIGNED | FK → `media(id)`, NULL | Foto |
| `sort_order` | INT | DEFAULT 0 | Ordem |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Data |
| `updated_at` | TIMESTAMP | ON UPDATE CURRENT_TIMESTAMP | Última atualização |

### 2.22 `testimonials` — Depoimentos

| Campo | Tipo | Restrição | Descrição |
|-------|------|-----------|-----------|
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT | Identificador único |
| `photo_id` | INT UNSIGNED | FK → `media(id)`, NULL | Foto |
| `name` | VARCHAR(100) | NOT NULL | Nome |
| `role` | VARCHAR(100) | NULL | Cargo/função |
| `content` | TEXT | NOT NULL | Depoimento |
| `published` | TINYINT(1) | DEFAULT 1 | Publicado |
| `sort_order` | SMALLINT | DEFAULT 0 | Ordem |

### 2.23 `password_reset_requests` — Solicitações de reset de senha

| Campo | Tipo | Restrição | Descrição |
|-------|------|-----------|-----------|
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT | Identificador único |
| `user_id` | INT UNSIGNED | FK → `users(id)` | Aluno |
| `status` | ENUM('pending','resolved','canceled') | NOT NULL, DEFAULT 'pending' | Status |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Data |

### 2.24 `student_documents` — Documentos de alunos

| Campo | Tipo | Restrição | Descrição |
|-------|------|-----------|-----------|
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT | Identificador único |
| `enrollment_id` | INT UNSIGNED | FK → `enrollments(id)` | Matrícula |
| `type` | ENUM('servico','declaracao') | NOT NULL, DEFAULT 'servico' | Tipo |
| `title` | VARCHAR(255) | NOT NULL | Título |
| `file_id` | INT UNSIGNED | FK → `media(id)`, NULL | Arquivo |
| `notes` | TEXT | NULL | Observações |
| `created_by` | INT UNSIGNED | FK → `admin_users(id)`, NULL | Admin emissor |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Data |

### 2.25 `activity_logs` — Log de auditoria

| Campo | Tipo | Restrição | Descrição |
|-------|------|-----------|-----------|
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT | Identificador único |
| `user_type` | ENUM('admin','aluno','visitante') | NOT NULL, DEFAULT 'visitante' | Tipo de usuário |
| `user_id` | INT UNSIGNED | NULL | ID do usuário |
| `user_name` | VARCHAR(150) | NULL | Nome do usuário |
| `action` | VARCHAR(100) | NOT NULL | Ação executada |
| `details` | VARCHAR(500) | NULL | Detalhes |
| `ip_address` | VARCHAR(45) | NULL | Endereço IP |
| `user_agent` | VARCHAR(500) | NULL | User-Agent |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Data |

---

## 3. Relacionamentos e Cardinalidades

### 3.1 Domínio de Cursos (LMS)

```
CATEGORIES (1) ────< (0..N) COURSES
  → Um categoria pode ter zero ou muitos cursos.
  → Um curso pertence a zero ou uma categoria (SET NULL).

COURSES (1) ────< (0..N) MODULES
  → Um curso pode ter zero ou muitos módulos.
  → Um módulo pertence a exatamente um curso (CASCADE).

MODULES (1) ────< (0..N) LESSONS
  → Um módulo pode ter zero ou muitas aulas.
  → Uma aula pertence a exatamente um módulo (CASCADE).

LESSONS (1) ────< (0..N) LESSON_COMPLETIONS >──── (1) USERS
  → Uma aula pode ter zero ou muitas conclusões.
  → Um aluno pode ter zero ou muitas aulas concluídas.
  → PK composta (user_id, lesson_id) garante conclusão única.
  → CASCADE em ambas as FKs.
  → A relação é muitos-para-muitos (M:N) resolvida com a tabela associativa.

COURSES (1) ────< (0..N) ENROLLMENTS >──── (0..1) USERS
  → Um curso pode ter zero ou muitas matrículas.
  → Um aluno pode ter zero ou muitas matrículas.
  → A matrícula pode existir sem user_id (matrícula manual).

COURSES (1) ────< (0..N) TURMAS
  → Um curso pode ter zero ou muitas turmas.
  → Uma turma pertence a exatamente um curso (CASCADE).

TURMAS (1) ────< (0..N) ENROLLMENTS
  → Uma turma pode ter zero ou muitas matrículas.
  → SET NULL ao excluir turma.

COURSES (1) ────< (0..N) CERTIFICATES >──── (0..1) USERS
  → Um curso pode ter zero ou muitos certificados.
  → Um aluno pode ter zero ou muitos certificados.
  → FK para enrollment (CASCADE) e media (SET NULL).

COURSES (1) ────< (0..N) COURSE_RATINGS >──── (1) USERS
  → Um curso pode ter zero ou muitas avaliações.
  → Um aluno pode ter zero ou muitas avaliações.
  → UNIQUE (course_id, user_id) — um voto por aluno por curso (CASCADE).

COURSES (1) ────< (0..N) MATERIALS
  → Um curso pode ter zero ou muitos materiais.
  → SET NULL na FK do curso ao excluir.
```

### 3.2 Domínio do Fórum

```
COURSES (1) ────< (0..N) FORUM_CATEGORIES
  → Um curso pode ter zero ou muitas categorias de fórum.
  → CASCADE ao excluir curso.

FORUM_CATEGORIES (1) ────< (0..N) FORUM_TOPICS >──── (1) USERS
  → Uma categoria pode ter zero ou muitos tópicos.
  → Um usuário pode criar zero ou muitos tópicos.
  → CASCADE em ambas.

FORUM_TOPICS (1) ────< (0..N) FORUM_POSTS >──── (1) USERS
  → Um tópico pode ter zero ou muitas respostas.
  → Um usuário pode postar zero ou muitas respostas.
  → CASCADE em ambas.
```

### 3.3 Domínio de Mídia (centralizado)

```
MEDIA é a entidade central de arquivos. Relaciona-se com:

  USERS (photo_id)          → SET NULL
  COURSES (thumbnail_id)    → SET NULL
  POSTS (thumbnail_id)      → SET NULL
  PARTNERS (logo_id)        → SET NULL
  TEAM_MEMBERS (photo_id)   → SET NULL
  TESTIMONIALS (photo_id)   → SET NULL
  CERTIFICATES (file_id)    → SET NULL
  MATERIALS (file_id)       → SET NULL
  STUDENT_DOCUMENTS (file_id) → SET NULL
  GALLERY (media_id)        → CASCADE
  ADMIN_USERS (uploaded_by) → SET NULL
```

### 3.4 Demais Relacionamentos

```
ENROLLMENTS (1) ────< (0..N) STUDENT_DOCUMENTS
  → Uma matrícula pode ter zero ou muitos documentos.
  → CASCADE ao excluir matrícula.

USERS (1) ────< (0..N) PASSWORD_RESET_REQUESTS
  → Um aluno pode ter zero ou muitas solicitações.
  → CASCADE ao excluir aluno.

ADMIN_USERS (1) ────< (0..N) STUDENT_DOCUMENTS (created_by)
  → SET NULL ao excluir admin.
```

---

## 4. DER

```mermaid
erDiagram
    %% ========== AUTENTICAÇÃO ==========
    ADMIN_USERS {
        int id PK
        varchar name
        varchar email UK
        varchar password
        bool temp_password
        datetime temp_password_expires_at
        enum role
        timestamp created_at
    }

    USERS {
        int id PK
        varchar name
        varchar email UK
        varchar password
        varchar cpf UK
        varchar phone
        int photo_id FK
        bool temp_password
        datetime temp_password_expires_at
        timestamp created_at
        timestamp deleted_at
        varchar deleted_reason
        json preferences
    }

    %% ========== CATEGORIAS E CURSOS ==========
    CATEGORIES {
        int id PK
        varchar name
        varchar slug UK
    }

    COURSES {
        int id PK
        int category_id FK
        int thumbnail_id FK
        varchar title
        varchar slug UK
        text description
        enum level
        enum status
        smallint duration_h
        smallint max_students
        datetime opens_at
        bool featured
        timestamp created_at
        timestamp updated_at
    }

    TURMAS {
        int id PK
        int course_id FK
        varchar code
        varchar nome
        bool is_archived
        timestamp created_at
    }

    MODULES {
        int id PK
        int course_id FK
        varchar title
        smallint sort_order
    }

    LESSONS {
        int id PK
        int module_id FK
        varchar title
        text content
        varchar video_url
        smallint sort_order
    }

    LESSON_COMPLETIONS {
        int user_id PK, FK
        int lesson_id PK, FK
        timestamp completed_at
        timestamp last_viewed_at
    }

    ENROLLMENTS {
        int id PK
        int course_id FK
        int turma_id FK
        int user_id FK
        varchar name
        varchar email
        varchar phone
        enum status
        datetime blocked_until
        timestamp created_at
    }

    CERTIFICATES {
        int id PK
        int user_id FK
        int course_id FK
        int enrollment_id FK
        varchar code UK
        int file_id FK
        timestamp issued_at
    }

    COURSE_RATINGS {
        int id PK
        int course_id FK
        int user_id FK
        tinyint rating
        text review
        timestamp created_at
        timestamp updated_at
    }

    MATERIALS {
        int id PK
        int course_id FK
        int file_id FK
        varchar title
        text description
        enum type
        bool featured
        timestamp created_at
    }

    %% ========== FÓRUM ==========
    FORUM_CATEGORIES {
        int id PK
        int course_id FK
        varchar title
        text description
        smallint sort_order
        timestamp created_at
    }

    FORUM_TOPICS {
        int id PK
        int category_id FK
        int user_id FK
        varchar title
        text content
        bool pinned
        int views
        timestamp last_post_at
        timestamp created_at
    }

    FORUM_POSTS {
        int id PK
        int topic_id FK
        int user_id FK
        text content
        bool is_solution
        timestamp created_at
    }

    %% ========== PORTAL ==========
    POSTS {
        int id PK
        varchar title
        varchar slug
        text summary
        longtext content
        int thumbnail_id FK
        bool published
        datetime published_at
        timestamp created_at
    }

    GALLERY {
        int id PK
        int media_id FK
        varchar caption
        smallint sort_order
        timestamp created_at
    }

    CONTACTS {
        int id PK
        varchar name
        varchar email
        varchar subject
        text message
        datetime read_at
        timestamp created_at
    }

    %% ========== INSTITUCIONAL ==========
    PARTNERS {
        int id PK
        varchar name
        varchar url
        int logo_id FK
        smallint sort_order
        timestamp created_at
    }

    TEAM_MEMBERS {
        int id PK
        varchar name
        varchar category
        varchar role
        int photo_id FK
        int sort_order
        timestamp created_at
        timestamp updated_at
    }

    TESTIMONIALS {
        int id PK
        int photo_id FK
        varchar name
        varchar role
        text content
        bool published
        smallint sort_order
    }

    %% ========== SUPORTE ==========
    PASSWORD_RESET_REQUESTS {
        int id PK
        int user_id FK
        enum status
        timestamp created_at
    }

    STUDENT_DOCUMENTS {
        int id PK
        int enrollment_id FK
        enum type
        varchar title
        int file_id FK
        text notes
        int created_by FK
        timestamp created_at
    }

    %% ========== MÍDIA CENTRAL ==========
    MEDIA {
        int id PK
        varchar filename
        varchar original_name
        varchar mime_type
        enum type
        bigint size_bytes
        varchar path
        varchar alt_text
        int uploaded_by FK
        timestamp created_at
    }

    %% ========== AUDITORIA ==========
    ACTIVITY_LOGS {
        int id PK
        enum user_type
        int user_id
        varchar user_name
        varchar action
        varchar details
        varchar ip_address
        varchar user_agent
        timestamp created_at
    }

    %% ========== RELACIONAMENTOS ==========

    %% Cursos
    CATEGORIES ||--o{ COURSES : "categoriza"
    COURSES ||--o{ MODULES : "contém"
    MODULES ||--o{ LESSONS : "agrupa"
    COURSES ||--o{ TURMAS : "turmas"
    COURSES ||--o{ ENROLLMENTS : "matrículas"
    COURSES ||--o{ CERTIFICATES : "emite"
    COURSES ||--o{ COURSE_RATINGS : "avaliado"
    COURSES ||--o{ MATERIALS : "materiais"
    COURSES ||--o{ FORUM_CATEGORIES : "fórum"

    %% Alunos e Progresso
    USERS ||--o{ ENROLLMENTS : "inscreve"
    USERS ||--o{ LESSON_COMPLETIONS : "completa"
    USERS ||--o{ CERTIFICATES : "recebe"
    USERS ||--o{ COURSE_RATINGS : "avalia"
    USERS ||--o{ FORUM_TOPICS : "cria tópico"
    USERS ||--o{ FORUM_POSTS : "responde"
    USERS ||--o{ PASSWORD_RESET_REQUESTS : "solicita"

    %% Turmas
    TURMAS ||--o{ ENROLLMENTS : "aloca"

    %% Módulos e Aulas
    LESSONS ||--o{ LESSON_COMPLETIONS : "registro"

    %% Fórum
    FORUM_CATEGORIES ||--o{ FORUM_TOPICS : "categoriza"
    FORUM_TOPICS ||--o{ FORUM_POSTS : "contém"

    %% Matrículas e Documentos
    ENROLLMENTS ||--o{ STUDENT_DOCUMENTS : "documentos"
    ENROLLMENTS ||--o{ CERTIFICATES : "certifica"

    %% Mídia Central (relações polimórficas)
    MEDIA ||--o{ COURSES : "thumbnail"
    MEDIA ||--o{ POSTS : "thumbnail"
    MEDIA ||--o{ GALLERY : "imagem"
    MEDIA ||--o{ USERS : "foto"
    MEDIA ||--o{ PARTNERS : "logo"
    MEDIA ||--o{ TEAM_MEMBERS : "foto"
    MEDIA ||--o{ TESTIMONIALS : "foto"
    MEDIA ||--o{ CERTIFICATES : "arquivo"
    MEDIA ||--o{ MATERIALS : "arquivo"
    MEDIA ||--o{ STUDENT_DOCUMENTS : "arquivo"
    ADMIN_USERS ||--o{ MEDIA : "upload"

    %% Administração
    ADMIN_USERS ||--o{ STUDENT_DOCUMENTS : "emite"
```

---

## 5. Regras de Negócio

| Código | Regra |
|--------|-------|
| RN01 | Um aluno (`users`) pode se matricular em múltiplos cursos, mas só uma vez por curso (UNIQUE indireto via combination `course_id` + `user_id` em `enrollments`). |
| RN02 | Um certificado só pode ser emitido se o aluno tiver concluído todas as aulas do curso (verificado por `lesson_completions`). |
| RN03 | Cada certificado possui um código único (`certificates.code`) gerado no formato `CERT-YYYYMM-XXXXX`. |
| RN04 | A avaliação de curso (`course_ratings`) permite apenas um voto por aluno por curso (`UNIQUE(course_id, user_id)`). |
| RN05 | A nota da avaliação deve estar entre 1 e 5 (`CHECK rating >= 1 AND rating <= 5`). |
| RN06 | Mídia é centralizada: a tabela `media` serve como repositório único de arquivos, referenciada por múltiplas entidades via FK com `ON DELETE SET NULL`. |
| RN07 | A exclusão de um curso (`courses`) cascateia para módulos, aulas, matrículas, certificados, avaliações, materiais, turmas e fóruns. |
| RN08 | A exclusão de um usuário (`users`) cascateia para matrículas, conclusões, certificados, tópicos, posts e solicitações de senha. |
| RN09 | Administradores podem ter papel `superadmin` (acesso total) ou `editor` (acesso restrito). |
| RN10 | Senhas temporárias expiram conforme o campo `temp_password_expires_at`, tanto para admins quanto para alunos. |
| RN11 | Sessões de admin expiram após 3600 segundos (1 hora) de inatividade (`SESSION_LIFETIME`). |
| RN12 | Alunos podem ser removidos logicamente (`deleted_at`) com registro do motivo (`deleted_reason`). |
| RN13 | Todo formulário de alteração de dados (criar, editar, excluir) deve validar token CSRF. |
| RN14 | O login de admin possui rate limit: 5 tentativas em 5 minutos por IP. |
| RN15 | Matrículas possuem status `pendente` (em andamento) ou `concluido` (curso finalizado). |
| RN16 | Turmas podem ser arquivadas (`is_archived`) sem excluir matrículas associadas. |
| RN17 | O campo `preferences` em `users` é JSON validado, armazenando preferências do aluno (ex: idioma). |
| RN18 | A conclusão de uma aula é registrada com timestamp único via PK composta em `lesson_completions`. |

---

## 6. Convenções

### Nomenclatura
- **Tabelas:** snake_case plural (`admin_users`, `forum_categories`)
- **Colunas:** snake_case (`temp_password`, `sort_order`, `last_viewed_at`)
- **Chaves estrangeiras:** prefixo `fk_` ou `idx_` (`fk_enr_course`, `idx_logs_created`)
- **Constraints UNIQUE:** prefixo `uq_` (`uq_admin_email`, `uq_course_slug`)
- **Chaves primárias:** sempre `id` (exceto tabelas associativas como `lesson_completions`)

### Engine e Charset
- **Engine:** InnoDB (com suporte a FK e transações)
- **Charset:** `utf8mb4`
- **Collation:** `utf8mb4_unicode_ci` (padrão); `utf8mb4_general_ci` em `activity_logs` e `team_members`; `utf8mb4_bin` na coluna `users.preferences`

### Integridade Referencial
- **ON DELETE CASCADE:** relações fortes (curso → módulo, usuário → matrícula)
- **ON DELETE SET NULL:** relações opcionais (categoria do curso, foto do perfil)
