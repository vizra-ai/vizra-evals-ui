{{-- Version-neutral pagination: only $paginator methods + setPage. --}}
@if ($paginator->hasPages())
    <nav class="flex items-center justify-between border-t border-hairline px-4 py-3" role="navigation" aria-label="Pagination">
        <span class="meta">
            showing {{ $paginator->firstItem() }}&ndash;{{ $paginator->lastItem() }} of {{ $paginator->total() }}
        </span>

        <span class="flex items-center gap-1.5">
            <span class="meta mr-1">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
            <button type="button" wire:click="setPage({{ $paginator->currentPage() - 1 }})"
                    @disabled($paginator->onFirstPage()) aria-label="Previous page"
                    class="rounded-ctl bg-inset px-2.5 py-1 text-ui text-muted transition-colors hover:text-ink disabled:pointer-events-none disabled:opacity-40">
                &larr;
            </button>
            <button type="button" wire:click="setPage({{ $paginator->currentPage() + 1 }})"
                    @disabled(! $paginator->hasMorePages()) aria-label="Next page"
                    class="rounded-ctl bg-inset px-2.5 py-1 text-ui text-muted transition-colors hover:text-ink disabled:pointer-events-none disabled:opacity-40">
                &rarr;
            </button>
        </span>
    </nav>
@endif
