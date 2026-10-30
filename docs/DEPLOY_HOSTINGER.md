# Deploy no Hostinger — Portal Puxirum

## 1. Upload dos Arquivos

Envie **todo o conteudo** da pasta `htdocs/` para a raiz do hosting (geralmente `public_html/`) via FTP ou File Manager do hPanel.

## 2. Banco de Dados

1. **hPanel → MySQL Databases**
2. Criar database (ex: `u000000000_puxirum`)
3. Criar usuario (ex: `u000000000_user`) com senha forte
4. Vincular usuario ao database com **todos os privilegios**
5. Ir em **phpMyAdmin**, selecionar o database, importar `storage/database-schema/banco.sql`

## 3. Configuracao

1. Copiar `config.example.php` → `config/database.php`
2. Editar `config/database.php`:
   - `DB_HOST` — geralmente `localhost` na Hostinger
   - `DB_USER` — usuario criado (ex: `u000000000_user`)
   - `DB_PASS` — senha definida
   - `DB_NAME` — database criado (ex: `u000000000_puxirum`)
3. Em `config/app.php`:
   - `APP_URL` — deixe como esta (detecta automaticamente)
   - O `secure` do cookie de sessao sera ativado automaticamente se HTTPS estiver configurado

## 4. HTTPS (SSL)

1. **hPanel → SSL → Configurar**
2. Ativar SSL gratuito (Let's Encrypt)
3. Marcar "Force HTTPS" para redirecionar todo trafego

## 5. Verificacao

1. Acessar `https://seudominio.com/install.php`
2. O instalador verifica: PHP, extensoes, conexao com banco, tabelas
3. Se tudo OK, o script oferece criar as tabelas automaticamente
4. **Remover `install.php` apos a instalacao**

## 6. Primeiro Acesso

- Admin: `https://seudominio.com/admin/login.php`
- O primeiro admin deve ser inserido manualmente no banco:
  ```sql
  INSERT INTO admin_users (name, email, password, role)
  VALUES ('Admin', 'seu@email.com', '$2y$10$...hash...', 'superadmin');
  ```
  Gere o hash em: https://bcrypt-generator.com/ (use a senha desejada)

## 7. Pos-instalacao

- [ ] Remover `install.php`
- [ ] Remover `DEPLOY_HOSTINGER.md`
- [ ] Verificar se as imagens estao no diretorio `imagens/`
- [ ] Testar traducao Wai Wai
- [ ] Testar matricula em curso
- [ ] Testar geracao de certificado

## Estrutura de Diretorios (produção)

```
public_html/
├── admin/           # Painel administrativo
├── config/          # Config (protegido por .htaccess)
├── includes/        # Funcoes PHP (protegido)
├── public/          # Site publico
├── storage/         # Logs e schema (protegido)
├── tradutor/        # Dicionarios JSON
├── imagens/         # Uploads de imagens
├── index.php        # Entry point
└── .htaccess        # Rewrite rules + security headers
```
