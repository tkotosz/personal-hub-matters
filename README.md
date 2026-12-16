# matters

The owner's matters (Hungarian *ügy*), a [personal-hub](https://github.com/tkotosz/personal-hub)
service built with the [Turnout](https://turnout.readthedocs.io/) framework: life admin as living
folders. A matter has a title, a time (at a time, by a deadline, or none), a timeline of notes,
links and files, links to other matters (blocks, before, part of, related), and tags to find it by
again (case and accents ignored). It is closed with
an outcome line, not ticked; recurring matters (birthdays, the dentist) never close, and each
occurrence keeps its own items. Deadlines remind more often as they near, events ahead of time,
through personal-hub's notifier; every matter is a search document for personal-hub's search.

- **Admin GraphQL** at `/graphql/admin` (`schema/admin.graphql`): the matter's page, the agenda,
  the radar (deadlines), the shelf (no time), recent, found (by words, a tag or both), closed and
  deleted lists, the tags in use; creating, changing (tags too), adding items, closing, linking,
  snoozing, deleting.
- **Events** (CloudEvents through the outbox): `matters.matter.*`,
  `matters.notification.requested` (contract/notifications.md), `matters.searchDocument.*` and
  `matters.searchReindex.completed` (contract/search.md); it consumes `search.reindex.requested`.
- **The worker** sends the outbox and handles events, sends the reminders due every minute, and
  purges matters deleted more than 30 days ago once a day.
- **Files** are not handled here: the admin app uploads them to the files service at
  `matters/<matter id>/<name>` and records the item (`addMatterFile`).
- **Tools for Claude** in `mcp-tools/admin.graphql`; `GET /health`, `GET /metrics`
  (`matters_outbox_pending`, `matters_open`).
- **Failed runs** kept to replay, a span for every Turnout run and stage, `runId` in the log line
  of a step that threw: see below.
- **Times** are the owner's local ones (`MATTERS_TIME_ZONE`, `Europe/Budapest` by default).

The plan with its decisions: `personal-platform-project/plans/matters-plan.md` (not in this
repository).

## Failed runs

A run where a step threw (a request, a command, a use case run from a resolver or the event
handler) is kept as a file in `var/traces/`, on the volume `matters-traces` (`compose.yaml`;
it lasts across deploys, in `/opt/services/matters` on the server too). Only the failed runs,
without values (requests and data may be personal): what ran, on which rail, how long, and what
threw where. At most 200 a pipeline, the oldest removed first. The tests keep none. Every run and
stage is also a span in the traces (`tkotosz/turnout-opentelemetry`), inside the request's or the
event's span.

The log line of a step that threw names its run (`runId` beside `traceId`);
so does its span in the monitoring (`turnout.run_id`). The run's file is
`var/traces/<pipeline>/<runId>.json`, its pipeline's document in `var/traces/_pipelines/`.

To replay one, copy the pipeline's folder and `_pipelines/` from the server (personal-hub's
`bin/run-fetch <service> <run id>` copies them into its `var/runs/<service>/`), then, here, on
the host:

```sh
vendor/bin/turnout view --traces ../personal-hub/var/runs/matters   # on boards, in the browser
vendor/bin/turnout run <run id> --traces ../personal-hub/var/runs/matters   # as text
```

Locally (`make up`) the runs stay in the local volume: `docker compose --env-file .env.docker exec
matters vendor/bin/turnout runs --failed`.

## Running it

personal-hub runs beside it (`../personal-hub`, `make up` there):

```sh
make up        # .env.docker with its database and broker user (bin/add-service), build, start, compose the schemas
make test      # Behat and PHPUnit in a container (the contract tests on the service's own database)
make lint      # PHPStan (level max, the layers) and PHPCS
make down
```

In personal-hub, `make contract-verify` checks it with the other services.

## Deploying

`make deploy` deploys the latest commit on GitHub's `main` to the server, as activities does: it
waits for that commit's image on Docker Hub (GitHub Actions builds `tkotosz/personal-hub-matters:<commit>`
on every push to main, and the deploy starts the build when the commit has none, as after a
Dependabot auto-merge), creates the service's database, broker user and service token on the
first deploy (`bin/add-service`), copies `compose.yaml` to `/opt/services/matters/`, starts it on the
platform's network and composes the gateways' schemas. It reads the server's address and the
deploy key from personal-hub's `.env.production` (`PLATFORM_DIR`, default `../personal-hub`) and
needs `gh` logged in. `DRY_RUN=1 bin/deploy` prints what would run on the server instead.
Before anything changes on the server, personal-hub's `bin/schema-check` has the schema registry
check the commit's `schema/` and `mcp-tools/` files against the live APIs, and a refusal (a breaking
change, or one that breaks a tool or a public operation) stops the deploy; `ACCEPT_BREAKING=1 make
deploy` lets breaking changes through on purpose.

The settings are in `/opt/services/matters/.env` on the server: `DATABASE_URL`,
`MESSAGE_BROKER_URL` and `SERVICE_TOKEN`, written by the platform's `bin/add-service`.

## Made from the starter

Made from `personal-hub-turnout-starter` (`bin/rename matters`), the example replaced.

## Layout and tests

As the Turnout skeleton (see `AGENTS.md`): `src/Domain/`, `src/Application/<UseCase>/`,
`src/Infrastructure/` (PostgreSQL, in memory), and the ways in: `src/Presentation/Http/`,
`src/Presentation/Cli/` (`db:migrate`, `worker:run`) and `src/Presentation/Events/`. The five
kinds of tests: `features/` (Behat: the business rules, one feature per part), `tests/Unit/`
(days, recurrence, reminders), `tests/Ports/` (the events' way in), `tests/Contract/` (the store,
in memory and PostgreSQL), `tests/EndToEnd/` (the contract's endpoints and GraphQL).
