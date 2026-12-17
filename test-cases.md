# System Test Cases

## 1. Login and Authentication

| Test ID | Test Description | Expected Result |
|---|---|---|
| TC-01 | Login as Student with valid credentials | Student dashboard opens |
| TC-02 | Login as Staff with valid credentials | Staff dashboard opens |
| TC-03 | Login as Admin with valid credentials | Admin dashboard opens |
| TC-04 | Login with invalid credentials | Error message is displayed |

## 2. Student Functions

| Test ID | Test Description | Expected Result |
|---|---|---|
| TC-05 | Submit a complaint | Complaint is saved successfully |
| TC-06 | Submit a suggestion | Suggestion is saved successfully |
| TC-07 | View submitted complaints and suggestions | Student sees their submissions and statuses |
| TC-08 | View a staff response | Response appears under the submission |

## 3. Staff Functions

| Test ID | Test Description | Expected Result |
|---|---|---|
| TC-09 | View student submissions | Submissions are displayed |
| TC-10 | Update submission status | Status is updated successfully |
| TC-11 | Send a response | Response is saved and displayed to the student |

## 4. Admin Functions

| Test ID | Test Description | Expected Result |
|---|---|---|
| TC-12 | View users | User list is displayed |
| TC-13 | Add a new user | User is added successfully |
| TC-14 | View categories | Categories are displayed |
| TC-15 | Add a new category | Category is added successfully |
| TC-16 | View complaints and suggestions | Submissions are displayed |

## 5. Access Control

| Test ID | Test Description | Expected Result |
|---|---|---|
| TC-17 | Student tries to access Admin page | Access is denied or redirected |
| TC-18 | Student tries to access Staff page | Access is denied or redirected |
| TC-19 | Staff tries to access Admin page | Access is denied or redirected |

**Note:** Test cases should be marked as Passed only after they have been executed successfully.
