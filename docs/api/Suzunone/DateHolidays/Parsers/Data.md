# Data

**Namespace:** `Suzunone\DateHolidays\Parsers`

class **Data**

Holiday behavior.

date-holidays-parser (JavaScript) Data.js PHP 8.2

## Methods

| Return | Method | Description |
|---|---|---|
| Data | [loadFromDirectory()](#loadfromdirectory) | Load data. |
| Data | [loadFromPhpFile()](#loadfromphpfile) | Load data. |
| array | [getData()](#getdata) | Load data. |
| array | [getCountries()](#getcountries) | Return the expected value. |
| array\|null | [getStates()](#getstates) | Return the expected value. |
| array\|null | [getRegions()](#getregions) | Return the expected value. |
| array | [getRules()](#getrules) | Rule behavior. |
| array | [getLanguages()](#getlanguages) | Return the expected value. |
| string\|null | [getDayOff()](#getdayoff) | Return the expected value. |
| array | [getTimezones()](#gettimezones) | Timezone handling. |
| array\|null | [getSubstituteNames()](#getsubstitutenames) | Holiday behavior. |
| array\|null | [splitName()](#splitname) | `AT.b` / `AT-b` |
| string | [majorLang()](#majorlang) | Return the expected value. |

---

## Method Details

### loadFromDirectory

```php
static public Data loadFromDirectory($dir, $loader = null)
```

Load data.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| string | `$dir` | —  | Directory path. |
| [YamlLoader](../../../Suzunone/DateHolidays/Parsers/YamlLoader.md)\|null | `$loader` | `null` | YAML loader. |

**Returns:** [Data](../../../Suzunone/DateHolidays/Parsers/Data.md)
---

### loadFromPhpFile

```php
static public Data loadFromPhpFile($phpFile)
```

Load data.

bin/build-data.php data/php/holidays.php require
Return the expected value.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| string | `$phpFile` | —  | Built PHP file path. |

**Returns:** [Data](../../../Suzunone/DateHolidays/Parsers/Data.md)
**Throws:**

- [RuntimeException](https://www.php.net/class.runtimeexception)
---

### getData

```php
public array getData()
```

Load data.

`holidays` `names`
Data
Rule behavior.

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
public array\|null getStates($country, $lang = null)
```

Return the expected value.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| string\|array | `$country` | —  | Country code or split-name array. |
| string\|null | `$lang` | `null` | ISO 639-1 language code. |

**Returns:** array\|null — value.
---

### getRegions

```php
public array\|null getRegions($country, $state, $lang = null)
```

Return the expected value.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| string\|array | `$country` | —  | Country code or split-name array. |
| string | `$state` | —  | State code. |
| string\|null | `$lang` | `null` | ISO 639-1 language code. |

**Returns:** array\|null — value.
---

### getRules

```php
public array getRules($country = null, $state = null, $region = null)
```

Rule behavior.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| string\|array\|null | `$country` | `null` | Country code or split-name array. |
| string\|null | `$state` | `null` | State code. |
| string\|null | `$region` | `null` | Region code. |

**Returns:** array
---

### getLanguages

```php
public array getLanguages($opts = [])
```

Return the expected value.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| array | `$opts` | `[]` |  |

**Returns:** array — Result value.
---

### getDayOff

```php
public string\|null getDayOff()
```

Return the expected value.

**Returns:** string\|null — Result value.
---

### getTimezones

```php
public array getTimezones()
```

Timezone handling.

**Returns:** array — Result value.
---

### getSubstituteNames

```php
public array\|null getSubstituteNames()
```

Holiday behavior.

**Returns:** array\|null — value.
---

### splitName

```php
static public array\|null splitName($country, $state = null, $region = null)
```

`AT.b` / `AT-b`

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| string\|array\|null | `$country` | —  | Country code or split-name array. |
| string\|null | `$state` | `null` | State code. |
| string\|null | `$region` | `null` | Region code. |

**Returns:** array\|null
---

### majorLang

```php
static public string majorLang($lang)
```

Return the expected value.

**Parameters:**

| Type | Name | Default | Description |
|---|---|---|---|
| string | `$lang` | —  | ISO 639-1 language code. |

**Returns:** string — Result value.
---

