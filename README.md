# Assistant Foundation

Laravel 13 with the React/Inertia starter, MySQL 8.4 and a private Node/Pi service. Choose a model in [Connections](docs/connections.md), create a private [agent with a persona and guardrails](docs/agents.md) under **Agents**, then select it in a new chat. The default assistant remains available. The Stage A chat supports streaming, Stop, saved conversations and a read-only sample lookup.

## Start locally

Open Docker Desktop with its Linux engine running, then use PowerShell in this directory:

```powershell
./scripts/setup.ps1
```

Open [the application](http://localhost:8080) and register your own local account. No default account is seeded. Email is written to `storage/logs/laravel.log` rather than sent; see [setup](docs/setup.md#service-boundary-and-state) for finding the verification link. Setup installs locked dependencies, builds assets, generates missing local secrets and runs migrations. Existing application keys and database data are preserved.

After setup, normal startup is:

```powershell
docker compose up -d --wait
```

See [handoff and next task](handoff.md), [history endpoints](docs/chat-history.md), [engine contracts](contracts/README.md), [chat page](docs/chat-ui.md), [setup and commands](docs/setup.md), [verification results](docs/validation.md), [runtime versions](docs/runtime-versions.md), [build plan](Build_Plan.md) and [blueprint](Blueprint.md).

## Development

Repository instructions and the [commit policy](docs/commit-policy.md) apply to every coding tool. Setup enables the local Git hook; for an existing checkout, run `./scripts/install-git-hooks.ps1` once before committing.

```powershell
# Keep this terminal running for frontend hot reload.
docker compose exec --user sail laravel.test npm run dev

# Full Laravel/frontend checks; the Pi tests run separately.
docker compose exec --user sail laravel.test composer ci:check
docker compose exec agent npm test

# Compile frontend assets after ending hot reload.
docker compose exec --user sail laravel.test npm run build

# Stop services while retaining the MySQL volume.
docker compose down
```

Keep `.env` private. The browser connects to Laravel on loopback port 8080. MySQL has no host port mapping, and the Pi service publishes only its sign-in callback on loopback port 1455. Laravel signs engine requests with `AGENT_REQUEST_SIGNING_KEY` and the engine encrypts sign-ins with `AGENT_CREDENTIAL_KEY`. Check connectivity with `php artisan agent:check`. A configured live connection can make real model requests. With no model selected or live replies switched off, the built-in simulation tests streaming and still enforces incoming phrase blocks.
