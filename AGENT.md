# AGENT Instructions

## Test Quality

Do not add tests whose only purpose is to execute code paths. A test must assert observable behavior.

Avoid weak assertions such as:

- `assertIsArray(...)` by itself
- `assertNotEmpty(...)` by itself
- `assertInstanceOf(...)` by itself
- `assertTrue(is_array($value) || $value === false)`
- loops over possibly empty arrays where all assertions are skipped
- tests named or described as "does not crash" unless the absence of an exception is the actual public contract

When testing date or calendar behavior, assert concrete expected values:

- exact year, month, and day
- exact holiday `date`, `name`, and `type`
- `start` and `end` timezone and formatted timestamp when timezone behavior matters
- exact count when the expected number of results is part of the contract
- both positive and negative cases for filters, ranges, active periods, and disabled rules

When a test uses external fixtures, compare the full public contract that the fixture represents. Do not weaken a failing fixture test to only check types or non-empty results.

If a calendar test depends on known data in this repository, the test should fail when that data unexpectedly disappears. Do not silently skip with `markTestSkipped()` for ordinary in-range fixture years.

Before accepting a test, ask whether it would have caught a plausible off-by-one, wrong-month, wrong-timezone, missing-filter, or extra-holiday bug. If the answer is no, strengthen the assertions.

## PHPDoc

Do not write PHPDoc that merely restates the method name or parameter names. PHPDoc must add useful information: domain rules, invariants, accepted formats, external calendar conventions, edge cases, or return-shape details.

Write PHPDoc with Doctum output in mind. The generated API docs should read cleanly without needing to inspect the source file.

For public and protected APIs, include clear summaries and precise `@param`, `@return`, and exception tags where applicable. For array arguments and array return values, document the shape with useful key names and value types.

For calendar and holiday rules, describe the calendar convention being implemented, timezone assumptions, offset handling, and any fixture or upstream source that defines the expected behavior.

Keep descriptions concise but complete. Avoid vague prose, duplicate sentences, and comments that only say that a method "calculates" or "returns" something without explaining what contract it fulfills.

Keep PHPDoc accurate after code changes. If behavior changes, update comments and generated API docs together with the implementation.

Do not use PHPDoc to hide uncertainty. If a rule is approximate, region-specific, or fixture-derived, say so clearly and include the source or fixture reference where practical.
