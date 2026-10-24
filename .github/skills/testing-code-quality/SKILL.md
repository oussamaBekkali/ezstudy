---
name: testing-code-quality
description: Verify EzStudy features with Laravel tests, AI mocks, authorization checks, regression testing, and focused code review.
---

# Testing and Code Quality

## Use this skill when
Adding or changing behavior, reviewing a patch, fixing a bug, changing migrations, integrating AI, or preparing a feature for completion.

## Testing principles
1. Inspect the existing test framework and conventions first. Use the framework already installed (Pest or PHPUnit); do not switch without approval.
2. Test observable behavior rather than private implementation details.
3. Add feature tests for HTTP workflows, validation, authentication, authorization, and database behavior.
4. Add unit tests for complex deterministic services such as chunking, progress rules, scoring, and memory selection.
5. Mock external AI calls in normal automated tests. Tests must not require a live API key, incur API charges, or depend on a provider's availability.
6. Test malformed AI responses, timeouts, rate limits, and provider failures where relevant.
7. Test ownership isolation: one user must not read, update, download, or delete another user's resources or conversations.
8. Use factories and isolated test data. Do not rely on a developer's local database contents.
9. Run focused tests first, then the relevant broader suite. Run frontend build/lint/format commands that actually exist in the project.
10. Never claim a command passed unless it was run and its result was observed. Report skipped checks and reasons.
11. Avoid brittle tests that assert exact AI prose. Assert schema, required fields, source references, and user-visible behavior instead.
12. Keep changes small and review for duplicated logic, N+1 queries, unhandled errors, insecure data access, and unnecessary dependencies.

## EzStudy test scenarios
- Create a session and upload a supported resource.
- Reject invalid or oversized files.
- Generate and validate a learning path from mocked AI output.
- Answer a tutor question using retrieved chunks and return grounded source references.
- Handle AI provider errors without losing user input or corrupting conversation state.
- Track lesson completion and quiz results.
- Persist and delete learner memory.
- Generate an external handoff prompt without silently sharing unrelated private data.

## Definition of done
The relevant tests and checks have been run, failures are fixed or clearly reported, authorization and validation are covered, and the final response lists what changed and what remains unverified.
