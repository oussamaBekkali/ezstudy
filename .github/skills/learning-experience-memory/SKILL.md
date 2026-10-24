---
name: learning-experience-memory
description: Design EzStudy's Duolingo-inspired learning paths, lessons, quizzes, progress tracking, and persistent learner memory.
---

# Learning Experience and Memory

## Use this skill when
Building study-session flows, AI-generated curricula, units, lessons, quizzes, progress tracking, revision recommendations, learner memory, or external AI handoff.

## Product principles
- The user's provided resources are the primary source for the learning path.
- Lessons should progress from foundations to more advanced concepts where appropriate.
- The learning interface should encourage active practice, not only passive summaries.
- Learner memory belongs to EzStudy and should remain usable across AI providers.
- AI-generated content is a draft until validated; do not assume it is accurate merely because the model returned it.

## Learning path generation
1. Identify the topic, learning goal, resource coverage, and any user-provided skill level.
2. Ask the AI for structured units and lessons with titles, objectives, prerequisite relationships, and resource references.
3. Validate the structure, enforce sensible limits, and confirm referenced resources actually belong to the session.
4. Persist the generated path and its version so regeneration does not silently overwrite a learner's progress.
5. Let the user understand what is complete, in progress, available next, or locked by prerequisites.
6. Keep generated content concise, clear, and appropriate to the learner's current stage.

## Progress and assessment
- Save lesson completion and quiz attempts with timestamps and scores.
- Distinguish viewing a lesson from demonstrating understanding.
- Use results to recommend review or additional practice; do not permanently label a learner as incapable.
- Avoid marking a lesson complete solely because the user opened it.
- Make progress rules explicit and testable.

## Learner memory
Store small, useful, traceable facts rather than an unbounded transcript. Examples include a learner-confirmed goal, a concept they repeatedly struggle with, or a quiz result. Where appropriate, retain source conversation/lesson, confidence, and last-confirmed time.

- Distinguish user-stated facts, observed results, and AI inferences.
- Do not convert uncertain inference into a confirmed fact.
- Retrieve only memory relevant to the current session and question.
- Allow users to inspect, correct, and delete memory according to the product's privacy rules.
- Do not store sensitive personal details unless the product has a clear need and explicit, appropriate consent.
- Summarize conversations to save context, but preserve original messages according to the defined retention policy.

## External AI handoff
Generate a user-visible, copyable prompt containing only relevant session context, resource excerpts, goals, and the current question. Explain that the user is sending the copied text to another service. Do not claim external conversation history is accessible or synced automatically. Let the user paste a summary or selected conclusions back into EzStudy.

## Tests
Cover path structure validation, prerequisites, progress transitions, quiz scoring, memory provenance, memory deletion, and external handoff content.
