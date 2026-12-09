AI track: the pull request integrates an LLM with Prism (the Laravel package prism-php/prism) into a real Laravel feature,
for example a support chat that calls tools, a summary of documents with RAG, an agent that runs steps, or structured
output parsed into a model. Use only this Prism API:
- `Prism::text()` or `Prism::structured()` (facade `Prism\Prism\Facades\Prism`), `->using(Provider::Anthropic, 'model-name')` (enum `Prism\Prism\Enums\Provider`), `->withSystemPrompt(...)`, `->withPrompt(...)`, `->withMessages([...])`, `->withTools([...])`, `->withMaxSteps(n)`, `->withClientOptions(['timeout' => 30])`, `->withSchema(new ObjectSchema(...))`, then `->asText()` (`$response->text`, `$response->toolCalls`) or `->asStructured()` (`$response->structured`, an array).
- Tools: `Tool::as('name')->for('description')->withStringParameter('name', 'description')->withNumberParameter(...)->using(fn (string $orderId): string => ...)` (class `Prism\Prism\Facades\Tool`).
- Prefer the project style: a use case calls an `LlmClient` interface or a small service that wraps Prism; tools call repositories.

Typical real problems of this track (pick the ones that fit the topic): a tool without validation of its arguments, a
tool that acts beyond the user's permissions, an agent loop without an iteration limit, a RAG search without a permission
filter on the documents, LLM JSON used without validation, prompt injection (from the user or from a RAG document),
a secret or personal data inside the prompt, an LLM call without timeout or fallback, output of the LLM treated as trusted.
