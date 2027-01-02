# Kategorien

Die Kategorien der Wissensdatenbank pflegen Sie in den allgemeinen Einstellungen, zusammen mit den Kategorien anderer Bereiche.

1. Öffnen Sie **Einstellungen > Allgemein > Kategorien**.
2. Die Liste zeigt alle Kategorien. Die der Wissensdatenbank tragen in der Spalte **Model** den Eintrag `knowledge_article`. Unterkategorien stehen eingerückt unter ihrer übergeordneten Kategorie.

   ![Liste der Kategorien mit der Schaltfläche Erstellen](../screenshots/21-kategorien-liste.jpg)

3. Klicken Sie auf **Erstellen**.
4. Füllen Sie das Formular aus:
   - **Name**: der Name, wie er in der Seitenleiste erscheint.
   - **Aktiv**: nur aktive Kategorien erscheinen in der Wissensdatenbank.
   - **Model**: wählen Sie **Wissensartikel**.
   - **Übergeordnet**: leer lassen für eine Kategorie der obersten Ebene, oder eine Kategorie wählen, unter der die neue als Unterkategorie steht.

   ![Formular Kategorie mit Name Getränke und übergeordneter Kategorie Service](../screenshots/22-kategorie-formular.jpg)

5. Klicken Sie auf **Speichern**.

Die Kategorie erscheint beim nächsten Öffnen der Wissensdatenbank in der Seitenleiste, auch solange sie noch leer ist. Über ihr **+** legen Sie dort direkt einen Artikel an.

## Sichtbarkeit für eine Kategorie festlegen

Bei Kategorien der Wissensdatenbank steht im Formular zusätzlich der Kasten **Sichtbarkeit der Artikel**. Damit legen Sie Rollen und Benutzer einmal an der Kategorie fest statt an jedem Artikel. Den Kasten sieht, wer das Recht hat, die Sichtbarkeit von Kategorien zu ändern.

1. Klicken Sie in der Liste bei der Kategorie auf **Bearbeiten**.
2. Wählen Sie den **Sichtbarkeitsmodus**:
   - **Öffentlich**: die Kategorie schränkt nichts ein. Das ist die Voreinstellung.
   - **Whitelist**: nur die gewählten Rollen und Benutzer.
   - **Blacklist**: alle außer den gewählten Rollen und Benutzern.
3. Wählen Sie bei **Whitelist** und **Blacklist** mindestens eine Rolle oder einen Benutzer.
4. Klicken Sie auf **Speichern**.
5. Stellen Sie die Artikel, die der Kategorie folgen sollen, auf denselben Modus und lassen Sie dort Rollen und Benutzer leer.

> **Hinweis:** Die Kategorie gilt nur für Artikel, die auf demselben Modus stehen und keine eigenen Rollen oder Benutzer haben. Neue Artikel stehen auf **Öffentlich** und bleiben für alle sichtbar, auch in einer Kategorie mit **Whitelist**. Der Kasten nennt die Zahl der Artikel, die der Einstellung nicht folgen. Gezählt werden nur Artikel, die Sie selbst sehen.

Wie Artikel und Kategorie zusammenwirken, steht unter [Artikel und Kategorie](32-sichtbarkeit.md#artikel-und-kategorie).

Was Sie außerdem wissen sollten:

- **Unterkategorien** übernehmen die Einstellung nicht. Legen Sie sie dort eigens fest.
- **Der Name der Kategorie** bleibt für alle in der Seitenleiste sichtbar, nur die Artikel fehlen.
- **Agenten**, denen Sie in ihren Einstellungen eine Kategorie zuweisen, stehen hier als Benutzer auf der Whitelist. Entfernen Sie einen solchen Eintrag oder wechseln Sie den Modus, verliert der Agent die Zuweisung. Der Kasten warnt, bevor vorhandene Benutzereinträge oder Berechtigungen zum Bearbeiten verloren gehen.
- **Wechsel des Modus**: Rollen und Benutzer wählen Sie für den neuen Modus neu aus, die bisherige Auswahl wird geleert. Artikel, die der bisherigen Einstellung gefolgt sind, folgen der neuen nicht. Ohne eine andere Kategorie mit ihrem Modus sehen sie dann alle. Der Kasten nennt vor dem Speichern, wie viele es sind, soweit Sie die Artikel selbst sehen.
- **Gelöschte Rollen und Benutzer** fallen aus der Liste. War es der letzte Eintrag, schränkt die Kategorie nichts mehr ein.

## Kategorie umbenennen oder übersetzen

Klicken Sie in der Liste bei der Kategorie auf **Bearbeiten**. Über das Sprachfeld oben rechts in der Liste pflegen Sie den Namen in weiteren Sprachen.

> **Hinweis:** Setzen Sie eine Kategorie auf inaktiv, verschwinden ihre Artikel aus der Seitenleiste, sofern sie in keiner anderen aktiven Kategorie stehen. Die Inhaltssuche findet sie weiterhin.
