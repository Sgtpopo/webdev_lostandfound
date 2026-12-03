# User roles and access model

PUP-SPOT has separate public and administrative interfaces, separate PostgreSQL application connections, and individual application accounts. It uses PHP native sessions for student and administrator authentication.

## Roles

| Role | Responsibilities | Access |
| --- | --- | --- |
| Guest | Browse unclaimed found items, categories, and locations | Public read routes only |
| Student | Register, manage profile, submit lost reports, view owned reports and matches, submit and view owned claims, receive notifications | Student session routes; ownership checks on reports, claims, and private images |
| Administrator (`admin`) | Manage found items, review lost reports and claims, view student accounts and submitted ID images, view dashboard counts | Admin API routes except administrator management and settings |
| Super Administrator (`super_admin`) | All administrator work plus administrator account management and integration settings | Admin API routes plus `super_admin` routes |
| PostgreSQL administrator | Create the database, run schema/data/role scripts, and maintain database roles | Setup and maintenance only; not an application connection |

Students are created through registration. The first Super Administrator is inserted by the required-data SQL script; additional administrators are created by a Super Admin.

## Authentication

Student accounts store a unique student number, name, optional email and phone number, a contact preference, and a password hash. Registration requires exactly one student ID image. Login accepts an email address or student number. Student sessions use `user_id` and `user` keys.

Administrator accounts store a name, a password hash, and a role. Login uses the administrator name and password. Admin sessions use `admin_id` and `admin` keys. Administrator names are unique at the application level, even though the database does not have a unique constraint on `admins.name`.

The public and admin interfaces can run on different ports but share PHP's session storage for the same host. Namespaced session keys let a student session and an admin session coexist without being mistaken for one another.

## Route protection

- Public browsing, category, location, and evidence-question routes are open.
- Lost-report creation, report lists, report lookup, cancellation, match lists, and match deletion require a student session. Report lookup and matches are limited to the report owner.
- Claim creation, claim lists, claim lookup, claim images, evidence images, notifications, profile changes, and student ID access require a student session. Claim lookup and images are limited to the claim owner.
- All admin routes require an administrator session except admin login and logout.
- Administrator management and settings require `super_admin`.
- The admin self-profile update accepts only name and password. It cannot change the account role.
- The last Super Admin cannot be demoted. An administrator cannot remove their own Super Admin role.

## Image access

| Image type | Public student | Owning student | Administrator |
| --- | --- | --- | --- |
| Found-item images | Yes | Yes | Yes |
| Lost-report images | No | Yes | Yes |
| Claim images | No | Yes | Yes |
| Claim-evidence images | No | Yes | Yes |
| Student ID images | No | No through public routes | Yes |

Student ID images are sensitive administrative evidence. Keep `storage/` outside the web document root and do not expose filesystem paths in API responses.

## Database connections

- The public API uses `Connection::getPublicConnection()` with `DB_PUBLIC_USER` and `DB_PUBLIC_PASSWORD`.
- The admin API uses `Connection::getAdminConnection()` with `DB_USER` and `DB_PASSWORD`.
- The public role is limited to operations needed by student workflows. The role can read shared tables and submit reports, claims, evidence, images, matches, and notifications.
- The admin role has broader access for account, settings, item, report, claim, and image management.
- Neither entry point should use PostgreSQL's built-in `postgres` superuser.

Database grants limit operations, but they do not identify the owner of a report or claim. Services enforce per-record ownership in addition to the database role.

## Deployment boundary

The intended deployment separates the public API from the administrative API. The administrative server should still be restricted to the campus private network or an equivalent trusted boundary. Application authentication and roles are now present, but the project does not implement CSRF tokens, rate limiting, password reset, email verification, or multi-factor authentication.

For local demonstrations, run the public interface on port 8000 and the admin interface on port 8001. This simulates the two-server arrangement but does not provide true network isolation.

## Credential handling

Keep real database passwords and integration keys in the local `.env` file or in the admin settings table, not in Git. Do not commit `.env`, provider credentials, uploaded personal data, or database dumps. Change the bootstrap Super Administrator password after the first login. Run the sample role script with private passwords as a PostgreSQL administrator during setup.

See [setup](setup.md) for configuration, [architecture](architecture.md) for request flow, and [database reference](database.md) for roles and constraints.
