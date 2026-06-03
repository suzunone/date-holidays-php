# HebrewCalEvent

**Namespace:** `Suzunone\DateHolidays\CalEvents`

class **HebrewCalEvent** extends [CalEvent](../../../Suzunone/DateHolidays/Internal/CalEvent.md)

HebrewCalEvent calendar event.

Date handling.
Implementation note.

## Properties

| Modifier | Type | Name | Description |
|---|---|---|---|
| public | [CalDate](../../../Suzunone/DateHolidays/Internal/CalDate.md)[] | `$dates` _(from [CalEvent](../../../Suzunone/DateHolidays/Internal/CalEvent.md))_ |  |
| public | mixed | `$opts` _(from [CalEvent](../../../Suzunone/DateHolidays/Internal/CalEvent.md))_ |  |
| public | bool\|null | `$substitute` _(from [CalEvent](../../../Suzunone/DateHolidays/Internal/CalEvent.md))_ |  |
| public | int\|null | `$offset` _(from [CalEvent](../../../Suzunone/DateHolidays/Internal/CalEvent.md))_ |  |
| public | DateTimeImmutable}&gt;\|null | `$active` _(from [CalEvent](../../../Suzunone/DateHolidays/Internal/CalEvent.md))_ | Implementation note. |

## Methods

| Return | Method | Description |
|---|---|---|
| void | [CalEvent::push](../../../Suzunone/DateHolidays/Internal/CalEvent.md#push) _(from [CalEvent](../../../Suzunone/DateHolidays/Internal/CalEvent.md))_ | Date handling. |
| void | [CalEvent::reset](../../../Suzunone/DateHolidays/Internal/CalEvent.md#reset) _(from [CalEvent](../../../Suzunone/DateHolidays/Internal/CalEvent.md))_ | Date handling. |
| CalEvent | [inYear()](#inyear) | Date handling. |
| bool | [CalEvent::isEqualDate](../../../Suzunone/DateHolidays/Internal/CalEvent.md#isequaldate) _(from [CalEvent](../../../Suzunone/DateHolidays/Internal/CalEvent.md))_ | Date handling. |
| CalEvent | [CalEvent::filterDisabled](../../../Suzunone/DateHolidays/Internal/CalEvent.md#filterdisabled) _(from [CalEvent](../../../Suzunone/DateHolidays/Internal/CalEvent.md))_ | Date handling. |
| CalEvent | [CalEvent::filterActive](../../../Suzunone/DateHolidays/Internal/CalEvent.md#filteractive) _(from [CalEvent](../../../Suzunone/DateHolidays/Internal/CalEvent.md))_ | Date handling. |
| CalEvent | [CalEvent::setActive](../../../Suzunone/DateHolidays/Internal/CalEvent.md#setactive) _(from [CalEvent](../../../Suzunone/DateHolidays/Internal/CalEvent.md))_ | Implementation note. |
| array | [get()](#get) | Holiday behavior. |

---

## Method Details

### inYear

```php
public CalEvent inYear($year)
```

Date handling.

Calendar lookup table.
Date handling.
Implementation note.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| int | `$year` | —  | Target Gregorian year. |

**Returns:** [CalEvent](../../../Suzunone/DateHolidays/Internal/CalEvent.md)
**Throws:**

- [Exception](https://www.php.net/class.exception)
---

### get

```php
public array get($timezone)
```

Holiday behavior.

UTC-6
Return the expected value.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| string\|null | `$timezone` | —  | Timezone. |

**Returns:** array
**Throws:**

- [Exception](https://www.php.net/class.exception)
**See also:**

- [https://github.com/commenthol/date-holidays-parser/blob/master/src/Hebrew.js](https://github.com/commenthol/date-holidays-parser/blob/master/src/Hebrew.js)
---

