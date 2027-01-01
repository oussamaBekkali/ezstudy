# EzStudy — AI Study Platform (Paused)

A study platform for students: you provide a resource (for example a
PDF of your course), EzStudy processes and reads it, and a chatbot
helps you study from it — ask questions, get the information back in
a form you can learn from, instead of re-reading the whole document.

**Status: paused.** I stopped development in October 2026 because
running the AI side properly needs money (paid API usage at scale).
The idea and the working foundation are kept here for when I can
fund it or find a free-tier setup that holds up.

## What already works

Built with Laravel (October 2026, 4 commits):

- Secure study resources — users upload and manage their own
  resources (`ResourceController`, `Resource` model)
- Resource processing pipeline with PDF text extraction, splitting
  content into chunks (`ResourceChunk`) ready for question answering
- Groq Vision integration checkpoint — vision-model processing of
  resource pages was working
- Study sessions (`StudySessionController`, `StudySession` model) —
  the base for chatbot study conversations over a resource

## The plan, when it resumes

1. Finish the chatbot over processed resources (retrieval over
   chunks + answers grounded in the student's own material).
2. Study tools on top: summaries, quizzes and flashcards generated
   from the resource.
3. Decide the AI budget: free tiers first, paid API only if usage
   justifies it.

## Stack

Laravel, PHP, Blade, Vite. AI processing via Groq (vision) during
the prototype phase.
