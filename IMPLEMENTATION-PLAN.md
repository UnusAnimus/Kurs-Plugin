# Theme Course Pro - Vertiefter Umsetzungsplan

## Übersicht

Dieses Dokument dokumentiert den Fortschritt bei der Umsetzung des 3-Phasen-Plans zur Entwicklung von Theme Course Pro zu einem marktfähigen, skalierbaren LMS-Plugin.

---

## 🎨 Design-System Analyse

### Bestehendes Farbschema (tcp-admin-variables.css)
```css
--tcp-brand-primary: #6366f1;     /* Indigo - Hauptfarbe */
--tcp-brand-secondary: #10b981;   /* Emerald - Erfolg */
--tcp-brand-accent: #f59e0b;      /* Amber - Warnung */
--tcp-wp-blue: #2271b1;           /* WordPress Blue */
```

### UI-Komponenten Konsistenz
| Komponente | Status | Notizen |
|------------|--------|---------|
| Cards (`.tcp-card`) | ✅ Konsistent | 12px radius, shadow-system |
| Buttons | ⚠️ Gemischt | WordPress + Custom Buttons |
| Grids | ✅ Konsistent | CSS Grid mit auto-fill |
| Spacing | ✅ Konsistent | 8px Grid System |
| Icons | ✅ Konsistent | TCP_Icons Klasse |

### Architektur-Übersicht
```
theme-course-pro/
├── admin/                    # Admin-spezifischer Code
│   ├── views/               # PHP View Templates
│   ├── css/                 # Admin Styles
│   └── js/                  # Admin JavaScript
├── public/                   # Frontend Code
│   ├── css/                 # Frontend Styles
│   └── js/                  # Frontend JavaScript
├── includes/                 # Legacy PHP Klassen (TCP_*)
├── src/                      # Moderne PSR-4 Klassen
│   ├── Api/                 # REST Controllers
│   ├── Auth/                # JWT Authentication
│   ├── Core/                # Plugin Bootstrap
│   ├── Integrations/        # WooCommerce etc.
│   └── Notifications/       # Benachrichtigungen
└── templates/               # Frontend Templates
```

---

## Phase 1 – Technische Exzellenz herstellen

### 1.1 Code-Refactoring & Dokumentation ✅ ABGESCHLOSSEN

| Aufgabe | Status | Notizen |
|---------|--------|---------|
| Composer.json erstellen | ✅ DONE | PSR-4 Autoloading konfiguriert |
| Namespace-Struktur implementieren | ✅ DONE | `ThemeCoursePro\` Namespace |
| src/ Ordnerstruktur anlegen | ✅ DONE | Core, Api, Course, Quiz, etc. |
| PHPDoc-Blöcke hinzufügen | ✅ DONE | Alle neuen Klassen dokumentiert |
| README.md erstellen | ✅ DONE | Vollständige Dokumentation |
| CONTRIBUTING.md erstellen | ✅ DONE | Contributor Guidelines |
| Settings konsolidieren | ✅ DONE | Zentrale TCP_Settings Klasse |
| Logging-System implementieren | ✅ DONE | TCP_Logger mit Debug-Modus |
| Globale Hilfsfunktionen | ✅ DONE | functions.php erstellt |

### 1.2 Sicherheits-Hardening ✅ ABGESCHLOSSEN

| Aufgabe | Status | Notizen |
|---------|--------|---------|
| AJAX-Nonces überprüfen | ✅ DONE | TCP_Security::verify_ajax_nonce() |
| Capabilities prüfen | ✅ DONE | In TCP_Security implementiert |
| SQL-Queries mit prepare() | ✅ DONE | Admin Views und Core Classes gefixt |
| Input-Sanitization | ✅ DONE | TCP_Security::sanitize() |
| Output-Escaping | ✅ DONE | TCP_Security::escape() |
| API-Keys verschlüsseln | ✅ DONE | AES-256-GCM Verschlüsselung |
| Rate Limiting | ✅ DONE | TCP_Security::check_rate_limit() |

### 1.3 Performance & Skalierung

| Aufgabe | Status | Priorität | Aufwand | Beschreibung |
|---------|--------|-----------|---------|--------------|
| Transients implementieren | ✅ DONE | - | - | tcp_get_transient() Helper |
| Object Caching vorbereiten | ✅ DONE | - | - | wp_cache_flush() Support |
| **Lazy Loading** | ✅ DONE | - | - | Native lazy loading + Intersection Observer für Videos |
| **Pagination** | ✅ DONE | - | - | Leaderboard mit Pagination (20/Seite) |
| **Infinite Scroll** | ⬜ TODO | 🟢 NIEDRIG | 2h | Optional für Kursgalerie |

#### 📋 Lazy Loading - Umsetzungsdetails
**Wo einbauen:**
- `templates/course-card.php` - Kursbilder
- `templates/single-course.php` - Video-Embeds
- `admin/views/certificates.php` - Template-Vorschauen

**Implementierung:**
```php
// In TCP_Public::enqueue_styles()
add_filter('wp_lazy_loading_enabled', '__return_true');

// Für Videos: Intersection Observer in tcp-public.js
```

#### 📋 Pagination - Umsetzungsdetails
**Bereits vorhanden in:**
- `admin/views/students.php` ✅ (20 pro Seite)

**Noch zu implementieren:**
- `admin/views/gamification.php` → Leaderboard Tab
- Frontend Kurs-Archiv → `archive-tcp_course.php`
- REST API → Bereits in Controllers vorhanden

### 1.4 UX-Optimierung

| Aufgabe | Status | Priorität | Aufwand | Beschreibung |
|---------|--------|-----------|---------|--------------|
| CSS Custom Properties | ✅ DONE | - | - | :root Variablen definiert |
| Icon-Größen standardisieren | ✅ DONE | - | - | 18px-64px Skala |
| **Responsive Design** | ✅ DONE | - | - | Mobile-First Media Queries für Admin + Frontend |
| **Tooltips** | ✅ DONE | - | - | Pure CSS Tooltips mit data-tooltip |
| **Animationen** | ✅ DONE | - | - | Shimmer, Transitions, Hover-Effects |
| **Undo/Redo** | ⬜ TODO | 🟢 NIEDRIG | 6h | Quiz-Builder, Curriculum |
| **Accessibility (A11y)** | ✅ DONE | - | - | ARIA, Focus States, Skip Links |

#### 📋 Responsive Design - Umsetzungsdetails
**Breakpoints (konsistent mit WordPress):**
```css
/* In tcp-admin.css & tcp-public.css */
@media (max-width: 782px) { /* Tablet */ }
@media (max-width: 600px) { /* Mobile */ }
```

**Zu optimierende Bereiche:**
1. `.tcp-stats-grid` → 1 Spalte auf Mobile
2. `.tcp-templates-grid` → 1 Spalte auf Mobile
3. `.tcp-badges-grid` → 2 Spalten auf Tablet, 1 auf Mobile
4. Nav-Tabs → Horizontal Scroll auf Mobile
5. Tabellen → Responsive Cards auf Mobile

#### 📋 Tooltips - Umsetzungsdetails
**Implementierung:**
```php
// Einfache CSS-Tooltips mit data-tooltip Attribut
<span data-tooltip="Hilfetext hier"><?php echo TCP_Icons::get('help-circle', 16); ?></span>
```

```css
[data-tooltip] {
    position: relative;
    cursor: help;
}
[data-tooltip]:hover::after {
    content: attr(data-tooltip);
    position: absolute;
    /* ... Styling */
}
```

#### 📋 Accessibility - Umsetzungsdetails
**Checkliste:**
- [x] `aria-label` für Icon-only Buttons
- [x] `role="button"` für klickbare Divs
- [x] Focus-States (`:focus-visible`)
- [x] Skip-Links für Navigation
- [x] Kontrast-Ratio ≥ 4.5:1 prüfen
- [x] `prefers-reduced-motion` respektieren

---

## Phase 2 – Produkt-Marktfähigkeit ✅ GRÖßTENTEILS ABGESCHLOSSEN

### 2.1 Erweiterte Funktionen

| Aufgabe | Status | Priorität | Notizen |
|---------|--------|-----------|---------|
| REST-API Endpoints | ✅ DONE | - | Courses, Quiz, Gamification Controller |
| REST-API Base | ✅ DONE | - | RestController Basisklasse |
| Quiz REST-API | ✅ DONE | - | QuizController mit Attempts |
| Gamification REST-API | ✅ DONE | - | GamificationController |
| JWT Authentication | ✅ DONE | - | JWTHandler, JWTMiddleware |
| Rate Limiting (API) | ✅ DONE | - | RateLimiter für API-Schutz |
| Notifications System | ✅ DONE | - | NotificationManager |
| WooCommerce Integration | ✅ DONE | - | Kursverkauf, Subscriptions |
| **Community-Modul** | ⬜ TODO | 🟡 MITTEL | Diskussionen unter Kursen |
| **Peer-Review-System** | ⬜ TODO | 🟢 NIEDRIG | Feedback zwischen Lernenden |
| **Multi-Instructor** | ⬜ TODO | 🟢 NIEDRIG | Mehrere Dozenten pro Kurs |

#### 📋 Community-Modul - Umsetzungsdetails
**Neue Dateien:**
```
src/Community/
├── DiscussionManager.php    # CRUD für Diskussionen
├── CommentManager.php       # Kommentare verwalten
└── CommunityController.php  # REST API
```

**Datenbank-Tabellen:**
```sql
wp_tcp_discussions (id, course_id, lesson_id, user_id, title, content, created_at)
wp_tcp_discussion_replies (id, discussion_id, user_id, content, created_at)
```

**Integration:**
- Tab in Kurs-Einzelansicht: "Diskussion"
- Benachrichtigungen bei Antworten
- @Mentions für Benutzer

### 2.2 Professionelles Branding

| Aufgabe | Status | Priorität | Notizen |
|---------|--------|-----------|---------|
| **Styleguide** | ⬜ TODO | 🟢 NIEDRIG | docs/STYLEGUIDE.md |
| **Admin-Branding** | ⚠️ TEILWEISE | 🟢 NIEDRIG | Farben definiert, Logo fehlt |
| **Grafische Assets** | ⬜ TODO | 🟢 NIEDRIG | Logo, Screenshots |
| **RTL-Support** | ⬜ TODO | 🟢 NIEDRIG | Für arabische Märkte |

### 2.3 Marketing & Vertrieb (NICHT TECHNISCH)

| Aufgabe | Status | Notizen |
|---------|--------|---------|
| Landing Page | ⬜ TODO | Externe Website |
| Dokumentation | ⬜ TODO | docs.theme-course-pro.de |
| Pricing-Modell | ⬜ TODO | Business-Entscheidung |

---

## Phase 3 – Enterprise & Skalierung (ZUKUNFT)

### 3.1 B2B-Angebote

| Aufgabe | Priorität | Aufwand | Beschreibung |
|---------|-----------|---------|--------------|
| White-Label | 🟡 MITTEL | 1 Tag | Filter für Branding-Elemente |
| Multi-Tenancy | 🔴 HOCH | 1 Woche | WordPress Multisite Support |
| SCORM/xAPI | 🟡 MITTEL | 3 Tage | Export für Enterprise LMS |
| SSO (SAML/OAuth2) | 🟡 MITTEL | 2 Tage | Enterprise Auth |

### 3.2 KI-Monetarisierung

| Aufgabe | Priorität | Aufwand | Beschreibung |
|---------|-----------|---------|--------------|
| Adaptive Learning | 🔴 HOCH | 1 Woche | Personalisierte Lernpfade |
| Kursgenerator v2 | 🟡 MITTEL | 3 Tage | Vollautomatische Kurse |
| Credits-System | 🟡 MITTEL | 1 Tag | KI-Nutzung abrechnen |

---

## 🚀 Empfohlene Umsetzungsreihenfolge

### Sprint 1: Performance & Mobile (1 Tag) ✅ ABGESCHLOSSEN
1. ✅ **Lazy Loading** (2h) - Schneller Gewinn für Core Web Vitals
2. ✅ **Responsive Design** (4h) - Mobile Nutzung verbessern
3. ✅ **Pagination vervollständigen** (2h) - Leaderboard + Frontend

### Sprint 2: UX & Accessibility (0.5 Tage) ✅ ABGESCHLOSSEN
4. ✅ **Tooltips** (2h) - Bessere Hilfe für Nutzer
5. ✅ **A11y Basics** (2h) - ARIA Labels, Focus States, Skip Links

### Sprint 3: Community (Optional, 1-2 Tage)
6. **Community-Modul** - Diskussionen unter Kursen

---

## 🔍 Code-Konsistenz Checkliste

### ✅ Bereits konsistent:
- [x] CSS Custom Properties (Farben, Spacing, Shadows)
- [x] Grid-System (CSS Grid mit auto-fill)
- [x] Card-Komponenten (`.tcp-card`)
- [x] Icon-System (`TCP_Icons::get()`)
- [x] Namespace-Struktur (`ThemeCoursePro\`)
- [x] Badge-Cards mit BEM-Klassen
- [x] Responsive Media Queries

### ⚠️ Zu vereinheitlichen:
- [x] ~~Inline-Styles in `gamification.php`~~ → Bereinigt
- [ ] Button-Styles (WordPress vs Custom)
- [ ] Tabellen-Styles (wp-list-table vs custom)
- [ ] Modal-Komponente standardisieren

### 📐 Neue Komponenten sollten folgen:
```php
// PHP Komponente Template
<div class="tcp-{component-name}">
    <div class="tcp-{component-name}__header">
    <div class="tcp-{component-name}__body">
    <div class="tcp-{component-name}__footer">
</div>
```

```css
/* CSS BEM Naming */
.tcp-{component} { }
.tcp-{component}__element { }
.tcp-{component}--modifier { }
```

---

## Änderungsprotokoll

- ✅ WooCommerce Integration implementiert:
  - Produkt-Kurs-Verknüpfung (Single und Multiple)
  - Automatische Kursfreischaltung bei Kauf
  - WooCommerce Subscriptions Support
  - Membership Levels (Basic, Pro, Unlimited)
  - Refund-Handling mit automatischem Zugriffsentzug
  - My Account "Meine Kurse" Tab
  - Course Access Filter für Berechtigungsprüfung

### 2025-01-15
- ✅ JWT Authentication implementiert:
  - JWTHandler: Token-Generierung, Validierung, Refresh, Blacklist
  - JWTMiddleware: Automatische Token-Authentifizierung für REST API
  - AuthController: Login, Logout, Refresh, Validate, Profile Endpoints
- ✅ RestController erweitert mit JWT-Auth-Methoden (check_jwt_auth, check_any_auth, get_user_id_from_jwt)
- ✅ RateLimiter für API-Schutz implementiert:
  - Verschiedene Limits für Auth, API, Submission, Search
  - Rate Limit Headers (X-RateLimit-Limit, Remaining, Reset)
  - Whitelist-Support
- ✅ NotificationManager implementiert:
  - E-Mail und In-App Benachrichtigungen
  - 13 Benachrichtigungstypen (course_enrolled, quiz_passed, badge_earned, etc.)
  - User Preferences für Benachrichtigungen
  - Automatische Kurserinnerungen per Cron
- ✅ NotificationsController REST-API:
  - GET /notifications - Liste mit Pagination und Filtern
  - GET /notifications/unread-count - Ungelesene Anzahl
  - POST /notifications/{id}/read - Als gelesen markieren
  - POST /notifications/read-all - Alle als gelesen markieren
  - DELETE /notifications/{id} - Löschen
  - GET/POST /notifications/preferences - Einstellungen
- ✅ Plugin.php aktualisiert mit neuen Controller-Registrierungen

### 2025-11-30
- ✅ composer.json erstellt mit PSR-4 Autoloading und Dev-Dependencies
- ✅ README.md mit vollständiger Dokumentation erstellt
- ✅ CONTRIBUTING.md mit Contributor Guidelines erstellt
- ✅ functions.php mit globalen Hilfsfunktionen erstellt
- ✅ TCP_Logger Klasse für Logging implementiert
- ✅ TCP_Security Klasse für Sicherheit implementiert
- ✅ TCP_Settings Klasse für zentrale Einstellungen implementiert
- ✅ TCP_Ajax Klasse für AJAX-Handler implementiert
- ✅ Settings-JavaScript für Admin-Tools erstellt
- ✅ API-Key Verschlüsselung mit AES-256-GCM
- ✅ Rate Limiting implementiert
- ✅ CSS Icon-Variablen implementiert (Phase 1.4)
- ✅ Icon-Größen standardisiert auf 18px-64px Skala (Phase 1.4)
- ✅ src/ Verzeichnisstruktur mit PSR-4 Namespaces erstellt
- ✅ ThemeCoursePro\Core\Container Service Container implementiert
- ✅ ThemeCoursePro\Core\Plugin Bootstrap-Klasse erstellt
- ✅ ThemeCoursePro\Api\RestController Basis-Klasse erstellt
- ✅ ThemeCoursePro\Api\CoursesController REST-Endpunkte implementiert
- ✅ SQL-Queries mit $wpdb->prepare() abgesichert (certificates.php, gamification.php, students.php, admin-menu.php, class-tcp-gamification.php)
- ✅ ThemeCoursePro\Api\QuizController REST-Endpunkte implementiert (start, submit, answers, attempts)
- ✅ ThemeCoursePro\Api\GamificationController REST-Endpunkte implementiert (points, badges, leaderboard, level, streak, stats)
- ✅ Plugin.php erweitert mit REST Controller Registrierung

---

## Nächste Schritte

1. **Community-Modul** - Diskussionsforum für Kurse
2. **Undo/Redo** - Quiz-Builder, Curriculum
3. **Styleguide** - docs/STYLEGUIDE.md erstellen

---

## Änderungsprotokoll

### 2025-12-01 (Sprint 2 - Accessibility)
- ✅ **Accessibility CSS** (`tcp-accessibility.css`) erstellt:
  - `.tcp-sr-only` - Screen Reader Only Klasse
  - `.tcp-skip-link` - Skip Navigation Links
  - `:focus-visible` States für alle interaktiven Elemente
  - High Contrast Mode Support (`@media (prefers-contrast: high)`)
  - Reduced Motion Support
  - ARIA Live Regions für dynamische Ankündigungen
  - Status Messages (success, error, warning, info)
  - Progress Bar Accessibility
  - Required Field Indicators
  - Loading State Accessibility
- ✅ **Analytics Page** komplett überarbeitet:
  - Alle Inline-Styles durch CSS-Klassen ersetzt
  - ARIA-Labels für alle interaktiven Elemente
  - Skip-Link zur Hauptstatistik
  - Live Region für dynamische Updates
  - Semantische HTML-Struktur (article, section, nav)
  - Neue CSS-Klassen: `.tcp-stat-card--primary/success/purple/warning`
  - Bar Chart mit `role="img"` und `aria-label`
  - Top Courses als geordnete Liste mit CSS Counter
- ✅ **Students Page** mit A11y erweitert:
  - `role="main"` und `aria-label` für Hauptcontainer
  - Skip-Link zur Schülertabelle
  - Labels für Filter-Formulare
  - Progress Bars mit `role="progressbar"`, `aria-valuenow/min/max`
  - Avatar `alt` Attribute
  - `<time>` Element für Datumsangaben
  - Pagination mit Screen Reader Text
- ✅ **Earnings Page** mit A11y erweitert:
  - Semantische Struktur mit Sections
  - ARIA-Labels für alle Statistik-Karten
  - Notice mit `role="alert"` für Warnungen
  - Coming Soon Badge für deaktivierte Buttons
- ✅ **JavaScript Accessibility** hinzugefügt:
  - Keyboard Navigation Detection (`.tcp-keyboard-nav`)
  - Skip Link Smooth Scroll
  - `window.tcpAnnounce()` für Screen Reader Announcements
  - ESC-Key für Modal Close
  - Clipboard Copy mit Feedback
- ✅ **Tooltips** als DONE markiert (bereits in Sprint 1 implementiert)

### 2025-12-01 (Sprint 1)
- ✅ **Lazy Loading** implementiert:
  - Native WordPress lazy loading aktiviert (`wp_lazy_loading_enabled`)
  - `loading="lazy"` und `decoding="async"` für alle Bilder
  - Intersection Observer für Video Lazy Loading (YouTube, Vimeo, HTML5)
  - CSS Shimmer-Animation für Placeholder während des Ladens
  - `TCP_Public::get_lazy_thumbnail()` Helper-Methode
- ✅ **Responsive Design** implementiert:
  - Admin: Media Queries für 782px (Tablet) und 600px (Mobile)
  - Frontend: Kurs-Grid passt sich an (3→2→1 Spalten)
  - Mobile: Horizontale Kurs-Cards für bessere Platznutzung
  - Horizontal Scroll für Nav-Tabs auf Mobile
  - `prefers-reduced-motion` Support für Accessibility
- ✅ **Pagination** vervollständigt:
  - Leaderboard in gamification.php mit 20 Einträgen pro Seite
  - Rang-Berechnung berücksichtigt aktuelle Seite
  - WordPress paginate_links() für Navigation
- ✅ **Inline-Styles bereinigt**:
  - gamification.php: Alle style="" Attribute durch CSS-Klassen ersetzt
  - Neue BEM-Klassen: `.tcp-badge-card`, `.tcp-badge-icon`, `.tcp-badge-title`, `.tcp-badge-desc`
  - Varianten: `.tcp-badge-card--add`, `.tcp-badge-icon--muted`, `.tcp-badge-title--muted`
  - `.tcp-nav-tabs`, `.tcp-section-title` für konsistente Styles

