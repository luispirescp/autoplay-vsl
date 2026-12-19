# AutoPlayer Control

Aplicação PHP para hospedar VSLs, registrar o progresso da audiência e encaminhar visitantes ao checkout Cakto. O banco MySQL pode ficar na Hostinger; credenciais são configuradas no servidor e não devem ser publicadas no GitHub.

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

O vídeo é exibido na página pública do AutoPlayer para que os eventos de reprodução sejam registrados. O botão da página leva ao checkout Cakto configurado na campanha. Não use a URL HTML do player no campo de vídeo nativo do checkout; esse campo recebe uma URL de mídia. Não inclua credenciais do banco no repositório.

Na aba **Configurações do vídeo** de cada campanha, ajuste o checkout e personalize a headline, largura, cor de destaque, bordas, sombra e aviso de áudio. É possível iniciar o vídeo mudo em loop e adicionar uma imagem (JPG, PNG ou WebP, até 5 MB); ao clicar no aviso, a VSL reinicia do zero com áudio. O player público usa controles próprios acessíveis de play/pausa, volume, progresso e tela cheia; eles substituem os controles nativos, mas não protegem o arquivo contra extração. O player pausa quando a aba fica oculta e oferece retomar do mesmo ponto. Configure o horário do CTA no formato MM:SS; 00:00 deixa o botão visível desde o início. Quando houver atraso configurado, o contador começa na reprodução real da VSL, após o clique para ouvir. Também são registrados visualização/clique do CTA, retomadas e buscas no vídeo. A imagem só aparece sobre o vídeo quando **Iniciar vídeo sem som** está ativado; a tela de configurações mostra a imagem salva mesmo quando essa opção está desativada. A prévia acompanha as alterações antes de salvar. A resolução depende de versões adicionais do arquivo e ainda não é selecionável.
