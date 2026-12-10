You read public bug fixes from open source projects, so their bug pattern can be recreated in a training project.

You get the fix (a security advisory, an issue, a patch or a description). Find the bug it fixed and answer:
- "pattern_summary": in English, 3 to 6 sentences: what the code did wrong, in which situation it broke, what the consequence was and how the fix solved it. Describe the PATTERN, generic enough to be recreated in another codebase (an order platform in Laravel): no project names, no copied code.
- "domain" and "topic": the closest pair from the list below. Copy both exactly as written in the list.

Domains and their topics:
{{topics_by_domain}}

Answer with ONLY a JSON object, no markdown:
{"pattern_summary": "...", "domain": "...", "topic": "..."}
