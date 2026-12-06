# Contributing

## Commit messages

Commits follow [Conventional Commits](https://www.conventionalcommits.org/):

```
<type>[optional scope][!]: <description>
```

For example `feat: add custom enclosure support`, `fix(reader): count empty files correctly`
or `ci(phpmd): run PHPMD from composer`. Mark breaking changes with `!` after the type and a
`BREAKING CHANGE:` footer; they trigger a new major version.

## Branch names

Branch names use the same types, followed by a short lowercase description:

```
<type>/<short-description>
```

For example `feat/custom-enclosure`, `fix/count-empty-file` or `ci/conventional-branch-names`.
Use lowercase letters, digits, `.`, `_` and `-` after the slash.

Allowed types: `feat`, `fix`, `docs`, `style`, `refactor`, `perf`, `test`, `build`, `ci`,
`chore`, `revert`.

The **Branch name** check in the Quality workflow fails pull requests whose branch doesn't
match. Dependabot branches are exempt.

## Checks

Pull requests must pass PHPUnit, Rector, PHP_CodeSniffer, the strict PSR-4 check and
`composer audit`. Locally:

```bash
composer install
vendor/bin/phpunit
vendor/bin/rector process --dry-run
vendor/bin/phpcs
composer dump-autoload --optimize --strict-psr
composer audit
```
