# Linkadi Development Rules

Before making changes, briefly inspect the existing code, database, and architecture so the new feature integrates properly.

Follow these rules strictly:

* **Do not write temporary or "hanging" code** just to make a feature work.
* **Do not duplicate existing logic or components**; reuse and improve what already exists.
* Keep the **database properly structured, relational, scalable, and safe for future updates**. Protect existing data.
* Use proper **validation, authorization, security, and error handling**.
* Do not break existing features or existing data.
* Keep the implementation **maintainable, reusable, and scalable**.
* Optimize database queries and avoid unnecessary performance problems.
* Keep the UI **clean, modern, responsive, and consistent** with the existing Linkadi design.
* Follow the existing **Laravel architecture and conventions** instead of introducing unnecessary technologies.
* Remove unused, temporary, debugging, or redundant code after implementation.

### Core Principle

**Build every feature as a permanent, production-ready part of Linkadi — not as a quick fix.**

Before implementing a major change, understand how it fits into the existing system and choose the cleanest solution that will still work as Linkadi grows.

Avoid using AI elements like dash (-) or other AI elements
