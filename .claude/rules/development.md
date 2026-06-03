## Implementation Policy

### Files That Must Not Be Changed
- Do not change `src/Calendar.php` (shared processing with historical context)

### Procedure for Adding New Features
1. Add a component with calculation logic under `src/Components/`
2. Add property declarations to `src/Traits/Component.php`
3. Initialize the component in the constructors of `src/DateTime.php` and `src/DateTimeImmutable.php`
4. Add getter methods to `src/Traits/Modern.php`
5. Add entries to `__get` and class documentation in `src/Traits/Getter.php`
6. Add moving methods to `src/Traits/Modifier.php` as needed

### Rules for Creating New Traits
If many methods are being added (guideline: more than 4 methods total across getters and modifiers) and the feature is independent, create a **dedicated trait file** instead of adding them directly to `Modern.php` / `Modifier.php`.

**Procedure:**
1. Create a new trait file under `src/Traits/` (example: `SeventyTwoKou.php`)
   - Define getters (protected) and moving methods (public) together
   - Add Japanese PHPDoc to the file and class
   - Include `@mixin \JapaneseDate\DateTime` and `@mixin \JapaneseDate\DateTimeImmutable`
2. Add `use NewTrait;` to `src/Traits/DateTimeImport.php`
   - Insertion position: between `FindSolarTerm` and `Getter`
3. For tests, create a **dedicated test file for the new trait** under `tests/Tests/JapaneseDate/Traits/`
   - File name: `{TraitName}TraitTest.php` (example: `SeventyTwoKouTraitTest.php`)
   - Call protected methods through `InvokeTrait`
   - Declare `#[CoversTrait]` and `#[CoversMethod]` for the new trait
   - Achieve **100% C0 coverage** for the trait on its own
   - When multiple conditions require testing, use DataProviders to organize test cases
4. As needed, satisfy the following conditions in addition to 100% C0 coverage:
   - For methods with branches, prepare test cases that pass through every branch
   - For methods that may throw exceptions, cover cases where exceptions occur
   - For methods with boundary values, prepare test cases that include boundary values

```php
// Good example: dedicated trait test structure
#[CoversTrait(\JapaneseDate\Traits\NewFeature::class)]
#[CoversMethod(\JapaneseDate\Traits\NewFeature::class, 'getNewFeature')]
#[CoversMethod(\JapaneseDate\Traits\NewFeature::class, 'nextNewFeature')]
class NewFeatureTraitTest extends TestCase
{
    use InvokeTrait;

    public function test_getNewFeature_protected(): void
    {
        $dt     = new DateTime('2025-01-01');
        $result = $this->invokeExecuteMethod($dt, 'getNewFeature', []);
        $this->assertSame($expected, $result);
    }

    public function test_nextNewFeature_public(): void
    {
        $dt   = new DateTimeImmutable('2025-01-01');
        $next = $dt->nextNewFeature();
        $this->assertInstanceOf(DateTimeImmutable::class, $next);
    }
}
```

### Rules for Exposing Properties in Getter.php

When adding a property to `__get()` in `src/Traits/Getter.php`, always register **both snake_case and camelCase**.

```php
// Good example: register both cases together
'snake_case_name', 'camelCaseName'  => $this->getSomething(),

// Bad example: camelCase only
'camelCaseName'                     => $this->getSomething(),
```

Likewise, write `@property-read` PHPDoc entries for both cases:

```php
 * @property-read Type $snake_case_name Description (snake_case).
 * @property-read Type $camelCaseName Description.
```

Tests must also verify property access for both snake_case and camelCase.

### PHPDoc
- Write detailed Japanese PHPDoc for all new methods and properties
- Specify `@param` and `@return` types accurately
- Confirm that documentation is generated completely with `doctum`

### Constant Naming
- Name constants in `UPPER_SNAKE_CASE` and define them together inside the class
- Define constants with the same values in both `src/DateTime.php` and `src/DateTimeImmutable.php`

---
