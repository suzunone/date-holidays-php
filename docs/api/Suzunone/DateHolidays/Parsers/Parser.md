# Parser

**Namespace:** `Suzunone\DateHolidays\Parsers`

class **Parser**

Rule behavior.

date-holidays-parser (JavaScript) Parser.js PHP 8.2

## Constants

| Modifier | Name | Description |
|---|---|---|
| private | `WEEKDAYS` |  |
| private | `MONTHS` |  |
| private | `ISLAMIC_MONTHS` |  |
| private | `HEBREW_MONTHS` |  |
| private | `JALAALI_MONTHS` |  |
| private | `PAT_WEEKDAYS` |  |
| private | `PAT_MONTHS` |  |
| private | `PAT_ISLAMIC_MONTHS` |  |
| private | `PAT_HEBREW_MONTHS` |  |
| private | `PAT_JALAALI_MONTHS` |  |
| private | `PAT_DIRECTION` |  |
| private | `PAT_COUNTS` |  |
| private | `PAT_COUNT_DAYS` |  |
| private | `PAT_TIMEZONE` |  |
| private | `PAT_TYPE` |  |
| private | `PAT_DAYS` |  |

## Properties

| Modifier | Type | Name | Description |
|---|---|---|---|
| public | array | `$tokens` |  |
| public | int | `$error` |  |
| public | array | `$setup` |  |

## Methods

| Return | Method | Description |
|---|---|---|
| array | [parse()](#parse) | Rule behavior. |

---

## Method Details

### parse

```php
public array parse($rule)
```

Rule behavior.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| string | `$rule` | —  | Value. |

**Returns:** array
---

