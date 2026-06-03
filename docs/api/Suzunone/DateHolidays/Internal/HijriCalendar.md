# HijriCalendar

**Namespace:** `Suzunone\DateHolidays\Internal`

class **HijriCalendar**

Calendar lookup table.

JavaScript date-holidays-parser internal/hijri-calendar.js PHP

## Constants

| Modifier | Name | Description |
|---|---|---|
| public | `BASE_YEAR` | Gregorian calendar handling. |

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

calendar[gregorianYear][hijriMonth-1] = [gMonth(0-indexed), gDay, hijriYearOffset]
[gMonth1, gDay1, offset1, gMonth2, gDay2, offset2] 6

**Returns:** array
---

