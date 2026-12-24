# Zeiten nachtragen und korrigieren

Vergessene oder falsche Zeiten tragen Sie unter **Personalwesen > Arbeitszeiten** nach. Dafür brauchen Sie das Recht, abgeschlossene Arbeitszeiten anzulegen und zu bearbeiten.

## Zeit nachtragen

1. Öffnen Sie **Personalwesen > Arbeitszeiten**.
2. Klicken Sie auf **Neu**.
3. Entscheiden Sie mit **Ist Tagesarbeitszeit**, was Sie nachtragen:
   - **eingeschaltet:** einen Arbeitstag mit Beginn und Ende
   - **ausgeschaltet:** eine Arbeitszeit auf einem Datensatz
4. Füllen Sie die Felder aus:

| Feld | Bedeutung |
|---|---|
| Arbeitszeitart, Ist Abrechenbar | Wie bei der Stoppuhr |
| Benutzer | Für wen die Zeit gebucht wird |
| Gestartet am, Beendet am | Beginn und Ende |
| Pausenzeit | Pausen innerhalb dieses Zeitraums in Stunden:Minuten, z. B. 0:30 |
| Kontakt, Model, Datensatz | Wofür gearbeitet wurde |
| Name, Beschreibung | Was gemacht wurde |

5. Klicken Sie auf **Speichern**.

## Zeit korrigieren oder löschen

1. Öffnen Sie **Personalwesen > Arbeitszeiten** und suchen Sie die Zeile.
2. Klicken Sie in der Zeile auf **Bearbeiten**, ändern Sie die Angaben und klicken Sie auf **Speichern**.
3. Zum Entfernen klicken Sie auf **Löschen** und bestätigen.

## Mitarbeitern Korrekturen zeigen

Auf Wunsch sehen Mitarbeiter, was an ihren Arbeitstagen geändert wurde. Die Funktion ist zunächst ausgeschaltet.

1. Öffnen Sie **Einstellungen > System > Grundeinstellungen**.
2. Schalten Sie **Mitarbeitern die Korrekturen ihrer Arbeitszeiten zeigen** ein.
3. Klicken Sie auf **Speichern**.

Jeder Mitarbeiter findet danach unter **Mein Mitarbeiterprofil** den Reiter **Arbeitszeiten** mit den eigenen Arbeitstagen und Pausen, siehe [Eigene Korrekturen ansehen](11-arbeitstag.md#eigene-korrekturen-ansehen).

> **Hinweis:** Mitarbeiter sehen dort auch den Namen der Person, die eine Zeit geändert oder gelöscht hat.

> **Hinweis:** Die Korrekturen stammen aus dem Aktivitätsprotokoll. Es bewahrt Änderungen 365 Tage auf, wenn Sie nichts anderes einstellen. Danach fehlen die Korrekturen und das erfasste Ende, der erfasste Beginn bleibt. Die Frist ändern Sie unter **Einstellungen > System > Einstellungen Aktivitätsprotokoll**.

## Stolperfallen

> **Hinweis:** Ein Benutzer kann pro Zeitraum nur einen Arbeitstag haben. Überschneidet sich ein nachgetragener Arbeitstag mit einem vorhandenen, lehnt nuxbe ihn ab. Korrigieren Sie dann den vorhandenen.

> **Hinweis:** Eine Arbeitszeit, die schon auf einer Rechnung steht, wird bei der nächsten Abrechnung nicht noch einmal berücksichtigt. Eine Korrektur ändert die Rechnung nicht.
