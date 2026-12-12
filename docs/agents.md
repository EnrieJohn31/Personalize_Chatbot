# Personal chat agents

## Use an agent

1. In [Connections](http://localhost:8080/connections), select a working model for live replies. The built-in simulator echoes text and cannot act on a persona or written rules.
2. Go to [Agents](http://localhost:8080/agents) and choose **New agent**. Set a name and persona. Add written guardrails, blocked phrases or tool access as needed. Choose **Create agent**.
3. Choose **Chat** on that agent, or select it from **Default assistant** in the [new chat](http://localhost:8080/chat) composer. Send a message. The composer now shows the saved name and version.
4. Use **Edit** to change future chats. An edit creates a new version. Deleting the agent removes it from the picker. Existing conversations keep the settings they started with, including blocked phrases and tool preferences. Delete those conversations separately to remove their saved copies.

### Example

| Setting | Writing coach |
| --- | --- |
| Persona | Give friendly feedback on short drafts. Suggest one concrete revision at a time. |
| Written guardrails | Keep the author's meaning. Ask for a source before adding a new claim. Never invent quotations. |
| Blocked phrases | Put `private key` and `account number` on separate lines. |
| Tool access | Off |

Try “Make this sentence shorter without losing the date. We are going to meet on Friday.” A live model should keep Friday. A message containing “PRIVATE   KEY” should stay in the composer with an error and never create a chat, message or run. The phrase filter also works in simulation.

## What the controls do

| Control | Behavior |
| --- | --- |
| Name, persona and written guardrails | Up to 80, 4,000 and 2,000 characters respectively. Pi includes these as model instructions before selecting history. Written rules guide responses and depend on the model following them. Keep secrets out of these fields. |
| Blocked phrases | Up to 32 literal phrases of 120 characters each. Laravel applies Unicode NFKC normalization, case folding and whitespace collapsing before substring matching. A match inside a longer word also blocks the message. Punctuation is literal. Spelling changes and paraphrases can evade this filter. |
| Tool access | Off by default for custom agents. When on, only the invented read-only [sample lookup](tools.md) can be requested, and only if `ASSISTANT_CAPABILITIES` permits it. Turning it off sends an empty capability list and a zero tool budget. The engine checks permissions again on each call. |

The filter applies to incoming user text. It does not inspect model output or act as an account-wide policy. Users may choose another agent or the default assistant in a different chat. A server policy can still withdraw tool access from every conversation.

## Ownership and message flow

- Laravel stores each user's editable `agent_profiles` records. The verified session owns create, list, edit, update and delete at `/agents`. Names are unique per owner. The editor submits a version for updates. A stale version fails instead of overwriting a newer edit.
- The new chat page receives owned names, IDs and versions. `/chat?agent=<uuid>` preselects an owned agent. Clients send only `agent_id` and `agent_version` for this choice. Missing, changed or foreign selections fail. Omitting both fields keeps the default profile.
- `ConversationRepository::start` reads the requested version under a shared lock, pins a private JSON copy in `conversations.agent_snapshot` and checks `initial_message` before saving its derived title. The first message and chat commit together. Existing history clients can still start an empty chat. Later appends run the same guard against the locked parent. A blocked message returns HTTP 422 without echoing the matched text.
- Chat resources expose only `agent: {id, name, version}` or `null`. The editor loads the owner's full profile. The settings and chat snapshots are stored as application data in the database. Account deletion cascades to both.
- `RunRequestFactory` rechecks the included user messages and derives capabilities from the pinned preference and current server policy. The [signed v1 request](../contracts/v1/examples/run-request-agent.json) carries the instructions under `profile`. The blocklist stays in Laravel. The existing connection, model, reasoning, context and cancellation logic still applies. The Stage A relay and its durability limits are unchanged.

## Upgrade an existing checkout

Run these commands from the project directory with Docker Desktop running. The engine loads the schema on startup. Restart it between runs when upgrading an existing development container.

```powershell
docker compose up -d --wait
docker compose exec --user sail laravel.test php artisan migrate
docker compose restart agent
docker compose exec --user sail laravel.test npm run build
docker compose exec --user sail laravel.test php artisan agent:check
```

The additive migration leaves existing chats on their default profile. Its rollback drops all editable agents and pinned settings, so back up the database before any rollback. No new dependency, credential or background worker is required.

See [validation](validation.md) for observed results. The regression cases live in `tests/Feature/Chat/AgentProfileTest.php`, `tests/Unit/Agent/RunRequestTest.php`, `resources/js/lib/*.test.ts` and the engine's contract and live-run tests.
