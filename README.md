# ZUGFeRD-Rechnung

Lokale PHP-Anwendung zum Umwandeln einer vorhandenen PDF-Rechnung in eine
ZUGFeRD-/Factur-X-Rechnung oder XRechnung-XML. Die App erfasst die strukturierten Rechnungsdaten
per Formular, erzeugt EN16931- oder XRechnung-XML und bettet die XML-Datei fuer
ZUGFeRD optional in die hochgeladene PDF ein.

## Anforderungen

- PHP 8.2 oder neuer
- Composer
- PHP-Erweiterungen `fileinfo` und `simplexml`
- Keine Datenbank

## Installation

```bash
composer install
```

In Projekten unter `/Users/felixf/Sites` ist der lokale Testserver ueblicherweise
bereits unter dem Projektnamen verfuegbar:

```text
http://zugferd-rechnung.test
```

Optional kann die App auch mit PHPs eingebautem Server gestartet werden:

```bash
php -S localhost:8000 -t public
```

Dann ist sie unter `http://localhost:8000` erreichbar.

## Nutzung

1. Ausgabeart waehlen: ZUGFeRD-PDF + XML oder XRechnung-XML.
2. Fuer ZUGFeRD eine PDF-Rechnung hochladen; fuer XRechnung ist die PDF optional.
3. Absender-, Kunden-, Rechnungs- und Positionsdaten ausfuellen.
4. Formular absenden.
5. ZUGFeRD-PDF, ZUGFeRD-XML oder XRechnung-XML herunterladen.

Die Upload-Groesse ist ueber `MAX_UPLOAD_MB` konfigurierbar:

```bash
MAX_UPLOAD_MB=20 php -S localhost:8000 -t public
```

## Speicherung

Es werden keine Benutzerkonten, Datenbanken, Historien oder Archive verwendet.
Upload-PDF, erzeugte PDF, XML und minimale Download-Metadaten liegen nur
temporaer im projektlokalen Ordner `tmp/`. Dateien werden beim Seitenaufruf
nach einer Stunde bereinigt.

## PDF/A-3 und Validierung

Die App nutzt `horstoeko/zugferd` fuer EN16931-/XRechnung-XML, XSD-Validierung und
PDF-Einbettung via `ZugferdDocumentPdfBuilder`. Die erzeugte PDF wird damit
bestmoeglich als ZUGFeRD-/Factur-X-PDF erstellt. Fuer strengere externe
Validierung, insbesondere PDF/A-3- und XRechnung-/KoSIT-Business-Rule-Pruefung, sollten
zusaetzlich KoSIT/Java, VeraPDF oder MustangProject eingesetzt werden.

## Entwicklung

```bash
composer test
composer cs
```

`composer test` prueft Validierung, Summenberechnung, XML-Erzeugung und
PDF-Einbettung. `composer cs` prueft PSR-12 fuer `app/`, `public/` und `tests/`.
