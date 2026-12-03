# User roles and access model

PUP-SPOT has separate public and administrative interfaces, separate PostgreSQL application connections, and individual application accounts. It uses PHP native sessions for student and administrator authentication.

## Roles

| Role | Responsibilities | Access |
| --- | --- | --- |
| Guest | Browse unclaimed found items, categories, and locations; submit a student registration | Public read routes and registration |
| Student | Manage profile, submit lost reports, view owned reports and matches, submit and view owned claims, receive notifications | Student session routes after account approval; ownership checks on reports, claims, and private images |
| Account Reviewer (`ac_reviewer`) | Review student registrations and student ID images; view all student accounts; view dashboard counts | Registration review, student list/detail, student ID images, own admin profile |
| Administrator (`admin`) | Manage found items, review lost reports and claims, review student registrations, view student accounts and ID images, view dashboard counts | Admin API routes except administrator management and settings |
| Super Administrator (`super_admin`) | All administrator work plus administrator account management and integration settings | Admin API routes plus `super_admin` routes |
| PostgreSQL administrator | Create the database, run schema/data/role scripts, and maintain database roles | Setup and maintenance only; not an application connection |

Students are created through registration but cannot log in until the registration is approved. The required-data SQL script inserts the first Super Administrator and a bootstrap Account Reviewer; additional administrators are created by a Super Admin.

## Registration review

1. A guest submits a registration with a unique student number, contact details, password, and exactly one student ID image. The account is stored with `registration_status = 'pending'`; no student session is created.
2. A pending account cannot log in. `POST /api/public/auth/login` returns HTTP 403 with a pending-review message.
3. An `ac_reviewer`, `admin`, or `super_admin` reviews the pending list and the student ID image, then approves or rejects the registration.
4. Approval sets `registration_status = 'approved'`, records `reviewed_by` and `reviewed_at`, and permits login.
5. Rejection sets `registration_status = 'rejected'` and records the reviewer. The student can register again with the same student number; the existing row is reset to `pending`, the password and contact details are replaced, the student ID image is replaced, and the previous review metadata is cleared.
6. Approval and rejection create an in-app notification and attempt an email or SMS notice through the student's `default_contact_pref`.

## Authentication

Student accounts store a unique student number, name, optional email and phone number, a contact preference, a password hash, registration status, and the review decision. Registration requires exactly one student ID image. Login accepts an email address or student number and succeeds only for `approved` accounts. Student sessions use `user_id` and `user` keys.

Administrator accounts store a name, a password hash, and a role. Login uses the administrator name and password. Admin sessions use `admin_id` and `admin` keys. Administrator names are unique at the application level, even though the database does not have a unique constraint on `admins.name`.

The public and admin interfaces can run on different ports but share PHP's session storage for the same host. Namespaced session keys let a student session and an admin session coexist without being mistaken for one another.

## Route protection

- Public browsing, category, location, and evidence-question routes are open.
- Lost-report creation, report lists, report lookup, cancellation, match lists, and match deletion require a student session. Report lookup and matches are limited to the report owner.
- Claim creation, claim lists, claim lookup, claim images, evidence images, notifications, profile changes, and student ID access require a student session. Claim lookup and images are limited to the claim owner.
- All admin routes require an administrator session except admin login and logout.
- Registration review routes (`GET /api/admin/registration-requests` and `PATCH /api/admin/registration-requests/approve/{id}` or `/reject/{id}`), the student list and detail routes, and student ID image streaming are available to `ac_reviewer`, `admin`, and `super_admin`.
- An `ac_reviewer` can also reach the admin self-profile and logout routes. Every other admin route, including claims, items, reports, settings, administrator management, and dashboard, returns HTTP 403 for that role.
- Administrator management and settings require `super_admin`.
- The admin self-profile update accepts only name and password. It cannot change the account role.
- The last Super Admin cannot be demoted. An administrator cannot remove their own Super Admin role.

## Image access

| Image type | Guest | Owning student | Account Reviewer | Administrator |
| --- | --- | --- | --- | --- |
| Found-item images | Yes | Yes | No | Yes |
| Lost-report images | No | Yes | No | Yes |
| Claim images | No | Yes | No | Yes |
| Claim-evidence images | No | Yes | No | Yes |
| Student ID images | No | No through public routes | Yes | Yes |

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

Keep real database passwords and integration keys in the local `.env` file or in the admin settings table, not in Git. Do not commit `.env`, provider credentials, uploaded personal data, or database dumps. Change the bootstrap Super Administrator and Account Reviewer passwords after the first login. Run the sample role script with private passwords as a PostgreSQL administrator during setup.

See [setup](setup.md) for configuration, [architecture](architecture.md) for request flow, and [database reference](database.md) for roles and constraints.
