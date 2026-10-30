# Portal Puxirum da TI — UFOPA

[![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?style=flat&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-8.0%20%2F%20MariaDB-4479A1?style=flat&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![Apache](https://img.shields.io/badge/Server-Apache%20HTTP-D22128?style=flat&logo=apache&logoColor=white)](https://httpd.apache.org/)
[![UFOPA](https://img.shields.io/badge/Institui%C3%A7%C3%A3o-UFOPA%20Campus%20Oriximin%C3%A1-006633?style=flat)](https://www.ufopa.edu.br/)
[![Status](https://img.shields.io/badge/Status-Produ%C3%A7%C3%A3o%20%2F%20Ativo-brightgreen?style=flat)](#)

---

## 📌 Visão Geral do Projeto

O **Portal Puxirum** é uma plataforma web completa de inclusão digital e ensino a distância (LMS) desenvolvida pelo projeto de extensão e pesquisa **PUXIRUM da TI**, sediado na **Universidade Federal do Oeste do Pará (UFOPA) — Campus Oriximiná**.

A palavra *"Puxirum"* tem origem indígena e expressa a cultura do mutirão e da ajuda comunitária mútua. O principal propósito do sistema é **democratizar o acesso à tecnologia da informação** para comunidades indígenas (com ênfase no povo **Wai Wai**) e populações ribeirinhas e quilombolas do Oeste do Pará.

Para superar barreiras linguísticas e geográficas, a plataforma integra recursos de ensino digital com ferramentas bilíngues nativas (**Português ↔ Wai Wai**).

---

## 🚀 Principais Módulos e Funcionalidades

### 🎓 1. Portal do Aluno & LMS (Learning Management System)
- **Catálogo de Cursos**: Organização por níveis (Iniciante, Intermediário, Avançado), categorias temáticas e turmas.
- **Player de Aulas**: Ambiente focado de aprendizagem, com reprodução de vídeos, material de leitura e controle individual de aulas concluídas.
- **Certificação Digital Automática**:
  - Emissão de certificados ao concluir 100% da carga horária e módulos.
  - Código hash exclusivo de validação para verificação pública de autenticidade.
- **Fórum de Dúvidas**: Espaço interativo organizado por categorias e cursos, permitindo criação de tópicos, respostas e suporte entre alunos e instrutores.
- **Avaliações**: Sistema de classificação por estrelas e comentários sobre a qualidade de cada curso.
- **Painel do Estudante**: Gestão de dados cadastrais, visualização de progresso e download de certificados emitidos.

### 🌐 2. Módulo Bilíngue (Tradutor Wai Wai ↔ Português)
- Dicionário terminológico integrado Português ↔ Língua Indígena Wai Wai (`tradutor/waiwai_portugues.json` e `tradutor/pt.json`).
- Tradução de vocabulário básico e técnico de informática para garantir acessibilidade e preservação da cultura e língua nativa.

### ⚙️ 3. Painel de Controle Administrativo
- **Course Builder**: Criação e edição estruturada de cursos, módulos, videoaulas e materiais de apoio.
- **Gestão de Alunos & Turmas**: Matrículas, acompanhamento de desempenho e histórico de acessos.
- **Biblioteca de Mídia**: Upload e gerenciamento centralizado de imagens, documentos e mídias visuais com seletor unificado (*Media Picker*).
- **Gestão de Notícias & Blog**: Publicação de notícias institucionais, uploads de fotos e integração com a página inicial.
- **Moderação do Fórum & Suporte**: Moderação de discussões, atendimento a mensagens de contato e solicitações de suporte.
- **Gestão da Equipe & Parceiros**: Cadastro de membros do projeto, professores/instrutores e instituições parceiras.
- **Auditoria & Segurança**: Rastreamento completo de atividades sensíveis através da tabela `activity_logs`.
- **Controle de Permissões**: Perfis granulares de acesso (`superadmin` e `editor`).

### 📰 4. Portal Institucional & CMS
- Seção Hero responsiva e configurável.
- Apresentação institucional da equipe, histórico e missão do projeto PUXIRUM na UFOPA.
- Galeria multimídia de oficinas, cursos presenciais e ações nas aldeias e comunidades.
- Mural de depoimentos reais de alunos e lideranças comunitárias.
- Canal de transparência, privacidade e formulário de contato direto.

---

## 🏗️ Arquitetura e Tecnologias

- **Backend**: PHP 8.x (Arquitetura modular em camadas, PDO robusto, helpers utilitários e serviços de autenticação).
- **Banco de Dados**: MySQL 8.0 / MariaDB 10.x:
  - Mecanismo InnoDB com suporte a chaves estrangeiras.
  - Codificação `utf8mb4` com collation `utf8mb4_unicode_ci` (suporte total a caracteres especiais e emojis).
  - 25 tabelas distribuídas em 7 domínios de negócio.
- **Frontend**: HTML5 semântico, CSS3 moderno (Grid/Flexbox responsivo) e JavaScript Vanilla sem dependências pesadas externas.
- **Servidor Web**: Apache com suporte a `mod_rewrite` e regras de segurança via `.htaccess`.

---

## 🔒 Diretrizes de Segurança Aplicadas

O projeto passou por auditoria e correções alinhadas às recomendações da **OWASP Top 10**:

- **SQL Injection**: Uso estrito de PDO com Prepared Statements e emulação desativada (`PDO::ATTR_EMULATE_PREPARES => false`).
- **CSRF (Cross-Site Request Forgery)**: Mecanismo de verificação com tokens em todos os formulários e ações destrutivas (deleção, reabertura, encerramento de turmas e upload de avatar).
- **XSS (Cross-Site Scripting)**: Sanitização contínua de entradas e escapes apropriados na camada de visualização (`htmlspecialchars` e `json_encode`).
- **Autenticação e Senhas**: Hashing seguro com algoritmo `bcrypt` via API nativa do PHP (`password_hash` e `password_verify`), com suporte a senhas temporárias expiráveis.
- **Proteção de Sessão**: Flags `HttpOnly`, `SameSite=Lax`, `use_strict_mode` e detecção automática de HTTPS para ativação do atributo `Secure`.
- **Controle de Acesso Web**: Bloqueio de acesso direto a diretórios de banco (`storage/database-schema/`), logs (`storage/logs/`), configurações e backups via diretivas `.htaccess` (`Require all denied`).

---

## 📂 Estrutura de Diretórios

```
.
├── admin/                      # Painel de Administração
│   ├── actions/                # Endpoints de ações administrativas (deleção, upload, reordenação)
│   ├── assets/                 # Estilos (CSS) e scripts (JS) do painel
│   ├── includes/               # Cabeçalhos, rodapés e componentes administrativos (sidebar, media-picker)
│   ├── noticias/               # Módulo administrativo específico de notícias
│   ├── pages/                  # Telas de gestão (cursos, turmas, alunos, fórum, logs, mídias, etc.)
│   └── index.php / login.php   # Entrada e autenticação administrativa
├── config/                     # Configurações do Sistema
│   ├── app.php                 # Configurações gerais da aplicação (URLs, limites de upload, sessões)
│   ├── database.php            # Conexão PDO com o MySQL (detecção local vs produção)
│   └── config.example.php      # Modelo de configuração para novos ambientes
├── docs/                       # Documentação Técnica Completa
│   ├── DEPLOY_HOSTINGER.md     # Guia prático de implantação em produção
│   ├── levantamento-requisitos.md # Especificação completa de requisitos de software (SRS)
│   ├── modelo-entidade-relacionamento.md # Modelo Conceitual e Lógico do Banco (DER)
│   └── relatorio-seguranca.md  # Relatório executivo de testes de invasão e correções OWASP
├── imagens/                    # Repositório de imagens e mídias estáticas do portal
├── includes/                   # Núcleo da Aplicação
│   ├── classes/                # Classes utilitárias (Auth, etc.)
│   ├── auth.php                # Funções de controle de sessão e login de usuários/alunos
│   ├── helpers.php             # Funções auxiliares (segurança, formatação, renderização, tokens CSRF)
│   └── header.php / footer.php # Layout base das páginas públicas
├── public/                     # Área Pública e Portal do Aluno
│   ├── actions/                # Ações de alunos (conclusão de aula, matrícula, avaliação, upload de avatar)
│   ├── assets/                 # Folhas de estilo, scripts e pasta de uploads
│   └── pages/                  # Páginas do portal: aluno, auth, fórum, cursos, notícias, etc.
├── storage/                    # Armazenamento Interno
│   ├── backups/                # Backups de arquivos e dados
│   ├── database-schema/        # Schemas e scripts SQL incrementais de migração
│   └── logs/                   # Logs de erro da aplicação (error.log)
├── tradutor/                   # Bases de Dados do Tradutor
│   ├── pt.json                 # Vocabulário em Português
│   └── waiwai_portugues.json   # Dicionário Wai Wai ↔ Português
├── .htaccess                   # Regras de reescrita Apache e segurança da raiz
├── db.sql                      # Dump completo do banco de dados (estrutura e dados iniciais)
├── remote_migration.sql        # Script de migração para sincronização de esquema remoto
└── index.php                   # Ponto de entrada (Home Page) do Portal Puxirum
```

---

## 💻 Como Rodar Localmente (Ambiente XAMPP)

### Pré-requisitos
- **PHP** 8.0 ou superior (com extensões `pdo_mysql`, `mbstring`, `gd`, `fileinfo`).
- **MySQL** 8.0 ou **MariaDB** 10.4+.
- **Apache** com módulo `mod_rewrite` ativado.

### Instalação Passo a Passo

1. **Clonar o repositório** dentro da pasta `htdocs` do seu servidor Apache:
   ```bash
   git clone <URL_DO_REPOSITORIO> C:/xampp/htdocs
   ```

2. **Configurar o Banco de Dados**:
   - Abra o phpMyAdmin (`http://localhost/phpmyadmin/`) ou seu cliente SQL preferido.
   - Crie a base de dados:
     ```sql
     CREATE DATABASE puxirum_v2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
     ```
   - Importe o arquivo `db.sql` na base criada:
     ```bash
     mysql -u root -p puxirum_v2 < db.sql
     ```

3. **Verificar Configurações**:
   - O arquivo `config/database.php` detecta automaticamente o ambiente local (`localhost` ou caminho contendo `/xampp/`) e se conecta com o usuário padrão `root` e senha vazia no banco `puxirum_v2`.
   - Se os seus parâmetros locais forem diferentes, ajuste as constantes em `config/database.php`.

4. **Acessar a Aplicação**:
   - **Portal Público / Aluno**: [http://localhost/](http://localhost/)
   - **Painel Administrativo**: [http://localhost/admin/login.php](http://localhost/admin/login.php)

---

## 🌐 Deploy em Produção (Hostinger ou Servidor cPanel/Apache)

1. Faça o upload do conteúdo do projeto para o diretório raiz web (`public_html/`).
2. No painel de hospedagem, crie o banco de dados MySQL e o respectivo usuário com privilégios completos.
3. Importe o arquivo `db.sql` ou `storage/database-schema/schema.sql` via phpMyAdmin.
4. Ajuste as credenciais no bloco de produção do arquivo `config/database.php`.
5. Garanta que o certificado SSL esteja ativado e que o redirecionamento para HTTPS esteja forçado.
6. Detalhes adicionais podem ser consultados no documento [`docs/DEPLOY_HOSTINGER.md`](file:///C:/xampp/htdocs/docs/DEPLOY_HOSTINGER.md).

---

## 📚 Documentação Técnica de Referência

Consulte os manuais detalhados presentes na pasta `docs/`:
- **[Levantamento de Requisitos (SRS)](file:///C:/xampp/htdocs/docs/levantamento-requisitos.md)**: Especificação completa de regras de negócio, casos de uso e requisitos funcionais.
- **[Modelo Entidade-Relacionamento (DER)](file:///C:/xampp/htdocs/docs/modelo-entidade-relacionamento.md)**: Descrição textual do banco de dados, dicionário das 25 tabelas, tipos de dados e relacionamentos.
- **[Relatório de Segurança OWASP](file:///C:/xampp/htdocs/docs/relatorio-seguranca.md)**: Mapeamento de vulnerabilidades analisadas e matriz de correções implementadas.
- **[Manual de Implantação](file:///C:/xampp/htdocs/docs/DEPLOY_HOSTINGER.md)**: Guia de deploy em ambiente de produção Hostinger.

---

## 🏛️ Créditos e Realização

- **Instituição:** Universidade Federal do Oeste do Pará (UFOPA) — Campus Oriximiná
- **Projeto:** Projeto de Extensão PUXIRUM da TI
- **Comunidades Atendidas:** Povos Indígenas (Wai Wai) e Populações Ribeirinhas e Quilombolas do Oeste do Pará
