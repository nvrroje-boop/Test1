@extends('layouts.app')

@section('title', 'Submit Concern')
@section('page_title', 'Submit Concern')
@section('page_subtitle', 'Report a concern linked to an announcement or event and wait for an SSG reply.')

@push('page-css')
<link href="{{ asset('css/detail-pages.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div class="portal-form-shell">
        <x-card title="New Concern" subtitle="Choose the related record, describe the issue clearly, and submit it for review.">
            <form action="{{ route('student.concerns.store') }}" method="POST" class="portal-form-stack" id="concernCreateForm">
                @csrf

                <div class="portal-form-grid">
                    <div class="field field--full">
                        <label for="source_reference">Select Related Item</label>
                        <select name="source_reference" id="source_reference" required>
                            <option value="">Select an announcement or event</option>
                            @php
                                $groupedOptions = collect($titleOptions)->groupBy('group');
                            @endphp
                            @foreach ($groupedOptions as $group => $options)
                                <optgroup label="{{ $group }}">
                                    @foreach ($options as $option)
                                        <option value="{{ $option['value'] }}" @selected(old('source_reference') === $option['value'])>
                                            {{ $option['label'] }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        @error('source_reference')
                            <span class="error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="field field--full">
                        <label for="description">Description</label>
                        <textarea name="description" id="description" rows="7" required>{{ old('description') }}</textarea>
                        <small class="portal-helper">Draft is saved automatically on this device while you type.</small>
                        @error('description')
                            <span class="error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="actions">
                    <x-button :href="route('student.concerns.index')" variant="secondary">Cancel</x-button>
                    <x-button type="submit">Submit Concern</x-button>
                </div>
            </form>
        </x-card>
    </div>
@endsection

@push('page-js')
<script>
    (() => {
        const form = document.getElementById('concernCreateForm');
        const sourceReference = document.getElementById('source_reference');
        const description = document.getElementById('description');
        const submitButton = form?.querySelector('button[type="submit"]');
        const storageKey = 'student.concern.draft.v1';

        if (!form || !sourceReference || !description) {
            return;
        }

        const hydrateDraft = () => {
            try {
                const raw = localStorage.getItem(storageKey);
                if (!raw) return;
                const draft = JSON.parse(raw);
                if (!sourceReference.value && draft.source_reference) {
                    sourceReference.value = draft.source_reference;
                }
                if (!description.value && draft.description) {
                    description.value = draft.description;
                }
            } catch (_) {
                // no-op
            }
        };

        const persistDraft = () => {
            try {
                localStorage.setItem(storageKey, JSON.stringify({
                    source_reference: sourceReference.value,
                    description: description.value,
                    saved_at: Date.now(),
                }));
            } catch (_) {
                // no-op
            }
        };

        sourceReference.addEventListener('change', persistDraft);
        description.addEventListener('input', persistDraft);

        form.addEventListener('submit', () => {
            try {
                localStorage.removeItem(storageKey);
            } catch (_) {
                // no-op
            }

            if (submitButton) {
                submitButton.disabled = true;
                submitButton.innerHTML = '<span>Submitting...</span>';
            }
        });

        hydrateDraft();
    })();
</script>
@endpush
