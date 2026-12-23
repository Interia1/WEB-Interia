<template id="catalog-window-tools" data-user="{{ auth()->id() ?? 'guest' }}" data-saved="{{ json_encode(['gallery' => auth()->user()?->gallery_window, 'document' => auth()->user()?->document_window]) }}">
    <div class="catalog-window-tools">
        <strong data-window-move>⠿ Presunúť okno</strong>
        @if (auth()->user()?->hasVerifiedEmail())
            <button type="button" class="btn btn-sm btn-outline-primary" data-window-save="{{ route('customer.gallery-window.update', [], false) }}" data-token="{{ csrf_token() }}">Uložiť nastavenia okna</button>
        @endif
        <button type="button" class="btn btn-sm btn-outline-secondary" data-window-reset>Obnoviť predvolené nastavenie</button>
        <small role="status"></small>
        <span data-window-resize="left" title="Ťahaním zmeníte veľkosť okna">◣</span>
        <span data-window-resize="right" title="Ťahaním zmeníte veľkosť okna">◢</span>
    </div>
</template>
