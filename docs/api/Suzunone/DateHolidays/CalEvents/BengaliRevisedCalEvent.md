# BengaliRevisedCalEvent

**Namespace:** `Suzunone\DateHolidays\CalEvents`

class **BengaliRevisedCalEvent** extends [CalEvent](../../../Suzunone/DateHolidays/Internal/CalEvent.md)

BengaliRevisedCalEvent calendar event.

Date handling.
Date handling.

Gregorian calendar handling.
Implementation note.

## Constants

| Modifier | Name | Description |
|---|---|---|
| private | `MONTH_STARTS` | Gregorian calendar handling. |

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
| array | [CalEvent::get](../../../Suzunone/DateHolidays/Internal/CalEvent.md#get) _(from [CalEvent](../../../Suzunone/DateHolidays/Internal/CalEvent.md))_ | Holiday behavior. |

---

## Method Details

### inYear

```php
public CalEvent inYear($year)
```

Date handling.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| int | `$year` | —  | Target Gregorian year. |

**Returns:** [CalEvent](../../../Suzunone/DateHolidays/Internal/CalEvent.md)
**Throws:**

- [Exception](https://www.php.net/class.exception)
---

