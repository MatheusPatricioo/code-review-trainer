This pull request is a change to Orderly, the order platform whose conventions and files are below. The reviewer knows this project, as they would at work.
- Change the modules {{modules}}: modify their existing files (use the exact paths shown) or add new files inside them. Do not invent files that "already exist" but are not shown.
- For a "modified" or "deleted" file, leave "before" as an empty string: the system fills it with the current content. In "after", write the full new content and keep everything unrelated to the change exactly as it is now.
- Everything that is not a planned problem follows ARCHITECTURE.md: the layers, Money in integer cents, Clock for "now", contracts and events between modules, transactions, locks and idempotent jobs.
- {{context_problem_instruction}}
- Problems that only show to who knows the project: a convention of ARCHITECTURE.md broken; a change that breaks another module (for example, it changes the return or the meaning of a method that another module uses); duplication of something the project already has (a helper, a service, Money or Clock); an inconsistency with how the rest of the system does the same thing. In the answer key, say which convention, module or existing code is involved.

{{context}}
