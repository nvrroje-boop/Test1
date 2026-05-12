@extends('layouts.app')

@section('title', 'Role Permissions')
@section('page_title', 'Role Permissions')
@section('page_subtitle', 'Control which actions each role can perform in the management portal.')

@push('page-css')
<link href="{{ asset('css/portal-pages.css') }}" rel="stylesheet">
<link href="{{ asset('css/detail-pages.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div class="portal-page-stack">
        <x-card title="Permission Matrix" subtitle="Changes apply immediately after saving. Keep at least one admin role with full access.">
            <form method="POST" action="{{ route('admin.security.role-permissions.update') }}" class="portal-form-stack">
                @csrf

                <div style="padding: 1rem; border-bottom: 1px solid rgba(15, 45, 28, 0.1); background: var(--ssg-50);">
                    <div style="position: relative; max-width: 400px;">
                        <i class="fas fa-search" style="position: absolute; left: 1.25rem; top: 50%; transform: translateY(-50%); color: #64748b;"></i>
                        <input type="text" id="globalSearch" placeholder="Search roles..." class="form-control" style="width: 100%; padding-left: 2.75rem; height: 44px; border-radius: 999px;">
                    </div>
                </div>

                <div class="portal-table-wrap" style="overflow-x: auto; -webkit-overflow-scrolling: touch; padding-bottom: 1rem;">
                    <table class="portal-responsive-table">
                        <thead>
                            <tr>
                                <th>Role</th>
                                @foreach ($availablePermissions as $permission)
                                    <th>{{ str_replace('_', ' ', $permission) }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($roles as $role)
                                @php
                                    $granted = $role->permissions->pluck('permission_name')->all();
                                    $roleLabel = $role->display_name ?? $role->role_name ?? 'Unknown';
                                @endphp
                                <tr>
                                    <td data-label="Role">
                                        <strong>{{ $roleLabel }}</strong>
                                    </td>
                                    @foreach ($availablePermissions as $permission)
                                        <td data-label="{{ str_replace('_', ' ', $permission) }}">
                                            <input
                                                type="checkbox"
                                                name="permissions[{{ $role->id }}][]"
                                                value="{{ $permission }}"
                                                @checked(in_array($permission, $granted, true))
                                            >
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="portal-toolbar__group" style="padding: 0 1.25rem 1.25rem;">
                    <x-button type="submit" onclick="return confirm('Are you sure you want to save these permissions? Revoking admin access could lock out users.');">
                        <i class="fas fa-save" aria-hidden="true"></i>
                        <span>Save Permissions</span>
                    </x-button>
                </div>
            </form>
        </x-card>
    </div>
@endsection

@push('page-js')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('globalSearch');
    
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const term = this.value.toLowerCase();
            document.querySelectorAll('tbody tr').forEach(row => {
                const text = row.querySelector('td[data-label="Role"]')?.textContent.toLowerCase() || '';
                row.style.display = text.includes(term) ? '' : 'none';
            });
        });
    }
});
</script>
@endpush

