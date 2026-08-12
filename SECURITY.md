# Security policy

## Reporting a vulnerability

Email **security@vizra.ai**. Please do not open a public issue for anything
that could be exploited before it is fixed.

Include the version, what you did, what happened, and a proof of concept if you
have one. You will get an acknowledgement within three working days, and an
assessment with a fix or a timeline within ten.

You are welcome to disclose publicly once a fix has shipped. If you would like
credit in the release notes, say so and name the handle you want used.

## What is in scope

This repository — the `vizra/evals-ui` dashboard. Of particular interest:

- **Anything that bypasses the `viewEvalsDashboard` gate.** The dashboard is
  open in `local` and denied everywhere else until the host application grants
  access; a route, asset or Livewire endpoint that escapes that is the most
  serious thing you could find here.
- Anything that renders stored eval content — model output, judge reasoning,
  tool calls — in a way that executes it. All of it is untrusted by
  construction: it is whatever some model said.
- Anything in the Run button flow that lets a viewer trigger work the gate
  should have stopped.

## What is not

Findings that require an attacker to already control the host application or
its database. The dashboard reads tables the host owns and displays them with
the host's own privileges.

Report anything affecting the framework itself against
[`vizra/evals`](https://github.com/vizra-ai/vizra-evals); the hosted service at
vizra.ai is a separate report to the same address.
