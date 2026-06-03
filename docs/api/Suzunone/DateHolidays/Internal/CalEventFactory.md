# CalEventFactory

**Namespace:** `Suzunone\DateHolidays\Internal`

class **CalEventFactory**

CalEvent

Return the expected value.
JavaScript CalEventFactory.js

## Methods

| Return | Method | Description |
|---|---|---|
| CalEvent | [create()](#create) | Return the expected value. |

---

## Method Details

### create

```php
static public CalEvent create($opts)
```

Return the expected value.

fn :
- 'easter' / 'orthodox' -> EasterCalEvent
Julian day handling.
- 'islamic' -> HijriCalEvent
- 'hebrew' -> HebrewCalEvent
- 'jalaali' -> JalaaliCalEvent
- 'chinese' / 'korean' / 'vietnamese' -> ChineseCalEvent
- 'equinox' -> EquinoxCalEvent
- 'bengali-revised' -> BengaliRevisedCalEvent
Gregorian calendar handling.

CalEventFactory calendar event.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| array | `$opts` | —  |  |

**Returns:** [CalEvent](../../../Suzunone/DateHolidays/Internal/CalEvent.md) — Result value.
---

