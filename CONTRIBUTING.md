# Beitragen zu Theme Course Pro

Vielen Dank für dein Interesse, zu Theme Course Pro beizutragen! 🎉

## 📋 Inhaltsverzeichnis

- [Verhaltenskodex](#verhaltenskodex)
- [Wie kann ich beitragen?](#wie-kann-ich-beitragen)
- [Entwicklungsumgebung einrichten](#entwicklungsumgebung-einrichten)
- [Coding Standards](#coding-standards)
- [Pull Request Prozess](#pull-request-prozess)
- [Bug Reports](#bug-reports)
- [Feature Requests](#feature-requests)

## 🤝 Verhaltenskodex

Dieses Projekt und alle Teilnehmer unterliegen unserem Verhaltenskodex. Durch deine Teilnahme erklärst du dich bereit, diesen Kodex einzuhalten.

- Sei respektvoll und inklusiv
- Konstruktive Kritik ist willkommen
- Fokussiere dich auf das Beste für die Community
- Zeige Empathie gegenüber anderen Community-Mitgliedern

## 💡 Wie kann ich beitragen?

### Arten von Beiträgen

1. **Bug Reports** - Fehler finden und melden
2. **Feature Requests** - Neue Funktionen vorschlagen
3. **Code** - Bugfixes und Features implementieren
4. **Dokumentation** - Docs verbessern und erweitern
5. **Übersetzungen** - In andere Sprachen übersetzen
6. **Testing** - Manuelles und automatisiertes Testen

## 🛠️ Entwicklungsumgebung einrichten

### Voraussetzungen

- PHP 8.0 oder höher
- Composer
- Node.js 18+ und npm
- WordPress 6.0+ (lokale Installation)
- Git

### Installation

```bash
# 1. Repository klonen
git clone https://github.com/theme-course-pro/theme-course-pro.git

# 2. In WordPress plugins-Verzeichnis verschieben/verlinken
cd theme-course-pro

# 3. PHP-Abhängigkeiten installieren
composer install

# 4. Node-Abhängigkeiten installieren
npm install

# 5. Assets bauen (Entwicklung)
npm run dev

# 6. Assets bauen (Produktion)
npm run build
```

### Nützliche Befehle

```bash
# PHP Code Standard prüfen
composer phpcs

# PHP Code automatisch formatieren
composer phpcbf

# PHP Unit Tests ausführen
composer test

# JavaScript/CSS beobachten
npm run watch

# Alle Assets bauen
npm run build
```

## 📏 Coding Standards

### PHP

Wir folgen den [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/wordpress-coding-standards/php/).

```php
<?php
/**
 * Kurze Beschreibung der Datei.
 *
 * Längere Beschreibung der Datei (optional).
 *
 * @package ThemeCoursePro
 * @subpackage Core
 * @since 1.0.0
 */

namespace ThemeCoursePro\Core;

// Verhindere direkten Zugriff.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Klassen-Beschreibung.
 *
 * Längere Beschreibung (optional).
 *
 * @since 1.0.0
 */
class Example_Class {

    /**
     * Eigenschaft-Beschreibung.
     *
     * @since 1.0.0
     * @var string
     */
    private string $property = '';

    /**
     * Konstruktor.
     *
     * @since 1.0.0
     */
    public function __construct() {
        // Initialisierung.
    }

    /**
     * Methoden-Beschreibung.
     *
     * @since 1.0.0
     *
     * @param int    $id   Parameter-Beschreibung.
     * @param string $name Parameter-Beschreibung.
     *
     * @return bool Rückgabewert-Beschreibung.
     */
    public function example_method( int $id, string $name = '' ): bool {
        // Implementierung.
        return true;
    }
}
```

### Namenskonventionen

| Element | Konvention | Beispiel |
|---------|------------|----------|
| Klassen | `Pascal_Case` | `Course_Manager` |
| Methoden | `snake_case` | `get_course_by_id()` |
| Eigenschaften | `snake_case` | `$course_id` |
| Konstanten | `UPPER_SNAKE_CASE` | `TCP_VERSION` |
| Hooks | `snake_case` mit Präfix | `tcp_course_completed` |
| Dateien | `class-tcp-{name}.php` | `class-tcp-course.php` |

### JavaScript

Wir folgen den [WordPress JavaScript Coding Standards](https://developer.wordpress.org/coding-standards/wordpress-coding-standards/javascript/).

```javascript
/**
 * Modul-Beschreibung.
 *
 * @package ThemeCoursePro
 * @since 1.0.0
 */

( function( $ ) {
    'use strict';

    /**
     * Initialisiert das Modul.
     *
     * @since 1.0.0
     */
    const init = function() {
        bindEvents();
    };

    /**
     * Bindet Event-Handler.
     *
     * @since 1.0.0
     */
    const bindEvents = function() {
        $( '.tcp-button' ).on( 'click', handleButtonClick );
    };

    /**
     * Behandelt Button-Klicks.
     *
     * @since 1.0.0
     * @param {Event} event Das Click-Event.
     */
    const handleButtonClick = function( event ) {
        event.preventDefault();
        // Implementierung.
    };

    // Initialisierung bei DOM-Ready.
    $( document ).ready( init );

}( jQuery ) );
```

### CSS/SCSS

Wir verwenden CSS Custom Properties und BEM-Naming:

```css
/**
 * Komponenten-Beschreibung.
 *
 * @package ThemeCoursePro
 * @since 1.0.0
 */

/* ==========================================================================
   Course Card
   ========================================================================== */

.tcp-course-card {
    background: var(--tcp-bg-white);
    border-radius: var(--tcp-radius-lg);
    padding: var(--tcp-spacing-md);
}

.tcp-course-card__title {
    font-size: var(--tcp-font-lg);
    font-weight: var(--tcp-font-bold);
    margin-bottom: var(--tcp-spacing-sm);
}

.tcp-course-card__title--featured {
    color: var(--tcp-primary);
}

.tcp-course-card__meta {
    display: flex;
    gap: var(--tcp-spacing-xs);
}
```

## 🔄 Pull Request Prozess

### Vor dem PR

1. **Issue erstellen** - Diskutiere größere Änderungen zuerst
2. **Branch erstellen** - Von `develop` abzweigen
3. **Coding Standards** - `composer phpcs` muss bestehen
4. **Tests schreiben** - Für neue Features und Bugfixes
5. **Dokumentation** - README, PHPDoc, Inline-Kommentare

### Branch-Naming

```
feature/kurze-beschreibung    # Neue Features
bugfix/kurze-beschreibung     # Bugfixes
hotfix/kurze-beschreibung     # Dringende Fixes
docs/kurze-beschreibung       # Dokumentation
refactor/kurze-beschreibung   # Code-Refactoring
```

### PR erstellen

1. **Titel**: Kurze, prägnante Beschreibung
2. **Beschreibung**: Was, warum, wie
3. **Issue verlinken**: `Fixes #123` oder `Closes #123`
4. **Screenshots**: Bei UI-Änderungen
5. **Checkliste**: Alle Punkte abhaken

### PR-Template

```markdown
## Beschreibung
Kurze Beschreibung der Änderungen.

## Art der Änderung
- [ ] Bugfix (behebt ein Problem)
- [ ] Feature (fügt neue Funktionalität hinzu)
- [ ] Breaking Change (ändert bestehendes Verhalten)
- [ ] Dokumentation

## Wie wurde getestet?
Beschreibe die Tests, die du durchgeführt hast.

## Checkliste
- [ ] Mein Code folgt den Coding Standards
- [ ] Ich habe meinen Code selbst reviewed
- [ ] Ich habe Kommentare hinzugefügt (bei komplexem Code)
- [ ] Ich habe die Dokumentation aktualisiert
- [ ] Meine Änderungen erzeugen keine neuen Warnungen
- [ ] Ich habe Tests hinzugefügt
- [ ] Alle Tests bestehen lokal
```

## 🐛 Bug Reports

### Guter Bug Report enthält:

1. **Titel**: Kurze Zusammenfassung
2. **Umgebung**: WordPress-Version, PHP-Version, Browser
3. **Schritte zum Reproduzieren**
4. **Erwartetes Verhalten**
5. **Tatsächliches Verhalten**
6. **Screenshots/Videos** (wenn hilfreich)
7. **Error Logs** (wenn vorhanden)

### Bug Report Template

```markdown
## Beschreibung
Klare Beschreibung des Bugs.

## Umgebung
- WordPress: x.x.x
- PHP: x.x.x
- Theme Course Pro: x.x.x
- Browser: Chrome/Firefox/Safari x.x

## Schritte zum Reproduzieren
1. Gehe zu '...'
2. Klicke auf '...'
3. Scrolle zu '...'
4. Siehe Fehler

## Erwartetes Verhalten
Was sollte passieren.

## Tatsächliches Verhalten
Was passiert stattdessen.

## Screenshots
Falls zutreffend, füge Screenshots hinzu.

## Zusätzlicher Kontext
Weitere relevante Informationen.
```

## ✨ Feature Requests

### Guter Feature Request enthält:

1. **Problem**: Welches Problem löst das Feature?
2. **Lösung**: Deine vorgeschlagene Lösung
3. **Alternativen**: Andere Lösungsansätze
4. **Kontext**: Warum ist dieses Feature wichtig?

### Feature Request Template

```markdown
## Problem
Beschreibe das Problem, das dieses Feature lösen soll.

## Vorgeschlagene Lösung
Beschreibe deine Idee für die Lösung.

## Alternativen
Hast du andere Lösungen in Betracht gezogen?

## Zusätzlicher Kontext
Screenshots, Mockups, oder weitere Informationen.
```

## 📜 Lizenz

Durch deinen Beitrag stimmst du zu, dass dein Code unter der GPL v2 oder später lizenziert wird.

## 🙏 Danke!

Vielen Dank, dass du dir die Zeit nimmst, zu Theme Course Pro beizutragen! Jeder Beitrag macht das Projekt besser. 💪
