Build Citation Check Desk in THIS folder: C:\xampp\htdocs\citation-check-desk

A recruiter-ready demo that verifies whether an LLM answer's citations actually appear in the source chunks.

Laravel 13 + Vue 3 starter kit is already here if present. Reuse it. Do not create a second app inside NewPortfolio.

## Must satisfy

- Models: `AnswerCheck` (answer_text, sources json, supported, unsupported_spans json).
- Deterministic `App\Services\Citations\CitationChecker`: split the answer into sentences, mark a sentence supported if cosine/token overlap with any source is above a documented threshold. Optional LLM only to explain unsupported spans. Timeout 12s. Never 500. Do not trust the model to self-report support.
- `App\Services\Llm\LlmClient` with `FakeLlmClient` in tests and when no `GEMINI_API_KEY`. Optional Gemini when key is set.
- Seed 3 Harbor Desk FAQ chunks plus 2 sample answers (one fully grounded, one with a hallucinated sentence). English only.
- UI: paste answer + sources, highlight unsupported sentences.
- Pest: grounded answer is supported; hallucinated sentence is unsupported; FakeLlm bound; guest POST 200.
- README mermaid: Answer + sources → overlap check → unsupported spans. How to run without API key.

## GitHub

- git config user.name "Oscar Munoz" / user.email "oscarxxi@gmail.com"
- Commit: feat: add citation check desk
- Public https://github.com/oscarmmi/citation-check-desk
- gh repo edit --description "Check whether an LLM answer is grounded in cited Harbor Desk sources (Laravel + Vue)." --add-topic laravel --add-topic vue --add-topic ai --add-topic php --add-topic rag
- Stop. Print the URL.

No Impeccable. No Redis. No real PHI.
