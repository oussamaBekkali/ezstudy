---
name: database-design
description: Design and evolve EzStudy's MySQL schema, Eloquent relationships, migrations, indexes, and data integrity rules.
---

# Database Design

## Use this skill when
Designing tables, relationships, migrations, indexes, constraints, seeders, factories, or changing how EzStudy persists data.

## Approved data layer
Use MySQL with Laravel migrations and Eloquent ORM. Follow the database version and configuration already installed.

## Design principles
1. Inspect existing migrations and models before proposing schema changes. Do not create duplicate tables or rename existing structures casually.
2. Use clear, consistent table and column names. Follow Laravel naming conventions unless the project already has a justified convention.
3. Define foreign keys and deletion behavior deliberately. Avoid cascading deletion where it could unexpectedly remove important user content.
4. Add indexes to foreign keys and columns used frequently in filters, joins, uniqueness checks, and ordering. Avoid speculative indexes.
5. Use appropriate column types and lengths. Store timestamps for records whose lifecycle matters.
6. Enforce important invariants in the database where practical, as well as in application validation.
7. Keep uploaded file bytes in private storage; store file path, original name, MIME type, size, status, and ownership metadata in the database.
8. Keep learner memory structured and traceable. Where appropriate, store its source, confidence, creation time, and whether it was user-confirmed.
9. Avoid storing the same fact in multiple tables unless there is a clear reason.
10. Use transactions for related writes that must remain consistent.
11. Write reversible migrations when feasible. Never drop or rewrite production/user data to repair a local schema without explicit approval.
12. Use factories and seeders for reproducible test data; never seed real secrets or private user content.

## Initial EzStudy domain
The schema will likely include users, study_sessions, resources, resource_chunks, learning_units, lessons, user_progress, conversations, messages, and memory_facts. Treat this as a starting point, not a mandate to create every table before its feature exists.

## Workflow
- Map entities and ownership relationships.
- Identify uniqueness, deletion, and access requirements.
- Create the smallest migration needed.
- Update model relationships and factories as appropriate.
- Test creation, relationships, constraints, and ownership-scoped queries.
- Report any data migration or manual setup required.

## Avoid
Destructive schema resets, duplicate migration history, storing document blobs in ordinary metadata tables, unindexed high-traffic foreign keys, and adding a vector database before retrieval needs justify it.
