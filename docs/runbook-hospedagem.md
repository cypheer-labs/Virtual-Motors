# Runbook de hospedagem — Virtual Motors

Guia curto para manter o site no ar sem manutenção recorrente. O projeto é
acadêmico e demonstrativo: catálogo, preços e pedidos são fictícios, sem
vendas ou pagamentos reais. Nada aqui exige rotina semanal; são conferências
pontuais, feitas quando algo mudar ou sair do ar.

## O que conferir na hospedagem

- **Versão do PHP**: o repositório testa com PHP 8.2 (workflow `php-ci.yml`) e
  o `composer.json` não fixa uma versão. A versão exata do servidor **não está
  visível no repositório nem no site público** — confirmar no painel da
  hospedagem (geralmente em "Versão do PHP" / "PHP Configuration").
  - O suporte de segurança do PHP 8.2 termina em **31 de dezembro de 2026**.
    Antes disso, trocar no painel para uma versão ainda suportada (8.3 ou
    superior) e abrir a página inicial, o login e o carrinho para confirmar
    que nada quebrou. Se o painel não oferecer versão mais nova, registrar
    aqui a versão em uso e a data da conferência.
  - Versão conferida no servidor: _preencher (ex.: 8.2.x, em AAAA-MM-DD)_.
- **HTTPS ativo** para o domínio, com redirecionamento de HTTP para HTTPS. O
  cookie de sessão só recebe a flag `Secure` sob HTTPS.
- **Pastas sensíveis negadas**: `config/`, `database/`, `dump/` e `docs/` não
  devem listar nem entregar arquivos pelo navegador (resposta 403). Conferir
  abrindo cada caminho no navegador após qualquer publicação.
- **Uploads sem execução**: a pasta `public/uploads/` guarda fotos de perfil;
  nenhum arquivo `.php` enviado para lá pode ser executado pelo servidor.
- **Configuração de produção fora do Git**: credenciais reais ficam só no
  servidor (ver `docs/deployment/ftp-sftp/README.md`); o repositório guarda
  apenas os modelos `.example`.

## Backup

- Antes de qualquer publicação, baixar uma cópia dos arquivos do servidor e
  exportar o banco de dados pelo painel da hospedagem.
- Guardar a cópia fora do servidor (computador de um integrante do grupo) com
  a data no nome, ex.: `virtual-motors-backup-AAAA-MM-DD.zip`.
- Testar a restauração ao menos uma vez em ambiente local: backup que nunca
  foi restaurado é só uma esperança, não um backup.
- Os dumps versionados no repositório são fictícios e servem só de exemplo de
  estrutura; não substituem o backup real do servidor.

## Se o site sair do ar

1. Abrir a página inicial e anotar o erro exato (tela em branco, 403, 500,
   erro de conexão com o banco).
2. Conferir no painel da hospedagem: serviço ativo, espaço em disco, versão
   do PHP selecionada e status do banco de dados.
3. Olhar os logs de erro do PHP no painel; a aplicação registra falhas de
   banco e de sincronização do carrinho com `error_log`.
4. Se a queda veio logo após uma publicação, restaurar os arquivos do backup
   anterior à publicação e conferir de novo.
5. Se o banco não conecta, conferir se as credenciais do arquivo de
   configuração de produção no servidor continuam as mesmas do painel —
   sem colar senhas em chat, issue ou commit.
6. Persistindo, abrir chamado na hospedagem com o erro exato, o horário e o
   que já foi conferido nos passos acima.

## Publicação segura (quando o grupo aprovar uma mudança)

1. Backup completo (arquivos + banco) antes de enviar qualquer arquivo.
2. Publicar a partir de uma branch revisada e aprovada pelo grupo; nunca
   editar direto no servidor.
3. Não enviar `test.php` nem utilitários isolados de teste para o servidor.
4. Depois de publicar, conferir: página inicial, login, carrinho, compra
   direta, logout e as pastas sensíveis negadas (403).
5. Registrar neste arquivo a data da publicação e a versão do PHP em uso.
