# PUP-SPOT project documentation

This folder documents the current PUP-SPOT campus Lost and Found system, reviewed against the working tree on December 2, 2026. The application is a PHP and PostgreSQL project with separate public and admin web interfaces, student and administrator authentication, and a placeholder semantic matching service.

## Documentation map

| Page | Contents |
| --- | --- |
| [Setup](setup.md) | Requirements, database initialization, environment configuration, local startup, and basic checks |
| [API reference](api.md) | Public and admin routes, access rules, payloads, uploads, and behavior |
| [Architecture](architecture.md) | Frontend/backend structure, request flow, authentication, services, matching, and security boundaries |
| [Architecture PDF](PUP_SPOT_Backend_Architecture.pdf) | Printable backend architecture and implementation summary |
| [Database](database.md) | Sixteen tables, constraints, roles, image metadata, and initialization scripts |
| [Schema](../../docs/schema.md) | Quick field-level schema reference for all sixteen tables |
| [User roles](user-roles.md) | Student, admin, Super Admin, and guest responsibilities and route protection |
| [Development history](development-history.md) | Implementation milestones and verification limits |
| [Repository review](repository-review.md) | Current implementation notes and remaining verification work |
| [Branch workflow](branch-workflow.md) | How to maintain and publish this documentation branch |

## Current system at a glance

- Public interface: browsing and search, student registration and login, profile management, student ID upload, lost-report submission and tracking, potential matches, claims with ownership evidence, notifications, categories, and locations.
- Admin interface: administrator login and roles, dashboard counts, item management, lost-report review, claim review, student account and ID image viewing, locations, integration settings, and SMS gateway diagnostics.
- Backend: native PHP using PDO and PostgreSQL, organized into controllers, services, repositories, entities, integrations, and utilities.
- Accounts: student passwords and administrator passwords use `password_hash()` and `password_verify()`. Sessions use PHP native sessions with namespaced student and admin keys.
- Images: JPEG, PNG, and WebP uploads, at most 5 MB each and five per record. Student ID images, report images, claim images, and evidence images have private access rules.
- Matching: the rule-based matcher remains the fallback. `semantic_service/` and `SemanticMatchClient` are placeholders, not a working semantic matcher.
- Notifications: in-app notifications are stored in PostgreSQL. TextBee and EmailJS read database settings first and `.env` second.
- Local deployment: public interface on port 8000 and admin interface on port 8001.

## Documentation scope

These pages describe behavior found in the repository. They do not certify that every workflow has been tested against a live PostgreSQL database or that external notifications are delivered. Runtime verification is still required.

The public entry point uses `getPublicConnection()` with the public database credentials. The admin entry point uses `getAdminConnection()` with administrative credentials. Database grants limit operations, and services enforce per-record ownership.

Keep secrets, real provider credentials, local `.env` files, uploaded user data, and database dumps out of Git.

Update these pages whenever implementation changes affect routes, schema, setup, or user-visible behavior.
