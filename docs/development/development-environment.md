---
order: 1
---

# Setup a development environment

This document will guide you on how to setup a local development environment of MicroPowerManager (MPM).

In a local development environment

- the backend is served under <http://localhost:8000>
- the frontend is served under <http://localhost:8001>

## Preamble

This guide requires a Unix-like environment.
Supported platforms include:

1. macOS: Any recent version of macOS (13 Ventura or later)
2. various Linux distributions (Ubuntu, Fedora, Debian)
3. Windows with [Windows Subsystem for Linux 2 (WSL2)](https://learn.microsoft.com/en-us/windows/wsl/install)

**For Windows users:**

- Please ensure you have WSL2 installed and properly configured before proceeding.
- Please ensure you are running Docker Desktop in WSL2 mode.
- When opening the repository in VS Code ensure to open in WSL2 mode (for example by navigating to the source code in WSL2 terminal and running `code .`)

**For all users:**

This document assumes that you have a basic understanding of how to use the command line.
You should be familiar with common Unix commands such as `cd`, `ls`, `mkdir`, and how to edit text files using a text editor like [VS Code](https://code.visualstudio.com/).
Before proceeding, ensure you can open a terminal (Terminal app on macOS, terminal emulator on Linux, or WSL2 terminal on Windows) and run basic commands.

## Pre-requisites

- A docker container runtime with [Docker Compose](https://docs.docker.com/compose/) (for example [Docker Desktop](https://www.docker.com/products/docker-desktop)).
  Make sure to configure at least 4GB of memory and 50GB disk (more doesn't hurt either) to the Docker Virtual Machine (VM).
- Working installation of [git](https://git-scm.com/)
- A Text editor (While you can use any text editor you're comfortable with, we recommend [VS Code](https://code.visualstudio.com/) for this project)

## Installation

1. `git`-clone the repository
2. Create the local Compose environment file once, from the repository root:

   ```bash
   cp .env.example .env
   openssl rand -hex 32
   ```

   Paste the generated value after `OPENPAYGO_GENERATOR_API_KEY=` in `.env` for the legacy Node generator retained during the transition.
   The Python webserver does not consume this key, and MPM does not send it to that service.
   The populated `.env` is ignored by Git; `.env.example` documents the legacy local variable.

3. Build and run all development services with `docker compose up`.
   This includes the backend, frontend, operator dashboard, scheduler, queue worker, Python OpenPAYGO webserver, legacy Node generator, MySQL, testing MySQL and Redis.
   No profile or `--env-file` argument is required.
   Backend, scheduler, and queue worker call the Python service at `http://openpaygo-python:8000` over a dedicated internal network.
   The Python service has no authentication or TLS, so it must remain on this private network without a published host port.
   The legacy Node service still requires the local API key but is not used as an automatic fallback.
4. Wait for the frontend to report `Compiled successfully`, then open <http://localhost:8001/> in a web browser.

The Python image is pinned to DockerHub manifest digest `sha256:0a3fcb49ae7c742a0b5cf716eef06814a47eb268cbac994dc7ce7a2ba56d9ecb`.
It is the `0.8.1` release image, whose release notes include merged webserver PR #49 and whose source tag is one commit ahead of the audited merge commit.
Check service status with `docker compose ps openpaygo-python` and inspect the health endpoint from inside its container with `docker compose exec openpaygo-python python -c "import urllib.request; print(urllib.request.urlopen('http://127.0.0.1:8000/health').read().decode())"`.
The upstream service accepts generation counters through `65535`; MPM blocks higher existing values without resetting them.
Provisioning requires a nonzero starting code because the upstream library derives a replacement code when given zero.

For subsequent starts, run `docker compose up` from the repository root with Docker running.
Use `docker compose up -d` to run in the background, `docker compose ps` to inspect services, and `docker compose logs --tail=30 -f frontend-dev` to follow frontend startup.
Configuration validation with `docker compose config --quiet` does not start containers or print the resolved service key.

## Seeding the database

When you run the application in development mode for the first time, it will automatically
seed the database with demo data.
This demo data tries to mimic a real-world use-case and is generally helpful when exploring MicroPowerManager's functionality or feature development.

> [!INFO]
>
> This behaviour is controlled by the environment variable `MPM_LOAD_DEMO_DATA`, see [environment variables](/installation/environment-variables.html#micropowermanager) section.
>
> If you wish to explore a vanilla MicroPowerManager instance where you can register new users and tenants from scratch, set `MPM_LOAD_DEMO_DATA` to `false`.
>
> However, for a better development flow it is generally recommended to seed the local development environment with demo data.

The amount of demo data that gets seeded can be configured with the [environment variable](/installation/environment-variables.html#micropowermanager) `MPM_DEMO_DATA_CUSTOMERS` (default `250`).
Most demo entities (for example meters, solar home systems, transactions, messages, etc...) are generated as a ratio of this number.
These ratios are defined in each seeder.

The default should be fine for most developer use cases.
However, it can be useful to generate a larger data set when exploring performance-related issues and improvements.

## Log in to the development application

Log in to the application using the following credentials:

```sh
username: demo_company_admin@example.com
password: 123123
```

The seeded admin account holds the **Owner** role, so it can access every page secured by RBAC.

## Running `artisan` commands

When working with Laravel it can be helpful to have access to Laravel's CLI tool [Artisan](https://laravel.com/docs/9.x/artisan).

To access `artisan` in MicroPowerManager development environment, run

```sh
docker exec -it -u www-data backend-dev bash
php artisan --help
```

## Reseting the Demo data

> [!WARNING]
>
> Resetting the Demo data will remove all data from the Demo tenant.
> Any changes to the Demo data (for example created users, cluster or appliances) will be lost.

If you wish reset the Demo data setup to the default setup, run:

```sh
docker exec -it -u www-data backend-dev bash
php artisan migrate-tenant:drop-demo-company
php artisan migrate:fresh --seed
```

This can be helpful if

- Your sample setup got very messy and you wish to have a clean data basis for your work
- New Demo data seeders got added in the upstream code base and you wish to run them

## Advanced development environment

The above instructions describe how to set up a simple local environment of MicroPowerManager.
This is great for exploring the project both by interacting with the app and potentially some smaller code changes.

However, if you are considering to **contribute to MicroPowerManager** code base it is recommended to set up some additional steps and tools for developer's convenience.

We describe an example set up that has proven to work well based on [VS Code](https://code.visualstudio.com/).
Configurations for a different editor will work alike.

### Direnv

Some of the steps below use [direnv](https://direnv.net/) to set environment variables per project.

- [Install direnv](https://direnv.net/#basic-installation) and hook it into your shell
- Copy `.envrc.example` to `.envrc`
- Run `direnv allow`

### Local PHP installation

For local development and editor integration it can be helpful to have a local instance of PHP.
This will allow you to run composer scripts like `larastan` without the need to use Docker.
Also, a local PHP installation is pre-requisite for MicroPowerManager plugin development.

Install the following tools

- [PHP](https://www.php.net/)
- [Composer](https://getcomposer.org/)
- [PhpRedis](https://github.com/phpredis/phpredis)

The actual steps for installation are highly dependent on your system setup.
Please refer to the individual tools documentation.

For example using `brew` on MacOS

```sh
brew install php@8.5
brew install composer
pie install phpredis/phpredis
```

Alternatively [Laravel Herd](https://herd.laravel.com/) can be used.

It is highly recommended to enable [OPcache](https://www.php.net/manual/en/book.opcache.php) for command-line PHP.
Without it, every test recompiles all config and route files, and a full test run can exceed PHP's memory limit.

- Uncomment `PHP_INI_SCAN_DIR` in `.envrc` copied from `.envrc.example`
- Run `direnv allow`
- Check with

  ```sh
  >>> php -r "phpinfo();" | grep opcache.enable_cli
  opcache.enable_cli => On => On
  ```

### Scramble PRO

MicroPowerManager uses [Scramble](https://scramble.dedoc.co/) to generate its OpenAPI documentation.
Contributors with a [Scramble PRO](https://scramble.dedoc.co/pro) license additionally get the `dedoc/scramble-pro` extension.

> [!INFO]
> It is absolutely not mandatory to own a Scramble PRO license to meanigfully develop MicroPowerManager.

Scramble PRO is a paid, license-gated package and therefore deliberately not tracked in `composer.json`/`composer.lock`.
Instead, the Composer script [`App\Utils\ScrambleProInstaller`](https://github.com/EnAccess/micropowermanager/blob/main/src/backend/app/Utils/ScrambleProInstaller.php) installs it automatically for everyone with credentials for `satis.dedoc.co`.
Without credentials the plugin silently skips and MicroPowerManager works normally without Scramble PRO.

To set it up on your machine

- Configure your license credentials once

  ```sh
  composer config --global http-basic.satis.dedoc.co <email> <license-key>
  ```

- Trigger the installation from `src/backend`

  ```sh
  composer dump-autoload
  ```

The desired version constraint is maintained under `extra.scramble-pro-installer.constraint` in [`src/backend/composer.json`](https://github.com/EnAccess/micropowermanager/blob/main/src/backend/composer.json).

### Access Docker MySQL database locally

Certain PHP tools (such as migration or seeding utilities) work more conveniently when they can connect directly to the database from your local environment, rather than from inside a Docker container.

To enable this, you can access the Docker-managed MySQL database locally.
The Docker Compose stack must still be running, but this setup allows you to run PHP commands from your local terminal, providing a smoother development experience.

- Create the file `src/backend/.env` with the following content

  ::: code-group

  ```dotenv [src/backend/.env]
  #
  # DO NOT USE THESE VALUES IN PRODUCTION
  #
  APP_KEY=base64:qq4VUCgym1gBAIH4GFWHeNNZFBiSpNM2IyLibtf6R1U=
  DB_USERNAME=root
  DB_PASSWORD=wF9zLp2qRxaS2e
  JWT_SECRET=TihQ232bmMermM8HKaLHwzRl5JSuxwqhfEAQKxRHrQqjRUwrsw1FRZhAcLkihEDU
  ```

- Run `php artisan model:show "Person\Person"` to confirm it is working.

### Linter configuration

The project uses various linters to ensure a consitent code base across the project.
The exact linter configuration can be found here: [`.github/worksflows`](https://github.com/EnAccess/micropowermanager/tree/main/.github/workflows).

Install the following linter and auto-formatter extensions

- [EditorConfig for VS Code](https://marketplace.visualstudio.com/items?itemName=EditorConfig.EditorConfig)
- [markdownlint](https://marketplace.visualstudio.com/items?itemName=DavidAnson.vscode-markdownlint)
- [PHP CS Fixer](https://marketplace.visualstudio.com/items?itemName=junstyle.php-cs-fixer)
- [PHP Intelephense](https://marketplace.visualstudio.com/items?itemName=bmewburn.vscode-intelephense-client)
- [Prettier - Code Formatter](https://marketplace.visualstudio.com/items?itemName=esbenp.prettier-vscode)
- [ESLint](https://marketplace.visualstudio.com/items?itemName=dbaeumer.vscode-eslint) (Make sure to configure `"eslint.workingDirectories": [{ "mode": "auto" }]` for the ESLint extension to work with our nested folder structure.)

### API client

We maintain a handful of API collections to interact with the backend of MPM.
You can find the collections in [`collections`](https://github.com/EnAccess/micropowermanager/tree/main/collections) folder.

> [!NOTE]
> Currently, not every API of MPM is covered by a collection.
> Contributions to increase the coverage are welcome :pray:

- Install [Bruno](https://www.usebruno.com/)

To interact with APIs that require authorisation

- Select `Local Development` as environment
- Execute the `Login` API call

![Bruno](/screenshots/bruno.png)

This will save the Authorisation Bearer token into your local variables and use them in consecutive API calls.

### SQL editor

When working with the backend part of the code an SQL editor and database manager application can be extremely helpful to visualise and explore the underlying database.

Choose your favorite SQL editor with support for MariaDB (or MySQL).
For example

- [TablePlus](https://tableplus.com/)
- [Beekeeper Studio](https://www.beekeeperstudio.io/)
- [DBeaver](https://dbeaver.io/)

And configure the following database connection

- **Database Type:** MariaDB (or MySQL)
- **Host:** `localhost`/`127.0.0.1`
- **Port:** `3306`
- **User:** `root`
- **Password:** Take it from [`.env.mysql`](https://github.com/EnAccess/micropowermanager/blob/main/dev/.env.mysql)
- **Database:** Leave empty if possible, as we will be interacting with multiple databases.
  Alternatively configure a seperate connection for each database.
  For example `micro_power_manager` and `DemoCompany_1`.

![SQL Editor database connection](/screenshots/sql-editor-database-connection.png)

### API Gateway with `ngrok`

When working with external API's that use callbacks and webhook it can be helpful to have a local installation of MicroPowerManager be available through an internet gateway.

- Install [ngrok](https://ngrok.com/download/)

Usage of `ngrok` requires an account.
The free version usually suffices.

Once `ngrok` is installed and authentication, open a new terminal an run

```sh
ngrok http 8000
```

This will expose your local MicroPowerManager backend via ngrok gateway.

You should see an output like this

```sh
Session Status                online
Account                       Developer Name (Plan: Free)
Version                       3.33.0
Region                        Europe (eu)
Web Interface                 http://127.0.0.1:4040
Forwarding                    https://randomly-generated-url.ngrok-free.dev -> http://localhost:8000

Connections                   ttl     opn     rt1     rt5     p50     p90
                              0       0       0.00    0.00    0.00    0.00
```

Take note of `<https://randomly-generated-url.ngrok-free.dev>`.

#### Use a local Frontend with backend server via ngrok

Create (or modify) the following two files at the root directory:

::: code-group

```dotenv [.env.override.micropowermanager-backend]
APP_URL=https://randomly-generated-url.ngrok-free.dev
```

:::

::: code-group

```dotenv [.env.override.micropowermanager-frontend]
MPM_BACKEND_URL=https://randomly-generated-url.ngrok-free.dev
VUE_APP_CUSTOM_HEADERS={"ngrok-skip-browser-warning": true}
```

:::

#### Expose external API's via ngrok

Create (or modify) the following file at the root directory:

::: code-group

```dotenv [.env.override.micropowermanager-frontend]
VUE_APP_MPM_BACKEND_URL_EXTERNAL=https://randomly-generated-url.ngrok-free.dev
```

:::

### Vue Developer Tools

For frontend developmenet it can be helpful to use the Vue DevTools.

- Install [Vue DevTools](https://devtools.vuejs.org/) in your local browser

## Troubleshooting

### Port errors

The local development setup uses ports `8000` and `8001`.
These are quite hardcoded into the application and cannot be changed easily.

**Problem:**
When running `docker compose up` the output contains errors messages related to ports being unavailable.

**Solution:**

Free up ports `8000` and `8001` by terminating any applications running on that ports.

### Docker build errors

**Problem:**
Certain Docker build errors can be related to interfering volumes that were created in previous runs of MPM.

**Solution:**

If you encounter Docker build errors, try removing orphaned containers by

```sh
docker compose down --volumes --remove-orphans
docker-compose build --no-cache
docker-compose up
```

### Containers get killed at runtime

**Problem:**

The containers builds fine, but when running them via `docker compose up` some of the containers get killed randomly without throwing an error.

The logs could contain something like this:

```sh
frontend-dev | killed
```

**Solution:**

Make sure your Docker's Virtual Machine (VM) has enough resources.
For example through [setting on Docker Desktop](https://docs.docker.com/desktop/settings-and-maintenance/settings/).

We recommend the following settings

- CPU: 4 or more
- Memory: 4GB or more
- Disk: 50GB or more

### Running test suite locally (backend)

To run the backend tests, cd into the backend directory `src/backend` and then use the command:

```sh
composer test
```

To run the suite in parallel, one process per CPU core, use:

```sh
composer test-parallel
```

PHPUnit options are passed after `--` to both, for example `composer test -- --filter=TestName`.

`php artisan test --parallel --testdox` works as well, provided OPcache is enabled as described in [Local PHP installation](#local-php-installation).

> [!NOTE]
> Each test process gets its own central (`mpm_testing`) and tenant test database (`TestCompany_1`), both suffixed with `_test_<process number>` when run in parallel.

> [!WARNING]
> Tests cannot be run from inside the backend container as the environment configurations are conflicting.
