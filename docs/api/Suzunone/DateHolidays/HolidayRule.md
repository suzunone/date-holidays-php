# HolidayRule

**Namespace:** `Suzunone\DateHolidays`

class **HolidayRule**

Rule behavior.

JavaScript HolidayRule.js

## Properties

| Modifier | Type | Name | Description |
|---|---|---|---|
| public | string | `$rule` |  |
| public | string\|array | `$name` |  |
| public | string | `$type` |  |
| public | bool | `$substitute` |  |
| public | array | `$active` |  |
| public | string[] | `$disable` |  |
| public | string[] | `$enable` |  |
| public | string\|null | `$note` |  |

## Methods

| Return | Method | Description |
|---|---|---|
| void | [disableIn()](#disablein) | Rule behavior. |

---

## Method Details

### disableIn

```php
public void disableIn($year, $month = null)
```

Rule behavior.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| int | `$year` | —  | Target Gregorian year. |
| int\|null | `$month` | `null` | Target month. |

**Returns:** void
---

