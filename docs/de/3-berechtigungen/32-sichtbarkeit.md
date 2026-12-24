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

> **Hinweis:** Eine Whitelist ohne eingetragene Rollen und Benutzer schränkt nichts ein, der Artikel ist dann für alle sichtbar.

Der Beispielartikel „Urlaubsantrag stellen“ steht auf **Whitelist** mit der Rolle **Verwaltung** und der Berechtigung **Bearbeiten**: Nur die Verwaltung sieht ihn und darf ihn pflegen.

## Mandanten

Arbeiten Sie mit mehreren Mandanten, ordnen Sie einen Artikel im Feld **Mandanten** einem oder mehreren Mandanten zu. Ein Benutzer, dem in den Benutzereinstellungen nur bestimmte Mandanten zugewiesen sind, sieht dann nur die Artikel seiner Mandanten und die Artikel ohne Mandant. Das gilt in der Wissensdatenbank genauso wie für KI Assistenten, die er verbunden hat.

Bleibt das Feld leer, sehen alle Mandanten den Artikel. Benutzer ohne zugewiesene Mandanten sehen alle Artikel. Die Handbücher der Module gehören keinem Mandanten und sind immer für alle da.

Die Mandanten kommen zu den Regeln oben hinzu: Ein Artikel auf **Whitelist** bleibt auch innerhalb seines Mandanten auf die eingetragenen Rollen und Benutzer beschränkt.
