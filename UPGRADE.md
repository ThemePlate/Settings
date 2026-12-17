# Upgrade guide

## From 2.x to 3.0

> Draft: this section is incomplete until v3.0.0 is tagged.

### Requirements

- PHP 8.2 or later.
- WordPress 6.5 or later.
- `themeplate/core` `^3`.
- For maintainers only (require-dev): `themeplate/tester` `^3`.

### Behaviour changes

#### Zero and false values are saved

- Affects: sites with option box fields that can hold `0`, and code that reads those
  options.
- If not migrated: nothing fails. Saving `0`, `'0'`, `0.0` or `false` in a field now stores
  it as submitted, with its type, instead of replacing it with a default. A saved `0`
  shows in its field instead of the field's default, so saving the form again keeps it.
  Blank values (`''`, `null` or an empty list) still get the field's default, and a field
  default of `0` or `'0'` now counts: the option's registered default holds it as `'0'`,
  and saving a blank value in that field stores `'0'`, where both used to give `''`.
  Values that earlier saves replaced with defaults are not restored.

  Zeros nested deeper, such as inside the rows of a repeatable group, and how a select
  shows a stored zero, follow Core: see
  [Core's upgrade guide](https://github.com/ThemePlate/Core/blob/v3.0.0/UPGRADE.md#zero-and-false-values-are-saved).
- Migrate: no code change.
- Also in: v2.7.0

#### Empty values outside the schema are kept

- Affects: code that stores its own keys in an option that an option box saves, and code
  that reads those keys.
- If not migrated: nothing fails. When the option is saved, an empty value (`''`, `'0'`,
  `0`, `0.0`, `false` or an empty list) under a key that no option box field on that page
  defines is stored as submitted, instead of as `null` with an "Undefined array key" PHP
  warning. A `null` is still stored as `null`, without the warning.
- Migrate: no code change.
- Also in: v2.6.1
