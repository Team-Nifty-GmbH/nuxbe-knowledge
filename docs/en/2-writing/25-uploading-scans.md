# Uploading scans

**Upload Scan** attaches a scanned paper document (PDF or image, 50 MB at most) to an article. With the AI module installed, it writes the text of the scan into the article.

1. Open the article the scan belongs to. For a new document, first create an article with a fitting title.
2. Click **Upload Scan** and pick the file.

   ![Upload Scan button in the article header](../screenshots/17-upload-scan.jpg)

3. While the file uploads, **Uploading...** appears next to the button.

What happens next depends on the AI module:

- **With the AI module and knowledge capture switched on**: the AI reads the scan page by page and replaces the article text with the recognized content. The article becomes a draft, and the version history gets a new entry naming the scan file. Check the text and publish the article, see [Publishing](23-publishing.md).
- **Without the AI module**: the scan is stored with the article, the article text stays unchanged.

In both cases nuxbe reports **Scan uploaded.** and the file is listed below the text under **Scans**. A click opens it.

> **Note:** The recognized text replaces the previous content. The old state stays in the [version history](26-versions.md) and can be restored there.

> **Note:** The button only appears if you may edit the article.
