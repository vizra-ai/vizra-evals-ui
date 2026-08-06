# Changelog

All notable changes to `vizra/evals-ui` are documented here.

This project follows [semantic versioning](https://semver.org). While on 0.x,
breaking changes may land in a minor release — they will always be called out
here.

## 0.1.0 — 2026-08-06

First public release.

### Added

- A Livewire dashboard for `vizra/evals`: overview, suites, runs, run detail
  with per-sample drill-down, and run comparison.
- Attention-first overview — suites furthest below their own baseline first,
  rather than lowest absolute score.
- Run detail with row filters, search, model filter, sorting and pagination,
  plus the gate's verdict and the commit that produced it.
- Trigger a run from the browser, dispatched to your queue.
- Promote and clear baselines, and mark a stale run failed, each behind a
  dialog that states what the action will do.
- ⌘K search across suites and runs.
- Horizon-style access control: the `viewEvalsDashboard` gate, or
  `EvalsUi::auth()`. Local environment is allowed when neither is defined.
- Self-contained styling — fonts and CSS are bundled, so the dashboard makes no
  third-party request and works offline.
