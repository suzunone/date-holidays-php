# Holidays

**Namespace:** `Suzunone\DateHolidays`

class **Holidays**

Holiday behavior.

JavaScript date-holidays

## Constants

| Modifier | Name | Description |
|---|---|---|
| private | `TYPES` |  |

## Methods

| Return | Method | Description |
|---|---|---|
| bool | [init()](#init) | Holiday behavior. |
| bool | [setHoliday()](#setholiday) | Rule behavior. |
| array | [getHolidays()](#getholidays) | Holiday behavior. |
| array\|false | [isHoliday()](#isholiday) | Holiday behavior. |
| bool | [setRule()](#setrule) | Rule behavior. |
| bool | [unsetRule()](#unsetrule) | Rule behavior. |
| array | [getRules()](#getrules) | Rule behavior. |
| HolidayRule\|null | [getRule()](#getrule) | Rule behavior. |
| array | [query()](#query) | Implementation note. |
| array | [getCountries()](#getcountries) | Return the expected value. |
| array | [getStates()](#getstates) | Return the expected value. |
| array | [getRegions()](#getregions) | Return the expected value. |
| void | [setTimezone()](#settimezone) | Timezone handling. |
| array | [getTimezones()](#gettimezones) | Timezone handling. |
| array | [setLanguages()](#setlanguages) | ISO 639-1 |
| array | [getLanguages()](#getlanguages) | Fetch the expected value. |
| string\|null | [getDayOff()](#getdayoff) | Fetch the expected value. |

---

## Method Details

### init

```php
public bool init($country = null, $state = null, $region = null, $opts = [])
```

Holiday behavior.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| string\|array\|null | `$country` | `null` | Country code or split-name array. |
| string\|null | `$state` | `null` | State code. |
| string\|null | `$region` | `null` | Region code. |
| array | `$opts` | `[]` |  |

**Returns:** bool — Result value.
**Throws:**

- [Exception](https://www.php.net/class.exception)
---

### setHoliday

```php
public bool setHoliday($rule, $opts = [])
```

Rule behavior.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| string | `$rule` | —  | Value.
Rule behavior. |
| array\|string\|false | `$opts` | `[]` |  |

**Returns:** bool — Result value.
**Throws:**

- [Exception](https://www.php.net/class.exception)
---

### getHolidays

```php
public array getHolidays($year = null, $language = null)
```

Holiday behavior.

Date handling.
Rule behavior.
Deduplication behavior.

date "YYYY-MM-DD HH:MM:SS" UTC / " -0600"
Timezone handling.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| int\|string\|[DateTimeInterface](https://www.php.net/class.datetimeinterface)\|null | `$year` | `null` | Target Gregorian year. |
| string\|null | `$language` | `null` | Value. |

**Returns:** array
**Throws:**

- [Exception](https://www.php.net/class.exception)
---

### isHoliday

```php
public array\|false isHoliday($date = null)
```

Holiday behavior.

Timezone handling.
Holiday behavior.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| [DateTimeInterface](https://www.php.net/class.datetimeinterface)\|string\|null | `$date` | `null` | Value. |

**Returns:** array\|false — value.
**Throws:**

- DateInvalidTimeZoneException
---

### setRule

```php
public bool setRule($holidayRule)
```

Rule behavior.

Rule behavior.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| [HolidayRule](../../Suzunone/DateHolidays/HolidayRule.md)\|array | `$holidayRule` | —  |  |

**Returns:** bool — Result value.
**Throws:**

- [Exception](https://www.php.net/class.exception)
---

### unsetRule

```php
public bool unsetRule($rule)
```

Rule behavior.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| string | `$rule` | —  | Value. |

**Returns:** bool — Result value.
**Throws:**

- [Exception](https://www.php.net/class.exception)
---

### getRules

```php
public array getRules()
```

Rule behavior.

**Returns:** array
---

### getRule

```php
public HolidayRule\|null getRule($rule)
```

Rule behavior.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| string | `$rule` | —  | Value. |

**Returns:** [HolidayRule](../../Suzunone/DateHolidays/HolidayRule.md)\|null — Result value.
---

### query

```php
public array query($country = null, $state = null, $lang = null)
```

Implementation note.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| string\|null | `$country` | `null` | Country code or split-name array. |
| string\|null | `$state` | `null` | State code. |
| string\|null | `$lang` | `null` | ISO 639-1 language code. |

**Returns:** array
---

### getCountries

```php
public array getCountries($lang = null)
```

Return the expected value.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| string\|null | `$lang` | `null` | ISO 639-1 language code. |

**Returns:** array
---

### getStates

```php
public array getStates($country, $lang = null)
```

Return the expected value.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| string | `$country` | —  | Country code or split-name array. |
| string\|null | `$lang` | `null` | ISO 639-1 language code. |

**Returns:** array
---

### getRegions

```php
public array getRegions($country, $state, $lang = null)
```

Return the expected value.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| string | `$country` | —  | Country code or split-name array. |
| string | `$state` | —  | State code. |
| string\|null | `$lang` | `null` | ISO 639-1 language code. |

**Returns:** array
---

### setTimezone

```php
public void setTimezone($timezone)
```

Timezone handling.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| string\|null | `$timezone` | —  | Timezone. |

**Returns:** void
---

### getTimezones

```php
public array getTimezones()
```

Timezone handling.

**Returns:** array
---

### setLanguages

```php
public array setLanguages($language = null)
```

ISO 639-1

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| array\|string\|null | `$language` | `null` | Value. |

**Returns:** array — Result value.
---

### getLanguages

```php
public array getLanguages()
```

Fetch the expected value.

**Returns:** array
---

### getDayOff

```php
public string\|null getDayOff()
```

Fetch the expected value.

**Returns:** string\|null — Result value.
---

