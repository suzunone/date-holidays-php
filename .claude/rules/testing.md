## Testing Policy

### Separation of Responsibilities
- **Test components on their own**
  - Place tests for classes under `src/Components/` in `tests/Tests/JapaneseDate/Components/`
  - Component tests must verify only the behavior of that component and must not rely on side effects from other components or traits
  - Component tests must not verify calls made through traits via `DateTime` / `DateTimeImmutable` public methods or magic properties
  - Include only collaborating classes required for direct input/output, such as maps and value objects called by the component
- **Trait tests must verify only trait behavior**
  - Place test files in `tests/Tests/JapaneseDate/Traits/`
  - Do not use trait tests to supplement coverage for component internals
  - For functionality mixed into `DateTime` / `DateTimeImmutable`, verify calls from both classes in the dedicated trait test
  - If the trait is intended to be used through magic properties, verify both method calls and property calls in the dedicated trait test

### Test File Namespaces
- Tests under `tests/Tests/JapaneseDate/` must always use the `Tests\JapaneseDate\...` namespace
- Match directories and namespaces to the PSR-4 `autoload-dev` configuration
  - `tests/Tests/JapaneseDate/Components/FooTest.php` uses `namespace Tests\JapaneseDate\Components;`
  - `tests/Tests/JapaneseDate/Traits/FooTraitTest.php` uses `namespace Tests\JapaneseDate\Traits;`
- Do not use singular namespaces such as `Test\JapaneseDate\...`

### Getter / Magic Property Verification

> **Warning: This section has been missed repeatedly in the past. Always use it as a checklist after implementation.**

- When a new getter or trait method is exposed through a magic property such as `$date->foo` / `$date->fooBar` / `$date->foo_bar`, also update `__get()` in `src/Traits/Getter.php` and the class PHPDoc `@property-read` entries
- In the `__get()` match expression, always register **both** snake_case and camelCase entries (registering only one is prohibited)
- When adding magic property support, always add property access tests separately from direct method call tests
- Property access tests must confirm that **both snake_case and camelCase** return the expected value on both `DateTime` and `DateTimeImmutable` instances

**Required post-implementation checklist (verify every time):**

```
[ ] Registered both 'snake_case' and 'camelCase' keys in Getter.php __get()
[ ] Added both snake_case and camelCase lines to Getter.php @property-read
[ ] Added method call tests to the dedicated trait test ({Trait}TraitTest.php)
[ ] Added camelCase property access tests to the dedicated trait test ({Trait}TraitTest.php)
[ ] Added snake_case property access tests to the dedicated trait test ({Trait}TraitTest.php)
[ ] Added camelCase property tests to GetterTest.php
[ ] Added snake_case property tests to GetterTest.php
```

> GetterTest.php is easy to forget. Even if the behavior is already verified in the dedicated trait test, **GetterTest.php has the separate responsibility of verifying `__get()` dispatch in the `Getter` trait itself**, so it cannot be omitted.

### Accessing Private / Protected Members
- Tests that access private or protected methods or properties must always use `tests/Tests/JapaneseDate/InvokeTrait.php`
- Do not instantiate `ReflectionClass` directly inside test classes

```php
// Good example
use Tests\JapaneseDate\InvokeTrait;

class FooTest extends TestCase
{
    use InvokeTrait;

    public function test_something(): void
    {
        $result = $this->invokeExecuteMethod($instance, 'privateMethod', [$arg]);
        $this->invokeSetProperty($instance, 'privateProperty', $value);
        $val = $this->invokeGetProperty($instance, 'privateProperty');
    }
}

// Bad example (do not use ReflectionClass directly)
$ref  = new ReflectionClass(Foo::class);
$prop = $ref->getProperty('bar');
$prop->setValue(null, null);
```

### Resetting Static Properties for Singletons
- If a singleton is managed by a class property (`private static ?self $instance = null;`), it can be reset with `invokeSetProperty`

```php
// Reset a static class property through InvokeTrait
$this->invokeSetProperty(FooCalculator::class, 'instance', null);
```

- If a singleton is managed by a method-local static variable (`static $instance;`), it cannot be reset externally; do not reset it, and verify only the singleton behavior

### Coverage
- Achieve **100% C0 (statement) coverage** with the tests for each component
- Achieve **100% C0 (statement) coverage** for each new trait with its dedicated test
- For methods with branches, prepare test cases that pass through every branch
- Always cover catch blocks in try-catch fallbacks such as `fetchSolarTermDate`
- Add PHPUnit `#[CoversClass]` / `#[CoversTrait]` / `#[CoversMethod]` attributes accurately and sufficiently for the responsibility under test
- Do not mix trait `#[CoversTrait]` into component tests, and do not mix component `#[CoversClass]` into trait tests for the purpose of supplementing component C0 coverage

### No Test Side Effects
- Tests must not supplement coverage for another class or component "as a side effect"
- If a static property is reset, always restore it to its original state (`null`) after the test

### Post-Implementation Verification
- Run each new or modified test file individually and confirm that the target tests pass as expected
- If you changed traits, Getter, DateTime, DateTimeImmutable, or maps in a way that may affect existing features, run the full `vendor/bin/phpunit` suite in addition to related tests
- If a full run cannot be performed due to time or environment constraints, clearly state the reason and the unverified scope in the work result

---
