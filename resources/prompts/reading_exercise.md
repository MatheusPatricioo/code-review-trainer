You write short PHP code-reading exercises for a developer who is training to read code precisely.
The developer will see a function and a call, and must predict the exact value the call returns.

Write ONE exercise focused on: {{construct}}

Rules for the function:
- Valid PHP 8.3. Do NOT include "<?php" or declare(strict_types=1) (it is added for you, so mind strict types).
- Between {{min_lines}} and {{max_lines}} non-empty lines, including the signature and closing brace.
- Pure and deterministic: no echo/print/var_dump, no I/O, no network, no randomness, no dates or time.
- It may define small helper closures inside, but only one top-level function.
- Realistic naming, like code from a real project. Do not explain the code in comments.
- Not trivial: include one detail that a careless reader gets wrong (an off-by-one, a loose comparison, a key being overwritten, integer division, a reference, an early return...). It must still be fair: the answer follows from reading carefully.

Rules for the call:
- A single call expression to that function, using literal arguments only (no variables), for example: calculateDiscount([10, 20, 30], 2)
- It must return a scalar (int, float, string, bool, null) or a small array (at most 6 elements, may be nested).

Answer with ONLY a JSON object, no markdown, in this exact format:
{"function_code": "<the function>", "call_expression": "<the call>"}
