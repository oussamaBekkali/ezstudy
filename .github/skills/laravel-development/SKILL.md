---
name: laravel-development
description: Implement and maintain EzStudy backend features using Laravel conventions, MVC, services, validation, authorization, and maintainable PHP.
---

# Laravel Development

## Use this skill when
Building routes, controllers, middleware, Form Requests, service classes, models, queues, events, API endpoints, or other Laravel backend behavior.

## Project context
EzStudy is a Laravel modular monolith using Blade, Tailwind CSS, JavaScript, MySQL, and the OpenAI API. Follow installed project versions and existing conventions; do not assume a package or framework version that is not present.

## Implementation rules
1. Inspect related routes, controllers, models, migrations, policies, tests, and `composer.json` before editing.
2. Keep controllers thin: validate input, authorize the action, call an application/service class, and return a response.
3. Put reusable business logic in focused services. Use dependency injection instead of manually constructing complex dependencies throughout the code.
4. Use Form Request classes for non-trivial validation. Validate all user-controlled input on the server.
5. Use Eloquent relationships and query scopes where they improve clarity. Avoid N+1 queries; eager-load relationships when needed.
6. Use transactions when multiple database changes must succeed or fail together.
7. Use route names and route model binding consistently. Scope model lookup to the authenticated user's ownership when required.
8. Keep Blade templates presentational. Do not call external AI APIs or perform complex database operations from a view.
9. Use configuration files for environment-dependent values. Access secrets through server-side configuration; never expose them to JavaScript.
10. Follow the project's coding style and keep each class focused. Do not introduce a repository pattern or extra abstraction by default when a simple service and Eloquent are sufficient.
11. Use queues for slow work only when queue infrastructure and job handling are configured; make queued jobs retry-safe and observable.
12. Return clear validation errors and handle expected failures without leaking stack traces or sensitive details.

## EzStudy domain expectations
- Users create and own study sessions.
- Sessions own resources, learning units, lessons, conversations, and progress records as defined by the schema.
- Every read or mutation of private study data must enforce ownership.
- Keep AI-provider calls in the AI integration layer, not controllers.
- Keep document parsing and retrieval in their own services.

## Workflow
- Identify the smallest layer(s) that should change.
- Implement the behavior and its authorization/validation.
- Add or update tests for success, invalid input, and unauthorized access.
- Run focused tests and report any checks that could not be run.

## Avoid
- Fat controllers, business logic in views, raw SQL when Eloquent is clear, broad unrelated refactors, silent exception swallowing, unapproved dependency upgrades, and destructive database operations.
