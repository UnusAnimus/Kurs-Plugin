# Theme Course Pro

Das ultimative LMS-Plugin für WordPress. Erstelle professionelle Online-Kurse mit Quiz, Zertifikaten, Gamification und KI-Integration.

![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-blue.svg)
![PHP](https://img.shields.io/badge/PHP-8.0%2B-purple.svg)
![License](https://img.shields.io/badge/License-GPL--2.0--or--later-green.svg)
![Version](https://img.shields.io/badge/Version-1.0.0-orange.svg)

## 🎯 Features

### Kurs-Management
- **Visueller Curriculum Builder** - Drag & Drop Kursstruktur
- **Lektionstypen** - Video, Text, Audio, PDF, Quiz
- **Fortschrittsverfolgung** - Automatische Speicherung des Lernfortschritts
- **Voraussetzungen** - Lektions- und Kurs-Abhängigkeiten

### Quiz-Engine
- **Fragetypen** - Multiple Choice, Single Choice, Wahr/Falsch, Kurzantwort, Zuordnung
- **KI-gestützte Quiz-Generierung** - Automatische Fragen aus Kursinhalt
- **Zeitlimits & Versuche** - Konfigurierbare Quiz-Einstellungen
- **Detaillierte Auswertung** - Sofortiges Feedback und Statistiken

### Gamification
- **Punkte-System** - Belohnungen für Aktivitäten
- **Badges** - Auszeichnungen für Meilensteine
- **Leaderboard** - Ranglisten für Wettbewerb
- **Streak-System** - Tägliche Lernziele

### Zertifikate
- **Anpassbare Vorlagen** - Visueller Zertifikat-Designer
- **Automatische Ausstellung** - Bei Kursabschluss
- **PDF-Export** - Druckbare Zertifikate
- **Verifizierung** - Eindeutige Zertifikatsnummern

### KI-Integration
- **Kurs-Assistent** - Beantwortet Lernfragen
- **Inhaltsgenerierung** - Automatische Lektionserstellung
- **Übersetzung** - Mehrsprachige Inhalte
- **Personalisierung** - Adaptive Lernpfade

### WooCommerce Integration
- **Kursverkauf** - Einzel- oder Abonnement-Modelle
- **Gutscheine** - Rabattcodes für Kurse
- **Zugangssteuerung** - Zeitbasierte Zugänge
- **Einnahmen-Tracking** - Detaillierte Verkaufsstatistiken

## 📋 Systemanforderungen

| Komponente | Mindestversion | Empfohlen |
|------------|----------------|-----------|
| WordPress | 6.0 | 6.4+ |
| PHP | 8.0 | 8.2+ |
| MySQL | 5.7 | 8.0+ |
| WooCommerce | 7.0 (optional) | 8.0+ |

## 🚀 Installation

### Automatische Installation (empfohlen)

1. Gehe zu **Plugins → Installieren** in deinem WordPress-Admin
2. Suche nach "Theme Course Pro"
3. Klicke auf **Jetzt installieren**
4. Aktiviere das Plugin

### Manuelle Installation

1. Lade das Plugin herunter
2. Entpacke die ZIP-Datei
3. Lade den Ordner `theme-course-pro` nach `/wp-content/plugins/` hoch
4. Aktiviere das Plugin über das **Plugins**-Menü in WordPress

### Installation via Composer

```bash
composer require theme-course-pro/lms
```

## ⚙️ Konfiguration

### Grundeinstellungen

1. Navigiere zu **Theme Course Pro → Einstellungen**
2. Konfiguriere die allgemeinen Optionen:
   - Kurs-Seiten-Slug
   - Standard-Lektionslänge
   - Zertifikat-Einstellungen

### KI-Konfiguration

1. Gehe zu **Theme Course Pro → Einstellungen → KI**
2. Wähle deinen KI-Anbieter (OpenAI, Anthropic, etc.)
3. Trage deinen API-Schlüssel ein
4. Wähle das bevorzugte Modell

### WooCommerce-Integration

1. Stelle sicher, dass WooCommerce aktiv ist
2. Aktiviere die Integration unter **Theme Course Pro → Einstellungen → WooCommerce**
3. Erstelle WooCommerce-Produkte für deine Kurse

## 📖 Schnellstart

### Ersten Kurs erstellen

```
1. Theme Course Pro → Kurse → Neu erstellen
2. Titel und Beschreibung eingeben
3. Kursbild hochladen
4. Sektionen und Lektionen hinzufügen
5. Quiz erstellen (optional)
6. Kurs veröffentlichen
```

### Shortcodes

```php
// Kursliste anzeigen
[tcp_courses]

// Bestimmte Kategorie
[tcp_courses category="marketing"]

// Einzelnen Kurs einbetten
[tcp_course id="123"]

// Schüler-Dashboard
[tcp_student_dashboard]

// Leaderboard
[tcp_leaderboard limit="10"]

// Zertifikate des Nutzers
[tcp_certificates]
```

## 🔧 Hooks & Filter

### Actions

```php
// Nach Kursabschluss
do_action( 'tcp_course_completed', $user_id, $course_id );

// Nach Quiz-Abschluss
do_action( 'tcp_quiz_completed', $user_id, $quiz_id, $score );

// Nach Badge-Erhalt
do_action( 'tcp_badge_awarded', $user_id, $badge_id );
```

### Filter

```php
// Kurs-Zugang prüfen
apply_filters( 'tcp_user_can_access_course', $can_access, $user_id, $course_id );

// Quiz-Bestehensgrenze anpassen
apply_filters( 'tcp_quiz_passing_score', $passing_score, $quiz_id );

// Punkte pro Aktion anpassen
apply_filters( 'tcp_points_for_action', $points, $action, $user_id );
```

## 📁 Verzeichnisstruktur

```
theme-course-pro/
├── admin/                  # Admin-Bereich
│   ├── css/               # Admin-Stylesheets
│   ├── js/                # Admin-JavaScript
│   └── views/             # Admin-Templates
├── includes/              # PHP-Klassen (Legacy)
│   ├── core/              # Kern-Funktionalität
│   ├── frontend/          # Frontend-Klassen
│   ├── integrations/      # Drittanbieter-Integration
│   └── post-types/        # Custom Post Types
├── public/                # Frontend-Assets
│   ├── css/               # Stylesheets
│   └── js/                # JavaScript
├── src/                   # PSR-4 Klassen (neu)
├── templates/             # Template-Dateien
├── languages/             # Übersetzungen
├── Icons/                 # SVG-Icons
└── theme-course-pro.php   # Haupt-Plugin-Datei
```

## 🌐 Internationalisierung

Das Plugin ist vollständig übersetzungsbereit. Sprachdateien befinden sich im `/languages`-Verzeichnis.

### Verfügbare Sprachen
- 🇩🇪 Deutsch (Standard)
- 🇬🇧 Englisch
- (weitere in Vorbereitung)

### Eigene Übersetzung erstellen

1. Kopiere `theme-course-pro.pot` nach `theme-course-pro-{locale}.po`
2. Übersetze die Strings mit Poedit oder ähnlichen Tools
3. Kompiliere zu `.mo`-Datei

## 🔒 Sicherheit

- Alle Eingaben werden validiert und sanitisiert
- AJAX-Requests sind mit Nonces geschützt
- SQL-Queries verwenden Prepared Statements
- Capabilities werden für alle Aktionen geprüft
- API-Keys werden verschlüsselt gespeichert

### Sicherheitslücke melden

Bitte melde Sicherheitslücken **nicht** öffentlich. Kontaktiere uns direkt unter:
security@theme-course-pro.de

## 📝 Changelog

### Version 1.0.0 (2025-11-30)
- 🎉 Erste stabile Version
- ✨ Kurs-Management mit Curriculum Builder
- ✨ Quiz-Engine mit KI-Generierung
- ✨ Gamification-System (Punkte, Badges, Streaks)
- ✨ Zertifikat-Generator
- ✨ WooCommerce-Integration
- ✨ KI-Assistent

## 🤝 Beitragen

Wir freuen uns über Beiträge! Siehe [CONTRIBUTING.md](CONTRIBUTING.md) für Details.

### Entwicklungsumgebung einrichten

```bash
# Repository klonen
git clone https://github.com/theme-course-pro/theme-course-pro.git

# Abhängigkeiten installieren
composer install
npm install

# PHP Code Standard prüfen
composer phpcs

# Tests ausführen
composer test
```

## 📄 Lizenz

Dieses Plugin ist lizenziert unter der [GPL v2 oder später](https://www.gnu.org/licenses/gpl-2.0.html).

## 💬 Support

- **Dokumentation**: [docs.theme-course-pro.de](https://docs.theme-course-pro.de)
- **Support-Forum**: [forum.theme-course-pro.de](https://forum.theme-course-pro.de)
- **E-Mail**: support@theme-course-pro.de

## ⭐ Credits

Entwickelt mit ❤️ vom Theme Course Pro Team.

Verwendete Open-Source-Bibliotheken:
- [Feather Icons](https://feathericons.com/) - MIT License
- [Chart.js](https://www.chartjs.org/) - MIT License

---

**Theme Course Pro** - Dein Weg zum erfolgreichen Online-Kurs-Business 🚀
