# Instalar o GIC numa máquina Windows

Este guia instala uma cópia local de desenvolvimento do GIC a partir do branch `main`. Usa o PowerShell para preparar o WSL, o terminal **Ubuntu** para correr os comandos do projeto e o navegador do Windows para abrir o GIC. [README do projeto](https://github.com/Projectz2501/gic/blob/main/README.md)

## Antes de começar

- Uma máquina Windows compatível com o Docker Desktop, com virtualização disponível e permissões de administrador para instalar o software. [Requisitos do Docker Desktop](https://docs.docker.com/desktop/setup/install/windows-install/)
- Ligação à Internet para descarregar o projeto, as imagens Docker e as dependências.
- Uma conta GitHub com acesso ao repositório privado. Aceita o convite, caso esteja pendente, e confirma que consegues abrir a página do projeto com essa conta. [Repositório GIC](https://github.com/Projectz2501/gic)

## 1. Instalar o Ubuntu no WSL 2

Se o Ubuntu ainda não estiver instalado, abre o **PowerShell do Windows como administrador**, corre este comando e reinicia se for pedido.

```powershell
wsl --install -d Ubuntu
```

Abre **Ubuntu** no menu Iniciar e cria o teu utilizador e palavra-passe de Linux. Depois, no **PowerShell**, confirma que o Ubuntu aparece com a versão `2`.

```powershell
wsl --list --verbose
```

Se aparecer com a versão `1`, corre `wsl --set-version Ubuntu 2` no PowerShell. Usa o nome da distribuição que surgiu na lista, se for diferente de `Ubuntu`. [Guia de instalação do WSL](https://learn.microsoft.com/pt-pt/windows/wsl/install)

## 2. Instalar e abrir o Docker Desktop

No **Windows**, instala o **Docker Desktop** e deixa-o aberto. Em **Settings → General**, confirma que o motor WSL 2 está ativo. Em **Settings → Resources → WSL Integration**, ativa o **Ubuntu** e aplica a alteração. Usa o modo de contentores Linux. O Docker Desktop fornece o Docker à distribuição Ubuntu. [Instalador do Docker Desktop](https://docs.docker.com/desktop/setup/install/windows-install/) · [Integração com WSL](https://docs.docker.com/desktop/features/wsl/)

## 3. Preparar o terminal e entrar no GitHub

Abre o terminal **Ubuntu** a partir do menu Iniciar e corre os comandos abaixo.

```bash
sudo apt update
sudo apt install -y git gh openssl curl
docker version
docker compose version
```

Confirma que `docker version` mostra **Client** e **Server**. Se não mostrar **Server**, confirma que o Docker Desktop está aberto e revê a integração do passo 2.

Ainda no Ubuntu, autentica-te no GitHub. Abre o endereço indicado pelo terminal no navegador do Windows, introduz o código apresentado e autoriza a conta que tem acesso ao projeto. O segundo comando configura o Git para usar essa sessão. [Autenticação com GitHub CLI](https://cli.github.com/manual/gh_auth_login) · [Configuração do Git](https://cli.github.com/manual/gh_auth_setup-git)

```bash
gh auth login --hostname github.com --git-protocol https --web
gh auth setup-git --hostname github.com
```

## 4. Descarregar o projeto e correr o setup

No terminal **Ubuntu**, corre estes comandos com o teu utilizador normal.

```bash
mkdir -p ~/projects
cd ~/projects
git clone --branch main https://github.com/Projectz2501/gic.git gic
cd gic
bash scripts/setup.sh
```

Guarda o projeto em `~/projects/gic`, no sistema de ficheiros do Ubuntu. Corre o setup sem `sudo`. Na primeira execução, o script pode demorar alguns minutos. Cria o ficheiro `.env` com as credenciais locais do MySQL, instala as dependências, arranca o GIC e o MySQL e executa as migrações. PHP, Composer e MySQL correm nos contentores. Aguarda pela mensagem `GIC is ready`. [Script de setup](https://github.com/Projectz2501/gic/blob/main/scripts/setup.sh)

## 5. Abrir o GIC

No **navegador do Windows**, abre estes endereços.

- **GIC** — [http://localhost:8080/](http://localhost:8080/)
- **Verificação da base de dados** — [http://localhost:8080/health](http://localhost:8080/health). Deve indicar `"status": "ok"` e `"database": "connected"`.

Para entrar na área de administração de uma instalação nova, cria as contas de demonstração. Corre o comando no **Ubuntu**, dentro de `~/projects/gic`, depois de o setup terminar.

```bash
docker compose exec --user www-data app php spark db:seed DemoAdministrators
```

O comando requer uma tabela de utilizadores vazia. Cria `demo-admin` e `demo-admin-2` e mostra as palavras-passe uma vez no terminal. Guarda-as num local seguro. No GIC, usa a opção de início de sessão na barra lateral.

Uma instalação nova tem a sua própria base de dados. Se precisares dos dados ou dos ficheiros carregados noutra máquina, segue o procedimento de cópia de segurança e restauro. [Guia de backup e restauro](https://github.com/Projectz2501/gic/blob/bd10c28e74fc9ce93f201fecc3b2b828b44ad393/README.md#L236)

## Abrir o phpMyAdmin (opcional)

No `main` publicado, o phpMyAdmin arranca com um comando separado. Corre-o no **Ubuntu**, dentro de `~/projects/gic`, depois do setup.

```bash
docker compose -f compose.yaml -f compose.override.yaml -f compose.phpmyadmin.yaml up -d --wait phpmyadmin
```

Abre o phpMyAdmin no navegador do Windows. Usa os valores de `DB_USERNAME` e `DB_PASSWORD` do ficheiro `~/projects/gic/.env`. São as credenciais do MySQL. [http://localhost:8082/](http://localhost:8082/)

## Atualizar uma instalação existente

No terminal **Ubuntu**, entra na pasta do projeto e atualiza o branch `main`.

```bash
cd ~/projects/gic
git pull --ff-only origin main
bash scripts/setup.sh
```

O setup reutiliza o `.env` e o volume local do MySQL e aplica as migrações pendentes.
