# Rule

**Namespace:** `Suzunone\DateHolidays\Internal`

class **Rule**

Rule calendar event.

Rule behavior.
CalEvent dates
JavaScript Rule.js

## Constants

| Modifier | Name | Description |
|---|---|---|
| private | `DAYS` | Sunday case. |

## Methods

| Return | Method | Description |
|---|---|---|
| Rule | [setEvent()](#setevent) | Rule calendar event. |
| CalEvent | [getEvent()](#getevent) | Rule calendar event. |
| void | [setModifier()](#setmodifier) | Implementation note. |
| Rule\|bool | [resolve()](#resolve) | Rule behavior. |

---

## Method Details

### setEvent

```php
public Rule setEvent($calEvent)
```

Rule calendar event.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| [CalEvent](../../../Suzunone/DateHolidays/Internal/CalEvent.md) | `$calEvent` | —  | Value. |

**Returns:** [Rule](../../../Suzunone/DateHolidays/Internal/Rule.md)
---

### getEvent

```php
public CalEvent getEvent()
```

Rule calendar event.

**Returns:** [CalEvent](../../../Suzunone/DateHolidays/Internal/CalEvent.md)
---

### setModifier

```php
public void setModifier($modifier)
```

Implementation note.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| string | `$modifier` | —  | Value. |

**Returns:** void
---

### resolve

```php
public Rule\|bool resolve($rule)
```

Rule behavior.

rule
modifier

Rule behavior.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| array | `$rule` | —  |  |

**Returns:** [Rule](../../../Suzunone/DateHolidays/Internal/Rule.md)\|bool — Result value.
**Throws:**

- [Exception](https://www.php.net/class.exception)
---

