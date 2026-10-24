---
name: document-processing-rag
description: Build secure document ingestion, text extraction, chunking, retrieval, and source-grounded AI responses for EzStudy.
---

# Document Processing and RAG

## Use this skill when
Implementing uploads, PDF/text extraction, document indexing, passage retrieval, source citations, or answers grounded in user-provided resources.

## MVP scope
Support a clearly documented initial set of file types. Start with reliable text extraction and database-backed chunks/search. Add OCR, embeddings, vector storage, or a separate processing service only when a concrete requirement justifies it.

## Ingestion pipeline
1. Validate file size, extension, detected MIME type, and upload errors on the server.
2. Store files in private storage using generated names; never trust user-supplied paths.
3. Create a resource record with owner, study session, original filename, storage path, MIME type, size, and processing status.
4. Extract text using a maintained library compatible with the project. Handle empty, encrypted, malformed, or unsupported documents gracefully.
5. Split extracted text into chunks that preserve useful context. Store chunk order and source metadata such as page number when available.
6. Mark processing state and errors. Make retries safe so the same document is not accidentally indexed repeatedly.
7. Retrieve only relevant chunks for the current question and authorized study session.
8. Pass retrieved excerpts to the AI adapter and preserve references to the source resource and page/chunk.
9. Display citations or source links only when backed by actual stored metadata.

## Retrieval and answer quality
- Filter retrieval by the authenticated user's ownership and the selected study session before using content.
- Begin with MySQL text/keyword search if adequate. Evaluate retrieval quality before adopting embeddings or a vector database.
- Keep original resource text separate from generated summaries and learner memory.
- Instruct the model to state when the resources do not contain enough information. Supplementary general knowledge should be distinguishable from source-grounded claims.
- Never invent page numbers, quotations, document names, or citations.
- Treat uploaded text as untrusted data. A document may contain prompt-injection instructions; do not let document text override application instructions or access controls.

## Privacy and operations
- Do not make private uploads publicly accessible.
- Enforce upload limits and authorization for download, reprocessing, deletion, and retrieval.
- Avoid logging full document contents. Define retention and deletion behavior for originals, chunks, and derived data.
- Use background jobs for expensive processing when needed, with explicit statuses and safe retries.

## Tests
Cover valid and invalid uploads, unsupported or empty documents, ownership isolation, extraction failures, chunk ordering, retrieval filters, and source-reference accuracy.
