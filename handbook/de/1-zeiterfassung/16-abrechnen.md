# Zeiten abrechnen

Aus abrechenbaren Arbeitszeiten erstellt nuxbe Aufträge mit einer Position je Arbeitszeit. Danach bearbeiten Sie den Auftrag wie jeden anderen und schreiben die Rechnung.

## Voraussetzung

Legen Sie ein Produkt für Ihre Stunden an, z. B. "Arbeitsstunde", mit Preis und einer Zeiteinheit (Stunde oder Minute). Die Menge jeder Position ergibt sich aus der Dauer der Arbeitszeit in dieser Einheit.

## Aufträge erstellen

1. Öffnen Sie **Personalwesen > Arbeitszeiten**.
2. Filtern Sie die Zeiten, die Sie abrechnen wollen, z. B. ein Kontakt und ein Monat.
3. Markieren Sie die Zeilen.
4. Klicken Sie auf **Aufträge erstellen**.
5. Füllen Sie das Fenster aus:

| Feld | Bedeutung |
|---|---|
| Mandant, Auftragsart | Für welchen Mandanten und mit welcher Auftragsart die Aufträge entstehen |
| Produkt | Das Stundenprodukt |
| Nicht runden, Aufrunden, Abrunden | Ob und wie jede Zeit gerundet wird |
| Auf nächste Minute runden | Bei Auf oder Abrunden: auf wie viele Minuten, z. B. 15 für Viertelstunden |
| Nicht abrechenbare Zeiten hinzufügen | Nimmt auch nicht abrechenbare Zeiten auf, mit 100 % Rabatt. So sieht der Kunde die Zeit, zahlt sie aber nicht. |

6. Klicken Sie auf **Aufträge erstellen**.

nuxbe legt im Hintergrund einen Auftrag je Kontakt an. Jede Position trägt den Namen der Arbeitszeit, darunter Arbeitszeitart, Zeitraum, Benutzer und Beschreibung.

## Abrechnen im Projekt

Im Reiter **Arbeitszeiten** eines Projekts funktioniert das genauso. Ist das Projekt mit einem Auftrag verknüpft, kommen die Positionen auf diesen Auftrag, statt einen neuen anzulegen.

## Abrechenbar nachträglich ändern

Markieren Sie Zeilen in **Personalwesen > Arbeitszeiten**, klicken Sie auf **Abrechenbar ändern**, setzen Sie den Schalter und klicken Sie auf **Anwenden**.

## Stolperfallen

> **Hinweis:** Abgerechnet werden nur gestoppte Zeiten. Läuft eine der markierten Zeiten noch, lehnt nuxbe die Abrechnung ab. Eine nur angehaltene Zeit (Pause) wird stillschweigend übergangen. Stoppen Sie beide vorher.

> **Hinweis:** Jede Arbeitszeit wird nur einmal abgerechnet. Zeiten, die schon auf einem Auftrag stehen, übergeht nuxbe beim nächsten Mal.

> **Hinweis:** Arbeitstage und Zeiten ohne Dauer werden nie abgerechnet.
