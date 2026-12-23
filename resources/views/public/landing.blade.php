@extends('layouts.public')

@section('title', 'SafeClick — Secure Online Examination & Assessment Platform')

@section('content')
{{-- Hero Section --}}
<section class="py-5 border-bottom bg-white" style="border-color: var(--sc-border) !important;">
    <div class="container py-lg-4" style="max-width: 1200px;">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="sc-badge sc-badge-primary mb-3">
                    <x-sc.icon name="shield-check" :size="14" />
                    <span>Institutional Assessment Platform</span>
                </span>
                <h1 class="display-6 fw-semibold mb-3" style="color: var(--sc-navy); letter-spacing: -0.025em; line-height: 1.18;">
                    Secure assessments. Simplified.
                </h1>
                <p class="mb-4" style="font-size: 1.0625rem; color: var(--sc-text-secondary); line-height: 1.65;">
                    SafeClick equips schools, universities, and training teams to author structured question banks, conduct server-timed examinations with transparent browser integrity telemetry, and release audited grades with confidence.
                </p>

                <div class="d-flex flex-wrap align-items-center gap-2 mb-4">
                    @auth
                        <x-sc.button href="{{ url(auth()->user()->role->dashboardPath()) }}" variant="primary" size="lg">
                            <span>Go to Your Dashboard</span>
                            <x-sc.icon name="arrow-right" :size="16" />
                        </x-sc.button>
                    @else
                        <x-sc.button href="{{ route('login') }}" variant="primary" size="lg">
                            <span>Institution Sign In</span>
                            <x-sc.icon name="arrow-right" :size="16" />
                        </x-sc.button>
                    @endauth
                    <x-sc.button href="{{ route('help.technical') }}" variant="secondary" size="lg">
                        <x-sc.icon name="monitor" :size="16" />
                        <span>Check Technical Requirements</span>
                    </x-sc.button>
                </div>

                <div class="d-flex flex-wrap gap-3" style="font-size: 0.8125rem; color: var(--sc-text-secondary);">
                    <span class="d-inline-flex align-items-center gap-1">
                        <x-sc.icon name="check-circle" :size="15" />
                        <span>Server-authoritative UTC timing</span>
                    </span>
                    <span class="d-inline-flex align-items-center gap-1">
                        <x-sc.icon name="check-circle" :size="15" />
                        <span>Immutable question snapshots</span>
                    </span>
                    <span class="d-inline-flex align-items-center gap-1">
                        <x-sc.icon name="check-circle" :size="15" />
                        <span>Provisioned institutional accounts</span>
                    </span>
                </div>
            </div>

            {{-- Product Assessment UI Preview --}}
            <div class="col-lg-6">
                <div class="sc-preview-frame" aria-label="SafeClick Secure Examination Room interface preview">
                    <div class="px-3 py-2 border-bottom d-flex align-items-center justify-content-between" style="background: var(--sc-bg); border-color: var(--sc-border) !important;">
                        <div class="d-flex align-items-center gap-2">
                            <img src="{{ asset('assets/brand/safeclick-icon.svg') }}" alt="SafeClick Shield" width="18" height="18">
                            <span class="fw-semibold" style="font-size: 0.8125rem; color: var(--sc-navy);">CS-204 Midterm Examination</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="sc-badge sc-badge-success">Saved</span>
                            <span class="sc-badge sc-badge-navy sc-tabular-nums">42:18 UTC</span>
                        </div>
                    </div>
                    <div class="p-4">
                        <div class="row g-3">
                            <div class="col-sm-8">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span style="font-size: 0.75rem; font-weight: 600; color: var(--sc-primary); text-transform: uppercase; letter-spacing: 0.04em;">Question 04 of 25</span>
                                    <span style="font-size: 0.75rem; color: var(--sc-text-secondary);">2.0 Marks</span>
                                </div>
                                <p class="fw-medium mb-3" style="font-size: 0.9375rem; color: var(--sc-navy);">
                                    Which database isolation control guarantees that no student attempt reads modified question wording mid-exam?
                                </p>
                                <div class="d-grid gap-2">
                                    <div class="p-2 px-3 rounded-2 border d-flex align-items-center gap-2" style="border-color: var(--sc-primary) !important; background: var(--sc-primary-tint); font-size: 0.8125rem; color: var(--sc-navy);">
                                        <x-sc.icon name="check-circle" :size="15" />
                                        <span>Immutable per-attempt question version snapshots</span>
                                    </div>
                                    <div class="p-2 px-3 rounded-2 border d-flex align-items-center gap-2" style="border-color: var(--sc-border) !important; font-size: 0.8125rem; color: var(--sc-text-secondary);">
                                        <span class="rounded-circle border d-inline-block" style="width: 14px; height: 14px;"></span>
                                        <span>Client-side session storage caching</span>
                                    </div>
                                    <div class="p-2 px-3 rounded-2 border d-flex align-items-center gap-2" style="border-color: var(--sc-border) !important; font-size: 0.8125rem; color: var(--sc-text-secondary);">
                                        <span class="rounded-circle border d-inline-block" style="width: 14px; height: 14px;"></span>
                                        <span>Browser local timer synchronization</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="p-3 rounded-2 border h-100" style="background: var(--sc-bg); border-color: var(--sc-border) !important;">
                                    <div class="fw-semibold mb-2" style="font-size: 0.75rem; color: var(--sc-navy);">Navigator</div>
                                    <div class="d-grid gap-1" style="grid-template-columns: repeat(3, 1fr); font-size: 0.75rem;">
                                        <span class="p-1 text-center rounded-1 fw-medium" style="background: var(--sc-primary); color: #fff;">1</span>
                                        <span class="p-1 text-center rounded-1 fw-medium" style="background: var(--sc-primary); color: #fff;">2</span>
                                        <span class="p-1 text-center rounded-1 fw-medium" style="background: #FEF3C7; color: #92400E;">3</span>
                                        <span class="p-1 text-center rounded-1 fw-semibold border" style="border-color: var(--sc-navy) !important; background: #fff; color: var(--sc-navy);">4</span>
                                        <span class="p-1 text-center rounded-1 border" style="background: #fff; color: var(--sc-text-secondary);">5</span>
                                        <span class="p-1 text-center rounded-1 border" style="background: #fff; color: var(--sc-text-secondary);">6</span>
                                    </div>
                                    <div class="mt-3 pt-2 border-top" style="border-color: var(--sc-border) !important; font-size: 0.72rem; color: var(--sc-text-secondary);">
                                        Fullscreen monitor active. Activity events logged for instructor review.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Features Section --}}
<section id="features" class="py-5">
    <div class="container py-2" style="max-width: 1200px;">
        <div class="mb-4" style="max-width: 640px;">
            <h2 class="h4 fw-semibold mb-2" style="color: var(--sc-navy);">Built for academic assessment integrity</h2>
            <p class="mb-0" style="color: var(--sc-text-secondary);">Every component enforces server-side authority, clean separation of duties, and clear administrative accountability.</p>
        </div>

        <div class="row g-3">
            @php
                $features = [
                    ['icon' => 'database', 'title' => 'Structured Question Bank & CSV Import', 'desc' => 'Organize MCQ, short-answer, and descriptive items by subject, domain, topic, and difficulty with row-validated bulk CSV/XLSX imports.'],
                    ['icon' => 'sliders-horizontal', 'title' => '7-Step Exam Builder & Randomization', 'desc' => 'Compose fixed or pool-sampled exams with per-student question and option shuffling, pass thresholds, and optional negative marking.'],
                    ['icon' => 'clock', 'title' => 'Server-Authoritative Timing & Autosave', 'desc' => 'All attempt windows, deadlines, and revision-checked autosave requests are governed on the server in UTC—never trusted from client JS.'],
                    ['icon' => 'shield-alert', 'title' => 'Browser Secure Exam Mode Telemetry', 'desc' => 'Requests fullscreen via user gesture, enforces a 10-second interruption pause on exit, and records focus/visibility events for teacher review.'],
                    ['icon' => 'pen-tool', 'title' => 'Objective & Rubric Written Grading', 'desc' => 'Auto-grades objective items immediately while placing written responses into a teacher grading queue before controlled result release.'],
                    ['icon' => 'bar-chart-3', 'title' => 'Analytics, Audited Exports & Trails', 'desc' => 'Inspect participation, pass rates, score distributions, and formula-safe CSV/XLSX exports backed by immutable system audit logs.'],
                ];
            @endphp
            @foreach($features as $feature)
                <div class="col-md-6 col-lg-4">
                    <x-sc.card class="h-100">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-2 mb-3" style="width: 38px; height: 38px; background: var(--sc-primary-tint); color: var(--sc-primary);">
                            <x-sc.icon :name="$feature['icon']" :size="18" />
                        </div>
                        <h3 class="h6 fw-semibold mb-2" style="color: var(--sc-navy);">{{ $feature['title'] }}</h3>
                        <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary); line-height: 1.55;">{{ $feature['desc'] }}</p>
                    </x-sc.card>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- Workflow Section --}}
<section id="how-it-works" class="py-5 bg-white border-top border-bottom" style="border-color: var(--sc-border) !important;">
    <div class="container py-2" style="max-width: 1200px;">
        <div class="mb-4" style="max-width: 640px;">
            <h2 class="h4 fw-semibold mb-2" style="color: var(--sc-navy);">How SafeClick works</h2>
            <p class="mb-0" style="color: var(--sc-text-secondary);">Clear role boundaries connect institutional administrators, instructors, and students from setup through grade release.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <x-sc.card class="h-100" padding="p-4">
                    <span class="sc-badge sc-badge-primary mb-2">Step 1 — Prepare</span>
                    <h3 class="h6 fw-semibold mb-2" style="color: var(--sc-navy);">Administrators Provision Structure</h3>
                    <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">Authorized admins establish subjects, domains, topics, academic classes, student cohorts, and role-scoped user accounts.</p>
                </x-sc.card>
            </div>
            <div class="col-md-4">
                <x-sc.card class="h-100" padding="p-4">
                    <span class="sc-badge sc-badge-primary mb-2">Step 2 — Conduct</span>
                    <h3 class="h6 fw-semibold mb-2" style="color: var(--sc-navy);">Teachers Publish &amp; Students Sit Exams</h3>
                    <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">Teachers publish snapshotted exams; students verify instructions, enter fullscreen, and submit revision-checked responses against a strict server clock.</p>
                </x-sc.card>
            </div>
            <div class="col-md-4">
                <x-sc.card class="h-100" padding="p-4">
                    <span class="sc-badge sc-badge-primary mb-2">Step 3 — Evaluate</span>
                    <h3 class="h6 fw-semibold mb-2" style="color: var(--sc-navy);">Grade, Review Telemetry &amp; Release</h3>
                    <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">Instructors grade written items with rubrics, inspect interruption logs fairly, release finalized marks, and export clean academic reports.</p>
                </x-sc.card>
            </div>
        </div>
    </div>
</section>

{{-- Security Scope & Honest Limitations --}}
<section id="security" class="py-5">
    <div class="container py-2" style="max-width: 1200px;">
        <x-sc.card padding="p-4 p-md-5">
            <div class="row g-4 align-items-start">
                <div class="col-lg-5">
                    <span class="sc-badge sc-badge-navy mb-2">Transparent Security Scope</span>
                    <h2 class="h4 fw-semibold mb-2" style="color: var(--sc-navy);">What browser monitoring does—and does not—claim</h2>
                    <p class="mb-0" style="font-size: 0.9375rem; color: var(--sc-text-secondary); line-height: 1.6;">
                        SafeClick prioritizes academic fairness, data protection, and honest engineering over exaggerated proctoring promises.
                    </p>
                </div>
                <div class="col-lg-7">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="p-3 rounded-2 border h-100" style="background: var(--sc-bg); border-color: var(--sc-border) !important;">
                                <div class="fw-semibold mb-2 d-flex align-items-center gap-2" style="font-size: 0.875rem; color: var(--sc-navy);">
                                    <x-sc.icon name="shield-check" :size="16" />
                                    <span>Enforced Server &amp; Browser Controls</span>
                                </div>
                                <ul class="mb-0 ps-3 d-grid gap-1" style="font-size: 0.8125rem; color: var(--sc-text-secondary);">
                                    <li>Never sends answer keys to student browsers pre-release</li>
                                    <li>Server-validated UTC deadlines &amp; attempt limits</li>
                                    <li>10-second interruption pause upon fullscreen exit</li>
                                    <li>Audit telemetry logged as evidence for human review</li>
                                </ul>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 rounded-2 border h-100" style="background: var(--sc-bg); border-color: var(--sc-border) !important;">
                                <div class="fw-semibold mb-2 d-flex align-items-center gap-2" style="font-size: 0.875rem; color: var(--sc-navy);">
                                    <x-sc.icon name="info" :size="16" />
                                    <span>Known Browser Boundaries</span>
                                </div>
                                <ul class="mb-0 ps-3 d-grid gap-1" style="font-size: 0.8125rem; color: var(--sc-text-secondary);">
                                    <li>No web app can lock OS hotkeys or external monitors</li>
                                    <li>Cannot block secondary physical devices or OS screenshots</li>
                                    <li>No invasive webcam, microphone, or biometric capture</li>
                                    <li>Focus events never auto-flag misconduct without review</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </x-sc.card>
    </div>
</section>

{{-- FAQ Section --}}
<section id="faq" class="py-5 bg-white border-top" style="border-color: var(--sc-border) !important;">
    <div class="container py-2" style="max-width: 860px;">
        <h2 class="h4 fw-semibold mb-4 text-center" style="color: var(--sc-navy);">Frequently Asked Questions</h2>
        <div class="accordion sc-accordion" id="safeclickFaq">
            <div class="accordion-item">
                <h3 class="accordion-header">
                    <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faqOne" aria-expanded="true" aria-controls="faqOne">
                        How are SafeClick user accounts created?
                    </button>
                </h3>
                <div id="faqOne" class="accordion-collapse collapse show" data-bs-parent="#safeclickFaq">
                    <div class="accordion-body" style="font-size: 0.875rem; color: var(--sc-text-secondary);">
                        Institutional administrators provision and manage all Admin, Teacher, and Student accounts. Public self-registration is intentionally disabled so unauthorized users cannot access restricted exams or academic cohorts.
                    </div>
                </div>
            </div>
            <div class="accordion-item">
                <h3 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqTwo" aria-expanded="false" aria-controls="faqTwo">
                        What happens if a student loses Wi-Fi or refreshes during an exam?
                    </button>
                </h3>
                <div id="faqTwo" class="accordion-collapse collapse" data-bs-parent="#safeclickFaq">
                    <div class="accordion-body" style="font-size: 0.875rem; color: var(--sc-text-secondary);">
                        Every response autosaves cleanly with revision protection. While the server deadline keeps running according to exam policy, students can refresh or log back in before expiration and resume with all saved answers intact.
                    </div>
                </div>
            </div>
            <div class="accordion-item">
                <h3 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqThree" aria-expanded="false" aria-controls="faqThree">
                        Does exiting fullscreen automatically disqualify a student?
                    </button>
                </h3>
                <div id="faqThree" class="accordion-collapse collapse" data-bs-parent="#safeclickFaq">
                    <div class="accordion-body" style="font-size: 0.875rem; color: var(--sc-text-secondary);">
                        No. SafeClick locks question inputs for a 10-second interruption overlay, logs the timestamped event, and lets the student click Return to Fullscreen when ready. Teachers review interruption timelines with full context rather than automated accusations.
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
