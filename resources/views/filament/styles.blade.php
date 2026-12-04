{{-- Shared styles for all Filament panels, loaded via the STYLES_AFTER render hook in AppServiceProvider --}}
<style>
    /* highlights request activity made by someone other than the current user */
    .request-updated-by-other { color: var(--warning-600); font-weight: 600; }
    .dark .request-updated-by-other { color: var(--warning-400); }
</style>
