# Enviable Heritage College Report-Card Testing Manual

## 1. Purpose

This manual defines the minimum testing required before a report-card cycle is used for live school records.

## 2. Automated Tests

Run the automated suite:

```powershell
php artisan test
npm run build
```

Do not release or approve report cards while automated tests are failing.

## 3. Mark-Entry Test

Test one student with valid marks:

| Component | Entered value |
|---|---:|
| CA1 | 18 |
| CA2 | 14 |
| Note | 5 |
| Theory | 27 |
| CBT | 24 |

Confirm:

- Examination equals 51.
- Total equals 88.
- Grade and remark are correct.
- Subject position is recalculated.
- Audit information records the subject teacher.

## 4. Mark-Validation Test

Try:

- CA1 above 20
- CA2 above 15
- Note above 5
- Theory above 30
- CBT above 30
- Negative values
- Blank or text values

Confirm invalid values are rejected or retained safely according to the import rules.

## 5. Mid-Term Test

Confirm the mid-term report:

- Shows enrolled subjects only.
- Shows mark obtainable and mark obtained.
- Shows grade.
- Shows subject-teacher signature.
- Does not show overall position.
- Does not show attendance.
- Does not show promoted-to class.
- Shows class-teacher comment.
- Shows principal comment.
- Can be printed.

## 6. Terminal Test

Confirm the terminal report:

- Shows CA1, CA2, note, theory, CBT, exam, total, grade, remark, and subject position.
- Shows overall position.
- Shows attendance.
- Shows promoted-to class.
- Shows affective ratings.
- Shows class-teacher comment.
- Shows principal comment.
- Shows subject-teacher signatures.
- Shows class-teacher signature.
- Shows principal signature or stamp.
- Can be printed.

## 7. Partial-Subject Test

Create a student enrolled in 10 of 14 subjects.

Confirm:

- Only 10 subjects appear on the report card.
- Missing subjects do not block submission.
- The percentage uses only enrolled subjects.
- The subject teacher mark sheet shows only participating students.

## 8. Class-Teacher Submission Test

Confirm:

- Individual submission works for a complete card.
- Batch submission requires selected cards.
- Incomplete cards cannot be selected for submission.
- Missing comments are identified.
- Missing attendance is identified for terminal cards.
- Missing promotion is identified for terminal cards.
- Missing affective ratings are identified for terminal cards.
- The submitted status is **Saved / Awaiting principal**.

## 9. Principal, Vice-Principal, Administrator, and ICT Test

Using separate accounts:

- Confirm principal can review.
- Confirm vice-principal can review.
- Confirm administrator can review.
- Confirm ICT can review.
- Confirm submitted cards are shown in one class batch.
- Confirm individual review works.
- Confirm batch review works.
- Confirm review updates the status to **Reviewed / Ready for release**.

## 10. Parent Release Test

Confirm:

- A draft card is not visible to parents.
- A submitted but unreviewed card is not released.
- A reviewed card can be released.
- The linked parent sees the card.
- An unrelated parent cannot open the card.
- Retraction removes the card from parent view.
- Public verification fails after retraction.

## 11. Signature Test

For every staff role:

- Upload a PNG signature.
- Upload a JPG/JPEG signature.
- Confirm an unsupported file is rejected.
- Confirm an oversized file is rejected.
- Confirm subject signatures appear on the correct subject row.
- Confirm class-teacher and principal signatures appear in report footers.

## 12. Responsive UI Test

Test the staff, administrator, principal, parent, and login screens at:

- 320 px mobile width
- 375 px mobile width
- 768 px tablet width
- 1024 px iPad/laptop width
- 1366 px laptop width
- 1920 px desktop width

Confirm:

- Navigation remains readable.
- Icons and text do not overlap.
- Tables scroll horizontally when necessary.
- Actions do not disappear.
- Buttons remain reachable.
- Forms do not overflow.
- Report cards remain printable.

## 13. Accessibility Test

Confirm:

- Every form field has a visible label.
- Every button has readable text.
- Success and error alerts are visible.
- Keyboard navigation reaches major controls.
- Uploaded images have alternative text.
- Status colors are also identified by text.

## 14. Sign-Off

Before production use, record:

- Tester name
- Test date
- Software version
- Device and browser
- Test result
- Issues found
- Issues resolved
- Final approver
