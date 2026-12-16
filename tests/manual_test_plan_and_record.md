# Stage 3 – Manual Test Plan and Execution Record

Project: Faculty Student Complaints & Suggestions System  
Team: Team Trackers  
Course: Software Engineering (901341) – Section S2  
Environment intended for execution: XAMPP, PHP, MariaDB/MySQL, phpMyAdmin

## Important execution note
The source code and SQL dump were reviewed in the GitHub repository. The application was not executed in a live PHP/MySQL environment during this review. Therefore, all runtime outcomes below are **Not Run** and must not be reported as Passed until a team member executes the steps locally and records evidence.

## Test cases

| ID | Test case | Steps | Expected result | Execution status |
|---|---|---|---|---|
| TC-01 | Database connection | Import faculty_complaints.sql; start Apache/MySQL; open login.php | Login page loads without database error | Not Run |
| TC-02 | Student login | Sign in using a valid Student account | Redirects to student.php | Not Run |
| TC-03 | Staff login | Sign in using a valid Staff account | Redirects to staff.php | Not Run |
| TC-04 | Admin login | Sign in using a valid Admin account | Redirects to admin.php | Not Run |
| TC-05 | Invalid login | Enter an incorrect password | Login rejected with an error message | Not Run |
| TC-06 | Submit complaint | As Student, submit a valid Complaint with title, category and description | Record is saved with status New | Not Run |
| TC-07 | Submit suggestion | As Student, submit a valid Suggestion | Record is saved with status New | Not Run |
| TC-08 | Student data isolation | Sign in as a different student and view dashboard | Only that student's submissions are displayed | Not Run |
| TC-09 | Staff status update | As Staff, change a New submission to In Progress | Status is updated | Not Run |
| TC-10 | Staff reply | As Staff, reply to a non-archived submission | Response is stored and status becomes Replied | Not Run |
| TC-11 | Archive restriction | As Staff, attempt to reply to an Archived submission | Reply is rejected | Not Run |
| TC-12 | Admin add user | As Admin, add a user with valid details | User is created and password is hashed | Not Run |
| TC-13 | Duplicate email | As Admin, add a user with an existing email | Operation is rejected safely | Not Run |
| TC-14 | Admin category management | Add a new category, then delete an unused category | Category changes are saved | Not Run |
| TC-15 | Category in use | Attempt to delete a category referenced by a submission | Deletion is prevented with a message | Not Run |
| TC-16 | Admin archive | As Admin, archive a Replied submission | Status becomes Archived | Not Run |
| TC-17 | Role-based access | Open staff.php as Student and admin.php as Student | Restricted page redirects to login | Not Run |
| TC-18 | CSRF validation | Submit a protected POST form with a missing/invalid token | Request is rejected | Not Run |
| TC-19 | Logout | Log out and try to revisit a protected dashboard | Session is ended and access is denied | Not Run |

## Source-code review observations (not runtime test results)

- The repository contains the PHP pages for login, student, staff, admin, user management, category management and submission management.
- The inspected POST actions in student, staff, user management, category management and submission management include CSRF token validation.
- Database access uses PDO prepared statements in the inspected application pages.
- Password verification uses password_verify() at login; user creation uses password_hash().
- Role checks are present on the student, staff, admin and admin-management pages.
- The SQL dump defines four tables: users, categories, submissions and responses, with primary keys and foreign-key relationships.
- The SQL dump includes sample test accounts and sample complaint/response records. Confirm the test credentials locally before using them; do not assume passwords from the hash values.

## Evidence to attach after execution

For each executed test, record: date/time, tester name, actual result (Pass/Fail), and screenshot filename. Do not change a status to Passed without running the test and capturing evidence.

| Test ID | Actual result (Pass/Fail) | Date | Tester | Screenshot filename / notes |
|---|---|---|---|---|
| TC-01 to TC-19 | Fill after execution | | | |
