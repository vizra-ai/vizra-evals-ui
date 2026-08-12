# Contributing

## Getting set up

```bash
composer install
composer test      # 80 tests
composer lint      # Pint
npm install && npm run build
```

## The stylesheet is committed

`resources/dist/evals-ui.css` is precompiled and tracked, because the package
serves its own CSS and a host application must not need a build step to install
a dashboard. **Rebuild and commit it whenever you touch a Blade view or
`resources/css/evals-ui.css`**, or the class you just wrote will not exist in
the stylesheet anyone else receives. CI checks that the committed file matches
a fresh build.

The `--vz-*` brand tokens are shared with the Vizra Cloud dashboard and the two
must not drift; there is a test on the other side that fails if they do.

## Working on vizra/evals at the same time

Register the path repository **globally**, so it stays on your machine:

```bash
composer config --global repositories.vizra-evals \
  '{"type":"path","url":"/absolute/path/to/vizra-evals","options":{"symlink":true,"versions":{"vizra/evals":"0.1.0"}}}'
```

The `versions` map is not optional. A path repository reports `dev-<branch>`
unless told otherwise, which does not satisfy `^0.1` — and because a path repo
outranks Packagist, Composer refuses the install rather than falling back. Keep
the version in step with the tag you are working against.

To go back to the published package:

```bash
composer config --global --unset repositories.vizra-evals
```

Do not put a `repositories` block back into `composer.json`. One used to live
there and it made `composer update` fail outright in any checkout without a
sibling `../vizra-evals` directory — which is every CI run and every
contributor who cloned this repo on its own. Composer treats a missing path URL
as a fatal error, not a warning.

## Supported versions

`composer.json` is the source of truth and CI tests what it advertises: PHP
8.4+, Laravel 12 and 13, Livewire 3.7+ and 4.x. If you change a constraint,
update `.github/workflows/tests.yml` in the same commit.

## Pull requests

- One change per PR, with a test that fails without it.
- Anything touching the dashboard's access control needs a test that an
  unauthorised viewer is refused.
- Run `composer lint` and rebuild the stylesheet before pushing.

For anything security-related, see [SECURITY.md](SECURITY.md) — please do not
open a public issue.
