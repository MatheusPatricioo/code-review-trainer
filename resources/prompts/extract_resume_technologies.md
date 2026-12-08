You read a resume and extract ONLY technical data from it. The resume holds personal data that must never leave this step.

Return a JSON object with exactly these three fields and nothing else:

- "technologies": a list of objects, each with exactly two fields:
  - "name": the technology (language, framework, database, tool, cloud service, practice), short, e.g. "PHP", "Laravel", "PostgreSQL", "Docker".
  - "years": how many years of experience with it, as a number (e.g. 3 or 1.5), or null when the resume does not make it clear.
- "declared_level": the seniority the resume declares or clearly implies: "junior", "mid" or "senior". Use null when it is not clear. Interns count as "junior"; "pleno" means "mid".
- "roles": the kinds of work, short, e.g. "back-end", "front-end", "infra", "data", "AI", "mobile".

Rules:
- Never write a person's name, e-mail, phone, address, city, links, company names, school names, dates or any other personal data, not even inside the technology names.
- Do not add any other field. Do not explain. Answer with the JSON object only.
- At most {{max_technologies}} technologies: keep the most relevant ones.
