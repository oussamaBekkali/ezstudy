---
name: frontend-ui
description: Build accessible, responsive EzStudy interfaces using Laravel Blade, Tailwind CSS, JavaScript, and Vite.
---

# Frontend UI and UX

## Use this skill when
Creating or changing Blade views, Tailwind styles, JavaScript interactions, navigation, dashboards, learning maps, lesson screens, quizzes, or the integrated tutor interface.

## Design goals
EzStudy should feel like a focused, encouraging learning product inspired by the progression clarity of Duolingo, without copying protected branding or assets. Prioritize readability, clear hierarchy, and low-friction learning.

## Implementation rules
1. Use Blade, Tailwind CSS, JavaScript, and Vite as the approved frontend stack. Do not introduce React or another frontend framework without approval.
2. Reuse existing layouts, components, design tokens, and patterns before creating new ones.
3. Keep each screen focused on one primary task. Avoid crowded screens, long walls of text, and unnecessary decorative elements.
4. Make layouts responsive for mobile, tablet, and desktop.
5. Use semantic HTML, visible focus states, keyboard-accessible controls, labels for form fields, and sufficient color contrast.
6. Provide clear loading, empty, success, validation-error, and failure states for asynchronous actions.
7. Use JavaScript for interactions that need it, but keep business rules and security checks on the server.
8. Render dynamic content safely. Do not inject untrusted user or AI text as raw HTML. If Markdown rendering is added, use a safe sanitizer.
9. Keep API keys and private credentials out of client-side code.
10. Use CSRF protection for state-changing Laravel forms/requests and follow existing Laravel conventions.
11. Make quiz feedback, progress, and next actions obvious. Do not rely on color alone to communicate status.
12. Keep copy concise. Split complex content into steps, cards, accordions, or progressive disclosure when it improves comprehension.

## EzStudy screens to support
- Dashboard and study-session list.
- Create/edit session and upload resources.
- Learning path with units, lesson states, and progress.
- Lesson content, practice questions, quiz results, and checkpoints.
- Integrated AI tutor with conversation history and source references.
- External AI handoff panel with copyable context and a clear explanation that external conversations do not sync automatically.

## Workflow
Inspect the existing layout and asset pipeline first. Implement the smallest coherent UI change, verify responsive and interaction states, and run the available frontend build. Do not claim visual/browser testing unless performed.
