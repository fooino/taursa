# AGENTS.md — journal (Taursa)

Guidance for agents working on this repository. Read this before changing code.

## 1. Development stage vs. production stage

This project is in **development**. Its current version is **0.x.y**.

- In the 0.x.y stage we are free to change anything: schema, APIs, class names, file layout, config. No backward-compatibility guarantees.
- "Free to change" does **not** mean "free to break behavior". Every change must still be correct and covered by tests. Refactoring is allowed; introducing bugs is not.
- In the 0.x.y stage it is acceptable to reset local data with:

  ```bash
  php artisan migrate:fresh --seed
  ```

- The project enters **production at 1.x.y**. From 1.x.y onward:
  - Never remove or destructively alter existing data (no destructive migrations, no data loss).
  - Never make breaking changes (no removed/renamed public APIs, no incompatible schema or config changes).
  - Any required change must be additive or go through a documented migration/deprecation path.

## 2. Rely on `fooino/core`

The project must use `fooino/core` (`fooino/core:^1.6`) helpers and functionality instead of hand-rolling equivalents.

- **Date/time:** use `Fooino\Core\Facades\Date` and its helpers (`dateConvert()`, etc.). Do not duplicate timezone/calendar conversion logic. Note: this is not `Illuminate\Support\Facades\Date`.
- **Math:** use `Fooino\Core\Facades\Math` and its helpers (`math()`, `sum()`, `number()`, etc.) for arithmetic, rounding, and precision. Do not do money/precision-critical math with raw floats.
- **JSON:** use `Fooino\Core\Facades\Json` and its helpers (`jsonEncode()`, `jsonDecode()`, `jsonDecodeToArray()`, `isJson()`, etc.) instead of raw `json_encode()`/`json_decode()` where the package offers an equivalent.
- **Input normalization:** use the `Fooino\Core\Concerns\NormalizesInputs` trait (and its helpers such as `removeComma()`, `removeWhitespace()`, `sanitizeNumber()`) for normalizing request input.
- Every facade method has a helper equivalent. Prefer the helper form (`dateConvert()`, `sum()`, `jsonEncode()`) over calling the facade directly, unless the method has no helper — then use the facade.
- Prefer the package facade/helper over reimplementing package behavior in `app/`. If the package is missing something, extend/wrap it rather than fork its logic.
- Before validating inputs in Livewire components and controllers, normalize each user-provided value with `prepareInput()` (the `app/helpers.php` wrapper for `InputNormalizer::prepare()`). Pass a config array when needed (`nullOnZero`, `pipe`, `default`, etc.). Do not normalize uploaded files or passwords.

## 3. No `->with()` or `dataset()` in tests

Do not use Pest's `->with()` dataset provider syntax or `dataset()`. Both slow down the test suite. Use a plain `foreach` loop inside the test instead.

## 4. Test command

Run the fast command first:

```bash
./vendor/bin/pest --tia --parallel
```

If a test fails and this command does not provide enough diagnostic data, rerun without the fast flags:

```bash
./vendor/bin/pest
```

## 5. Types are required

Method input and output types matter and must be explicit.

- Declare parameter types and return types on every method (including `void`, `never`, nullable, and union types where appropriate).
- Do not leave methods untyped or fall back to `mixed`/`array` when a precise type is possible.
- Prefer typed DTOs, enums, and typed collections over loosely-shaped arrays.
- Keep types accurate: do not widen a return type to make an error go away.

## 6. Code style

Run `./vendor/bin/pint --parallel` to make the code style follow the rules in `pint.json`. Run it after making changes, before considering the task done. Do not hand-format around Pint or edit `pint.json` unless explicitly asked.

## 7. Test file naming

Every test file name must carry the suffix of its suite:

- Unit tests live in `tests/Unit` and must end with `UnitTest.php` (e.g. `RiskCalculatorUnitTest.php`).
- Feature tests live in `tests/Feature` and must end with `FeatureTest.php` (e.g. `DashboardFeatureTest.php`).

This is enforced in `phpunit.xml` via each suite's `suffix` attribute. Files that do not match are not discovered.

Every test file must also declare the namespace matching its directory (`Tests\Feature\...`, `Tests\Unit\...`), and import globals explicitly (e.g. `Illuminate\Support\Facades\Schema`).

## 8. Model conventions

- Every model must use section comment blocks in the same style as `app/Models/Account.php`: `Relationships`, `Accessors, Mutators & Casts`, `Scopes`, `Custom Functions`. The blocks must exist even when the section has no methods.
- Order relationships, casts, accessors, and scopes by the column order of the model's migration. For example, if `account_id` is the first column, the `account()` relationship comes first. Relationships driven by other tables' foreign keys follow the relative order of those migrations.
- Every model must have a unit test at `tests/Unit/Models/<Model>UnitTest.php` (namespace `Tests\Unit\Models`) covering its factory, attributes/accessors, casts, relationships, and scopes. Use `RefreshDatabase` when the model touches the database.
- Every model must implement `label(): string` returning the human-readable name for that record (`name`, `display_name`, `title`, or a composed description chosen by the model). Callers use `label()` instead of guessing columns with `?->`, `??`, or `match`.

## 9. Test structure

Every test file must wrap all of its `it()` tests in a single `describe()` block. The description must be short and match the file's focus (e.g. `describe('Company model', ...)`, `describe('Account CRUD', ...)`). Imports, `uses()`, and helper functions stay at the file's top level, outside the block.

## 10. Enums own presentation

- Every enum must expose `label(): string`, plus `badge(): string` and `color(): string` when the UI uses badges or tone colors.
- Blades, Livewire components, and controllers must not map enum cases with `match`, ternaries, or `if` statements for presentation. Call the enum method instead (e.g. `$trade->status->badge()`, `$account->type->label()`).

## 11. Transactions belong to actions

- Actions must wrap their database writes in `DB::transaction()`.
- Jobs, commands, and services must not use `DB::transaction()` (or `DB::beginTransaction()`); they delegate the work to an action, otherwise the transaction can nest.
- Keep the transaction boundary at the action layer only.

## Workflow

- Work step by step as instructed.
- When a task says to apply a change to all models or files, apply it across the whole codebase in that step instead of one file at a time.
- After each task, if a recurring pattern looks like it should be a project rule, propose it for this file instead of silently applying it.
- Do not commit unless explicitly asked.
