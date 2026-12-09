<?php

declare(strict_types=1);

/*
 * AI track (spec, section 4.2). AI concepts change fast: update the topics here, without touching the code.
 * The domain keys are also used by the pull requests, the concept challenges, the metrics and the radar.
 */
return [

    'domains' => [
        'llm_basics' => [
            'what an LLM is', 'tokens', 'context window', 'temperature', 'hallucination', 'local model vs API',
            'open vs closed models',
        ],
        'prompting' => [
            'system prompt', 'few-shot examples', 'structured output (JSON)', 'clear instructions', 'prompt versioning',
        ],
        'tool_calling' => [
            'what tool calling (function calling) is', 'how the LLM picks a tool', 'the execution loop',
            'validating tool arguments', 'tools that call the system itself (repositories)',
        ],
        'agents' => [
            'what an agent is', 'the agent loop', 'iteration limit', 'agent vs fixed workflow', 'multi-agent systems',
            'who decides (LLM) vs who executes (code)',
        ],
        'rag' => [
            'what RAG is', 'embeddings', 'chunking', 'vector database', 'search and reranking',
            'RAG vs long prompt vs fine-tuning', 'permission filter on documents',
        ],
        'instruction_files' => [
            'instruction files for coding agents (CLAUDE.md, AGENTS.md)', 'what to put in an instruction file',
            'when to use an instruction file', 'instruction file vs the system prompt of a product',
        ],
        'coding_agents' => [
            'coding agents (such as Claude Code)', 'agent writes, agent reviews, human approves', 'writing good tasks for an agent',
            'tests as a safety net for agent code',
        ],
        'mcp' => [
            'what MCP is', 'MCP servers and tools', 'when MCP makes sense',
        ],
        'evals' => [
            'measuring the quality of an AI system', 'test cases for prompts', 'automatic evaluation', 'prompt regression',
        ],
        'cost_performance' => [
            'cost per token', 'latency', 'prompt caching', 'batch processing', 'routing between models (local vs API)',
        ],
        'ai_security' => [
            'prompt injection (including from RAG documents)', 'data leaking into the prompt', 'tool permissions',
            'secrets in prompts', 'LLM output treated as untrusted data',
        ],
        'ai_architecture' => [
            'where AI fits in the architecture (controller, use case, LlmClient interface)', 'isolating the provider', 'fallback',
            'testing with a fake LLM client', 'observability of LLM calls',
        ],
    ],

    // Share of each format in the training of each level (weights, any total). The main track always uses pull requests.
    'format_proportions' => [
        'ai_fundamentals' => ['concept' => 50, 'scenario' => 30, 'pull_request' => 20],
        'ai_applied' => ['concept' => 20, 'scenario' => 30, 'pull_request' => 50],
        'ai_architecture' => ['concept' => 15, 'scenario' => 25, 'pull_request' => 60],
    ],

    // AI placement: a technology of the technical list counts as AI experience when its name has one of these whole words.
    'placement_technology_keywords' => [
        'ai', 'ia', 'llm', 'llms', 'gpt', 'openai', 'anthropic', 'claude', 'gemini', 'ollama', 'mistral', 'llama', 'langchain',
        'llamaindex', 'prism', 'rag', 'embeddings', 'embedding', 'vector', 'pgvector', 'pinecone', 'weaviate', 'qdrant',
        'hugging face', 'transformers', 'machine learning', 'ml', 'prompt', 'prompts', 'agents', 'mcp', 'copilot',
    ],

    // How many times a concept challenge is generated again after being rejected, before giving up.
    'max_generation_attempts' => (int) env('AI_TRACK_MAX_GENERATION_ATTEMPTS', 3),

    // Score of a concept challenge answer (feature 9 decisions in docs/PROGRESS.md); passing uses scoring.passing_score.
    'concept_scoring' => [
        'answer_weight' => 0.7,
        'why_weight' => 0.3,
        // A technically wrong statement caps the answer score: a right answer needs a correct explanation.
        'max_score_with_wrong_statement' => 4.0,
    ],

];
