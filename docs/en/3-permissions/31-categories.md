# Categories

You maintain the Knowledge Base categories in the general settings, together with the categories of other areas.

1. Open **Settings > General > Categories**.
2. The list shows all categories. Those of the Knowledge Base have `knowledge_article` in the **Model** column. Subcategories are indented below their parent.

   ![Category list with the Create button](../screenshots/21-categories-list.jpg)

3. Click **Create**.
4. Fill in the form:
   - **Name**: the name as it appears in the sidebar.
   - **Active**: only active categories appear in the Knowledge Base.
   - **Model**: pick **Knowledge Article**.
   - **Parent**: leave empty for a top level category, or pick the category the new one sits under.

   ![Category form with name Drinks and parent category Service](../screenshots/22-category-form.jpg)

5. Click **Save**.

The category appears in the sidebar the next time you open the Knowledge Base, even while it is still empty. Its **+** lets you create an article right there.

## Setting the visibility for a category

For categories of the Knowledge Base the form also has the box **Visibility of the articles**. It lets you enter roles and users once on the category instead of on every article. The box is shown to users who may change the visibility of categories.

1. Click **Edit** next to the category in the list.
2. Pick the **Visibility Mode**:
   - **Public**: the category restricts nothing. This is the default.
   - **Whitelist**: only the chosen roles and users.
   - **Blacklist**: everyone except the chosen roles and users.
3. For **Whitelist** and **Blacklist** choose at least one role or user.
4. Click **Save**.
5. Set the articles that should follow the category to the same mode and leave their roles and users empty.

> **Note:** The category only applies to articles that are set to the same mode and have no roles or users of their own. New articles are **Public** and stay visible to everyone, even in a category set to **Whitelist**. The box shows how many articles do not follow the setting. It only counts articles you can see yourself.

How article and category work together is described under [Article and category](32-visibility.md#article-and-category).

Also good to know:

- **Subcategories** do not take over the setting. Set it there separately.
- **The name of the category** stays visible to everyone in the sidebar, only the articles are missing.
- **Agents** that are given a category in their settings are listed here as users on the whitelist. If you remove such an entry or change the mode, the agent loses the assignment. The box warns you before existing user entries or edit permissions get lost.
- **Changing the mode**: you choose roles and users again for the new mode, the previous choice is cleared. Articles that followed the previous setting do not follow the new one. Without another category that has their mode, everyone sees them. Before you save, the box says how many these are, as far as you can see the articles yourself.
- **Deleted roles and users** drop out of the list. If it was the last entry, the category no longer restricts anything.

## Renaming or translating a category

Click **Edit** next to the category in the list. The language field at the top right of the list lets you keep the name in further languages.

> **Note:** If you set a category to inactive, its articles disappear from the sidebar unless they belong to another active category. The content search still finds them.
