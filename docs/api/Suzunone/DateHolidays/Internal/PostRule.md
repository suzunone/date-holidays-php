# PostRule

**Namespace:** `Suzunone\DateHolidays\Internal`

class **PostRule**

PostRule calendar event.

Rule behavior.
Implementation note.
JavaScript PostRule.js

## Methods

| Return | Method | Description |
|---|---|---|
| void | [push()](#push) | PostRule calendar event. |
| void | [resolve()](#resolve) | Rule behavior. |
| CalEvent | [getEvent()](#getevent) | PostRule calendar event. |

---

## Method Details

### push

```php
public void push($calEvent)
```

PostRule calendar event.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| [CalEvent](../../../Suzunone/DateHolidays/Internal/CalEvent.md) | `$calEvent` | —  | Value. |

**Returns:** void
---

### resolve

```php
public void resolve($rule, $year)
```

Rule behavior.

Rule behavior.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| array | `$rule` | —  |  |
| int | `$year` | —  | Target Gregorian year. |

**Returns:** void
**Throws:**

- [Exception](https://www.php.net/class.exception)
---

### getEvent

```php
public CalEvent getEvent($year)
```

PostRule calendar event.

Disabled-period handling.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| int | `$year` | —  | Target Gregorian year. |

**Returns:** [CalEvent](../../../Suzunone/DateHolidays/Internal/CalEvent.md) — Result value.
**Throws:**

- [Exception](https://www.php.net/class.exception)
---

