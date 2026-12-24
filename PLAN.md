# PLAN: Drupal 11 / PHP 8.4 upgrade for `yse_resource_pull`

> Generated 2026-12-24 from the scans in the workspace's `INPROGRESS/scans/yse_resource_pull/` (phpstan level 2 + deprecations, phpcs Drupal/DrupalPractice/PHPCompatibility, rector dry-run, PHP 8.4 lint, Composer resolution and a Kernel install/uninstall smoke test on Drupal 11.5.1; 10.6.24 results are kept for reference only). **Target: Drupal `^11.5` only, released as `v3.0.0`.** This file is a plan only. No code was changed. Overall programme: `INPROGRESS/D11 UPGRADE TRACKER.md`.

## 1. Summary

- **What it does:** This module pulls info from another place that is not exactly Restful.
- **Size:** ~252 lines of PHP (excluding tests) → **S**
- **Risk:** Medium
- **Execution wave:** Wave 2 (small, core-only)

## 2. Current state

| Item | Value |
|---|---|
| `core_version_requirement` | `^9 || ^10` |
| info.yml `version:` | `v1.0.6` (becomes `v3.0.0`) |
| Latest git tag | `v1.0.6` |
| composer.json `require` | `{}` |
| info.yml dependencies | (none) |
| Composer resolve on D11.5 | resolves |
| Composer resolve on D10.6 (reference only) | resolves |
| Install smoke `yse_resource_pull` D11.5 / D10.6 (reference) | **FAIL** / pass |
| Uncommitted in working tree | none (ignoring `.DS_Store`) |

Smoke-test failures (the harness forces `core_incompatible: FALSE`, so these are code/config problems, not the version constraint; a failure on both cores is pre-existing):

- `yse_resource_pull` on D11.5: `Drupal\Core\Config\Schema\SchemaIncompleteException: Schema errors for yse_resource_pull.settings with the following errors: yse_resource_pull.settings:resource_paths.courses_full missing schema, yse_resource_pull.settings:resource_paths.courses_faculty missing schema, yse_resource_pull.settings:res`

## 3. Target

- `core_version_requirement: ^11.5`
- PHP 8.3 and 8.4: no deprecations under `php -l` / PHPCompatibility `testVersion 8.3-`
- phpstan level 2 with deprecation rules: **0 errors** (other than justified ignores)
- phpcs `Drupal,DrupalPractice`: **0 errors**; remaining warnings listed and justified
- info.yml `version: v3.0.0`; released as tag `v3.0.0`
- Installs and uninstalls cleanly on D11.5; existing tests pass
- Drupal 10 is **out of scope**: no `DeprecationHelper` BC wrappers; call the D11 APIs directly
- Hooks may stay procedural; converting to `#[Hook]` classes is optional and not required for 3.0.0

## 4. Blockers

- **D11 breaking:** `ConfigFormBase::__construct()` requires `TypedConfigManagerInterface` as 2nd argument in D11 (src/Form/YseResourcePullForm.php:25, constructor only passes `$config_factory`). Fatal on settings form load in D11.
- **D11 install failure:** strict config schema: `yse_resource_pull.settings:resource_paths.*` keys have no schema (smoke install fails on D11.5, passes on D10.6).

## 5. Required changes

### 5.1 `info.yml` and `composer.json`

- [ ] `core_version_requirement: ^11.5`
- [ ] `version: v3.0.0` (set by hand; replaces the tagbump step)
- [ ] composer.json `require`: `"drupal/core": "^11.5"`; `"php": ">=8.3"`
- [ ] composer.json currently has an empty `require`, so add the entries above (the type stays `drupal-custom-module`).

### 5.2 Deprecations (Drupal core / contrib)

phpstan reports no deprecated API usage.

### 5.3 PHP 8.4

No PHP 8.4 deprecations found by `php -l` (8.4.29), phpstan or PHPCompatibility.

### 5.4 Repo-specific fixes (manual)

- [ ] Remove the custom constructor and `create()` entirely (ConfigFormBase already injects both services), or pass `$container->get('config.typed')` through. Removing is cleaner; phpcs also flags `UselessOverridingMethod`.
- [ ] Add `config/schema/yse_resource_pull.schema.yml` describing `resource_paths` as a `sequence`/`mapping` with the keys used (courses_full, courses_faculty, …).
- [ ] Consider `#config_target` on form elements to drop the manual submit handler (optional).

### 5.5 Other phpstan findings

Total **4** at level 2: 0 deprecation, 0 PHP 8.4, 1 unknown class/function or wrong arg count, 1 type-narrowing (undefined method/property on an interface, possibly undefined variable), 2 DI style (`\Drupal` in classes, `new static`), 0 other.

Unknown class/function or wrong argument count (fix all of these):

```
src/Form/YseResourcePullForm.php:25:Method Drupal\Core\Form\ConfigFormBase::__construct() invoked with 1 parameter, 2 required. [identifier=arguments.count]
```

- [ ] Fix type-narrowing findings with `instanceof` guards or `@var` tags; don't widen signatures.
- [ ] DI-style findings (`\Drupal` calls in classes, `new static()`): inject services where cheap, otherwise accept and list in `phpstan.neon` ignoreErrors with a reason.

### 5.6 Coding standards (phpcs)

**34 errors, 8 warnings**; phpcbf can fix **30** automatically. Top sniffs:

| Count | Sniff |
|---:|---|
| 7 | `Drupal.Files.EndFileNewline.NoneFound` |
| 3 | `SlevomatCodingStandard.Namespaces.UnusedUses.UnusedUse` |
| 2 | `Squiz.WhiteSpace.SuperfluousWhitespace.EndLine` |
| 2 | `Generic.CodeAnalysis.UselessOverridingMethod.Found` |
| 2 | `Drupal.Files.LineLength.TooLong` |
| 2 | `Drupal.ControlStructures.ControlSignature.SpaceAfterCloseParenthesis` |
| 2 | `Drupal.Commenting.FunctionComment.ParamCommentNotCapital` |
| 2 | `Drupal.Classes.ClassDeclaration.CloseBraceAfterBody` |
| 2 | `Drupal.Arrays.Array.CommaLastItem` |
| 1 | `Squiz.WhiteSpace.FunctionSpacing.AfterLast` |

- [ ] Run `phpcbf` first, then fix the rest by hand.
- [ ] `Drupal.InfoFiles.AutoAddedKeys.Version` (if reported) is an **accepted exception**: the `version:` key is kept on purpose (`v3.0.0` now; `tagbump.sh` uses it for later patch releases).
- [ ] `Drupal.Files.TxtFileLineLength` hits in `.md` files are low priority; wrap README/docs at 80 chars when convenient.

### 5.7 Rector (dry run)

No changes proposed.

## 6. Verification

Run from the harness root (`~/d11-harness`); the shared configs live in the workspace's `INPROGRESS/qa/`.

```bash
/workspace/INPROGRESS/qa/scan.sh yse_resource_pull     # re-runs lint, phpstan, phpcs, rector into INPROGRESS/scans/yse_resource_pull/
/opt/qa/stan/vendor/bin/phpstan analyse -c /workspace/INPROGRESS/qa/phpstan.neon --autoload-file vendor/autoload.php web/modules/custom/yse_resource_pull
/opt/qa/coder/vendor/bin/phpcs --standard=/workspace/INPROGRESS/qa/phpcs.xml /workspace/yse_resource_pull
SMOKE_MODULES=yse_resource_pull vendor/bin/phpunit -c phpunit.xml web/modules/smoke_harness/tests
```

- [ ] phpstan: 0 errors; phpcs: 0 errors; `php -l` clean on 8.4
- [ ] Composer resolves `slattery/yse_resource_pull:dev-d11` in the D11 harness
- [ ] Smoke install/uninstall passes on D11.5
- [ ] Manual check: Open the settings form, save, and run the pull route; confirm data fetch and no schema errors (`drush config:inspect` if config_inspector is installed).

Harness caveat: the container's SQLite is 3.40.1, below D11's 3.45 minimum, so the D11 harness has a **harness-only** patch to `SQLITE_MINIMUM_VERSION`. Do the final manual check on a real D11 site (MySQL/MariaDB).

## 7. Release

1. Do the code changes above on this `d11` branch (this PLAN.md is its first commit), including `version: v3.0.0` in info.yml.
2. From the host: `git push -u origin d11`, open a PR against `main`, review, and merge.
3. **Do not run `tagbump.sh` for this release** (it only bumps the patch number). Tag by hand on `main` after the merge: `git tag -a v3.0.0 -m "version v3.0.0: Drupal ^11.5" && git push origin v3.0.0`.
4. `tagbump.sh` resumes for later fixes (`v3.0.0` → `v3.0.1`, …). Sites still on Drupal 10 must stay on the v1.0.6 line.
