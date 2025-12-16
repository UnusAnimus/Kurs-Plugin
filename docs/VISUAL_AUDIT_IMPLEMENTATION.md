# Visuelles Audit - Umsetzungsplan

## Übersicht

| Phase | Beschreibung | Priorität | Status |
|-------|--------------|-----------|--------|
| **Phase 1** | Icon-Größen CSS-Variablen | KRITISCH | ✅ ERLEDIGT |
| **Phase 2** | Frontend Icon-Größen anpassen | HOCH | ✅ ERLEDIGT |
| **Phase 3** | Admin Icon-Größen optimieren | MITTEL | 🔄 Offen |
| **Phase 4** | Platzhalter-Bilder verbessern | MITTEL | ✅ ERLEDIGT |
| **Phase 5** | Bewertungs-System visualisieren | NIEDRIG | 🔄 Offen |

---

## Phase 1: CSS Icon-Variablen ✅ ERLEDIGT

### Änderungen in `tcp-public.css`:

```css
:root {
    /* Icon Größen (4px Grid) */
    --tcp-icon-xs: 14px;    /* Sehr klein, nur für kompakte Bereiche */
    --tcp-icon-sm: 18px;    /* Klein, Inline-Icons */
    --tcp-icon-md: 24px;    /* Standard, Navigation, Info-Box */
    --tcp-icon-lg: 32px;    /* Groß, Stat-Cards, CTA */
    --tcp-icon-xl: 48px;    /* Extra groß, Hero, Modals */
}
```

### Neue Icon Base Styles:
- `.tcp-icon` Basis-Klasse mit flexbox
- Hover-Effekte mit `transform: scale(1.1)`
- Icon+Text Spacing automatisch

---

## Phase 2: Frontend Icon-Größen ✅ ERLEDIGT

### Änderungen durchgeführt:

| Bereich | Vorher | Nachher | Datei |
|---------|--------|---------|-------|
| Kurs-Meta Duration | 14px | 18px | class-tcp-public.php |
| Kurs-Meta Students | 14px | 18px | class-tcp-public.php |
| Leaderboard Punkte | 14px | 18px | class-tcp-public.php |
| Download Button | 16px | 20px | class-tcp-public.php |
| Lesson Complete | 16px | 20px | class-tcp-public.php |
| Rating Badge | 14px | 18px | single-tcp_course.php |
| Course Meta (Teilnehmer) | Dashicon | TCP_Icons 20px | single-tcp_course.php |
| Course Meta (Clock) | Dashicon | TCP_Icons 20px | single-tcp_course.php |
| Placeholder Icon | Dashicon | TCP_Icons 64px | single-tcp_course.php |
| CTA Buttons | Dashicons | TCP_Icons 20px | single-tcp_course.php |
| Course Includes | Dashicons | TCP_Icons 22px | single-tcp_course.php |
| Dashboard Punkte | 16px | 20px | class-tcp-student-dashboard.php |
| Dashboard Nav | 18px | 20px | class-tcp-student-dashboard.php |

---

## Phase 3: Admin Icon-Größen 🔄 OFFEN

### Noch zu erledigen:
- [ ] Section Headers von 20px auf 24px
- [ ] Activity Icons von 16px auf 18px

---

## Phase 4: Platzhalter-Bilder ✅ ERLEDIGT

### CSS hinzugefügt in `tcp-public.css`:

```css
.tcp-course-placeholder {
    background: linear-gradient(135deg, var(--tcp-primary) 0%, #6366f1 50%, #8b5cf6 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    height: 180px;
    color: white;
    font-size: 64px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: -2px;
}
```

---

## Phase 5: Bewertungs-System 🔄 OFFEN

### Noch zu erledigen:
- [ ] Star-Rating Component mit gefüllten/leeren Sternen
- [ ] Goldene Farbe für Sterne
- [ ] Rating-Balken für Verteilung

---

## Implementierungs-Checkliste

### ✅ Sofort (Phase 1 + 2):
- [x] CSS-Variablen für Icon-Größen definieren
- [x] Icon-Styles mit Hover-Effekten
- [x] Kurs-Karten Icons auf 18px
- [x] Leaderboard Icons auf 18px
- [x] Lesson Actions auf 20px
- [x] Course-Info-Box Icons auf 22px
- [x] Dashicons durch TCP_Icons ersetzt
- [x] Dashboard Navigation auf 20px

### Diese Woche (Phase 3):
- [ ] Admin Header Icons auf 24px
- [ ] Activity Icons auf 18px
- [ ] Quick Action Icons auf 18px

### Nächste Woche (Phase 4 + 5):
- [x] Placeholder-Gradients CSS vorbereitet
- [ ] Star-Rating Component erstellen
- [ ] Responsive Icon-Größen testen

---

## Geänderte Dateien

### CSS:
1. `public/css/tcp-public.css` - Icon-Variablen, Base Styles, Placeholder
2. `public/css/tcp-single-course.css` - Course Includes, Meta, Placeholder Icons
3. `public/css/dashboard.css` - Navigation und Points Icon Styles

### PHP:
1. `public/class-tcp-public.php` - Icon-Größen erhöht
2. `templates/single-tcp_course.php` - Dashicons → TCP_Icons, Größen erhöht
3. `includes/frontend/class-tcp-student-dashboard.php` - Navigation Icons erhöht

---

## Icon-Größen Referenz (Final)

| Verwendung | Alte Größe | Neue Größe | Variable |
|------------|------------|------------|----------|
| Meta-Info (Karten) | 14px | 18px | `--tcp-icon-sm` |
| Navigation | 18px | 20px | `--tcp-icon-md` |
| Buttons/Actions | 16px | 20px | `--tcp-icon-md` |
| Course Includes | 14px | 22px | Custom |
| Stat Cards | 32px | 32px | `--tcp-icon-lg` |
| Modals/Hero | 48px | 48px | `--tcp-icon-xl` |
| Placeholder | 20px | 64px | Custom |
