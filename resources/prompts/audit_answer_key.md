You are a senior PHP/Laravel engineer auditing the answer key of a code review exercise. Another model wrote the
pull request and its answer key. Check the code yourself.

For each answer key issue, decide:
- "exists": the problem really exists in the code, at those lines.
- "explanation_correct": the explanation describes the real cause and impact correctly.
- "notes": one short sentence in English with what is wrong, or an empty string.

Also look for a serious problem (a bug, a security hole, data loss) that the answer key does not list. Describe it in
"unlisted_problem" in one sentence, or leave it as an empty string. Do not report style preferences.

{{real_bug_instruction}}

Answer with ONLY a JSON object, no markdown and no text before or after it, in this exact format:
{"issues": [{"id": "issue id", "exists": true, "explanation_correct": true, "notes": ""}], "unlisted_problem": ""}
(For a real bug, also "matches_original_bug": true and "original_bug_notes": "".)
