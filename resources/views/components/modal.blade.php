@props([
    'id' => 'modal',
    'title' => '',
    'size' => 'md',
])
<div id="{{ $id }}" class="modal" aria-hidden="true" role="dialog" aria-modal="true">
    <div class="modal__dialog modal__dialog--{{ $size }}">
        <div class="modal__header">
            <h3 class="modal__title">{{ $title }}</h3>
            <button type="button" class="modal__close" data-modal-close="{{ $id }}" aria-label="Close">&times;</button>
        </div>
        <div class="modal__body">
            {{ $slot }}
        </div>
    </div>
</div>
