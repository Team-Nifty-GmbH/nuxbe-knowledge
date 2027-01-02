# Sichtbarkeit und Rechte

Im Formular eines Artikels legen Sie im Kasten **Sichtbarkeit** fest, wer den Artikel sieht und wer ihn bearbeiten darf. Super Admins sehen und bearbeiten immer alle Artikel.

## Sichtbarkeitsmodus

- **Öffentlich**: alle Benutzer sehen den Artikel. Das ist die Voreinstellung.
- **Whitelist**: nur die eingetragenen Rollen und Benutzer sehen den Artikel.
- **Blacklist**: alle Benutzer sehen den Artikel, außer den eingetragenen Rollen und Benutzern.

Unter dem Kasten steht jeweils ein Satz, der den gewählten Modus noch einmal beschreibt.

## Rollen und Benutzer eintragen

1. Öffnen Sie den Artikel und klicken Sie auf **Bearbeiten**.
2. Wählen Sie unter **Sichtbarkeitsmodus** den gewünschten Eintrag. Darunter stehen **Rollenzuweisungen** und **Benutzerzuweisungen**, bei jedem Modus.
3. Klicken Sie auf **Rolle hinzufügen** und wählen Sie die Rolle. Benutzer tragen Sie genauso über **Benutzer hinzufügen** ein.
4. Wählen Sie rechts daneben die **Berechtigung**:
   - **Lesen**: sieht den Artikel.
   - **Bearbeiten**: sieht den Artikel und bekommt die Schaltflächen **Bearbeiten**, **Scan hochladen**, **Löschen** und **Wiederherstellen** in der Versionshistorie.
5. Mit dem Papierkorb rechts entfernen Sie eine Zeile wieder.
6. Klicken Sie auf **Speichern**.

![Kasten Sichtbarkeit mit Whitelist, Rolle Verwaltung und Berechtigung Bearbeiten](../screenshots/23-sichtbarkeit.jpg)

> **Hinweis:** Einen Artikel bearbeiten dürfen Super Admins, der Verfasser und wer hier mit der Berechtigung **Bearbeiten** eingetragen ist. Dazu braucht der Benutzer das allgemeine Recht, Wissensartikel zu ändern. Fehlt es, erscheinen die Schaltflächen trotz Zuweisung nicht. Ein gesperrter Artikel lässt sich von niemandem ändern.

> **Hinweis:** Eine Whitelist ohne eingetragene Rollen und Benutzer folgt den Kategorien des Artikels. Hat keine davon eine Whitelist, ist der Artikel für alle sichtbar.

Der Beispielartikel „Urlaubsantrag stellen“ steht auf **Whitelist** mit der Rolle **Verwaltung** und der Berechtigung **Bearbeiten**: Nur die Verwaltung sieht ihn und darf ihn pflegen.

## Artikel und Kategorie

Rollen und Benutzer können Sie auch [an der Kategorie](31-kategorien.md#sichtbarkeit-fur-eine-kategorie-festlegen) festlegen. Für jeden Artikel gilt:

| Artikel | Wer ihn sieht |
| --- | --- |
| **Öffentlich** | alle, unabhängig von der Kategorie |
| **Whitelist** oder **Blacklist** mit eigenen Rollen oder Benutzern | es zählen nur die Einträge am Artikel, die Kategorie spielt keine Rolle |
| **Whitelist** ohne eigene Einträge | die Rollen und Benutzer seiner Kategorien auf **Whitelist** |
| **Blacklist** ohne eigene Einträge | alle außer den Rollen und Benutzern seiner Kategorien auf **Blacklist** |
| **Whitelist** oder **Blacklist** ohne eigene Einträge, keine Kategorie mit demselben Modus | alle |

Steht ein Artikel in mehreren Kategorien, reicht bei **Whitelist** ein Eintrag in einer davon, um ihn zu sehen. Bei **Blacklist** reicht ein Eintrag in einer davon, um ihn zu verbergen. Eine weitere Kategorie ohne Einstellung hebt die Einschränkung nicht auf.

Wechseln Sie am Artikel den Modus, folgt er ab dem Speichern nur noch Kategorien mit dem neuen Modus.

Auch der Verfasser sieht seinen Artikel nicht mehr, wenn Artikel oder Kategorie ihn ausschließen. Super Admins sehen ihn immer.

Die Regeln gelten in der Seitenleiste, in der Suche, bei direkten Links, für Anhänge, Bilder und Versionen und für KI Assistenten, die die Wissensdatenbank durchsuchen.

## Mandanten

Arbeiten Sie mit mehreren Mandanten, ordnen Sie einen Artikel im Feld **Mandanten** einem oder mehreren Mandanten zu. Ein Benutzer, dem in den Benutzereinstellungen nur bestimmte Mandanten zugewiesen sind, sieht dann nur die Artikel seiner Mandanten und die Artikel ohne Mandant. Das gilt in der Wissensdatenbank genauso wie für KI Assistenten, die er verbunden hat.

Bleibt das Feld leer, sehen alle Mandanten den Artikel. Benutzer ohne zugewiesene Mandanten sehen alle Artikel. Die Handbücher der Module gehören keinem Mandanten und sind immer für alle da.

Die Mandanten kommen zu den Regeln oben hinzu: Ein Artikel auf **Whitelist** bleibt auch innerhalb seines Mandanten auf die eingetragenen Rollen und Benutzer beschränkt.
