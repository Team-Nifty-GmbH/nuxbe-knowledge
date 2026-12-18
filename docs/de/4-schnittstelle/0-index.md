# Zugriff für KI Assistenten

Ist das KI Modul installiert, können KI Assistenten wie Claude die Wissensdatenbank über eine eigene Schnittstelle (MCP Server `nuxbe-knowledge`) nutzen. Der Assistent arbeitet dabei immer mit den Rechten des Benutzers, der ihn verbunden hat: Er findet nur Artikel, die dieser Benutzer sehen darf, Entwürfe eingeschlossen. Schreiben und überarbeiten kann er nur, wenn die Rollen des Benutzers das Anlegen und Bearbeiten von Wissensartikeln erlauben.

Der Assistent kann

- die Wissensdatenbank durchsuchen, Artikel und Handbücher der Module,
- einen Artikel vollständig lesen,
- einen neuen Artikel schreiben,
- einen bestehenden Artikel überarbeiten.

Ist der Benutzer nur bestimmten Mandanten zugewiesen, findet der Assistent nur die Artikel dieser Mandanten und die Artikel ohne Mandant, siehe [Mandanten](../3-berechtigungen/32-sichtbarkeit.md#mandanten). Einem neuen Artikel kann er Mandanten mitgeben; ohne Angabe gilt der Artikel für alle Mandanten.

Neue Artikel des Assistenten sind Entwürfe, außer er veröffentlicht sie ausdrücklich. Sie finden sie über **Entwürfe anzeigen**, prüfen sie und veröffentlichen sie, siehe [Freigabe](../2-schreiben/23-freigabe.md). Jede Änderung des Assistenten steht wie jede andere Speicherung in der [Versionshistorie](../2-schreiben/26-versionen.md).

## Wissen aus Tickets

Mit eingeschalteter Wissenserfassung im KI Modul fasst die KI geschlossene Tickets (und auf Wunsch abgeschlossene Aufträge) zu Artikeln zusammen. In der Voreinstellung entstehen auch diese Artikel als Entwürfe. Sie merken sich, aus welchem Ticket oder Auftrag sie stammen, so dass ein Assistent gezielt nach früheren Fällen suchen kann.

> **Hinweis:** Ohne KI Modul gibt es diese Schnittstelle nicht. Die Wissensdatenbank funktioniert dann wie in den anderen Kapiteln beschrieben.
