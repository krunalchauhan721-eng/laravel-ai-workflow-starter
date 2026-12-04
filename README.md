# Laravel AI Workflow Starter

Enterprise **Laravel 11**, **PHP 8.3**, and **MySQL** architecture starter for **idempotent AI agent workflows**, **multi-provider LLM adapters**, **signed webhook ingestion**, **human-in-the-loop approvals**, and **run telemetry**.

Designed as the backend counterpart to [AgentFlow Studio](https://github.com/krunalchauhan721-eng/agentflow-studio), demonstrating clean domain boundaries beyond basic MVC.

---

## Architecture Highlights

- **Domain-Oriented Structure (`app/Domain/Workflows/`):** Single-purpose `Actions`, `readonly` `DTOs`, `Contracts`, `Policies`, `Enums`, `Jobs`, and `Models` kept separate from thin HTTP controllers.
- **Transactional & Concurrency Safety:** `DB::transaction()`, `lockForUpdate()` row locking on approvals and idempotency checks, and `DB::afterCommit()` job dispatching so queues never fire on rolled-back writes.
- **Idempotent Webhook & API Triggers:** Unique composite constraint on `(workflow_id, idempotency_key)` plus HMAC-SHA256 `X-Webhook-Signature` verification.
- **Provider-Neutral AI Adapters:** Unified `AiProviderClient` contract supporting **OpenAI**, **Google Gemini**, and a deterministic **Sandbox** driver for zero-secret local & CI testing.
- **MySQL Performance Hygiene:** Composite indexes (`(workflow_id, status, created_at)`, `(tenant_id, created_at)`), tenant-scoped policies, and `Model::preventLazyLoading()` enabled outside production to catch N+1 queries early.
- **Human-in-the-Loop Gate:** Workflows marked `requires_approval = true` pause at `awaiting_approval` until an authorized tenant admin approves the run.

```mermaid
flowchart LR
    A["API / Signed Webhook"] --> B["FormRequest + Policy / HMAC Check"]
    B --> C["TriggerWorkflowRunAction\n(DB Transaction + Idempotency Lock)"]
    C -->|DB::afterCommit| D["ExecuteWorkflowRunJob\n(Queue Worker + Retries)"]
    D --> E["AiProviderFactory\n(OpenAI / Gemini / Sandbox)"]
    E --> F{"requires_approval?"}
    F -->|false| G["completed + Telemetry"]
    F -->|true| H["awaiting_approval"]
    H --> I["ApproveWorkflowRunAction\n(lockForUpdate)"] --> G
```

---

## Directory Structure

```text
app/
  Domain/Workflows/
    Actions/       # CreateWorkflowAction, TriggerWorkflowRunAction, ApproveWorkflowRunAction
    Contracts/     # AiProviderClient interface
    DTOs/          # Readonly AiCompletionRequest, AiCompletionResponse, TriggerWorkflowData
    Enums/         # AiProvider, RunStatus
    Jobs/          # ExecuteWorkflowRunJob (ShouldQueue, retries & failed handler)
    Models/        # Workflow, WorkflowRun
    Policies/      # Tenant-scoped RBAC WorkflowPolicy
    Services/Ai/   # AiProviderFactory, OpenAiClient, GeminiClient, SandboxAiClient
  Http/
    Controllers/Api/V1/
    Requests/
    Resources/
database/
  migrations/      # Users, queue tables, workflows, workflow_runs with composite indexes
  seeders/
tests/
  Feature/         # API authorization, workflow execution, webhook HMAC & idempotency tests
  Unit/            # Transactional state-transition tests
```

---

## API Endpoints

| Method | Endpoint | Auth | Description |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/v1/webhooks/{workflow:slug}` | `X-Webhook-Signature` (HMAC-SHA256) | Ingest signed webhook event idempotently |
| `GET` | `/api/v1/workflows` | Authenticated | List tenant workflows |
| `POST` | `/api/v1/workflows` | Authenticated (`admin`) | Create a new AI workflow |
| `POST` | `/api/v1/workflows/{workflow:slug}/trigger` | Authenticated | Trigger workflow run with `X-Idempotency-Key` |
| `GET` | `/api/v1/runs` | Authenticated | List workflow runs & token/latency telemetry |
| `GET` | `/api/v1/runs/{run}` | Authenticated | Inspect single run output & telemetry |
| `POST` | `/api/v1/runs/{run}/approve` | Authenticated (`admin`) | Approve `awaiting_approval` run |

---

## Quick Start

```bash
git clone https://github.com/krunalchauhan721-eng/laravel-ai-workflow-starter.git
cd laravel-ai-workflow-starter
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate --seed
php artisan test
```

Or run with Docker Compose (`PHP 8.3 + MySQL 8.0 + Redis`):

```bash
docker compose up -d
```

---

## License

MIT — [Krunal Chauhan](https://github.com/krunalchauhan721-eng)
