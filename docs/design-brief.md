# PUP-SPOT — Lost & Found Design Brief

## About the system
PUP-SPOT is a campus Lost & Found app. Students report items they have lost, browse items that have been found, and claim found items by proving ownership. Administrators review those claims and approve or reject them.

## Who uses it
- **Students** — register, log in, manage their profile, submit lost reports, submit claims, and check notifications.
- **Administrators** — manage found items, review and approve or reject claims, and oversee lost reports.

## Student screens

### Register & Login
Create an account with name, student number, email, phone, and password. Students must also upload their student ID as proof that they are a student. Log in with those credentials.

### Browse Found Items
A list of found items that are currently unclaimed. Each item shows a title, short description, category, where it was found, and date found. Students can search or filter and tap an item to see details.

### Submit a Lost Report
Report an item that was lost. Includes category, title, description, where it was lost, date and time lost, contact info (email or phone), contact preference (email or SMS), and optional photos. After submitting, the system checks found items and shows possible matches.

### Potential Matches
After a student submits a lost report, the system automatically compares it against found items and lists possible matches. These are found items that might be the student's lost item. The student can view the list of matches for their report and remove any match that is not relevant.

When a potential match is found, the system notifies the student through their preferred contact channel (email or SMS). Whether this also appears as an in-app notification is up to the design.

### My Lost Reports
A list of the student’s own lost reports with report code, title, status, and date created. Students can view details or cancel an active report.

### Submit a Claim
To claim a found item, the student answers built-in questions about the item (for example: item description, physical characteristics, item contents, unique identifiers). They can also attach an optional photo as further proof of ownership. An administrator reviews the answers and photo before approving or rejecting the claim.

### My Claims
A list of the student’s claims with claim code, item title, status (Pending, Approved, or Rejected), and date submitted. Students can tap to view claim details and the evidence they submitted.

### Notifications
A simple list of in-app notifications. Each item shows a short message, what it relates to, and whether it is unread or read.

### Profile
View and edit name, student number, email, phone number, and default contact preference.

## Administrator screens

### Dashboard
Overview of pending claims, active lost reports, and unclaimed found items.

### Manage Found Items
List, add, and edit found items. Mark items as claimed or archived.

### Review Claims
Open claims waiting for review. See the claimant’s answers to the ownership questions and any attached photo. Approve or reject the claim and record who reviewed it and when.

### Manage Lost Reports
View student lost reports and mark them as resolved or cancelled.

### Role Management
There are administrator roles in the system, including Super Admin and Admin, and possibly a role that reviews new student registrations. You have freedom on how to expose this — it can live in Settings or its own section.

### Settings (placeholder)
A settings area exists for future notification integrations. Keep this minimal or mark it as coming soon.

## Not in scope for this design round
- Detailed system settings or API key configuration
- Password reset or email verification flows
- How matching or notifications work behind the scenes