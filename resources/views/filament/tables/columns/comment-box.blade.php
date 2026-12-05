@if ($getState())
    <div class="fi-prose request-comment-text {{ $cardClass ?? '' }}" style="margin-top: 0.25rem;">
        {{ $getState() }}
    </div>
@endif
