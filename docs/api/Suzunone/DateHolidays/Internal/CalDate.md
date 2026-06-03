# CalDate

**Namespace:** `Suzunone\DateHolidays\Internal`

class **CalDate**

Date handling.

JavaScript caldate npm

Timezone handling.

## Properties

| Modifier | Type | Name | Description |
|---|---|---|---|
| public | int | `$year` |  |
| public | int | `$month` |  |
| public | int | `$day` |  |
| public | int | `$hour` |  |
| public | int | `$minute` |  |
| public | int | `$second` |  |
| public | int | `$duration` |  |
| public | bool | `$substitute` |  |
| public | bool | `$_filter` |  |
| public | bool | `$_lock` |  |

## Methods

| Return | Method | Description |
|---|---|---|
| CalDate | [setOffset()](#setoffset) | Date handling. |
| CalDate | [setTime()](#settime) | Implementation note. |
| int | [getDay()](#getday) | Return the expected value. |
| DateTimeImmutable | [toDate()](#todate) | Convert the value. |
| DateTimeImmutable | [toTimezone()](#totimezone) | Timezone handling. |
| CalDate | [toEndDate()](#toenddate) | Date handling. |
| string | [toString()](#tostring) | Return the expected value. |
| bool | [isEqualDate()](#isequaldate) | Date handling. |

---

## Method Details

### setOffset

```php
public CalDate setOffset($days)
```

Date handling.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| int | `$days` | —  | Value. |

**Returns:** [CalDate](../../../Suzunone/DateHolidays/Internal/CalDate.md)
**Throws:**

- [Exception](https://www.php.net/class.exception)
---

### setTime

```php
public CalDate setTime($hour, $minute)
```

Implementation note.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| int | `$hour` | —  | Value. |
| int | `$minute` | —  | Value. |

**Returns:** [CalDate](../../../Suzunone/DateHolidays/Internal/CalDate.md)
---

### getDay

```php
public int getDay()
```

Return the expected value.

**Returns:** int
---

### toDate

```php
public DateTimeImmutable toDate()
```

Convert the value.

**Returns:** [DateTimeImmutable](https://www.php.net/class.datetimeimmutable)
**Throws:**

- [Exception](https://www.php.net/class.exception)
---

### toTimezone

```php
public DateTimeImmutable toTimezone($timezone)
```

Timezone handling.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| string\|null | `$timezone` | —  | Timezone.
null UTC |

**Returns:** [DateTimeImmutable](https://www.php.net/class.datetimeimmutable)
**Throws:**

- [Exception](https://www.php.net/class.exception)
---

### toEndDate

```php
public CalDate toEndDate()
```

Date handling.

**Returns:** [CalDate](../../../Suzunone/DateHolidays/Internal/CalDate.md)
**Throws:**

- [Exception](https://www.php.net/class.exception)
---

### toString

```php
public string toString()
```

Return the expected value.

**Returns:** string
---

### isEqualDate

```php
public bool isEqualDate($other)
```

Date handling.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| [CalDate](../../../Suzunone/DateHolidays/Internal/CalDate.md) | `$other` | —  | Value. |

**Returns:** bool
---

