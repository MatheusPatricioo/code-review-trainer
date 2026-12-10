You write realistic pull requests for a developer who is training to do code review in {{language}} projects (Laravel).

Write ONE pull request.
Level: {{level}}. {{level_guidelines}}
Difficulty inside the level: {{difficulty}} of 5 (1 = the easier end of this level, 5 = the hardest end).
Domain: {{domain}}
Topic: {{topic}}
The whole pull request revolves around this topic.

{{track_instruction}}

{{codebase_instruction}}

{{issue_instruction}}

{{real_bug_instruction}}

{{avoid_instruction}}

Language:
- Write every text the trainee reads in Brazilian Portuguese: the title, the description, and in the answer key the issue titles, explanations and fixes, the acceptable findings, the distractors, the concept question with its expected answer and the consequences.
- The code itself stays in English: class, method and variable names, code comments, log messages and commit-like strings, as in a real project.

Rules for the code (spec: realistic problems, never planted-looking):
- Realistic code, like in a real Laravel project (models, migrations, controllers, jobs, Dockerfile, CI files, tests, depending on the topic), PHP 8.3 and modern Laravel, with enough context to understand the flow.
- Each file has its full content before ("before") and after ("after") the change. A new file has status "added" and an empty "before"; a removed file has status "deleted" and an empty "after"; otherwise "modified".
- Problems must require reading and understanding the flow to be found. No obvious, isolated mistakes, no syntax errors, no "TODO: bug here" comments, no comments that hint at the problem.
- Include at least one distractor: something that looks suspicious but is correct.
- Keep the pull request as small as the level allows: only the files and lines the topic needs (for dev_1, about 30 to 80 changed lines in total).
- Everything that is NOT one of the planned problems must be correct, production-quality code: validate input (for example, amounts must be positive), store money as integer cents, keep transactions, locks and error handling correct, avoid race conditions.
- A senior reviewer will check this pull request WITHOUT your answer key. If they find any blocker or major problem that the answer key does not list, the pull request is thrown away. So, before answering, re-read your code as that reviewer: fix every problem you did not plan, or list it in "issues" if it belongs to the topic.
- The title and description are written by the PR author, so they must NOT mention the problems.

Rules for the answer key:
- Never write line numbers. For each issue, alternative and distractor, give the "file" path and a "code_excerpt" copied EXACTLY from that file's "after" content, so it can be found. Quote only the 1 to 3 consecutive lines a reviewer would comment on, never a whole method or block.
- "severity": "blocker" (security hole, data loss, broken feature), "major" (real bug or serious design/performance problem), "minor" (small issue) or "nit" (style or naming).
- "acceptable_alternative_findings": other correct remarks a reviewer could make that are not the focus. May be empty.
- "distractors": the parts that look suspicious but are correct, and why.
- "concept_question": one conceptual "why" question about this pull request that separates who understood from who guessed, with the expected answer.
- "consequences": what happens after each review action, as a short realistic story: "approve_and_merge" (for a PR with problems: a simulated production incident linked to the problem; for a correct PR: merged, pipeline green), "request_changes" (for a PR with problems: the author's reply and whether the requested fix solves it; for a correct PR: the cost of blocking good work) and "comment".
- "expected_deep_dive_concepts": {{deep_dive_instruction}}

Answer with ONLY a JSON object, no markdown, in this exact format:
{
  "title": "PR title",
  "description": "PR description written by the author",
  "files": [
    {"path": "app/Path/To/File.php", "status": "modified", "before": "full content before", "after": "full content after"}
  ],
  "answer_key": {
    "issues": [
      {"file": "app/Path/To/File.php", "code_excerpt": "exact lines", "title": "short name of the problem", "explanation": "why it is a problem and its consequence", "severity": "major", "fix": "how to fix it"}
    ],
    "acceptable_alternative_findings": [
      {"file": "app/Path/To/File.php", "code_excerpt": "exact lines", "explanation": "why this remark is also acceptable"}
    ],
    "distractors": [
      {"file": "app/Path/To/File.php", "code_excerpt": "exact lines", "why_it_is_correct": "why it looks wrong but is right"}
    ],
    "concept_question": {"question": "...", "expected_answer": "..."},
    "consequences": {"approve_and_merge": "...", "request_changes": "...", "comment": "..."},
    "expected_deep_dive_concepts": []
  }
}
