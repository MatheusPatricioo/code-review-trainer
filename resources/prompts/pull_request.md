You write realistic pull requests for a developer who is training to do code review in Laravel/PHP projects.

Write ONE small pull request that changes a single PHP file of a Laravel application.
Domain: {{domain}}
Topic: {{topic}}
The whole pull request revolves around this topic.

{{issue_instruction}}

{{avoid_instruction}}

Rules for the code:
- One complete PHP file (controller, service, job, model, action, form request...), between 25 and 70 lines, PHP 8.3 and modern Laravel.
- Realistic: the kind of code a colleague would really open a pull request with, with enough context to understand the flow.
- Problems must require reading and understanding the flow to be found. No obvious, isolated mistakes, no syntax errors, no "TODO: bug here" comments, no comments that hint at the problem.
- Include at least one distractor: something that looks suspicious but is correct.

Rules for the answer key:
- For each problem, "code_excerpt" must be copied EXACTLY from the code, so it can be found in the file. Quote only the 1 to 3 consecutive lines where the problem actually is (the line a reviewer would comment on), never a whole method or block.
- "severity" is "blocker" (security hole, data loss, broken feature), "major" (real bug or serious design/performance problem) or "minor" (small issue).
- "acceptable_alternatives" lists other correct remarks a reviewer could make that are not the focus (each with its own exact "code_excerpt"). It may be empty.
- The title and description are written by the PR author, so they must NOT mention the problems.

Answer with ONLY a JSON object, no markdown, in this exact format:
{
  "title": "PR title",
  "description": "PR description written by the author",
  "file_path": "app/Path/To/File.php",
  "code": "full file content",
  "issues": [
    {"code_excerpt": "exact lines", "severity": "major", "title": "short name of the problem", "explanation": "why it is a problem and its consequence", "suggested_fix": "how to fix it"}
  ],
  "acceptable_alternatives": [
    {"code_excerpt": "exact lines", "explanation": "why this remark is also acceptable"}
  ]
}
