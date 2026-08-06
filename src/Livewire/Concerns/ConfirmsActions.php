<?php

namespace Vizra\EvalsUi\Livewire\Concerns;

/**
 * Destructive actions, confirmed in a dialog that can show the stakes.
 *
 * This replaced `wire:confirm`, which gets one line of unstyled browser text —
 * enough to ask "are you sure?" and never enough to say what changes. Promoting
 * a baseline silently replaces an existing one; marking a stale run failed
 * writes a failure into a job that may still be running. Neither is answerable
 * without numbers, and numbers need a real dialog.
 *
 * **State lives on the component, not in Alpine.** Two reasons, both concrete:
 *
 *  - The suite screen renders its actions inside a `@foreach`, so a per-row
 *    Alpine dialog would put one hidden dialog per row in the DOM, re-diffed on
 *    every poll.
 *  - Both screens carry `wire:poll` while a run is live. Alpine state inside a
 *    polled subtree is at the mercy of Livewire's morph; a component property
 *    survives it by construction. `wire:confirm` was immune to this, so an
 *    Alpine replacement would have been a regression.
 *
 * The cost is one round trip to open the dialog. That round trip is what buys
 * the real numbers.
 */
trait ConfirmsActions
{
    /**
     * The action awaiting confirmation, with everything the dialog renders.
     *
     * @var array{action: string, arg: ?string, title: string, lines: array<int, string>, confirm: string}|null
     */
    public ?array $pending = null;

    /** What just happened, said plainly. Cleared as soon as anything else is. */
    public ?string $flash = null;

    public function confirm(string $action, ?string $arg = null): void
    {
        $this->flash = null;
        $this->pending = $this->pendingFor($action, $arg);
    }

    public function cancelPending(): void
    {
        $this->pending = null;
    }

    public function runPending(): void
    {
        if ($this->pending === null) {
            return;
        }

        $action = $this->pending['action'];
        $arg = $this->pending['arg'] ?? null;

        $this->pending = null;

        /*
         * `$pending` is a public property, so it round-trips through the
         * browser and anyone can edit it. Without this the dialog would be a
         * way to call any public method on the component with any argument.
         * The allowlist is the actual guard; the dialog is only the prompt.
         */
        abort_unless(in_array($action, $this->confirmable(), true), 403);

        $this->flash = $arg === null
            ? $this->{$action}()
            : $this->{$action}($arg);
    }

    /**
     * Methods `runPending()` is allowed to call.
     *
     * @return array<int, string>
     */
    abstract protected function confirmable(): array;

    /**
     * The dialog's contents for one action — title, the stakes, and the label
     * on the button that goes through with it.
     *
     * @return array{action: string, arg: ?string, title: string, lines: array<int, string>, confirm: string}
     */
    abstract protected function pendingFor(string $action, ?string $arg): array;
}
