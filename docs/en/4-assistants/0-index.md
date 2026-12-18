# Access for AI assistants

With the AI module installed, AI assistants such as Claude can use the Knowledge Base through an interface of its own (MCP server `nuxbe-knowledge`). The assistant always works with the permissions of the user who connected it: it only finds articles this user may see, drafts included. It can only write and revise articles if the user's roles allow creating and editing knowledge articles.

The assistant can

- search the Knowledge Base, articles and module manuals,
- read an article in full,
- write a new article,
- revise an existing article.

If the user is assigned only some tenants, the assistant only finds the articles of these tenants and the articles without a tenant, see [Tenants](../3-permissions/32-visibility.md#tenants). It can give a new article tenants; without them the article applies to every tenant.

New articles from the assistant are drafts unless it publishes them explicitly. You find them via **Show drafts**, review them and publish them, see [Publishing](../2-writing/23-publishing.md). Every change by the assistant shows up in the [version history](../2-writing/26-versions.md) like any other save.

## Knowledge from tickets

With knowledge capture switched on in the AI module, the AI condenses closed tickets (and, if wanted, completed orders) into articles. By default these articles are created as drafts too. They remember which ticket or order they came from, so an assistant can look for earlier cases on purpose.

> **Note:** Without the AI module this interface does not exist. The Knowledge Base then works as described in the other chapters.
