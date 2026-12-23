@props([
    'role' => 'student',
    'active' => 'overview',
])

@php
    $navMap = [
        'admin' => [
            ['key' => 'overview', 'label' => 'Overview', 'icon' => 'layout-dashboard', 'href' => route('admin.dashboard')],
            ['key' => 'users', 'label' => 'Users', 'icon' => 'users', 'href' => route('admin.users.index')],
            ['key' => 'roles', 'label' => 'Roles & Permissions', 'icon' => 'shield-check', 'href' => route('admin.roles.index')],
            ['key' => 'subjects', 'label' => 'Subjects', 'icon' => 'book-open', 'href' => route('admin.subjects.index')],
            ['key' => 'topics', 'label' => 'Domains & Topics', 'icon' => 'folder-tree', 'href' => route('admin.academic.index')],
            ['key' => 'classes', 'label' => 'Classes & Groups', 'icon' => 'graduation-cap', 'href' => route('admin.classes.index')],
            ['key' => 'exams', 'label' => 'Examinations', 'icon' => 'file-text', 'href' => route('admin.exams.index')],
            ['key' => 'reports', 'label' => 'Reports', 'icon' => 'bar-chart-3', 'href' => route('admin.reports.index')],
            ['key' => 'audit', 'label' => 'Audit Logs', 'icon' => 'scroll-text', 'href' => route('admin.audit.index')],
            ['key' => 'settings', 'label' => 'System Settings', 'icon' => 'settings', 'href' => route('admin.settings.index')],
        ],
        'teacher' => [
            ['key' => 'overview', 'label' => 'Overview', 'icon' => 'layout-dashboard', 'href' => route('teacher.dashboard')],
            ['key' => 'questions', 'label' => 'Question Bank', 'icon' => 'database', 'href' => route('teacher.questions.index')],
            ['key' => 'import', 'label' => 'Import Questions', 'icon' => 'upload', 'href' => route('teacher.questions.import')],
            ['key' => 'exams', 'label' => 'My Examinations', 'icon' => 'file-text', 'href' => route('teacher.exams.index')],
            ['key' => 'attempts', 'label' => 'Live Attempts', 'icon' => 'activity', 'href' => route('teacher.attempts.index')],
            ['key' => 'evaluation', 'label' => 'Written Evaluation', 'icon' => 'pen-tool', 'href' => route('teacher.evaluation.index')],
            ['key' => 'results', 'label' => 'Results & Release', 'icon' => 'bar-chart-3', 'href' => route('teacher.results.index')],
            ['key' => 'analytics', 'label' => 'Analytics', 'icon' => 'activity', 'href' => route('teacher.analytics.index')],
            ['key' => 'exports', 'label' => 'Exports', 'icon' => 'download', 'href' => route('teacher.exports.index')],
            ['key' => 'profile', 'label' => 'Profile & Security', 'icon' => 'user', 'href' => route('profile.show')],
        ],
        'student' => [
            ['key' => 'overview', 'label' => 'Overview', 'icon' => 'layout-dashboard', 'href' => route('student.dashboard')],
            ['key' => 'exams', 'label' => 'My Examinations', 'icon' => 'file-text', 'href' => route('student.exams.index')],
            ['key' => 'upcoming', 'label' => 'Upcoming Exams', 'icon' => 'calendar-clock', 'href' => route('student.exams.index', ['filter' => 'upcoming'])],
            ['key' => 'results', 'label' => 'Results', 'icon' => 'award', 'href' => route('student.results.index')],
            ['key' => 'history', 'label' => 'Attempt History', 'icon' => 'history', 'href' => route('student.attempts.index')],
            ['key' => 'profile', 'label' => 'Profile & Security', 'icon' => 'user', 'href' => route('profile.show')],
            ['key' => 'help', 'label' => 'Help & Requirements', 'icon' => 'help-circle', 'href' => route('help.technical')],
        ],
    ];
    $items = $navMap[$role] ?? $navMap['student'];
@endphp

<aside id="scSidebar" class="sc-sidebar" aria-label="Portal Navigation">
    <div class="d-flex align-items-center justify-content-between px-3 border-bottom" style="height: var(--sc-topbar-height); border-color: var(--sc-border) !important;">
        <a href="{{ url('/') }}" class="text-decoration-none d-flex align-items-center">
            <img src="{{ asset('assets/brand/safeclick-logo.svg') }}" alt="SafeClick" height="28" class="sc-logo-full">
            <img src="{{ asset('assets/brand/safeclick-icon.svg') }}" alt="SafeClick" width="28" height="28" class="sc-logo-icon">
        </a>
        <button id="scSidebarToggle" type="button" class="btn btn-sm sc-btn-ghost p-1" aria-label="Toggle sidebar" aria-expanded="true">
            <x-sc.icon name="panel-left-close" :size="18" />
        </button>
    </div>

    <nav class="p-2 flex-grow-1 overflow-y-auto">
        @foreach($items as $item)
            <a href="{{ $item['href'] }}" class="sc-nav-link {{ $active === $item['key'] ? 'active' : '' }}">
                <x-sc.icon :name="$item['icon']" :size="18" />
                <span class="sc-nav-label">{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>
</aside>
