---
title: Modulinformationen aktualisieren
---

### **im Adminbereich**

Wechseln Sie im Adminbereich zu [ Erweiterungen ] -> [ Module ]. Klicken Sie nach Auswahl von [ {$menutitle} ] auf den Button [ Aktivieren ].

Die Aktivierung startet auch die D3-Modulupdates. Warten Sie, bis diese ohne Fehler abgeschlossen sind. Das Update legt unter anderem die Tabelle `d3_remotelogin_token` für die kurzlebigen Login-Tokens an.

### **oder auf der Kommandozeile**

Alternativ können Sie die Modulaktivierung auch über die Kommandozeile (CLI) im Hauptverzeichnis Ihres Shops (oberhalb des `source`- und `vendor`-Verzeichnisses) durchführen. 

```bash
./vendor/bin/oe-console oe:module:activate {$metadataident}
```

Die Modulaktivierung führt die D3-Modulupdates aus. Prüfen Sie deren Abschluss, damit die Tabelle `d3_remotelogin_token` angelegt wird.

> [!] **Enterprise Edition**: Achten Sie darauf, dass das Modul in weiteren Shops (Mall) ebenfalls aktiviert werden muss, um dessen Funktion dort auch zu nutzen.

> [i] **Enterprise Edition**: Zur Aktivierung in einem bestimmten Shopmandanten verwenden Sie das `--shop-id`-Argument (`...oe-console --shop-id 1 oe:module...`)
