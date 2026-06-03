# HebrewCalendar

**Namespace:** `Suzunone\DateHolidays\Internal`

class **HebrewCalendar**

Calendar lookup table.

JavaScript date-holidays-parser internal/hebrew-calendar.js PHP

## Constants

| Modifier | Name | Description |
|---|---|---|
| public | `BASE_YEAR` | Implementation note. |
| public | `MONTHS` | Implementation note. |

## Methods

| Return | Method | Description |
|---|---|---|
| array | [getCalendar()](#getcalendar) | Gregorian calendar handling. |

---

## Method Details

### getCalendar

```php
static public array getCalendar()
```

Gregorian calendar handling.

calendar[gregorianYear][hebrewMonth-1] = [gMonth(0-indexed), gDay, hebrewYearOffset]
[gMonth1, gDay1, offset1, gMonth2, gDay2, offset2] 6
null

**Returns:** array
---

