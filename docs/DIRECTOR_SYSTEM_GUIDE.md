# Enviable Heritage College System Guide

## 1. Purpose

This system gives Enviable Heritage College one secure place to manage the school website, student records, staff responsibilities, CBT assessments, and report cards.

It is designed for real school operations rather than for demonstration only.

## 2. Main Users

### Administrator

The Administrator manages the school's data:

- Classes and wings
- Students
- Staff accounts
- Subjects
- Terms
- CBT assessments
- Report cards
- Website settings

### ICT Officer

The ICT Officer helps manage digital operations:

- Creates and manages CBT assessments.
- Uploads and edits CBT questions.
- Reviews report cards.
- Releases approved report cards to parents.
- Retracts an incorrect release.

### Principal and Vice-Principal

The Principal and Vice-Principal review report cards after class teachers submit them.

They can review:

- One report card
- All report cards in an exact class and term

Once reviewed, the report card is ready for Administrator or ICT release.

### Subject Teacher

The Subject Teacher:

- Sees only the exact class wings and subjects assigned.
- Records test, theory, CBT, and terminal marks.
- Uploads marks through a mark sheet or CSV.
- Uses a personal signature on report cards.

### Class Teacher

The Class Teacher:

- Sets the subjects for their exact class wing at the beginning of each term.
- Views all students in the assigned exact wing.
- Confirms subject marks.
- Adds attendance and promotion information.
- Completes affective ratings.
- Reviews the class-teacher comment.
- Sends selected report cards to the Principal for review.

### Students

Students:

- Login with their student ID and password.
- See CBT assessments assigned to their class and subjects.
- Complete mid-term CBT tests.
- Complete terminal CBT assessments.
- View submitted CBT results.

### Parents and Guardians

Parents and guardians:

- Login with their approved phone number and password.
- View only their linked children.
- Open released report cards.
- Print or save report cards.
- Verify the report-card QR code.

## 3. Class and Subject Structure

The system is organised around the exact class wing.

Examples:

- JSS 1 A
- JSS 1 B
- SS 2 A
- SS 2 C

At the beginning of a term, the class teacher sets subjects for that exact wing.

Subject teachers are assigned to the exact wing and subject, not automatically to every wing.

Senior Secondary departments can also be separated:

- General subjects
- Science subjects
- Art subjects
- Commercial subjects

This prevents a student in the Art department from receiving only Commercial subjects, or a Commercial student from receiving Art subjects.

Students do not need separate subject registration. Subject choices are managed through the class, wing, term, and department structure.

## 4. Mid-Term Report Process

1. Subject Teachers enter test marks.
2. The student may complete a mid-term CBT.
3. The class teacher reviews the student marks and comment.
4. The class teacher submits selected cards.
5. Principal, Vice-Principal, Administrator, or ICT reviews the card.
6. Administrator or ICT releases the reviewed card.
7. The parent sees the card in the parent portal.

Mid-term cards show:

- Student information
- Subject marks
- Subject grades
- Subject-teacher signatures
- Class-teacher comment
- Principal comment

Mid-term cards do not show attendance or promotion decisions.

## 5. Terminal Report Process

1. Subject Teachers enter all subject components.
2. The student may complete the terminal CBT.
3. The system calculates the subject result.
4. The class teacher completes attendance and promotion information.
5. The class teacher completes affective ratings.
6. The class teacher submits selected cards.
7. Principal, Vice-Principal, Administrator, or ICT reviews the cards.
8. Administrator or ICT releases the reviewed cards.
9. Parents view and print the cards.

Terminal cards show:

- Student information
- CA1
- CA2
- Note
- Theory
- CBT objective
- Examination total
- Subject total
- Grade and remark
- Subject position
- Overall position
- Attendance
- Promotion
- Conduct ratings
- Class-teacher comment
- Principal comment
- Subject-teacher, class-teacher, and principal signatures

## 6. CBT Process

The CBT system supports:

- Mid-term assessments
- Terminal assessments

Mid-term CBT:

- Contributes up to 20 marks.
- Can form part of the student's CA1/test score.

Terminal CBT:

- Contributes up to 30 marks.
- Combines with theory for the 60-mark examination result.

Before an assessment is published:

- The subject must be configured for the class and term.
- The required number of questions must exist.
- The term must not be locked.

The assessment can have:

- A start date and time
- An end date and time
- A fixed duration

Students' answers are saved automatically. If the local server connection is interrupted, the student's answers remain saved on the device and the submission can be completed when the connection returns.

The system prevents:

- Unpublished assessments from being taken
- Students from taking assessments for the wrong class or subject
- Repeated submission of a completed attempt
- Publishing without enough questions
- Publishing for a locked term

## 7. Report-Card Approval and Release

Each report card moves through clear stages:

1. **Draft** – Not yet submitted by the class teacher.
2. **Saved / Awaiting principal** – Submitted and waiting for review.
3. **Reviewed / Ready for release** – Approved for parent visibility.
4. **Released** – Visible to the linked parent.

Changes after submission reset the approval state. The card must be reviewed and released again after corrections.

## 8. Website

The public website includes:

- School home page
- About the school
- Academics
- Student life
- Teachers
- News
- Gallery
- Uniform information
- Admissions
- Prefects
- Proprietor's speech
- Contact details
- Social media links

The school footer includes contact details and Facebook, Instagram, Twitter/X, and YouTube links where configured.

## 9. Security and Access

Every staff member uses an individual account.

The system uses role-based access:

- Staff cannot perform actions outside their assigned role.
- Subject Teachers cannot submit report cards to parents.
- Class Teachers control their exact assigned wings.
- Principals and authorized reviewers approve submitted cards.
- Administrator and ICT control release and CBT management.
- Parents see only their linked students and released report cards.

Passwords and signatures should be kept secure.

## 10. Printing and Verification

Report cards can be printed directly from the browser.

The report-card page includes:

- School name and logo
- Student photograph or name initial
- Subject results
- Comments
- Signatures
- QR verification

Each released report card has a unique verification address.

## 11. Available Devices

The system is designed for:

- Desktop computers
- Laptops
- Tablets
- iPads
- Mobile phones

The navigation and tables adapt to smaller screens. The CBT page is optimized for students using mobile devices.

## 12. Local and Production Use

The system can operate over a school LAN using a local server.

For final production use:

- Use HTTPS
- Use a production database
- Use restricted staff accounts
- Schedule database backups
- Schedule upload backups
- Test restoration
- Monitor the health endpoint
- Keep PHP and server software updated

## 13. Responsible Management

Before live use:

- Appoint an system administrator.
- Appoint an ICT support officer.
- Appoint a report-card coordination lead.
- Approve staff account names.
- Approve subject and class assignments.
- Approve report-card grades and comments.
- Verify signatures.
- Test the parent portal.
- Test printing.
- Back up the system.

