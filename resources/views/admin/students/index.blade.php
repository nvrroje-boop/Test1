@extends('layouts.app')

@section('title', 'Accounts')
@section('page_title', 'Student & Officer Records')
@section('page_subtitle', 'Review campus accounts by department, resend credentials, and keep clearance-related records organized.')

@push('page-css')
<link href="{{ asset('css/portal-pages.css') }}" rel="stylesheet">
<link href="{{ asset('css/detail-pages.css') }}" rel="stylesheet">
<style>
    .accounts-sort-form {
        display: grid;
        gap: 0.75rem;
    }

    .accounts-sort-form .portal-toolbar__group {
        align-items: end;
    }

    .accounts-sort-form .portal-select-inline {
        min-width: min(100%, 320px);
    }

    .accounts-sort-form .portal-select-inline select {
        min-height: 44px;
    }

    .accounts-sort-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.6rem;
    }

    .accounts-row-actions {
        width: 100%;
    }

    .portal-table-actions--desktop {
        display: none;
    }

    .portal-table-actions-menu {
        width: 100%;
    }

    .portal-table-actions-menu summary {
        list-style: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        min-height: 38px;
        padding: 0.55rem 0.9rem;
        border-radius: 999px;
        border: 1px solid rgba(15, 45, 28, 0.16);
        background: #fff;
        color: var(--text-primary);
        font-size: 0.82rem;
        font-weight: 700;
        cursor: pointer;
    }

    .portal-table-actions-menu summary::-webkit-details-marker {
        display: none;
    }

    .portal-table-actions-menu[open] summary {
        background: var(--ssg-50);
        border-color: rgba(15, 45, 28, 0.28);
    }

    .portal-table-actions-menu__list {
        display: grid;
        gap: 0.45rem;
        margin-top: 0.55rem;
    }

    .portal-table-actions-menu__list .portal-button {
        width: 100%;
        justify-content: flex-start;
    }

    .portal-table-actions-menu__list form {
        width: 100%;
    }

    .portal-table-actions-menu__danger {
        color: #b42318;
        border-color: rgba(180, 35, 24, 0.2);
    }

    @media (min-width: 768px) {
        .accounts-sort-form {
            grid-template-columns: minmax(260px, 360px) auto;
            align-items: end;
        }

        .accounts-sort-actions {
            justify-content: flex-start;
        }
    }
</style>
@endpush

@section('content')
    @php
        $sortBy = request('sort', 'name');
        $groupedStudents = $studentService->getStudentsGroupedByDepartment($sortBy);
        $departmentsList = \App\Models\Department::pluck('department_name')->toArray();
    @endphp

    <div class="portal-page-stack">
        <section class="portal-page-lead">
            <div>
                <h1 class="portal-page-lead__title">Account directory</h1>
                <p class="portal-page-lead__text">Manage student and officer portal records organized by department so account updates and clearance checks stay easier to audit.</p>
            </div>
            <div class="portal-inline-actions">
                <x-button onclick="document.getElementById('importModal').showModal()" variant="secondary">
                    <i class="fas fa-file-import" aria-hidden="true"></i>
                    <span>Import Accounts</span>
                </x-button>
                <x-button :href="route('admin.students.create')">
                    <i class="fas fa-plus" aria-hidden="true"></i>
                    <span>Add Account</span>
                </x-button>
            </div>
        </section>

        <dialog id="importModal" style="padding: 0; border-radius: 12px; border: none; box-shadow: 0 10px 25px rgba(0,0,0,0.2); max-width: 450px; width: 100%; margin: auto;">
            <div style="padding: 1.5rem; border-bottom: 1px solid rgba(15,45,28,0.1); display: flex; justify-content: space-between; align-items: center;">
                <h3 style="margin: 0; font-size: 1.2rem; color: var(--text-primary);">Import Accounts</h3>
                <button onclick="document.getElementById('importModal').close()" style="background: none; border: none; font-size: 1.2rem; cursor: pointer; color: #64748b;">&times;</button>
            </div>
            <form action="{{ route('admin.students.import.analyze') }}" method="POST" enctype="multipart/form-data" style="padding: 1.5rem;" x-data="{ fileName: '' }">
                @csrf
                <div style="margin-bottom: 1.5rem;">
                    <label for="file" style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: var(--text-primary); font-size: 0.9rem;">Upload Excel File (.xlsx, .csv)</label>
                    <input type="file" name="file" id="file" accept=".xlsx, .csv" required style="width: 100%; padding: 0.5rem; border: 1px solid rgba(15,45,28,0.2); border-radius: 6px;" @change="fileName = $event.target.files[0].name">
                    <p style="margin-top: 0.5rem; font-size: 0.8rem; color: #64748b;">Required columns: student_number, full_name, department, section</p>
                    <p class="mt-2 text-sm text-gray-600" x-text="fileName" x-show="fileName" style="font-weight: 600; color: var(--primary-color);"></p>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 0.75rem;">
                    <x-button type="button" onclick="document.getElementById('importModal').close()" variant="ghost">Cancel</x-button>
                    <x-button type="submit">Import Excel</x-button>
                </div>
            </form>
        </dialog>
        <style>
            dialog::backdrop {
                background: rgba(0, 0, 0, 0.4);
                backdrop-filter: blur(2px);
            }
        </style>

        <x-card padding="flush">
            <div style="padding: 1rem; display: flex; gap: 1rem; flex-wrap: wrap; align-items: center; background: var(--ssg-50); border-bottom: 1px solid rgba(15, 45, 28, 0.1);">
                <div style="flex: 1; min-width: 280px;">
                    <div style="position: relative;">
                        <i class="fas fa-search" style="position: absolute; left: 1.25rem; top: 50%; transform: translateY(-50%); color: #64748b;"></i>
                        <input type="text" id="globalSearch" placeholder="Search accounts by name, student number, email..." class="form-control" style="width: 100%; padding-left: 2.75rem; height: 44px; border-radius: 999px;">
                    </div>
                    <div id="searchSummary" style="font-size: 0.8rem; color: #64748b; margin-top: 0.5rem; margin-left: 0.5rem; min-height: 16px;"></div>
                </div>
                <div style="display: flex; gap: 0.5rem; width: 100%; flex-wrap: wrap;">
                    <select id="roleFilter" class="form-select" style="border-radius: 999px; height: 44px; padding-left: 1.25rem; width: auto; flex: 1; min-width: 140px;">
                        <option value="">All Roles</option>
                        <option value="Student">Student</option>
                        <option value="SSG Officer">SSG Officer</option>
                    </select>
                    <select id="departmentFilter" class="form-select" style="border-radius: 999px; height: 44px; padding-left: 1.25rem; width: auto; flex: 1; min-width: 160px;">
                        <option value="">All Departments</option>
                        @foreach($departmentsList as $dept)
                            @if(filled(trim((string)$dept)))
                                <option value="{{ $dept }}">{{ $dept }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>
            </div>
        </x-card>

        @forelse ($groupedStudents as $departmentName => $students)
            @php
                $displayDepartmentName = filled(trim((string) $departmentName)) ? $departmentName : 'Unassigned Department';
            @endphp
            <section class="portal-group-card">
                <header class="portal-group-card__header" style="padding: 0.75rem 1rem;">
                    <div style="display: flex; align-items: baseline; gap: 0.5rem;">
                        <span style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: rgba(255,255,255,0.7);">Department</span>
                        <h2 class="portal-group-card__title" style="color: #fff; font-size: 1.1rem; margin: 0;">{{ $displayDepartmentName }}</h2>
                    </div>
                    <span class="portal-group-card__count" style="transform: scale(0.9);">{{ count($students) }}</span>
                </header>

                <x-card padding="flush">
                    <div class="portal-table-wrap">
                        <table class="portal-responsive-table">
                            <thead>
                                <tr>
                                    <th class="sortable-header" data-sort="name">Name <i class="fas fa-sort" style="opacity: 0.3; margin-left: 4px;"></i></th>
                                    <th class="sortable-header" data-sort="student_number" style="white-space: nowrap; width: 1%;">Student No. <i class="fas fa-sort" style="opacity: 0.3; margin-left: 4px;"></i></th>
                                    <th class="sortable-header" data-sort="role">Role <i class="fas fa-sort" style="opacity: 0.3; margin-left: 4px;"></i></th>
                                    <th class="sortable-header" data-sort="email">Email <i class="fas fa-sort" style="opacity: 0.3; margin-left: 4px;"></i></th>
                                    <th class="sortable-header" data-sort="section">Section <i class="fas fa-sort" style="opacity: 0.3; margin-left: 4px;"></i></th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($students as $student)
                                    <tr>
                                        <td data-label="Name">
                                            <div class="portal-table-cell-stack">
                                                <p class="portal-table-cell-stack__title">{{ $student['name'] }}</p>
                                            </div>
                                        </td>
                                        <td data-label="Student No." style="white-space: nowrap; width: 1%;"><span class="portal-code">{{ $student['student_number'] }}</span></td>
                                        <td data-label="Role"><span class="badge badge-primary">{{ $student['role_name'] }}</span></td>
                                        <td data-label="Email"><span class="portal-table-cell-stack__meta">{{ $student['email'] }}</span></td>
                                        <td data-label="Section"><span class="portal-table-cell-stack__meta">{{ $student['section_name'] }}</span></td>
                                        <td data-label="Actions">
                                            <div class="accounts-row-actions">
                                                <div class="portal-table-actions" style="flex-wrap: nowrap; display: flex; align-items: center; width: 100%;">
                                                    <div style="display: flex; gap: 0.25rem;">
                                                        <x-button :href="route('admin.students.show', $student['id'])" variant="ghost" size="sm" title="View" style="padding: 0.5rem; min-width: auto;">
                                                            <i class="fas fa-eye" aria-hidden="true"></i>
                                                        </x-button>

                                                        <x-button :href="route('admin.students.edit', $student['id'])" variant="ghost" size="sm" title="Edit" style="padding: 0.5rem; min-width: auto;">
                                                            <i class="fas fa-edit" aria-hidden="true"></i>
                                                        </x-button>

                                                        <form method="POST" action="{{ route('admin.students.resend-credentials', $student['id']) }}" onsubmit="return confirm('Resend credentials to this account? This will generate a new temporary password.');" style="margin: 0;">
                                                            @csrf
                                                            <x-button type="submit" variant="ghost" size="sm" title="Resend Credentials" style="padding: 0.5rem; min-width: auto;">
                                                                <i class="fas fa-paper-plane" aria-hidden="true"></i>
                                                            </x-button>
                                                        </form>
                                                    </div>

                                                    <div style="margin-left: auto; padding-left: 0.6rem;">
                                                        <details class="portal-table-actions-menu">
                                                            <summary>
                                                                <i class="fas fa-ellipsis-h" aria-hidden="true"></i>
                                                                <span>More</span>
                                                            </summary>
                                                            <div class="portal-table-actions-menu__list">
                                                                <form method="POST" action="{{ route('admin.students.destroy', $student['id']) }}" onsubmit="return confirm('CAUTION: Are you absolutely sure you want to PERMANENTLY DELETE account {{ addslashes($student['name']) }}? This action cannot be undone and will remove all associated attendance records.');" style="margin: 0;">
                                                                    @csrf
                                                                    @method('DELETE')
                                                                    <x-button type="submit" variant="ghost" size="sm" class="portal-table-actions-menu__danger">
                                                                        <i class="fas fa-trash" aria-hidden="true"></i>
                                                                        <span>Delete Account</span>
                                                                    </x-button>
                                                                </form>
                                                            </div>
                                                        </details>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="portal-responsive-table__empty">
                                            <div class="portal-empty">
                                                <div class="portal-empty__icon">
                                                    <i class="fas fa-users" aria-hidden="true"></i>
                                                </div>
                                                <h3 class="portal-empty__title">No accounts in this department</h3>
                                                <p class="portal-empty__text">Add a student or officer record to begin organizing this department.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-card>
            </section>
        @empty
            <x-card>
                <div class="portal-empty">
                    <div class="portal-empty__icon">
                        <i class="fas fa-users" aria-hidden="true"></i>
                    </div>
                    <h3 class="portal-empty__title">No student or officer records found</h3>
                    <p class="portal-empty__text">Create the first account to start assigning student and officer access.</p>
                </div>
            </x-card>
        @endforelse

        <!-- Import History Dashboard -->
        <section class="portal-group-card" id="importHistorySection" style="margin-top: 2rem;">
            <header class="portal-group-card__header" style="padding: 0.75rem 1rem;">
                <div style="display: flex; align-items: baseline; gap: 0.5rem;">
                    <i class="fas fa-history" style="color: rgba(255,255,255,0.7); font-size: 0.9rem;"></i>
                    <h2 class="portal-group-card__title" style="color: #fff; font-size: 1.1rem; margin: 0;">Recent Import History</h2>
                </div>
            </header>
            <x-card padding="flush">
                <div class="portal-table-wrap">
                    <table class="portal-responsive-table">
                        <thead>
                            <tr>
                                <th>Date & Time</th>
                                <th>File Name</th>
                                <th>Total Rows</th>
                                <th>Success</th>
                                <th>Errors</th>
                                <th>Admin</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($importLogs ?? [] as $log)
                                <tr>
                                    <td data-label="Date & Time">{{ $log->created_at->format('M d, Y h:i A') }}</td>
                                    <td data-label="File Name"><span class="portal-table-cell-stack__meta">{{ $log->file_name }}</span></td>
                                    <td data-label="Total Rows"><span class="portal-code">{{ $log->total_rows }}</span></td>
                                    <td data-label="Success"><span class="badge badge-success" style="background: rgba(40,167,69,0.1); color: #28a745; padding: 4px 8px; border-radius: 4px;"><i class="fas fa-check" style="margin-right:4px;"></i>{{ $log->success_count }}</span></td>
                                    <td data-label="Errors"><span class="badge badge-danger" style="background: rgba(220,53,69,0.1); color: #dc3545; padding: 4px 8px; border-radius: 4px;"><i class="fas fa-exclamation" style="margin-right:4px;"></i>{{ $log->failed_count }}</span></td>
                                    <td data-label="Admin">{{ $log->user->name ?? 'System' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="portal-responsive-table__empty">
                                        <div class="portal-empty" style="padding: 2rem;">
                                            <p class="portal-empty__text">No import history found yet.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>
        </section>
    </div>
@endsection

@push('page-js')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('globalSearch');
    const roleFilter = document.getElementById('roleFilter');
    const departmentFilter = document.getElementById('departmentFilter');
    const searchSummary = document.getElementById('searchSummary');
    
    function filterTables() {
        const term = searchInput.value.toLowerCase();
        const role = roleFilter.value;
        const dept = departmentFilter.value;
        
        let totalVisibleRows = 0;
        let visibleDepartments = 0;

        document.querySelectorAll('.portal-group-card').forEach(section => {
            if (section.id === 'importHistorySection') return;

            const deptName = section.querySelector('.portal-group-card__title')?.textContent.trim() || '';
            
            // If department filter is active and doesn't match this section, hide the whole section
            if (dept && deptName !== dept && deptName !== 'Unassigned Department') {
                section.style.display = 'none';
                return;
            }

            let visibleCount = 0;
            const tbody = section.querySelector('tbody');
            if (!tbody) return;

            tbody.querySelectorAll('tr').forEach(row => {
                if (row.querySelector('.portal-empty')) return;
                
                const text = row.textContent.toLowerCase();
                const rowRole = row.querySelector('[data-label="Role"]')?.textContent.trim() || '';
                
                const matchesSearch = text.includes(term);
                const matchesRole = role === '' || rowRole === role;
                
                if (matchesSearch && matchesRole) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });
            
            section.style.display = visibleCount > 0 ? '' : 'none';
            const countBadge = section.querySelector('.portal-group-card__count');
            if (countBadge) {
                countBadge.textContent = visibleCount;
            }

            if (visibleCount > 0) {
                totalVisibleRows += visibleCount;
                visibleDepartments++;
            }
        });

        searchSummary.textContent = `Showing ${totalVisibleRows} result${totalVisibleRows !== 1 ? 's' : ''} across ${visibleDepartments} department${visibleDepartments !== 1 ? 's' : ''}`;
    }

    if (searchInput) searchInput.addEventListener('input', filterTables);
    if (roleFilter) roleFilter.addEventListener('change', filterTables);
    if (departmentFilter) departmentFilter.addEventListener('change', filterTables);
    filterTables();

    document.querySelectorAll('.sortable-header').forEach(header => {
        header.style.cursor = 'pointer';
        header.addEventListener('click', () => {
            const table = header.closest('table');
            const tbody = table.querySelector('tbody');
            const index = Array.from(header.parentNode.children).indexOf(header);
            const isAscending = header.classList.contains('asc');
            
            table.querySelectorAll('.sortable-header').forEach(th => {
                th.classList.remove('asc', 'desc');
                const icon = th.querySelector('i');
                if (icon) {
                    icon.className = 'fas fa-sort';
                    icon.style.opacity = '0.3';
                }
            });
            
            header.classList.add(isAscending ? 'desc' : 'asc');
            const icon = header.querySelector('i');
            if (icon) {
                icon.className = isAscending ? 'fas fa-sort-down' : 'fas fa-sort-up';
                icon.style.opacity = '1';
            }
            
            const rows = Array.from(tbody.querySelectorAll('tr')).filter(row => !row.querySelector('.portal-empty'));
            rows.sort((a, b) => {
                const aText = a.children[index].textContent.trim();
                const bText = b.children[index].textContent.trim();
                return isAscending ? bText.localeCompare(aText, undefined, {numeric: true}) : aText.localeCompare(bText, undefined, {numeric: true});
            });
            
            rows.forEach(row => tbody.appendChild(row));
        });
    });
});
</script>
@endpush
