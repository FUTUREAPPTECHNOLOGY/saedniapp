@extends('layouts.app')
@section('title', __('admin.legal_pages'))
@section('page-title', __('admin.legal_pages'))

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet">
<style>
    .legal-tabs { display: flex; gap: .5rem; margin-bottom: 1.25rem; border-bottom: 1px solid var(--color-border); }
    .legal-tab {
        padding: .75rem 1.25rem; font-size: .875rem; font-weight: 600; color: var(--color-text-muted);
        border: none; background: none; cursor: pointer; border-bottom: 2px solid transparent; margin-bottom: -1px;
        transition: color .15s, border-color .15s;
    }
    .legal-tab.active { color: var(--color-primary); border-color: var(--color-primary); }
    .legal-panel { display: none; }
    .legal-panel.active { display: block; }
    .legal-editor-group { margin-bottom: 1.5rem; }
    .legal-editor-group label { display: block; font-size: .8125rem; font-weight: 600; color: var(--color-text); margin-bottom: .5rem; }
    .ql-editor { min-height: 320px; font-family: inherit; font-size: .9375rem; }
    .ql-editor[dir="rtl"] { text-align: right; }
</style>
@endpush

@section('content')

<div style="max-width: 920px; margin: 0 auto;">
    <form action="{{ route('legal.update') }}" method="POST" id="legal-form">
        @csrf
        @method('PUT')

        <div class="legal-tabs">
            <button type="button" class="legal-tab active" data-tab="terms">{{ __('admin.terms') }}</button>
            <button type="button" class="legal-tab" data-tab="privacy">{{ __('admin.privacy') }}</button>
        </div>

        {{-- Terms --}}
        <div class="legal-panel active" data-panel="terms">
            <div class="card" style="padding: 1.5rem; margin-bottom: 1.25rem;">
                <div class="legal-editor-group">
                    <label>{{ __('admin.terms') }} (عربي)</label>
                    <div id="editor_terms_ar" dir="rtl"></div>
                    <textarea name="terms_ar" id="input_terms_ar" hidden>{{ old('terms_ar', $pages['terms_ar']) }}</textarea>
                    @error('terms_ar') <span style="font-size: .75rem; color: var(--color-danger);">{{ $message }}</span> @enderror
                </div>

                <div class="legal-editor-group" style="margin-bottom: 0;">
                    <label>{{ __('admin.terms') }} (English)</label>
                    <div id="editor_terms_en" dir="ltr"></div>
                    <textarea name="terms_en" id="input_terms_en" hidden>{{ old('terms_en', $pages['terms_en']) }}</textarea>
                    @error('terms_en') <span style="font-size: .75rem; color: var(--color-danger);">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        {{-- Privacy --}}
        <div class="legal-panel" data-panel="privacy">
            <div class="card" style="padding: 1.5rem; margin-bottom: 1.25rem;">
                <div class="legal-editor-group">
                    <label>{{ __('admin.privacy') }} (عربي)</label>
                    <div id="editor_privacy_ar" dir="rtl"></div>
                    <textarea name="privacy_ar" id="input_privacy_ar" hidden>{{ old('privacy_ar', $pages['privacy_ar']) }}</textarea>
                    @error('privacy_ar') <span style="font-size: .75rem; color: var(--color-danger);">{{ $message }}</span> @enderror
                </div>

                <div class="legal-editor-group" style="margin-bottom: 0;">
                    <label>{{ __('admin.privacy') }} (English)</label>
                    <div id="editor_privacy_en" dir="ltr"></div>
                    <textarea name="privacy_en" id="input_privacy_en" hidden>{{ old('privacy_en', $pages['privacy_en']) }}</textarea>
                    @error('privacy_en') <span style="font-size: .75rem; color: var(--color-danger);">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div style="display: flex; justify-content: flex-end;">
            <button type="submit" class="btn btn-primary btn-lg">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/>
                    <polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/>
                </svg>
                {{ __('admin.save_settings') }}
            </button>
        </div>
    </form>
</div>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const fields = ['terms_ar', 'terms_en', 'privacy_ar', 'privacy_en'];
        const editors = {};

        fields.forEach((field) => {
            const container = document.getElementById(`editor_${field}`);
            const input = document.getElementById(`input_${field}`);

            const quill = new Quill(container, {
                theme: 'snow',
                modules: {
                    toolbar: [
                        [{ header: [2, 3, false] }],
                        ['bold', 'italic', 'underline'],
                        [{ list: 'ordered' }, { list: 'bullet' }],
                        ['link', 'clean'],
                    ],
                },
            });

            quill.clipboard.dangerouslyPasteHTML(input.value);
            editors[field] = quill;
        });

        document.getElementById('legal-form').addEventListener('submit', () => {
            fields.forEach((field) => {
                document.getElementById(`input_${field}`).value = editors[field].root.innerHTML;
            });
        });

        // Tabs
        document.querySelectorAll('.legal-tab').forEach((tab) => {
            tab.addEventListener('click', () => {
                document.querySelectorAll('.legal-tab').forEach((t) => t.classList.remove('active'));
                document.querySelectorAll('.legal-panel').forEach((p) => p.classList.remove('active'));
                tab.classList.add('active');
                document.querySelector(`.legal-panel[data-panel="${tab.dataset.tab}"]`).classList.add('active');
            });
        });
    });
</script>
@endpush
