## File Layout

```
src/
  Components/              <- Calculation and conversion logic (components)
  Traits/
    Component.php          <- Component property declarations
    DateTimeImport.php     <- Aggregation file that uses all traits
    Modern.php             <- Small getter implementations (existing features)
    Modifier.php           <- Small date-moving methods (existing features)
    FindSolarTerm.php      <- Methods for retrieving solar term dates
    Getter.php             <- __get magic method and property documentation
    SeventyTwoKou.php      <- Seventy-two kou getters and moving methods (example of a new trait)
    {NewFeature}.php       <- Trait created per feature (guideline: more than 4 methods)
  DateTime.php             <- Constant definitions and constructor
  DateTimeImmutable.php    <- Constant definitions and constructor

tests/
  Tests/JapaneseDate/
    Components/            <- Standalone component tests (C0 100%)
    Traits/
      SeventyTwoKouTraitTest.php   <- Dedicated test for a new trait (example)
      {NewFeature}TraitTest.php    <- Create one for each new trait
    InvokeTrait.php        <- Trait for private/protected access
```
