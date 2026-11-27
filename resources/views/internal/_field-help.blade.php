<span class="admin-field-help" data-field-help>
    <button class="admin-field-help-toggle" type="button" aria-label="Nápoveda: {{ $helpLabel }}" aria-expanded="false" aria-controls="help-{{ $helpId }}" aria-describedby="help-{{ $helpId }}" data-field-help-toggle><span aria-hidden="true">▼</span></button>
    <span class="admin-field-help-popup" id="help-{{ $helpId }}" role="note">{{ $helpText }}</span>
</span>
@once
    @push('scripts')
        <script src="/js/internal-field-help.js?v={{ filemtime(public_path('js/internal-field-help.js')) }}" defer></script>
    @endpush
@endonce
