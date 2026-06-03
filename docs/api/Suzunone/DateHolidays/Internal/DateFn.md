# DateFn

**Namespace:** `Suzunone\DateHolidays\Internal`

class **DateFn**

Rule behavior.

Rule behavior.
JavaScript DateFn.js

## Properties

| Modifier | Type | Name | Description |
|---|---|---|---|
| public | bool | `$ok` |  |
| public | [CalEvent](../../../Suzunone/DateHolidays/Internal/CalEvent.md)\|null | `$event` |  |

## Methods

| Return | Method | Description |
|---|---|---|
| DateFn | [inYear()](#inyear) | Holiday behavior. |
| array | [get()](#get) | Holiday behavior. |

---

## Method Details

### inYear

```php
public DateFn inYear($year)
```

Holiday behavior.

Calculate the expected value.
Return the expected value.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| int | `$year` | —  | Target Gregorian year. |

**Returns:** [DateFn](../../../Suzunone/DateHolidays/Internal/DateFn.md)
**Throws:**

- [Exception](https://www.php.net/class.exception)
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

