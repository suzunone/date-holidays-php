# CalEvent

**Namespace:** `Suzunone\DateHolidays\Internal`

class **CalEvent**

CalEvent calendar event.

Rule behavior.
JavaScript CalEvent.js

## Properties

| Modifier | Type | Name | Description |
|---|---|---|---|
| public | [CalDate](../../../Suzunone/DateHolidays/Internal/CalDate.md)[] | `$dates` |  |
| public | mixed | `$opts` |  |
| public | bool\|null | `$substitute` |  |
| public | int\|null | `$offset` |  |
| public | DateTimeImmutable}&gt;\|null | `$active` | Implementation note. |

## Methods

| Return | Method | Description |
|---|---|---|
| void | [push()](#push) | Date handling. |
| void | [reset()](#reset) | Date handling. |
| CalEvent | [inYear()](#inyear) | Date handling. |
| bool | [isEqualDate()](#isequaldate) | Date handling. |
| CalEvent | [filterDisabled()](#filterdisabled) | Date handling. |
| CalEvent | [filterActive()](#filteractive) | Date handling. |
| CalEvent | [setActive()](#setactive) | Implementation note. |
| array | [get()](#get) | Holiday behavior. |

---

## Method Details

### push

```php
public void push($calEvent)
```

Date handling.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| [CalEvent](../../../Suzunone/DateHolidays/Internal/CalEvent.md) | `$calEvent` | —  | Value. |

**Returns:** void
---

### reset

```php
public void reset()
```

Date handling.

**Returns:** void
---

### inYear

```php
public CalEvent inYear($year)
```

Date handling.

Date handling.
Add the expected value.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| int | `$year` | —  | Target Gregorian year. |

**Returns:** [CalEvent](../../../Suzunone/DateHolidays/Internal/CalEvent.md)
**Throws:**

- [Exception](https://www.php.net/class.exception)
---

### isEqualDate

```php
public bool isEqualDate($other)
```

Date handling.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| [CalEvent](../../../Suzunone/DateHolidays/Internal/CalEvent.md) | `$other` | —  | Value. |

**Returns:** bool — Result value.
---

### filterDisabled

```php
public CalEvent filterDisabled($year, $month)
```

Date handling.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| int | `$year` | —  | Target Gregorian year. |
| int\|null | `$month` | —  | Target month. |

**Returns:** [CalEvent](../../../Suzunone/DateHolidays/Internal/CalEvent.md)
---

### filterActive

```php
public CalEvent filterActive($year, $active = null)
```

Date handling.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| int | `$year` | —  | Target Gregorian year. |
| array\|null | `$active` | `null` | null $this->active |

**Returns:** [CalEvent](../../../Suzunone/DateHolidays/Internal/CalEvent.md)
**Throws:**

- [Exception](https://www.php.net/class.exception)
---

### setActive

```php
public CalEvent setActive($active)
```

Implementation note.

'from' 'to' 'to'
$active 'to'
Add the expected value.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| array | `$active` | —  |  |

**Returns:** [CalEvent](../../../Suzunone/DateHolidays/Internal/CalEvent.md)
---

### get

```php
public array get($timezone)
```

Holiday behavior.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| string\|null | `$timezone` | —  | Timezone. |

**Returns:** array
**Throws:**

- [Exception](https://www.php.net/class.exception)
---

