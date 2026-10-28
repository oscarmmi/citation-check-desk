# Citation Check Desk

Citation Check Desk is a small, transparent evaluation tool for one practical RAG question: **does each sentence in an LLM answer have enough lexical evidence in at least one of the source chunks supplied with it?** Paste an answer and its retrieved chunks to get a sentence-by-sentence report, with unsupported claims highlighted.

It is a fictional Harbor Desk demo. The seeded FAQ contains no customer data, protected health information, client logos, or payment flows.

## How the AI check works

Support decisions are deterministic; the language model never votes on whether a claim is grounded.

1. Split the answer into sentences at `.`, `?`, and `!` boundaries.
2. Lowercase and tokenize each sentence and source chunk, remove a small documented English stop-word list, and build term-frequency vectors.
3. Compute cosine similarity against each chunk. A sentence is marked supported when its best source score is **at least 0.42**. Otherwise, it is returned as an unsupported span with its score and a review explanation.
4. If `GEMINI_API_KEY` is configured, Gemini may add a short explanation for unsupported spans. Its request has a 12-second timeout. A timeout or provider error leaves the deterministic report intact.

Cosine overlap is an inspectable lexical signal, not semantic entailment or proof that a claim is true. Check flagged claims and important matches with a human reviewer.

```mermaid
flowchart LR
    A[Answer] --> C[Sentence splitter]
    B[Source chunks] --> D[Token frequency vectors]
    C --> D
    D --> E[Cosine overlap per sentence and chunk]
    E --> F{Best score ≥ 0.42?}
    F -->|Yes| G[Supported sentence + matching chunk]
    F -->|No| H[Unsupported span + score]
    H -. optional explanation, 12s timeout .-> I[Gemini via LlmClient]
    H --> J[Grounding report]
    G --> J
```

## Run locally

Requirements: PHP 8.3+, Composer, Node.js 22+, and SQLite support.

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Open `http://127.0.0.1:8000`. The demo runs without an API key. With no `GEMINI_API_KEY`, `LlmClient` resolves to `FakeLlmClient` and unsupported spans receive a local fallback explanation. To enable optional explanations, add a Gemini API key to `.env` and restart the application.

The seeder adds three fictional Harbor Desk FAQ chunks and two sample answers: one fully grounded answer and one with a deliberately unsupported refund claim. There are no login credentials; the desk is public by design and sample data is safe to reseed with `php artisan db:seed`.

## Verify behavior

```bash
composer test
npm run check
npm run types:check
npm run build
```

The Pest suite covers the core behavior directly: a grounded answer is supported; a mixed answer preserves its grounded sentence while flagging the hallucinated refund sentence; the threshold is fixed at `0.42`; the application binds `FakeLlmClient` during tests; and a guest can submit an answer and receive a successful report. The API test also verifies the persisted check and matching source index.

## Architecture

- **Laravel 13** exposes the guest-facing Inertia page and `POST /checks`, validates the payload, persists `AnswerCheck` records, and serves seeded `SourceChunk` FAQ content.
- **`App\Services\Citations\CitationChecker`** owns sentence splitting, overlap scoring, thresholding, and unsupported-span construction.
- **`App\Services\Llm\LlmClient`** isolates optional explanations. The local/test implementation is `FakeLlmClient`; `GeminiLlmClient` is selected only when a key is present outside tests.
- **Vue 3 + Inertia + Tailwind CSS** provide the answer/source editor, sample loader, sentence highlighting, matching source indices, and grounding summary.
- **SQLite** stores demo chunks and audit records. No Redis service is needed.

```text
Browser (Vue 3)
    │ answer_text + source chunks
    ▼
Laravel POST /checks ──► CitationChecker ──► sentence-level cosine scores
    │                           │                         │
    │                           └── LlmClient ────────────┤ optional explanations only
    ▼                                                     ▼
AnswerCheck (SQLite) ◄──────────────────────────── Grounding report
```

## Configuration

| Variable         | Purpose                                            | Default                  |
| ---------------- | -------------------------------------------------- | ------------------------ |
| `DB_CONNECTION`  | Local persistence                                  | `sqlite`                 |
| `GEMINI_API_KEY` | Optional Gemini explanations for unsupported spans | empty (offline fallback) |
| `APP_URL`        | Application URL                                    | `http://localhost:8000`  |

All sample source and answer copy is in English. The source overlap threshold and fallback behavior are implemented locally and covered by tests, so a missing or unavailable model provider does not block an audit.
