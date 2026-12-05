<style>
    .request-updated-by-other { color: var(--warning-600); font-weight: 600; }
    .dark .request-updated-by-other { color: var(--warning-400); }

    .request-comment-text { --prose-color: var(--color-gray-950); }
    .dark .request-comment-text { --prose-color: var(--color-white); }

    .request-change-card {
        flex: 1 1 0%;
        min-width: 0;
        border: 1px solid var(--gray-200); border-radius: 0.5rem; padding: 0.5rem 0.75rem;
    }
    .request-change-card-old { background: color-mix(in oklab, var(--danger-500) 6%, transparent); }
    .request-change-card-new { background: color-mix(in oklab, var(--success-500) 6%, transparent); }
    .dark .request-change-card { border-color: var(--gray-700); }
</style>
