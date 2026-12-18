---
title: Changelog
---

# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased](https://git.d3data.de/D3Private/Remotelogin/compare/5.1.0.0...rel_5.x)

## [5.1.0.0](https://git.d3data.de/D3Private/Remotelogin/compare/5.0.0.0...5.1.0.0) - 2026-12-17
### Changed
- Installierbar in OXID eShop 7.0 bis 7.6.
- Systemanforderungen ergänzt und Hinweise zu nachträglichen Änderungen der Installationsumgebung aufgenommen.

### Security
- Frontend-Login mit kurzlebigem, serverseitig einmalig nutzbarem Übergabetoken zwischen Admin- und Frontend-Session abgesichert.
- Shop- und Zielkundenberechtigungen werden vor dem Sessionwechsel geprüft.

## [5.0.0.0](https://git.d3data.de/D3Private/Remotelogin/compare/4.0.2.0...5.0.0.0) - 2025-05-27
**Minor version upgrade notice: there are some backward-incompatible changes to this release.**
### Added
- installierbar in OXID 7.0 bis 7.2
- Twig Renderer Support
### Removed
- installierbar in OXID < 7

## [4.0.2.0](https://git.d3data.de/D3Private/Remotelogin/compare/4.0.1.1...4.0.2.0) - 2023-06-15
### Added
- installierbar in OXID in 6.5.2

## 4.0.1.1 - (2023-01-02)
### Added
- installierbar in OXID in 6.5.0 und 6.5.1

## 4.0.1.0 - (2021-05-05)
### Added
- Analysemodus eingefügt (belässt die Berechtigungen wie bei der Originalanmeldung)
### Changed
- installierbar in OXID 6.2.4 und 6.3.0
- Dokumentation aktualisiert

## 4.0.0.1 - (2021-02-26)
### Changed
- Dokumentation überarbeitet
### Fixed
- falsche Gruppenzuordnungen für remote angemeldete Kunden korrigiert

## 4.0.0.0 - (2021-02-03)
**Minor version upgrade notice: there are some backward-incompatible changes to this release.**
### Added
- Überarbeitung für vollständige Unterstützung von OXID 6.2.x

## 3.0.1.2 - (2020-09-02)
### Changed
- Dokumentation überarbeitet
### Fixed
- veralteter Bildpfad im Admin

## 3.0.1.1 - (2020-04-28)
### Changed
- Dokumentation angepasst

## 3.0.1.0 - (2020-03-12)
### Added
- Modul kann via Composer installiert werden

## 3.0.0.0 - (2018-09-25)
**Minor version upgrade notice: there are some backward-incompatible changes to this release.**
### Added
- Modulanpassungen für Oxid v6

## 2.1.1.0 - (2015-07-06)
### Changed
- Modulanpassungen für Shopversion 4.9.4 / 5.2.4
- Modulfreigabe bis PHP-Version 5.6

## 2.1.0.2 - (2014-04-03)
### Fixed
- Bugfix: Warenkörbe werden mit geladen.

## 2.1.0.1 - (2013-09-25)
### Fixed
- fehlendes Block-Template eingefügt

## 2.1.0.0 - (2013-08-12)
### Added
- per Modul angemeldete Benutzer sind für diese Session automatisch in entsprechend markierten Kundengruppen
### Changed
- Aktiv-Prüfung erweitert
- Abfragen profitieren von Master-/Slave-Struktur
- Moduldateien sind (bis auf eine Ausnahme) unverschlüsselt

## 2.0.1.0 - (2013-08-02)
#### Added
- Sprach- und Währungsauswahl
- Templateänderungen in Blocks ausgelagert

## 2.0.0.0 - (2013-02-22)
#### Added
- auf OXID eShop 4.7 angepasst
- automatische Installation eingefügt
