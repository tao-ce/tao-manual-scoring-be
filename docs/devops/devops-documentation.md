<!--
SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.

SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License
-->

# DevOps Documentation

> DevOps related information for setting up / debug / maintain the application.

## Table of contents

- [Environment variables](#environment-variables)
  - [Application related environment variables](#application-related-environment-variables)
  - [TAO related environment variables](#tao-related-environment-variables)
  - [Messenger related environment variables](#messenger-related-environment-variables)
  - [GCP related environment variables](#gcp-related-environment-variables)
  - [LTI related environment variables](#lti-related-environment-variables)
  - [Environment Management environment variables](#environment-management-environment-variables)
- [Application setup steps](#application-setup-steps)
- [Applying custom route prefix](#applying-custom-route-prefix)
- [Using Symfony Messenger](#using-symfony-messenger)
- [Useful commands](#useful-commands)
- [Application logs](#application-logs)

## Environment variables

The application is using the [Symfony Dotenv Component](https://symfony.com/doc/current/components/dotenv.html) to
handle the environment variables. If the requested variable doesn't exist on the system, the application will load from
the `.env` file, located in the root folder of the project.

For more information about the order of loading `.env` files please refer to the official documentation.

### Application related environment variables

| Environment variable   | Description                                                                                                                                        |
|------------------------|----------------------------------------------------------------------------------------------------------------------------------------------------|
| APP_ENV                | Application environment (`dev` or `prod`)                                                                                                          |
| APP_DEBUG              | Application debug mode (`true`/`false`)                                                                                                            |
| APP_SECRET             | Application secret                                                                                                                                 |
| APP_ROUTE_PREFIX       | Application route prefix [default: `null`]. For details, please check the following: [Applying custom route prefix](#applying-custom-route-prefix) |
| DATABASE_URL           | Database url in the following format: `mysql://<username>:<password>@<host>:<port>/<database>`                                                     |
| CORS_ALLOW_ORIGIN      | CORS Allow Origin RegExp                                                                                                                           |
| REDIS_CACHE_DSN        | Redis DSN for Symfony Cache                                                                                                                        |
| REDIS_CACHE_NAMESPACE  | Redis namespace                                                                                                                                                  |


### Messenger related environment variables

| Environment variable                           | Description                                      |
|------------------------------------------------|--------------------------------------------------|
| MESSENGER_INTERNAL_DSN                         | Messenger DSN of the internal messages           |
| MESSENGER_INTERNAL_QUEUE_TOPIC                 | Internal messages topic  name                    |
| MESSENGER_INTERNAL_QUEUE_SUBSCRIPTION          | Internal messages  subscription name             |
| MESSENGER_FAILURES_DSN                         | Messenger DSN of the failed messages             |
| MESSENGER_FAILURES_QUEUE_TOPIC                 | Failures topic name                              |
| MESSENGER_FAILURES_QUEUE_SUBSCRIPTION          | Failures subscription name                       |
| MESSENGER_GRADER_DELIVERIES_DSN                | Messenger DSN of the grader deliveries messages  |
| MESSENGER_GRADER_DELIVERIES_QUEUE_SUBSCRIPTION | Deliveries subscription name                     |
| MESSENGER_GRADER_RESPONSES_DSN                 | Messenger DSN of the grader responses messages   |
| MESSENGER_GRADER_RESPONSES_QUEUE_SUBSCRIPTION  | Responses subscription name                      |
| MESSENGER_GRADER_SCORES_DSN                    | Messenger DSN of the grader scores messages      |
| MESSENGER_GRADER_SCORES_QUEUE_TOPIC            | Scores topic name                                |

### GCP related environment variables

| Environment variable           | Description                |
|--------------------------------|----------------------------|
| GOOGLE_APPLICATION_CREDENTIALS | Path for the JSON key file |

### LTI related environment variables

| Environment variable | Description          |
|----------------------|----------------------|
| LTI1P3_PLATFORM_HOST | Platform hostname    |

### Scoring Project automatically linked

| Environment variable                                    | Description                                     |
|---------------------------------------------------------|-------------------------------------------------|
| SCORING_PROJECT_AUTOMATICALLY_LINKED                    | Boolean to activate automatically linked        |
| SCORING_PROJECT_DEFAULT_ASSIGNMENT_STRATEGY             | Default assignment strategy for the project     |
| SCORING_PROJECT_DEFAULT_SCORING_STRATEGY                | Default strategy for the project                |
| SCORING_PROJECT_DEFAULT_SCORING_STRATEGY_CONFIGURATION  | Default configuration strategy for the project  |

### Environment Management environment variables

| Environment variable           | Description                     |
|--------------------------------|---------------------------------|
| AUTH_SERVER_BASE_URL           | Base URL of the Auth Server     |
| AUTH_SERVER_GATEWAY_TIMEOUT    | Timeout for Auth Server gateway |
| AUTH_SERVER_TOKEN_REQUEST_PATH | Token request path              |
| EM_SIDECAR_HOST                | Sidecar host                    |
| EM_SIDECAR_PORT                | Sidecar port                    |

### Scoring related environment variables

| Environment variable           | Description                                                                              |
|--------------------------------|------------------------------------------------------------------------------------------|
| ALLOWED_MAXIMUM_NUMBER_OF_TASKS| Allowed maximum number of tasks in order to prevent resources exhaustion, default: 10000 |

## Application setup steps

- Install dependencies with Composer

```bash
$ composer install --optimize-autoloader
```

- Optimize composer autoloader

```bash
$ composer dump-autoload --optimize --no-dev --classmap-authoritative
```

- Create database with Doctrine

```bash
$ bin/console doctrine:database:create
``` 

- Create database schema with Doctrine

```bash
$ bin/console doctrine:schema:create
```

- Run database migration with Doctrine

```bash
$ bin/console doctrine:migrations:migrate -n
```

## Applying custom route prefix

Custom route prefix can be defined via `APP_ROUTE_PREFIX` application environment. If you do so, please make sure to
include the leading slash character, **but NO trailing slash**.

Example:

```dotenv
APP_ROUTE_PREFIX=/backend
```

To apply the changes, you need to clear the application cache:
```bash
$ bin/console cache:clear [--env=dev|prod]
```

To verify the changes:
```bash
$ bin/console debug:router [--env=dev|prod]
```

## Using Symfony Messenger

If you need more information about a specific command, please use the `--help`.

- Setup transports to be able to receive messages
```bash
$ bin/console messenger:setup-transports
```

- Consume messages from a transport:
```bash
$ bin/console messenger:consume [<transport>...] [-vvv] [--limit] [--memory-limit] [--time-limit]
```

Example: `bin/console messenger:consume deliveries -vvv`

Available transports:
- `deliveries`
- `failures` - it contains all the failed messages

Available options:
- `-v|-vv|-vvv`: Increase the verbosity of messages: 1 for normal output, 2 for more verbose output and 3 for debug
- `--limit=LIMIT`: Limit the number of received messages
- `--memory-limit=MEMORY-LIMIT`: The memory limit the worker can consume
- `--time-limit=TIME-LIMIT`: The time limit in seconds the worker can run

- Show failed messages:
```bash
$ bin/console messenger:failed:show
```

- Remove failed message from the transport with ID `<id>`:
```bash
$ bin/console messenger:failed:remove <id>
```

## Useful commands

- Clear application cache

```bash
$ bin/console cache:clear [--env=dev|prod]
```

- Refresh Doctrine metadata cache

```bash
$ bin/console doctrine:cache:clear-metadata
```

- Refresh Doctrine query cache

```bash
$ bin/console doctrine:cache:clear-query
```

- Refresh Doctrine result cache

```bash
$ bin/console doctrine:cache:clear-result
```

- Current migration status

```bash
$ bin/console doctrine:migrations:status
```

## Application logs

Application logs are populated in `var/log/[dev|prod].log`
