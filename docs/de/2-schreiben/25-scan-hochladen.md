# Scan hochladen

Mit **Scan hochladen** hängen Sie ein gescanntes Papierdokument (PDF oder Bild, höchstens 50 MB) an einen Artikel. Ist das KI Modul installiert, schreibt es den Text des Scans in den Artikel.

1. Öffnen Sie den Artikel, zu dem der Scan gehört. Für ein neues Dokument legen Sie vorher einen Artikel mit passendem Titel an.
2. Klicken Sie auf **Scan hochladen** und wählen Sie die Datei aus.

   ![Schaltfläche Scan hochladen in der Kopfzeile des Artikels](../screenshots/17-scan-hochladen.jpg)

3. Während des Hochladens steht neben der Schaltfläche **Wird hochgeladen...**.

Was danach passiert, hängt vom KI Modul ab:

- **Mit KI Modul und eingeschalteter Wissenserfassung**: Die KI liest den Scan Seite für Seite und ersetzt den Text des Artikels durch den erkannten Inhalt. Der Artikel wird dabei zum Entwurf, in der Versionshistorie steht ein neuer Eintrag mit dem Dateinamen des Scans. Prüfen Sie den Text und veröffentlichen Sie den Artikel, siehe [Freigabe](23-freigabe.md).
- **Ohne KI Modul**: Der Scan wird am Artikel gespeichert, der Text des Artikels bleibt unverändert.

In beiden Fällen meldet nuxbe **Scan hochgeladen.** und die Datei steht unter dem Text im Abschnitt **Scans**. Ein Klick öffnet sie.

> **Hinweis:** Der erkannte Text ersetzt den bisherigen Inhalt. Der alte Stand bleibt in der [Versionshistorie](26-versionen.md) und lässt sich dort wiederherstellen.

> **Hinweis:** Die Schaltfläche erscheint nur, wenn Sie den Artikel bearbeiten dürfen.
