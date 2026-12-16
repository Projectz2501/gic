# GIC: setup guide

Prepared on 31 October 2026 for Windows with Ubuntu on WSL 2. Run the project commands in Ubuntu, not in Windows PowerShell. Linux users can start at step 3; macOS users can use Docker Desktop and adapt the package-installation step.

This starter supplies Docker configuration and initialization tools. The first setup downloads CodeIgniter 4.7.5 and Bootstrap 5.3.8; it needs an internet connection. It uses PHP 8.5.12 with Apache, MySQL 8.4.13 LTS and Composer 2.11.1. The initial Composer resolution creates composer.lock. Commit the generated application and lock file before cloning onto another machine.

1. **Prepare WSL 2.**

   Open Windows PowerShell. Check existing distributions:

   ```powershell
   wsl --list --verbose
   ```

   If Ubuntu is absent, open PowerShell as administrator and run:

   ```powershell
   wsl --install -d Ubuntu
   ```

   Restart Windows if requested. Open Ubuntu from the Start menu and complete creation of your Linux user and password. Use this normal user for the project.

   In PowerShell, update WSL and check that Ubuntu shows version 2:

   ```powershell
   wsl --update
   wsl --list --verbose
   ```

   If an existing Ubuntu distribution shows version 1, use its exact distribution name:

   ```powershell
   wsl --set-version Ubuntu 2
   ```

2. **Enable Docker Desktop integration.**

   Install or open Docker Desktop for Windows. Select Linux containers. In Settings, enable the WSL 2 engine if that option is shown. Under Resources > WSL Integration, enable Ubuntu and apply the changes. Keep Docker Desktop running.

   Do not install a second Docker Engine inside Ubuntu when using this Desktop integration.

   In the Ubuntu terminal, verify:

   ```bash
   docker version
   docker compose version
   docker run --rm hello-world
   ```

   docker version should show both Client and Server. If the server is unavailable, resolve Docker Desktop/WSL integration before continuing. Official instructions: [Docker Desktop for Windows](https://docs.docker.com/desktop/setup/install/windows-install/) and [WSL integration](https://docs.docker.com/desktop/features/wsl/).

3. **Prepare your Ubuntu tools and workspace.**

   ```bash
   sudo apt update
   sudo apt install -y git unzip openssl curl
   mkdir -p ~/projects
   ```

   Keep the repository under ~/projects, inside the Linux filesystem. This provides better bind-mount performance than /mnt/c. See [Docker's WSL best practices](https://docs.docker.com/desktop/features/wsl/best-practices/).

4. **Extract this starter.**

   Save gic-starter.zip in your Windows Downloads folder. In Ubuntu, replace YOUR_WINDOWS_USERNAME with the Windows folder name:

   ```bash
   unzip /mnt/c/Users/YOUR_WINDOWS_USERNAME/Downloads/gic-starter.zip -d ~/projects
   cd ~/projects/gic
   ls -a
   ```

   You should see compose.yaml, compose.override.yaml, docker/, scripts/ and .env.example. Extract into a new folder; do not merge it into an existing application.

5. **Create and start GIC.**

   From ~/projects/gic:

   ```bash
   bash scripts/setup.sh
   ```

   Run without sudo. The first build takes several minutes. This command:

   - Creates a local .env with generated, different MySQL user and root passwords.
   - Records your Linux user/group IDs so generated files remain editable by your user.
   - Builds PHP/Apache with intl, mbstring, mysqli and zip, and installs Composer in the development image.
   - Creates the official CodeIgniter app starter in src/, fixes the framework dependency to 4.7.5 and resolves the first composer.lock.
   - Copies the starter home page and a database health endpoint into the fresh application.
   - Downloads the pinned Bootstrap CSS, JS bundle and license. CSS/JS are checked against the integrity hashes in Bootstrap's official documentation.
   - Starts MySQL and Apache, waits for their health checks and runs migrations.

   On an already initialized clone, the same script preserves application files and uses composer install with the committed lock file. It does not reapply the sample pages. Initialization uses a temporary .gic-initializing marker to allow a failed first setup to be resumed; it is removed after a successful setup.

   The source in starter/ is used only during initial scaffolding. After setup, edit src/app/, not starter/app/.

6. **Verify the result.**

   ```bash
   docker compose ps
   curl --fail http://localhost:8080/health
   ```

   app and db should be healthy. The health response should be:

   ```json
   {"status":"ok","database":"connected"}
   ```

   Open http://localhost:8080 in your browser. You should see the GIC page. Click Next steps to confirm Bootstrap's JavaScript works. The database check confirms Apache routing, PHP, CodeIgniter environment configuration and MySQL connectivity.

   The database uses the Compose hostname db and internal port 3306. It has no published host port. Apache serves src/public/ only.

   There is no need to create src/.env: Docker passes CodeIgniter settings from the root .env. The environment variable names use underscore separators supported by CodeIgniter, avoiding dotted names in shell environments. See [CodeIgniter configuration](https://codeigniter4.github.io/CodeIgniter4/general/configuration.html).

7. **Initialize Git and make the first commit.**

   Replace the example identity with your own:

   ```bash
   git init -b main
   git config user.name "Your Name"
   git config user.email "your-email@example.com"
   git status --short
   git add .
   git diff --cached --name-only
   ```

   Review the staged filenames. They should include src/composer.lock, the application source and Bootstrap assets. They should exclude .env, src/vendor/, src/writable/ and backups/.

   ```bash
   git ls-files --error-unmatch src/composer.lock
   git check-ignore .env src/vendor/autoload.php src/writable/logs/example.log
   git commit -m "Initialize GIC with CodeIgniter and Docker"
   git tag v0.1.0
   ```

   Create an empty repository in GitHub, GitLab or your preferred Git host. Do not initialize that remote with another README. Copy the remote URL and replace the placeholder:

   ```bash
   git remote add origin YOUR_REPOSITORY_URL
   git push -u origin main
   git push origin v0.1.0
   ```

   Authenticate using your Git host's supported HTTPS or SSH method. Never put an access token in a committed file or remote URL.

8. **Use the project day to day.**

   Start and inspect the containers:

   ```bash
   cd ~/projects/gic
   docker compose up -d --wait
   docker compose logs -f app
   ```

   Ctrl+C leaves the log display; it does not stop the containers. Edit src/app/ and src/public/. The development bind mount makes changes available immediately. Git runs in your Linux working copy, outside the containers.

   Use a short branch for each feature:

   ```bash
   git switch -c feat/customer-management
   # Edit application files.
   git add src/app src/public
   git commit -m "Add customer management"
   git push -u origin feat/customer-management
   ```

   After review, merge into main using your Git host. To stop the project while preserving its database volume:

   ```bash
   docker compose down
   ```

   Avoid adding --volumes or -v to down unless you intend to delete database data.

9. **Start GIC on another machine.**

   Install Git and Docker there. On Windows, repeat the WSL integration steps. In its Linux/WSL terminal:

   ```bash
   mkdir -p ~/projects
   cd ~/projects
   git clone YOUR_REPOSITORY_URL gic
   cd gic
   bash scripts/setup.sh
   ```

   This creates new local passwords and a new, empty database, then applies the committed migrations. It installs the same PHP dependencies from composer.lock. It does not copy existing business data or uploads. Use step 11 when moving data too.

   To run two independent copies on one machine, set different COMPOSE_PROJECT_NAME and APP_PORT values in their .env files before starting them. Update APP_BASE_URL to match the port. The project name determines their separate named volumes.

10. **Manage dependencies and database changes.**

    Run Composer and CodeIgniter commands inside app so they use the project's PHP version and extensions:

    ```bash
    docker compose exec --user www-data app php spark make:migration CreateCustomers
    # Implement up() and down() in the generated migration.
    docker compose exec --user www-data app php spark migrate --all
    docker compose exec --user www-data app php spark migrate:status
    ```

    Commit the migration with the feature that needs it. On another machine, run migrate --all after pulling those changes. See [CodeIgniter migrations](https://codeigniter4.github.io/CodeIgniter4/dbmgmt/migration.html).

    The baseline migration creates the schema from the GIC Workbench model. For a fresh development database, create two test accounts after applying the migration.

    ```bash
    docker compose exec --user www-data app php spark db:seed DemoAdministrators
    ```

    The seeder prints generated passwords once and requires an empty user table. The `demo-admin` and `demo-admin-2` accounts have the `ADMINISTRATOR` role with the `DASHBOARD_VIEW` resource. The public page is `/`. Sign in from the sidebar to reach `/dashboard`.

    The demo seeder registers the User, Role, and Masterdata grants and inserts the initial content and report types on a fresh database. For an existing installation with an active administrator, run these seeders to register the grants and insert missing Masterdata values.

     ```bash
     docker compose exec --user www-data app php spark db:seed UserAdministration
     docker compose exec --user www-data app php spark db:seed Masterdata
     ```

    The **Users** menu opens `/users/list` for administrators. Users can sign in when their status is Active. Delete marks the account as Deleted and keeps its audit history. New and changed passwords use the hashing policy in `src/app/Config/User.php` and PHP generates a salt for every hash. Leave the password field empty when editing a user to keep their existing password.

    The **Roles** menu opens `/roles/list` for administrators. Use the **Resources** tab to assign permissions grouped by module. Deleted roles keep their resource assignments and user references. Inactive and deleted roles stop granting access. The built-in administrator retains its name, active status, and User and Role management permissions.

    For an intentional PHP dependency update:

    ```bash
    docker compose exec --user www-data app composer update PACKAGE_NAME --with-all-dependencies
    git add src/composer.json src/composer.lock
    ```

    Replace PACKAGE_NAME with the package you are updating. The framework is fixed to 4.7.5; changing it requires composer require codeigniter4/framework:NEW_VERSION. Review release notes and verify the application before committing updates. Other machines should run composer install after pulling the new lock file, rather than resolving updates independently.

    Image versions live in .env.example and the Dockerfile/Compose defaults. Update and commit those defaults deliberately, then adjust each machine's ignored .env. Exact version tags keep the software version consistent; tags and Debian package repositories can still change. For byte-identical deployment, pin base images by digest and distribute the same built application image from a registry.

11. **Back up and move existing data.**

    From the development project on the original machine:

    ```bash
    bash scripts/backup.sh
    tar -czf backups/gic-uploads.tar.gz -C src/writable uploads
    ```

    Copy the generated SQL file and uploads archive to a separate location or the other machine. Keep them outside Git. The MySQL volume remains local to its Docker host; it does not travel with a clone.

    For a data move, first start the new machine using step 9. Put the backup files in its backups/ folder. Restore into the new project's empty database, replacing the sample SQL filename:

    ```bash
    docker compose stop app
    docker compose exec -T db sh -c \
      'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysql --user=root "$MYSQL_DATABASE"' \
      < backups/YOUR_DATABASE_BACKUP.sql
    tar -xzf backups/gic-uploads.tar.gz -C src/writable
    docker compose start app
    docker compose exec --user www-data app php spark migrate --all
    curl --fail http://localhost:8080/health
    ```

    Restore changes the target database and replaces matching upload files. Choose the target project carefully. If users are actively changing the application, pause writes while taking the SQL and upload backups so both represent the same state. Test restoration regularly.

12. **Build and try the production configuration.**

    Complete initial setup first, commit the generated source and composer.lock, and start from the desired Git release. These commands create a separate local production-mode instance on port 8081 with its own database:

    ```bash
    bash scripts/create-env.sh .env.production .env.production.example
    docker compose --env-file .env.production \
      -f compose.yaml -f compose.production.yaml config --quiet
    docker compose --env-file .env.production \
      -f compose.yaml -f compose.production.yaml build app
    docker compose --env-file .env.production \
      -f compose.yaml -f compose.production.yaml up -d --wait --wait-timeout 240
    docker compose --env-file .env.production \
      -f compose.yaml -f compose.production.yaml exec --user www-data app php spark migrate --all
    ```

    Open http://localhost:8081 and http://localhost:8081/health. This instance has no source bind mount: its code and production dependencies are included in the application image. Composer is absent from the final runtime image. MySQL and writable/ use persistent named volumes. The development instance's database is not automatically transferred.

    The explicit -f options are essential: they exclude compose.override.yaml, which supplies development mounts and settings. Continue using the same --env-file and -f options for production logs, backups, migrations and stop commands. The backup helper in step 11 targets development; for production, prefix its docker compose command with these production options.

    For a public server, use a Linux host with Docker Engine and the Compose plugin, configure a domain and HTTPS reverse proxy, set APP_BASE_URL to the public HTTPS URL, and configure CodeIgniter's trusted proxy settings for that proxy. The provided HTTP binding is deliberately on 127.0.0.1, ready for a proxy on the host. HTTPS termination, proxy trust, scheduled backups and business-specific application security need configuration for the actual hosting environment.

    For routine releases, build and tag an image from a committed Git release, push it to an image registry and deploy that image. Run migrations as a deliberate deployment step. Keep uploaded files in writable/uploads/ or another explicitly persistent storage location.

**Troubleshooting**

- Docker daemon unavailable: open Docker Desktop, confirm Linux container mode and enable Ubuntu integration.
- Address already in use: change APP_PORT and APP_BASE_URL in .env, then run docker compose up -d.
- Permission denied in src/: confirm LOCAL_UID and LOCAL_GID match id -u and id -g. Rebuild app after changing them. Avoid running setup or Git with sudo.
- Container unhealthy: use docker compose ps, docker compose logs --tail=100 db and docker compose logs --tail=100 app. Read src/writable/logs/ for application errors. Then rerun setup after resolving the cause.
- Password changed in .env after MySQL was initialized: MySQL initialization variables only create credentials for a fresh data directory. Restore the matching configuration, or change credentials in MySQL and then update .env. Do not delete a populated volume to solve a credential mismatch. See the [official MySQL image documentation](https://hub.docker.com/_/mysql).
- CLI Composer command needed: use docker compose exec --user www-data app composer COMMAND. While app is stopped, use docker compose run --rm --no-deps --user www-data app composer COMMAND.

**Configuration references**

- [Official PHP image tags and extension installation](https://github.com/docker-library/docs/blob/master/php/README.md).
- [Official MySQL image tags, initialization and persistence](https://hub.docker.com/_/mysql).
- [CodeIgniter Composer installation](https://codeigniter4.github.io/CodeIgniter4/installation/installing_composer.html).
- [Bootstrap 5.3.8 and integrity hashes](https://getbootstrap.com/docs/5.3/getting-started/introduction/).
- [Composer lock files](https://getcomposer.org/doc/01-basic-usage.md).
- [Compose startup health checks](https://docs.docker.com/compose/how-tos/startup-order/).

**Validation of this starter**

The development and production Compose configurations were parsed and inspected with Docker Compose. The application build target, environment mode, mount types, database health check, unpublished MySQL port and secret exclusions were checked. A live image build, dependency download and HTTP/database startup could not be run from the authoring session because access to the Docker engine was unavailable. Steps 5 and 6 provide the runtime verification on your machine.

## Select2 in views

Add `<?= $this->select2() ?>` to an existing select in a view that uses `gic/layout`. Pass a translated placeholder when needed. For a single-select placeholder, include an empty-value option.

```php
<select id="user-role" name="role_id" class="form-select" <?= $this->select2(lang('Users.chooseRole')) ?>>
    <option value=""><?= esc(lang('Users.chooseRole')) ?></option>
    <!-- Render the controller-supplied role options here. -->
</select>
```

The layout loads the local Select2 4.2.0 and jQuery 4.1.0 assets once on pages that use the trait. Standard Select2 `data-*` options can go directly on the select.

## Content and versions

The library is at `/content/list`. The content archive at `/archive/list` shows active content from all authors, including every version regardless of its status. On an existing installation with an active administrator, apply the migration after updating the application.

```bash
docker compose exec --user www-data app php spark migrate --all
```

Assign `ARCHIVIST` in **Users → Edit**. The role includes dashboard access and the following archive permissions. Adjust these individually under **Roles → Edit → Resources**.

| Action | Permission | Archivist default |
| --- | --- | --- |
| List active content | `ARCHIVE_LIST` | Yes |
| View content details | `ARCHIVE_VIEW` | Yes |
| List all versions | `ARCHIVE_VERSION_LIST` | Yes |
| View and preview a version | `ARCHIVE_VERSION_VIEW` | Yes |
| Download a file | `ARCHIVE_VERSION_DOWNLOAD` | No |
| Add a version | `ARCHIVE_VERSION_ADD` | Yes |
| Create a revision from a version | `ARCHIVE_VERSION_EDIT` | Yes |

Creating content saves an active header and its first submitted version together. Adding a version, revising a version or editing the content in a way that creates a version archives every pending submission for that content in the same transaction. The new version enters review. Previously approved versions remain available to linked articles. Versions archived before approval cannot be published. Existing article links stay on their original versions.

Changing the header type requires a new payload. Media is stored as Base64 in the version row. The upload limit is 10 MB. Library playback and downloads use the version's view permission. In the archive, the download permission controls the download action and endpoint. Browsers still receive the media bytes for inline previews.

## AI analysis in content reviews

GIC ships the runtime and model files in `src/public/assets/vendor/ai-detection/`. The browser loads them on demand and runs inference locally with [ONNX Runtime Web](https://github.com/microsoft/onnxruntime). Maintainers can verify or restore these files using `bash scripts/install-ai-detection-assets.sh`, which checks the pinned SHA-256 hashes.

The **Analyse for AI** button appears on image, audio and video versions in the review and report queues. The protected media endpoint decodes the Base64 payload. [Sieve v0.14](https://github.com/Phineas1500/sieve-ai-image-detector/tree/v0.14.0) scores the image centre and eight overlapping crops. The gauge shows the centre score and the grid shows all nine scores in image order. For video, the gauge averages up to 12 sampled frames. For audio, [Silero VAD](https://github.com/snakers4/silero-vad) checks up to 12 three-second samples for speech and the gauge averages [RawNetLite](https://github.com/adipiz99/rawnetlite) scores for samples containing enough speech.

The display uses green below 35%, amber from 35% and red from 65% on the rounded score. These bands describe signal strength. The reviewer can inspect the strongest region or timestamp before deciding whether to approve or reject the content.
