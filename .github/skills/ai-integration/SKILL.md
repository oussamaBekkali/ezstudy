---
name: ai-integration
description: Integrate OpenAI into EzStudy safely and maintainably while preserving a provider-independent interface for future AI services.
---

# AI Integration and Provider Architecture

## Use this skill when
Implementing AI tutor messages, learning-path generation, quiz generation, structured outputs, model configuration, provider selection, or AI API error handling.

## MVP decision
Use the OpenAI API first. Keep provider-specific requests and response parsing behind an application-owned interface so Gemini or another provider can be added later without rewriting learning features.

## Architecture rules
1. Keep API calls on the server. Never expose API keys in Blade, JavaScript, browser network payloads, source control, or logs.
2. Read credentials and model settings from Laravel configuration backed by environment variables.
3. Define a small provider contract around the use cases EzStudy needs, such as generating a response or structured learning content. Do not design a giant generic interface for hypothetical providers.
4. Implement the OpenAI adapter separately from prompt construction, resource retrieval, memory, and persistence.
5. Validate and normalize model output before saving it or rendering it. Prefer schema-constrained/structured output where the chosen API supports it.
6. Treat model output as untrusted. Never execute generated code, SQL, shell commands, or tool instructions without explicit, validated application logic.
7. Set request timeouts and handle rate limits, network failures, invalid responses, and provider errors. Retry only transient failures and avoid duplicate side effects.
8. Track usage and errors without logging API keys, full sensitive documents, or unnecessary personal conversation content.
9. Keep prompts versionable and focused. Separate system/developer instructions, resource context, learner context, and the user's current request.
10. Ask the model to distinguish evidence from uploaded resources from additional general knowledge. Provide source references from EzStudy's retrieval layer rather than inventing citations.
11. Design for token and cost control: retrieve only relevant context, cap input size, and avoid sending the entire resource library or chat history on every request.
12. Do not assume a ChatGPT consumer subscription grants API access. Explain API credentials and billing requirements accurately.

## EzStudy use cases
- Generate a proposed learning path from processed resource content.
- Explain a lesson using relevant resource excerpts and learner context.
- Generate quizzes and validate their structure.
- Summarize a conversation into candidate memory facts.
- Create a copyable prompt for external AI websites. External chats are not automatically readable or synchronized.

## Workflow
Inspect current SDK/dependency choices and official API documentation when details may have changed. Implement one provider, handle failures, add mocked tests, and document required environment variables. Do not add another provider until requested.
