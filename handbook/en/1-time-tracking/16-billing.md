# Bill times

nuxbe turns billable work times into orders with one position per work time. You then handle the order like any other and create the invoice.

## Prerequisite

Create a product for your hours, e.g. "Working hour", with a price and a time unit (hour or minute). The quantity of each position is the duration of the work time in that unit.

## Create orders

1. Open **Human Resources > Work Times**.
2. Filter the times you want to bill, e.g. one contact and one month.
3. Select the rows.
4. Click **Create Orders**.
5. Fill in the window:

| Field | Meaning |
|---|---|
| Tenant, Order Type | For which tenant and with which order type the orders are created |
| Product | The hour product |
| Do not round, Round up, Round down | Whether and how each time is rounded |
| Round to nearest minute | With round up or down: to how many minutes, e.g. 15 for quarter hours |
| Add non billable times | Adds non billable times too, at 100 % discount. The customer sees the time but does not pay for it. |

6. Click **Create Orders**.

nuxbe creates one order per contact in the background. Each position carries the name of the work time, below it work time type, period, user and description.

## Billing from a project

The **Work Times** tab of a project works the same way. If the project is linked to an order, the positions go onto that order instead of a new one.

## Change billable afterwards

Select rows in **Human Resources > Work Times**, click **Change is billable**, set the toggle and click **Apply**.

## Pitfalls

> **Note:** Only stopped times are billed. If one of the selected times is still running, nuxbe refuses. A time that is only paused is skipped silently. Stop both first.

> **Note:** Every work time is billed once. Times already on an order are skipped next time.

> **Note:** Workdays and times without a duration are never billed.
