@extends('layouts.app')

@section('title', 'Create Account')
@section('page_title', 'Add Student or Officer')
@section('page_subtitle', 'Create a student or officer account with a valid department, year, and section assignment.')

@push('page-css')
<link href="{{ asset('css/detail-pages.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div class="portal-form-shell">
        <x-card title="New Account" subtitle="Create a manageable portal account and send the initial credentials by email.">
            <form method="POST" action="{{ route('admin.students.store') }}" id="studentCreateForm" class="portal-form-stack">
                @csrf

                <div class="portal-form-grid">
                    <div class="field">
                        <label for="role_id">Role</label>
                        <select id="role_id" name="role_id" required>
                            <option value="">Select role</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role['id'] }}" @selected((int) old('role_id') === $role['id'])>{{ $role['role_label'] }}</option>
                            @endforeach
                        </select>
                        @error('role_id')<span class="error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field" style="position: relative;">
                        <label for="name">Full Name</label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" required autocomplete="off">
                        <div id="autocomplete-results" style="display:none; position:absolute; top:100%; left:0; right:0; background:#fff; border:1px solid #ccc; z-index:1000; max-height:200px; overflow-y:auto; border-radius:4px; box-shadow:0 4px 6px rgba(0,0,0,0.1);"></div>
                        @error('name')<span class="error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="student_number">Student Number</label>
                        <input id="student_number" name="student_number" type="text" value="{{ old('student_number') }}" placeholder="Auto-generated when blank">
                        @error('student_number')<span class="error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="email">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required>
                        @error('email')<span class="error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="phone">Phone</label>
                        <input id="phone" name="phone" type="text" value="{{ old('phone') }}" placeholder="Optional contact number">
                        @error('phone')<span class="error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="course">Course</label>
                        <select id="course" name="course" required>
                            <option value="">Select course</option>
                            <option value="BEED" @selected(old('course') === 'BEED')>BEED — Bachelor of Elementary Education</option>
                            <option value="BSIT" @selected(old('course') === 'BSIT')>BSIT — Bachelor of Science in Information Technology</option>
                            <option value="BSAB" @selected(old('course') === 'BSAB')>BSAB — Bachelor of Science in Agribusiness</option>
                        </select>
                        @error('course')<span class="error">{{ $message }}</span>@enderror
                    </div>
                </div>

                <div class="portal-form-section">
                    <div class="portal-form-section__header">
                        <h2 class="portal-form-section__title">Academic Assignment</h2>
                        <p class="portal-form-section__text">Choose the department, year, and valid section combination for the account.</p>
                    </div>

                    <div class="portal-form-grid">
                        <div class="field">
                            <label for="department_id">Department</label>
                            <select id="department_id" name="department_id" required>
                                <option value="">Select department</option>
                                @foreach ($departments as $department)
                                    <option value="{{ $department['id'] }}" @selected((int) old('department_id') === $department['id'])>{{ $department['department_name'] }}</option>
                                @endforeach
                            </select>
                            <small class="portal-helper">Available departments: College of Teacher Education, College of Computer Studies, College of Agriculture & Forestry.</small>
                            @error('department_id')<span class="error">{{ $message }}</span>@enderror
                        </div>

                        <div class="field">
                            <label for="year">Year</label>
                            <select id="year" name="year" required>
                                <option value="">Select year</option>
                                <option value="1" @selected(old('year') === '1')>1</option>
                                <option value="2" @selected(old('year') === '2')>2</option>
                                <option value="3" @selected(old('year') === '3')>3</option>
                                <option value="4" @selected(old('year') === '4')>4</option>
                            </select>
                            @error('year')<span class="error">{{ $message }}</span>@enderror
                        </div>

                        <div class="field">
                            <label for="section_id">Section</label>
                            <select id="section_id" name="section_id" required disabled>
                                <option value="">Select year first</option>
                            </select>
                            <small id="sectionHelp" class="portal-helper">Valid sections follow the selected year: 1=A-D, 2=A-C, 3=A, 4=A-D.</small>
                            @error('section_id')<span class="error">{{ $message }}</span>@enderror
                        </div>

                        <div class="field">
                            <label for="password">Generated Password</label>
                            <div class="input-with-action">
                                <input id="password" name="password" type="text" value="{{ old('password') }}" readonly>
                                <x-button id="generatePassword" type="button" variant="secondary">Generate</x-button>
                            </div>
                            @error('password')<span class="error">{{ $message }}</span>@enderror
                        </div>
                    </div>
                </div>

                <div class="actions">
                    <x-button :href="route('admin.students.index')" variant="secondary">Cancel</x-button>
                    <x-button type="submit">Create Account</x-button>
                </div>
            </form>
        </x-card>
    </div>
@endsection

@push('page-js')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const sectionRules = @json($sectionRules);
        const sections = @json($sectionsForDropdown);
        const previousSectionId = @json(old('section_id'));

        const form = document.getElementById('studentCreateForm');
        const yearSelect = document.getElementById('year');
        const sectionSelect = document.getElementById('section_id');
        const departmentSelect = document.getElementById('department_id');
        const sectionHelp = document.getElementById('sectionHelp');
        const generateButton = document.getElementById('generatePassword');
        const passwordInput = document.getElementById('password');
        const nameInput = document.getElementById('name');
        const autocompleteResults = document.getElementById('autocomplete-results');
        const emailInput = document.getElementById('email');
        const studentNumberInput = document.getElementById('student_number');

        const placeholderOption = (label) => {
            const option = document.createElement('option');
            option.value = '';
            option.textContent = label;
            return option;
        };

        const generateTemporaryPassword = () => {
            const letters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
            const lowerLetters = 'abcdefghijklmnopqrstuvwxyz';
            const upper = letters.charAt(Math.floor(Math.random() * letters.length));
            const lower = lowerLetters.charAt(Math.floor(Math.random() * lowerLetters.length));
            const digits = Math.floor(Math.random() * 1000000).toString().padStart(6, '0');
            
            const chars = (upper + lower + digits).split('');
            for (let i = chars.length - 1; i > 0; i--) {
                const j = Math.floor(Math.random() * (i + 1));
                [chars[i], chars[j]] = [chars[j], chars[i]];
            }
            return chars.join('');
        };

        const getValidSections = () => {
            const selectedYear = yearSelect.value;
            const selectedDepartmentId = departmentSelect.value;
            const yearSections = sections[selectedYear] ?? [];
            const allowedLetters = sectionRules[selectedYear] ?? [];

            return yearSections.filter((section) => {
                const matchesDepartment = !selectedDepartmentId || String(section.department_id) === selectedDepartmentId;
                const matchesLetterRule = allowedLetters.includes(section.letter);
                return matchesDepartment && matchesLetterRule;
            });
        };

        const renderSectionOptions = (preferredSectionId = '') => {
            const selectedYear = yearSelect.value;
            const validSections = getValidSections();

            sectionSelect.innerHTML = '';
            if (!selectedYear) {
                sectionSelect.appendChild(placeholderOption('Select year first'));
                sectionSelect.disabled = true;
                sectionHelp.textContent = 'Choose a year to load valid sections.';
                return;
            }

            if (validSections.length === 0) {
                sectionSelect.appendChild(placeholderOption('No valid sections available'));
                sectionSelect.disabled = true;
                sectionHelp.textContent = 'No sections match the selected department and year.';
                return;
            }

            sectionSelect.appendChild(placeholderOption('Select section'));
            validSections.forEach((section) => {
                const option = document.createElement('option');
                option.value = section.id;
                option.textContent = section.name;
                option.dataset.year = selectedYear;
                option.dataset.letter = section.letter;
                option.dataset.departmentId = section.department_id;
                sectionSelect.appendChild(option);
            });

            sectionSelect.disabled = false;
            sectionHelp.textContent = `Valid letters for year ${selectedYear}: ${(sectionRules[selectedYear] ?? []).join(', ')}`;

            if (preferredSectionId && [...sectionSelect.options].some((option) => option.value === String(preferredSectionId))) {
                sectionSelect.value = String(preferredSectionId);
                return;
            }

            if (validSections.length === 1) {
                sectionSelect.value = String(validSections[0].id);
            }
        };

        generateButton.addEventListener('click', () => {
            passwordInput.value = generateTemporaryPassword();
        });

        nameInput.addEventListener('input', async (e) => {
            const query = e.target.value.trim();
            if (query.length < 2) {
                autocompleteResults.style.display = 'none';
                return;
            }

            try {
                const response = await fetch(`{{ route('admin.students.search') }}?q=${encodeURIComponent(query)}`);
                const users = await response.json();
                
                autocompleteResults.innerHTML = '';
                if (users.length > 0) {
                    users.forEach(user => {
                        const div = document.createElement('div');
                        div.style.padding = '10px 12px';
                        div.style.cursor = 'pointer';
                        div.style.borderBottom = '1px solid #eee';
                        div.innerHTML = `<strong style="color:var(--text-primary);">${user.name}</strong> <small style="color:#64748b;">(${user.student_number})</small>`;
                        div.addEventListener('mouseenter', () => div.style.background = '#f8f9fa');
                        div.addEventListener('mouseleave', () => div.style.background = '#fff');
                        div.addEventListener('click', () => {
                            nameInput.value = user.name;
                            studentNumberInput.value = user.student_number;
                            if (user.email) emailInput.value = user.email;
                            
                            if (user.department_id) {
                                departmentSelect.value = user.department_id;
                                renderSectionOptions();
                            }
                            
                            if (user.year) {
                                yearSelect.value = user.year;
                                renderSectionOptions();
                            }
                            
                            if (user.section_id) {
                                setTimeout(() => {
                                    sectionSelect.value = user.section_id;
                                }, 50);
                            }
                            
                            passwordInput.value = user.student_number;
                            autocompleteResults.style.display = 'none';
                        });
                        autocompleteResults.appendChild(div);
                    });
                    autocompleteResults.style.display = 'block';
                } else {
                    autocompleteResults.style.display = 'none';
                }
            } catch (err) {
                console.error(err);
            }
        });

        document.addEventListener('click', (e) => {
            if (e.target !== nameInput && e.target !== autocompleteResults) {
                autocompleteResults.style.display = 'none';
            }
        });

        yearSelect.addEventListener('change', () => renderSectionOptions());
        departmentSelect.addEventListener('change', () => renderSectionOptions());

        form.addEventListener('submit', (event) => {
            const selectedYear = yearSelect.value;
            const selectedOption = sectionSelect.options[sectionSelect.selectedIndex];
            if (!selectedYear || !selectedOption || !selectedOption.value) {
                return;
            }

            const allowedLetters = sectionRules[selectedYear] ?? [];
            if (selectedOption.dataset.year !== selectedYear || !allowedLetters.includes(selectedOption.dataset.letter)) {
                event.preventDefault();
                renderSectionOptions();
                window.alert('The selected section is invalid for the chosen year. Please pick a valid section.');
            }
        });

        renderSectionOptions(previousSectionId);
    });
</script>
@endpush
