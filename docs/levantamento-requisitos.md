# Levantamento de Requisitos — Portal Puxirum

> **Projeto:** Portal Puxirum da TI — UFOPA  
> **Versão:** 1.0  
> **Data:** 20/05/2026  
> **Tipo:** Sistema Web (PHP + MySQL + JavaScript)

---

## Sumário

1. [Visão Geral do Sistema](#1-visão-geral-do-sistema)
2. [Público-Alvo](#2-público-alvo)
3. [Requisitos Funcionais](#3-requisitos-funcionais)
4. [Requisitos Não Funcionais](#4-requisitos-não-funcionais)
5. [Atores do Sistema](#5-atores-do-sistema)
6. [Casos de Uso (Resumo)](#6-casos-de-uso-resumo)
7. [Restrições Técnicas](#7-restrições-técnicas)

---

## 1. Visão Geral do Sistema

O **Portal Puxirum** é uma plataforma web bilíngue (Português ↔ Wai Wai) desenvolvida pelo projeto PUXIRUM da UFOPA — Campus Oriximiná. Seu objetivo é democratizar o acesso à tecnologia da informação para comunidades indígenas e ribeirinhas do Oeste do Pará, oferecendo:

- Cursos online com módulos, aulas e progresso
- Sistema de certificação digital
- Fórum de discussão por curso
- Portal de notícias e conteúdo institucional
- Galeria de mídia
- Tradutor integrado Português ↔ Wai Wai
- Administração completa de conteúdo e usuários

---

## 2. Público-Alvo

| Perfil | Descrição |
|--------|-----------|
| **Alunos** | Comunidades indígenas (Wai Wai) e ribeirinhas do Oeste do Pará |
| **Administradores** | Equipe técnica do projeto PUXIRUM / UFOPA |
| **Visitantes** | Público geral interessado no projeto |

---

## 3. Requisitos Funcionais

Os requisitos estão organizados por módulo. Cada RF possui um código único.

### 3.1 Autenticação e Acesso

| Código | Descrição | Prioridade |
|--------|-----------|------------|
| RF001 | O sistema deve permitir que alunos se cadastrem informando nome, e-mail, CPF, telefone e senha. | Alta |
| RF002 | O sistema deve permitir login de alunos com e-mail e senha. | Alta |
| RF003 | O sistema deve permitir login de administradores com e-mail e senha. | Alta |
| RF004 | O sistema deve suportar senhas temporárias com data de expiração para admins e alunos. | Alta |
| RF005 | O sistema deve forçar a troca de senha temporária no primeiro login do admin. | Alta |
| RF006 | O sistema deve permitir recuperação de senha via solicitação com status (pending/resolved/canceled). | Média |
| RF007 | O sistema deve regenerar o ID da sessão (`session_regenerate_id`) após login bem-sucedido. | Alta |
| RF008 | O sistema deve expirar a sessão do admin após 1 hora de inatividade. | Alta |
| RF009 | O sistema deve limitar tentativas de login a 5 por IP em 5 minutos. | Média |
| RF010 | O sistema deve validar token CSRF em todo formulário de alteração de dados. | Alta |
| RF011 | O sistema deve diferenciar papéis de admin: `superadmin` (acesso total) e `editor` (acesso restrito). | Alta |
| RF012 | O sistema deve permitir logout explícito para admins e alunos. | Alta |

### 3.2 Gerenciamento de Cursos (LMS)

| Código | Descrição | Prioridade |
|--------|-----------|------------|
| RF020 | O admin deve poder criar, editar e excluir cursos com título, slug, descrição, nível (iniciante/intermediário/avançado), status, carga horária, limite de alunos e thumbnail. | Alta |
| RF021 | O admin deve poder criar, editar e excluir categorias de cursos. | Alta |
| RF022 | O admin deve poder criar, editar e excluir módulos dentro de um curso, com ordenação. | Alta |
| RF023 | O admin deve poder criar, editar e excluir aulas dentro de um módulo, com título, conteúdo HTML, URL de vídeo e ordenação. | Alta |
| RF024 | O admin deve poder reordenar módulos e aulas via drag-and-drop. | Alta |
| RF025 | O sistema deve exibir cursos no site público com filtro por categoria e nível. | Alta |
| RF026 | O sistema deve exibir página individual de curso com descrição, módulos, materiais e fórum. | Alta |
| RF027 | O admin deve poder destacar cursos como "featured" para exibição na home. | Média |
| RF028 | O sistema deve controlar vagas por curso (limite configurável de alunos). | Média |

### 3.3 Matrículas e Turmas

| Código | Descrição | Prioridade |
|--------|-----------|------------|
| RF030 | O sistema deve permitir que alunos se matriculem em cursos com inscrições abertas. | Alta |
| RF031 | O sistema deve impedir matrícula duplicada (aluno já matriculado é redirecionado ao dashboard). | Alta |
| RF032 | O admin deve poder visualizar, bloquear/desbloquear e remover alunos de cursos. | Alta |
| RF033 | O admin deve poder criar turmas dentro de cursos e alocar matrículas. | Média |
| RF034 | O admin deve poder arquivar turmas sem perder o histórico de matrículas. | Média |
| RF035 | O sistema deve permitir que alunos cancelem sua própria matrícula (desmatricular). | Média |
| RF036 | O sistema deve registrar data/hora de cada matrícula. | Média |

### 3.4 Progresso e Certificação

| Código | Descrição | Prioridade |
|--------|-----------|------------|
| RF040 | O sistema deve registrar a conclusão de cada aula por aluno (quem, o quê, quando). | Alta |
| RF041 | O sistema deve registrar a última visualização de cada aula por aluno. | Alta |
| RF042 | O sistema deve exibir no dashboard do aluno o progresso em cada curso (aulas concluídas / total). | Alta |
| RF043 | O sistema deve gerar certificado digital com código único quando o aluno conclui todas as aulas. | Alta |
| RF044 | O admin deve poder emitir certificados manualmente para alunos. | Média |
| RF045 | O admin deve poder fazer upload de arquivos de certificado (PDF) vinculados ao registro. | Média |
| RF046 | O código do certificado deve ser único no formato `CERT-YYYYMM-XXXXX`. | Alta |

### 3.5 Avaliações

| Código | Descrição | Prioridade |
|--------|-----------|------------|
| RF050 | O sistema deve permitir que alunos avaliem cursos com nota de 1 a 5. | Média |
| RF051 | O sistema deve limitar a um voto por aluno por curso. | Média |
| RF052 | O sistema deve permitir texto de review opcional na avaliação. | Baixa |
| RF053 | As avaliações devem ser exibidas na página do curso. | Média |

### 3.6 Fórum por Curso

| Código | Descrição | Prioridade |
|--------|-----------|------------|
| RF060 | Cada curso pode ter categorias de fórum configuradas pelo admin. | Média |
| RF061 | Alunos podem criar tópicos em categorias do fórum. | Média |
| RF062 | Alunos podem responder tópicos existentes. | Média |
| RF063 | O sistema deve permitir marcar uma resposta como "solução". | Baixa |
| RF064 | O sistema deve contar visualizações de tópicos. | Baixa |
| RF065 | O sistema deve permitir fixar tópicos importantes (pinned). | Baixa |
| RF066 | O sistema deve registrar a data da última postagem em cada tópico. | Baixa |

### 3.7 Materiais Complementares

| Código | Descrição | Prioridade |
|--------|-----------|------------|
| RF070 | O admin deve poder fazer upload de materiais (apostilas, slides, exercícios, outros) vinculados a cursos. | Alta |
| RF071 | O sistema deve classificar materiais por tipo (apostila, slides, exercícios, outro). | Média |
| RF072 | O sistema deve permitir destacar materiais como "featured". | Baixa |
| RF073 | Os materiais devem ser exibidos nas páginas de curso e em seção própria. | Alta |

### 3.8 Documentos de Alunos

| Código | Descrição | Prioridade |
|--------|-----------|------------|
| RF080 | O admin deve poder gerar documentos (serviço/declaração) vinculados à matrícula de um aluno. | Média |
| RF081 | O admin deve poder anexar arquivos aos documentos. | Média |
| RF082 | O sistema deve registrar qual admin criou cada documento. | Média |

### 3.9 Portal de Conteúdo

| Código | Descrição | Prioridade |
|--------|-----------|------------|
| RF090 | O sistema deve permitir criar, editar e publicar notícias com título, slug, resumo, conteúdo completo e thumbnail. | Alta |
| RF091 | O sistema deve exibir notícias na página inicial e em página de listagem. | Alta |
| RF092 | O sistema deve exibir páginas institucionais: Sobre, Privacidade. | Alta |
| RF093 | O sistema deve ter formulário de contato com nome, e-mail, assunto e mensagem. | Alta |
| RF094 | O admin deve poder marcar mensagens de contato como lidas. | Média |

### 3.10 Galeria de Mídia

| Código | Descrição | Prioridade |
|--------|-----------|------------|
| RF100 | O sistema deve ter uma galeria de imagens com legenda e ordenação. | Média |
| RF101 | O admin deve poder adicionar/remover imagens da galeria. | Média |
| RF102 | O sistema deve ter uma biblioteca de mídia centralizada que armazena todos os arquivos (imagens, vídeos, documentos). | Alta |
| RF103 | O sistema deve registrar metadados de cada arquivo (nome original, tipo MIME, tamanho). | Média |
| RF104 | O sistema deve registrar qual admin fez upload de cada arquivo. | Baixa |

### 3.11 Conteúdo Institucional

| Código | Descrição | Prioridade |
|--------|-----------|------------|
| RF110 | O sistema deve exibir depoimentos com nome, cargo, foto e texto. | Média |
| RF111 | O admin deve poder gerenciar depoimentos (criar, publicar/ocultar, ordenar). | Média |
| RF112 | O sistema deve exibir parceiros institucionais com logo e link. | Baixa |
| RF113 | O admin deve poder gerenciar parceiros (criar, ordenar). | Baixa |
| RF114 | O sistema deve exibir equipe do projeto com nome, categoria, cargo e foto. | Média |
| RF115 | O admin deve poder gerenciar membros da equipe. | Média |

### 3.12 Tradutor Bilíngue

| Código | Descrição | Prioridade |
|--------|-----------|------------|
| RF120 | O sistema deve ter um botão de toggle no footer para alternar entre Português e Wai Wai. | Alta |
| RF121 | O sistema deve carregar um arquivo JSON com vocabulário bilíngue no lado do cliente. | Alta |
| RF122 | O sistema deve substituir textos no DOM por suas traduções Wai Wai sem recarregar a página. | Alta |
| RF123 | O sistema deve preservar a capitalização original do texto (caixa alta, primeira maiúscula). | Média |
| RF124 | O sistema deve persistir a escolha de idioma em `localStorage`. | Alta |
| RF125 | O sistema deve restaurar o texto original ao alternar para Português. | Alta |
| RF126 | O sistema deve NÃO traduzir elementos técnicos (scripts, inputs, textareas, código). | Alta |
| RF127 | O sistema deve priorizar expressões longas sobre palavras isoladas (ex: "informática básica" antes de "informática"). | Alta |
| RF128 | O dicionário de tradução deve armazenar também metadados (categoria, fonte, se traduzido). | Média |

### 3.13 Administração de Usuários

| Código | Descrição | Prioridade |
|--------|-----------|------------|
| RF130 | O admin deve poder listar todos os alunos cadastrados com busca por nome, e-mail ou CPF. | Alta |
| RF131 | O admin deve poder excluir alunos (com confirmação e CSRF). | Alta |
| RF132 | O sistema deve usar soft delete para alunos (registro permanece com `deleted_at`). | Média |
| RF133 | O admin deve poder gerenciar administradores (criar, editar, excluir). | Alta |
| RF134 | Apenas superadmins podem gerenciar administradores. | Alta |

### 3.14 Auditoria e Logs

| Código | Descrição | Prioridade |
|--------|-----------|------------|
| RF140 | O sistema deve registrar logs de atividades com tipo de usuário (admin/aluno/visitante), ação, detalhes, IP e user-agent. | Média |
| RF141 | O admin deve poder visualizar logs de acesso e atividades no painel. | Média |
| RF142 | O sistema deve registrar visitas a páginas públicas. | Baixa |

### 3.15 Suporte e Senha

| Código | Descrição | Prioridade |
|--------|-----------|------------|
| RF150 | O sistema deve permitir que alunos solicitem reset de senha (gera solicitação com status "pending"). | Média |
| RF151 | O admin deve poder visualizar e resolver solicitações de senha no painel. | Média |
| RF152 | O admin deve poder alterar a própria senha no painel. | Alta |

### 3.16 Segurança

| Código | Descrição | Prioridade |
|--------|-----------|------------|
| RF160 | Todas as senhas devem ser armazenadas com hash bcrypt via `password_hash()`. | Alta |
| RF161 | Toda ação destrutiva (excluir, alterar) deve exigir token CSRF. | Alta |
| RF162 | O login de admin deve ter proteção contra ataques de força bruta (rate limiting). | Alta |
| RF163 | Sessões de admin devem expirar após inatividade. | Alta |
| RF164 | A sessão deve ser regenerada após login bem-sucedido (prevenção de session fixation). | Alta |

---

## 4. Requisitos Não Funcionais

### 4.1 Usabilidade

| Código | Descrição | Prioridade |
|--------|-----------|------------|
| RNF001 | O site deve ser responsivo (funcionar em desktop e mobile). | Alta |
| RNF002 | O sistema deve ter suporte bilíngue (Português + Wai Wai) com alternância via botão. | Alta |
| RNF003 | O painel admin deve ter navegação lateral com seções organizadas. | Alta |
| RNF004 | O sistema deve exibir feedback visual para ações do usuário (alertas de sucesso/erro). | Alta |
| RNF005 | Mensagens de erro devem ser claras e em Português. | Média |
| RNF006 | O formulário de contato deve ser simples e direto. | Média |

### 4.2 Desempenho

| Código | Descrição | Prioridade |
|--------|-----------|------------|
| RNF010 | As páginas devem carregar em menos de 3 segundos em conexão broadband. | Média |
| RNF011 | O tradutor deve aplicar as traduções em menos de 1 segundo após o clique. | Alta |
| RNF012 | Consultas ao banco de dados devem usar índices apropriados nas colunas mais buscadas. | Alta |
| RNF013 | Arquivos de mídia (imagens, vídeos) devem ser otimizados para web. | Média |

### 4.3 Segurança

| Código | Descrição | Prioridade |
|--------|-----------|------------|
| RNF020 | Todas as senhas devem usar bcrypt com fator de custo adequado. | Alta |
| RNF021 | Todas as entradas de usuário devem ser sanitizadas com `htmlspecialchars` (função `e()`). | Alta |
| RNF022 | Consultas SQL devem usar prepared statements (PDO). | Alta |
| RNF023 | CSRF tokens devem ser aplicados em todos os formulários de alteração. | Alta |
| RNF024 | Sessões de admin devem expirar automaticamente. | Alta |
| RNF025 | Rate limiting deve ser aplicado no login. | Média |
| RNF026 | O sistema não deve expor informações sensíveis em mensagens de erro. | Média |

### 4.4 Compatibilidade

| Código | Descrição | Prioridade |
|--------|-----------|------------|
| RNF030 | O sistema deve funcionar nos navegadores modernos (Chrome, Firefox, Edge, Safari). | Alta |
| RNF031 | O sistema deve usar charset UTF-8 em todas as camadas (HTML, banco, JSON). | Alta |
| RNF032 | O sistema deve ser compatível com PHP 8.0+. | Alta |
| RNF033 | O sistema deve usar MySQL/MariaDB 8.0+ com InnoDB. | Alta |

### 4.5 Manutenibilidade

| Código | Descrição | Prioridade |
|--------|-----------|------------|
| RNF040 | O código deve seguir o padrão PHP sem frameworks. | Média |
| RNF041 | As configurações do sistema devem estar centralizadas em `config/`. | Alta |
| RNF042 | Funções reutilizáveis devem estar em `includes/`. | Alta |
| RNF043 | Migrações de banco devem ser versionadas em `database/updates/`. | Média |
| RNF044 | O sistema de tradução deve usar arquivos JSON externos editáveis sem modificar código. | Alta |

### 4.6 Disponibilidade

| Código | Descrição | Prioridade |
|--------|-----------|------------|
| RNF050 | O sistema deve estar disponível 24/7 no ambiente de produção. | Alta |
| RNF051 | O banco de dados deve fazer backup regular. | Alta |

### 4.7 Acessibilidade

| Código | Descrição | Prioridade |
|--------|-----------|------------|
| RNF060 | O sistema deve ter suporte a atributos `aria-label` em elementos interativos. | Média |
| RNF061 | O sistema deve ter link "Pular para o conteúdo principal" (skip-link). | Média |
| RNF062 | O sistema deve usar contraste adequado de cores. | Média |

---

## 5. Atores do Sistema

| Ator | Descrição | Permissões |
|------|-----------|------------|
| **Visitante** | Usuário não autenticado | Visualizar home, cursos, notícias, galeria, equipe, parceiros, depoimentos; usar formulário de contato; alternar idioma |
| **Aluno** | Usuário cadastrado e logado | Tudo do visitante + matricular-se em cursos, acessar dashboard, ver progresso, completar aulas, participar do fórum, avaliar cursos, solicitar reset de senha, receber certificado |
| **Editor** | Admin com acesso restrito | Gerenciar cursos, módulos, aulas, materiais, notícias, galeria, parceiros, equipe, depoimentos, mídia, visualizar alunos |
| **Superadmin** | Admin com acesso total | Tudo do editor + gerenciar administradores, logs, documentos de alunos, solicitações de senha, configurações do sistema |

---

## 6. Casos de Uso (Resumo)

```
┌─────────────────────────────────────────────────────────────────┐
│                        PORTAL PUXIRUM                           │
├─────────────────────────────────────────────────────────────────┤
│                                                                 │
│  VISITANTE                                                      │
│  ├── Navegar pelo site público                                  │
│  ├── Visualizar cursos disponíveis                              │
│  ├── Ler notícias                                               │
│  ├── Ver galeria de imagens                                     │
│  ├── Conhecer equipe, parceiros e depoimentos                   │
│  ├── Usar formulário de contato                                 │
│  └── Alternar idioma (PT ↔ Wai Wai)                            │
│                                                                 │
│  ALUNO                                                          │
│  ├── Cadastrar-se                                               │
│  ├── Login / Logout                                             │
│  ├── Recuperar senha                                            │
│  ├── Matricular-se em curso                                      │
│  ├── Cancelar matrícula                                         │
│  ├── Acessar dashboard                                          │
│  ├── Visualizar progresso nos cursos                            │
│  ├── Completar aulas (conteúdo + vídeo)                         │
│  ├── Participar do fórum (tópicos e respostas)                  │
│  ├── Avaliar cursos (nota 1-5 + review)                         │
│  ├── Receber certificado                                        │
│  └── Baixar materiais                                           │
│                                                                 │
│  ADMIN (EDITOR / SUPERADMIN)                                    │
│  ├── Login / Logout                                             │
│  ├── Alterar própria senha                                      │
│  ├── Gerenciar cursos (CRUD + módulos + aulas + reordenação)    │
│  ├── Gerenciar categorias                                       │
│  ├── Gerenciar turmas                                           │
│  ├── Gerenciar matrículas (bloquear/remover alunos)             │
│  ├── Gerenciar materiais                                        │
│  ├── Gerenciar certificados (emissão manual)                    │
│  ├── Gerenciar documentos de alunos                             │
│  ├── Gerenciar notícias                                         │
│  ├── Gerenciar galeria de imagens                               │
│  ├── Gerenciar parceiros                                        │
│  ├── Gerenciar equipe                                           │
│  ├── Gerenciar depoimentos                                      │
│  ├── Gerenciar mídia (biblioteca central)                       │
│  ├── Gerenciar contatos (marcar como lido)                      │
│  ├── Gerenciar solicitações de senha                            │
│  ├── Visualizar logs de atividades                              │
│  ├── [Superadmin] Gerenciar administradores                     │
│  └── [Superadmin] Gerenciar alunos (excluir)                    │
└─────────────────────────────────────────────────────────────────┘
```

---

## 7. Restrições Técnicas

| Código | Restrição |
|--------|-----------|
| RT01 | O sistema deve rodar em servidor Apache com PHP 8.0+ e MySQL 8.0+. |
| RT02 | O sistema não utiliza frameworks PHP — segue arquitetura procedural com funções em includes. |
| RT03 | O banco de dados deve usar charset `utf8mb4` para suporte completo a Unicode. |
| RT04 | O sistema de tradução é client-side (JavaScript) baseado em substituição de nós de texto no DOM. |
| RT05 | O armazenamento de arquivos de mídia é local (não usa CDN ou serviço externo de storage). |
| RT06 | Sessões são armazenadas em arquivos no servidor (padrão PHP). |
| RT07 | Não há API REST — toda comunicação é via renderização server-side com PHP. |
| RT08 | Cookies de sessão não utilizam `Secure` flag (ambiente HTTP). |
| RT09 | O rate limiting usa arquivos temporários no `sys_get_temp_dir()`. |

---

## Histórico de Revisões

| Data | Versão | Descrição |
|------|--------|-----------|
| 20/05/2026 | 1.0 | Versão inicial — levantamento completo baseado no código-fonte e banco de dados |
