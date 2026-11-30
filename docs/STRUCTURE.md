# Knowledge Base Documentation Structure

End user guide of the Knowledge Base, shown inside the Knowledge Base itself under
"Nuxbe Knowledge". Registered in `NuxbeKnowledgeServiceProvider::registerDocs()`.

## German (de/)

```
de/
  0-index.md                         # Wissensdatenbank, Übersicht aller Kapitel
  1-lesen/
    0-index.md                       # Lesen und finden, Aufbau der Seite
    11-navigation.md                 # Kategorien, Artikel öffnen, Links auf Artikel und Abschnitte, Smartphone
    12-suche.md                      # Titelfilter und Inhaltssuche (Strg+K)
    13-module.md                     # Handbücher der Module lesen, Bilder, Links, Sprache
  2-schreiben/
    0-index.md                       # Schreiben, Übersicht
    21-artikel-anlegen.md            # Neuer Artikel, Felder, Anlegen in einer Kategorie
    22-artikel-bearbeiten.md         # Bearbeiten mit Zusammenfassung, Löschen
    23-freigabe.md                   # Veröffentlicht, Entwürfe anzeigen, Entwurf veröffentlichen
    24-dateien-und-bilder.md         # Dateianhänge, Bild einfügen
    25-scan-hochladen.md             # Scan hochladen, mit und ohne KI Modul
    26-versionen.md                  # Versionshistorie, wiederherstellen, vergleichen
    27-sprachen.md                   # Übersetzungen lesen und schreiben
  3-berechtigungen/
    0-index.md                       # Kategorien und Berechtigungen, Übersicht
    31-kategorien.md                 # Kategorien in Einstellungen > Allgemein > Kategorien
    32-sichtbarkeit.md               # Öffentlich, Whitelist, Blacklist, Lesen und Bearbeiten
    33-modulhilfe-freigeben.md       # Paket-Einstellungen der Modulhandbücher (Super Admin)
  4-schnittstelle/
    0-index.md                       # MCP Zugriff für KI Assistenten, Wissen aus Tickets
  screenshots/                       # 24 Screenshots, deutsche Oberfläche
```

## English (en/)

Mirrors the German tree one to one with the same page numbers (`1-reading`,
`2-writing`, `3-permissions`, `4-assistants`) and its own `en/screenshots/`
taken against the English interface.

## Status

- [x] de/ (19 pages, 24 screenshots)
- [x] en/ (19 pages, 24 screenshots)

## Conventions

| Rule | Why |
|---|---|
| End user perspective, "Sie" in German | The reader works in the Knowledge Base, not in the code |
| Page numbers unique across the whole tree (11, 12, ... 33) and equal in de and en | Switching the language keeps the open page by its number prefix; a number used twice jumps to the wrong page |
| Every directory carries a `0-index.md` | The reader needs an entry point per chapter |
| File names without umlauts, single words where possible | The sidebar shows the file name as title, an umlaut breaks unzipping |
| Caption belongs in the image alt text | A caption paragraph drifts away from its image |
| `> **Hinweis:**` in German, `> **Note:**` in English | Pitfalls have to stand out from the steps |
| Screenshots taken against a local instance with example data | Real customer data must never end up in a repository |

## Screenshots

Taken with a node Playwright script against the package's testbench workbench
(`workbench/database/seeders/DatabaseSeeder.php`: the invented inn "Landgasthof
Sonne" with categories Küche, Service and Verwaltung, invented staff and articles,
English translations for the English shots). Viewport 1440x900, cropped to the
relevant area where useful, the element of each step marked with a red outline,
saved as JPG at quality 80. The seeded data holds no real names, addresses, mail
addresses or phone numbers, so nothing had to be blurred.

To reproduce: start MySQL, point `workbench/.env` at it, then

```
vendor/bin/testbench migrate --force
vendor/bin/testbench db:seed --class="Workbench\Database\Seeders\DatabaseSeeder"
vendor/bin/testbench serve
```

and log in as `demo@landgasthof-sonne.test` / `password`.
