# Visibility and permissions

In the article form, the **Visibility** box sets who sees the article and who may edit it. Super Admins always see and edit all articles.

## Visibility mode

- **Public**: all users see the article. This is the default.
- **Whitelist**: only the listed roles and users see the article.
- **Blacklist**: all users see the article except the listed roles and users.

Below the box a sentence describes the selected mode once more.

## Adding roles and users

1. Open the article and click **Edit**.
2. Under **Visibility Mode** pick the entry you want. **Role Assignments** and **User Assignments** are listed below, for every mode.
3. Click **Add Role** and pick the role. Add users the same way with **Add User**.
4. Next to it, pick the **Permission**:
   - **Read**: sees the article.
   - **Edit**: sees the article and gets the **Edit**, **Upload Scan** and **Delete** buttons and **Restore** in the version history.
5. The trash icon on the right removes a row again.
6. Click **Save**.

![Visibility box with Whitelist, role Verwaltung and permission Edit](../screenshots/23-visibility.jpg)

> **Note:** Super Admins, the author and everyone entered here with the **Edit** permission may edit an article. The user also needs the general permission to change knowledge articles. Without it the buttons do not appear despite the assignment. A locked article cannot be changed by anyone.

> **Note:** A whitelist without any roles or users follows the categories of the article. If none of them has a whitelist, the article is visible to everyone.

The example article "Requesting leave" is set to **Whitelist** with the role **Verwaltung** (office) and the **Edit** permission: only the office sees it and may maintain it.

## Article and category

You can also set roles and users [on the category](31-categories.md#setting-the-visibility-for-a-category). For each article this applies:

| Article | Who sees it |
| --- | --- |
| **Public** | everyone, whatever the category says |
| **Whitelist** or **Blacklist** with roles or users of its own | only the entries on the article count, the category plays no part |
| **Whitelist** without entries of its own | the roles and users of its categories set to **Whitelist** |
| **Blacklist** without entries of its own | everyone except the roles and users of its categories set to **Blacklist** |
| **Whitelist** or **Blacklist** without entries of its own, no category with the same mode | everyone |

If an article is in several categories, one entry in any of them is enough to see it with **Whitelist**. With **Blacklist** one entry in any of them is enough to hide it. Another category without a setting does not lift the restriction.

If you change the mode of the article, it only follows categories with the new mode once saved.

The author no longer sees the article either if the article or the category excludes them. Super Admins always see it.

The rules apply in the sidebar, in the search, to direct links, to attachments, images and versions, and to AI assistants that search the Knowledge Base.

## Tenants

If you work with several tenants, assign an article to one or more of them in the **Tenants** field. A user who is assigned only some tenants in the user settings then sees only the articles of these tenants and the articles without a tenant. This applies in the Knowledge Base and to AI assistants the user connected.

Leave the field empty and every tenant sees the article. Users without assigned tenants see every article. The module manuals belong to no tenant and are always available to everyone.

Tenants add to the rules above: an article set to **Whitelist** stays limited to the listed roles and users within its tenant as well.
