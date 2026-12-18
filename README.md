# AutoPlayer Control

Aplicação PHP para hospedar VSLs, gerar URLs públicas de player/vídeo e acompanhar o progresso da audiência. O banco MySQL pode ficar na Hostinger; credenciais são configuradas no servidor e não devem ser publicadas no GitHub.

## Requisitos

- PHP 8.1 ou superior
- PDO SQLite para testes locais
- PDO MySQL para Hostinger
- Apache com mod_rewrite ou configuracao equivalente

## Teste local

Na pasta do projeto, execute:

```powershell
php -S 127.0.0.1:8080 -t public public/index.php
```

Sem `DB_DSN`, o projeto usa SQLite local e a senha inicial é `admin`.

## Implantacao na Hostinger

1. Publique o repositório em uma pasta da hospedagem. Aponte o document root do domínio/subdomínio para a pasta `public` do projeto. Se não puder alterar o document root, o `.htaccess` e o `index.php` na raiz encaminham as rotas e arquivos estáticos para `public`.
2. Crie ou selecione o banco MySQL na Hostinger e anote o host, nome do banco e usuário no painel. Não compartilhe nem comite a senha.
3. Configure as variáveis de ambiente no painel da hospedagem (preferível), ou crie um `.env` na raiz do projeto, com `APP_PASSWORD`, `APP_KEY`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USERNAME` e `DB_PASSWORD`. Use `.env.example` como modelo. Para um site no mesmo plano Hostinger, utilize `localhost` como `DB_HOST` e os nomes completos de banco e usuário exibidos no painel.
4. Defina uma senha de painel forte e um `APP_KEY` aleatório e longo. O `.gitignore` exclui `.env`, arquivos SQLite e vídeos enviados.
5. Habilite HTTPS e mod_rewrite. Configure `upload_max_filesize` e `post_max_size` para os limites desejados (o formulário limita o vídeo a 500 MB).
6. Acesse o domínio/subdomínio e entre com a senha definida em `APP_PASSWORD`. As tabelas são criadas automaticamente no primeiro acesso.

Depois de criar uma campanha, copie a URL pública correspondente e configure-a no campo de URL de VSL da Cakto. Não inclua credenciais do banco no repositório.
