# Add and correct times

Forgotten or wrong times are added under **Human Resources > Work Times**. This needs the permission to create and edit closed work times.

## Add a time

1. Open **Human Resources > Work Times**.
2. Click **New**.
3. Decide with **Is Daily Work Time** what you add:
   - **on:** a workday with start and end
   - **off:** a work time on a record
4. Fill in the fields:

| Field | Meaning |
|---|---|
| Work Time Type, Is Billable | As with the stopwatch |
| User | Who the time is booked for |
| Started At, Ended At | Start and end |
| Paused Time | Breaks within this period in hours:minutes, e.g. 0:30 |
| Contact, Model, Record | What the work was for |
| Name, Description | What was done |

5. Click **Save**.

## Correct or delete a time

1. Open **Human Resources > Work Times** and find the row.
2. Click **Edit** in the row, change the details and click **Save**.
3. To remove it, click **Delete** and confirm.

## Show corrections to employees

Employees can see what was changed on their workdays. This is switched off at first.

1. Open **Settings > System > Core Settings**.
2. Switch on **Show employees the corrections of their work times**.
3. Click **Save**.

Every employee then finds the **Work Times** tab with their own workdays and breaks under **My Employee Profile**, see [See your own corrections](11-workday.md#see-your-own-corrections).

> **Note:** Employees also see the name of the person who changed or deleted a time.

> **Note:** The corrections come from the activity log. It keeps changes for 365 days unless you set something else. After that the corrections and the recorded end are missing, the recorded start stays. Change the period under **Settings > System > Activity Log Settings**.

## Pitfalls

> **Note:** A user can have only one workday per period. If an added workday overlaps an existing one, nuxbe refuses it. Correct the existing one instead.

> **Note:** A work time that is already on an invoice is not billed again. Correcting it does not change the invoice.
