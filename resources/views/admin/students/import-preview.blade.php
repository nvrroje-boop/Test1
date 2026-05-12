@extends('layouts.app')

@section('title', 'Import Preview')
@section('page_title', 'Review Import Data')
@section('page_subtitle', 'Please review the analyzed data before finalizing the import.')

@push('page-css')
<link href="{{ asset('css/portal-pages.css') }}" rel="stylesheet">
@endpush

@section('content')
<div class="portal-page-stack">
    <section class="portal-page-lead">
        <div>
            <h1 class="portal-page-lead__title">Duplicate Detection & Analysis</h1>
            <p class="portal-page-lead__text">We found {{ $totalRows }} total rows in your Excel file. Review the summary below to prevent data corruption.</p>
        </div>
        <div class="portal-inline-actions">
            <x-button :href="route('admin.students.index')" variant="secondary">
                <i class="fas fa-arrow-left" aria-hidden="true"></i>
                <span>Cancel</span>
            </x-button>
        </div>
    </section>

    <x-card padding="flush">
        <div style="padding: 2rem; display: grid; gap: 1.5rem; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); text-align: center;">
            <div style="background: var(--ssg-50); padding: 1.5rem; border-radius: 12px; border: 1px solid rgba(15,45,28,0.1);">
                <div style="font-size: 2.5rem; font-weight: 800; color: var(--text-primary);">{{ $totalRows }}</div>
                <div style="font-size: 0.9rem; color: #64748b; text-transform: uppercase; letter-spacing: 1px; font-weight: 600; margin-top: 0.5rem;">Total Rows Found</div>
            </div>
            <div style="background: rgba(220, 53, 69, 0.05); padding: 1.5rem; border-radius: 12px; border: 1px solid rgba(220, 53, 69, 0.2);">
                <div style="font-size: 2.5rem; font-weight: 800; color: #dc3545;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 1.5rem; margin-right: 0.5rem;"></i>
                    {{ $duplicateCount }}
                </div>
                <div style="font-size: 0.9rem; color: #dc3545; text-transform: uppercase; letter-spacing: 1px; font-weight: 600; margin-top: 0.5rem;">Already Exist (Will be updated)</div>
            </div>
            <div style="background: rgba(40, 167, 69, 0.05); padding: 1.5rem; border-radius: 12px; border: 1px solid rgba(40, 167, 69, 0.2);">
                <div style="font-size: 2.5rem; font-weight: 800; color: #28a745;">
                    <i class="fas fa-check-circle" style="font-size: 1.5rem; margin-right: 0.5rem;"></i>
                    {{ $newCount }}
                </div>
                <div style="font-size: 0.9rem; color: #28a745; text-transform: uppercase; letter-spacing: 1px; font-weight: 600; margin-top: 0.5rem;">New Students</div>
            </div>
        </div>

        <div style="padding: 2rem; background: #fff; border-top: 1px solid rgba(15,45,28,0.1); display: flex; justify-content: flex-end; align-items: center; gap: 1rem;">
            <p style="margin: 0; font-size: 0.9rem; color: #64748b; font-style: italic;">
                Confirming will insert new students and update existing ones. Bulk emails will be sent to those with email addresses.
            </p>
            <form action="{{ route('admin.students.import.process') }}" method="POST">
                @csrf
                <input type="hidden" name="file_path" value="{{ $filePath }}">
                <input type="hidden" name="file_name" value="{{ $fileName }}">
                <x-button type="submit" style="min-width: 200px;">
                    <i class="fas fa-cloud-upload-alt" aria-hidden="true"></i>
                    <span>Confirm & Import Data</span>
                </x-button>
            </form>
        </div>
    </x-card>
</div>
@endsection
