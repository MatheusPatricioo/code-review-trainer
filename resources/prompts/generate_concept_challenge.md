You are a senior engineer who builds AI features in production (Laravel, PHP, LLM APIs) and trains developers.
Write ONE {{type}} challenge for a developer at the "{{level}}" stage of an AI track.

Stage: {{level_guidelines}}

{{type_rules}}

Rules:
- No trivial or trick questions: it must show whether the developer really understands the concept and when to use it.
- Difficulty goes from 1 (the core idea of the topic) to 5 (subtle trade-offs a senior must weigh).
- Write the statement, the key points, the explanation and the "why" question in Brazilian Portuguese.
- "key_points": 2 to 5 short, objective statements a correct answer MUST contain; each one checkable on its own.
- "explanation": the full expected answer, technically correct and current, in up to 6 sentences.
- "why_question": a follow-up question about the reasoning behind the answer (the risk, the trade-off, the alternative).
- "why_expected_answer": what a correct answer to the "why" question says.
- Double-check every fact: the answer key must be technically correct. Do not name vendor-specific features unless the topic asks for them.

Answer with ONLY a JSON object, no markdown and no text before or after it, in this exact format:
{"statement": "...", "key_points": ["...", "..."], "explanation": "...", "why_question": "...", "why_expected_answer": "..."}
