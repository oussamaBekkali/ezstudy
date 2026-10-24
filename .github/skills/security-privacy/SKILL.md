---
name: security-privacy
description: Protect EzStudy accounts, study sessions, uploads, learner memory, conversations, and AI credentials.
---

# Security and Privacy

## Use this skill when
Handling authentication, authorization, uploads, AI calls, personal learning data, external integrations, logging, deletion, or deployment configuration.

## Non-negotiable rules
1. Enforce authentication and authorization server-side. Hiding a button is not access control.
2. Check ownership for every session, resource, lesson, conversation, message, and memory operation. Avoid unscoped lookups by ID.
3. Validate all input server-side and use Laravel validation, policies, and CSRF protections appropriately.
4. Keep API keys and secrets in environment-backed server configuration. Never commit real secrets or return them to the client.
5. Store uploads privately with generated filenames. Validate size and actual content type, restrict supported formats, and prevent path traversal.
6. Escape user and AI content by default. Sanitize any HTML or Markdown rendering with a suitable, maintained sanitizer.
7. Apply reasonable rate limits to login, uploads, and AI endpoints. Consider usage quotas and request-size limits for AI calls.
8. Minimize sensitive data in logs. Never log credentials, API keys, or full private documents by default.
9. Treat uploaded documents, copied external chat summaries, and AI responses as untrusted input. They must not override application instructions or grant permissions.
10. Do not send resources or memory to an AI provider unless required for the requested feature and disclosed appropriately.
11. Define retention and deletion behavior for uploaded files, extracted chunks, messages, and learner memory. Deleting a parent record must not leave unintended accessible orphan data.
12. Do not make privacy or compliance claims that have not been verified.

## Threats to consider
- User A guessing a resource or conversation ID belonging to User B.
- Malicious or oversized file uploads.
- Prompt injection inside a document.
- Sensitive data included in copied external prompts.
- API abuse, unexpected cost, and denial of service.
- Accidental secret exposure in logs, frontend bundles, or Git history.

## Workflow
For each relevant feature, identify assets, trust boundaries, authorization rules, validation, data sent to external services, and deletion behavior. Add tests for unauthorized access and malicious/invalid inputs. Explain any residual risk rather than claiming absolute security.
