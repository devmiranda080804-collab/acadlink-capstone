{{-- Analytics shared by the Dean, Program Head and Faculty pages, arranged as the four reports of
     the study's Instructional Reports and Analysis: Instructional Compliance, Assessment Coverage,
     Faculty Activity and Course Coordination. Every number comes from the selected term's records
     (Submissions and Deadline, Course Filing, Exam Builder / TOS, Course Oversight, Program Assignment).
     Params: $compliance, $coverage, $trends, $filing, $activity, $counts, $coordination,
             $scope ('institution' | 'program' | 'own') --}}
@php
    $scope = $scope ?? 'institution';
    $own = $scope === 'own';
    $pct = fn ($n, $of) => $of > 0 ? round($n / $of * 100) : 0;
    $st = $compliance['status'] ?? ['on_time' => 0, 'late' => 0, 'missing' => 0];
    $fs = $filing['status'];
    $examTotal = $trends['exam_total'] ?? 0;
    $examFinal = $trends['exam_finalized_total'] ?? 0;
    $outstanding = collect($compliance['outstanding']);
    $overdue = $outstanding->where('is_overdue', true)->count();
    $coord = collect($coordination['courses'] ?? []);
    $checkLabels = $coordination['checks'] ?? [];
    $activityRows = collect($activity['faculty']);
    $activityTotal = $activityRows->sum('coordination');

    // Each tile opens the list of the records it counts, for the same term (and program).
    $listBase = url()->current();
    $listQuery = http_build_query(array_filter(['program' => $selectedProgram ?? null, 'school_year' => $schoolYear, 'semester' => $semester]));

    // [label, value, sub, icon, tone, list]
    $tiles = [
        ['Required Files', $compliance['total_expected'], 'To be sent this term', 'files', 'blue', 'required-files'],
        ['Files Submitted', $compliance['total_submitted'], $st['on_time'] . ' on time · ' . $st['late'] . ' late', 'checkCircle', 'green', 'files-submitted'],
        ['Not Yet Submitted', $st['missing'], $overdue . ' already overdue', 'clock', 'red', 'not-yet-submitted'],
        ['Courses with Complete Files', $filing['courses_filed'], 'of ' . $filing['courses'] . ' courses checked by the Secretary', 'folderCheck', 'violet', 'complete-courses'],
        ['Exams Created', $examTotal, max(0, $examTotal - $examFinal) . ' not yet finalized', 'clipboard', 'amber', 'exams-created'],
        ['Exams Ready to Print', $examFinal, $pct($examFinal, $examTotal) . '% of exams finalized', 'fileCheck', 'green', 'exams-ready'],
        ['Coordination Activities', $activityTotal, 'Topics, materials and shared files added', 'users', 'blue', 'coordination-activities'],
        ['Shared Courses Aligned', $coord->where('aligned', true)->count(), 'of ' . $coord->count() . ' taught by two or more faculty', 'layers', 'violet', 'shared-courses'],
    ];

    $statusRows = [['Submitted on time', $st['on_time'], 'good'], ['Submitted late', $st['late'], 'warn'], ['Not yet submitted', $st['missing'], 'critical']];
    $filingRows = [['Checked and validated', $fs['validated'], 'good'], ['Waiting to be checked', $fs['pending'], 'warn'], ['Returned for changes', $fs['returned'], 'serious'], ['Not yet submitted', $fs['missing'], 'none']];
    $reqRows = collect($compliance['by_requirement'] ?? [])->map(fn ($r) => $r + ['rate' => $pct($r['submitted'], $r['expected'])])->sortBy('rate')->values();

    $levels = $coverage['by_level'];
    $lots = ($levels['Remembering']['actual'] ?? 0) + ($levels['Understanding']['actual'] ?? 0);
    $hots = collect($levels)->sum('actual') - $lots;
    $types = collect($coverage['question_types'] ?? [])->map(fn ($n, $label) => ['label' => $label, 'value' => $n])->values();

    $missingBars = $own
        ? $outstanding->groupBy('requirement')->map(fn ($g, $req) => ['label' => $req, 'value' => $g->count()])->values()
        : collect($activity['faculty'])->where('files_missing', '>', 0)->map(fn ($r) => ['label' => $r['faculty'], 'value' => $r['files_missing']])->values();
    $missingBars = $missingBars->sortByDesc('value')->values();
    $examBars = collect($activity['faculty'])->where('courses', '>', 0)
        ->map(fn ($r) => ['label' => $r['faculty'], 'ready' => $r['exams_finalized'], 'draft' => max(0, $r['exams_created'] - $r['exams_finalized'])])
        ->sortByDesc(fn ($r) => $r['ready'] + $r['draft'])->values();

    // Course coordination activities per faculty member (or, for a faculty member, per kind).
    $activityParts = ['topics' => 'Topics and hours', 'materials' => 'Course materials', 'documents' => 'Shared documents', 'resources' => 'Shared Library resources'];
    $coordBars = $own
        ? collect($activityParts)->map(fn ($label, $key) => ['label' => $label, 'value' => $activityRows->sum($key)])->values()
        : $activityRows->where('coordination', '>', 0)->map(fn ($r) => ['label' => $r['faculty'], 'value' => $r['coordination'],
            'parts' => collect($activityParts)->map(fn ($label, $key) => $label . ': ' . $r[$key])->values()->all()])->sortByDesc('value')->values();

    // Bloom's coverage per course: questions in finalized exams vs. the number planned in the TOS.
    $courseCoverage = collect($coverage['per_course'] ?? [])->map(fn ($r, $code) => ['label' => $code, 'actual' => $r['actual'], 'target' => $r['target']])->values();

    // Course Coordination: how many shared courses have each item in place.
    $periods = ['Prelim', 'Midterm', 'Final'];
    $alignBars = collect($checkLabels)->map(fn ($label, $key) => [
        'label' => $label,
        'ready' => $coord->filter(fn ($c) => $c['checks'][$key])->count(),
        'draft' => $coord->reject(fn ($c) => $c['checks'][$key])->count(),
    ])->values();
    $alignedCount = $coord->where('aligned', true)->count();

    $chartData = [
        'status' => array_column($statusRows, 1), 'statusLabels' => array_column($statusRows, 0), 'statusTones' => array_column($statusRows, 2),
        'filing' => array_column($filingRows, 1), 'filingLabels' => array_column($filingRows, 0), 'filingTones' => array_column($filingRows, 2),
        'reqs' => $reqRows, 'bloom' => $levels, 'lotsHots' => [$lots, $hots], 'types' => $types, 'courseCoverage' => $courseCoverage,
        'missing' => $missingBars, 'exams' => $examBars, 'coordBars' => $coordBars,
        'aligned' => [$alignedCount, $coord->count() - $alignedCount], 'alignBars' => $alignBars,
    ];
    $hasBloom = collect($levels)->sum(fn ($r) => $r['actual'] + $r['target']) > 0;
    $barHeight = fn ($n) => max(160, 30 * $n + 50);
    $dl = '<button type="button" class="an-dl" title="Download this chart" aria-label="Download this chart" onclick="anDownload(this)">'
        . '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 15V3"/><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/></svg></button>';
@endphp

<style>
    .an { --an-surface: #ffffff; --an-ink: #191919; --an-ink-2: #666666; --an-grid: #e7e7e7; --an-axis: #c2c2c2;
          --an-s1: #257de0; --an-s2: #f47230; --an-good: #0aac23; --an-warn: #fbb315; --an-serious: #f18a59; --an-critical: #dc3c3d; --an-none: #c2c2c2;
          --an-navy: #0f2557; --an-line: #e4e7ee; }
    .an-actions { display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 14px; font-size: 12.5px; color: var(--an-ink-2); }
    .an-actions-buttons { display: flex; gap: 8px; }
    .an-btn { display: inline-flex; align-items: center; gap: 6px; border: 1px solid var(--an-line); background: var(--an-surface); color: var(--an-navy); font: inherit; font-size: 12.5px; font-weight: 700; padding: 8px 14px; border-radius: 8px; cursor: pointer; }
    .an-btn:hover { background: #f4f6fb; }
    .an-btn svg { width: 15px; height: 15px; }

    /* 8 tiles: two even rows of four (two columns on smaller screens) */
    .an-tiles { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin-bottom: 8px; }
    @media (max-width: 1100px) { .an-tiles { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 520px) { .an-tiles { grid-template-columns: 1fr; } }
    .an-tile { background: var(--an-surface); border: 1px solid var(--an-line); border-radius: 12px; padding: 14px 16px; display: flex; justify-content: space-between; gap: 10px; min-width: 0; color: inherit; text-decoration: none; transition: box-shadow .2s ease, border-color .2s ease; }
    .an-tile:hover { border-color: #9db2dc; box-shadow: 0 6px 18px rgba(15, 37, 87, .1); }
    .an-tile:focus-visible { border-radius: 12px; }
    .an-tile-label { font-size: 12.5px; font-weight: 600; color: var(--an-ink-2); }
    .an-tile-value { font-size: 28px; font-weight: 800; color: var(--an-ink); line-height: 1.15; margin-top: 4px; }
    .an-tile-sub { font-size: 11.5px; color: var(--an-ink-2); margin-top: 2px; }
    .an-tile-icon { width: 36px; height: 36px; border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .an-tile-icon svg { width: 18px; height: 18px; }
    .an-tile-icon.blue { background: #eff4ff; color: #1d4ed8; } .an-tile-icon.green { background: #ecfdf3; color: #15803d; }
    .an-tile-icon.red { background: #fef2f2; color: #b91c1c; } .an-tile-icon.violet { background: #f4f0ff; color: #6d28d9; }
    .an-tile-icon.amber { background: #fff7e6; color: #b45309; }

    .an-section { font-size: 17px; font-weight: 800; color: var(--an-ink); margin: 26px 0 2px; }
    .an-section-sub { font-size: 12.5px; color: var(--an-ink-2); margin-bottom: 12px; }
    .an-grid { display: grid; gap: 16px; margin-bottom: 16px; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); }
    .an-grid.wide-first { grid-template-columns: minmax(380px, 1.6fr) minmax(320px, 1fr); }
    .an-card { background: var(--an-surface); border: 1px solid var(--an-line); border-radius: 12px; padding: 16px 18px 14px; min-width: 0; display: flex; flex-direction: column; break-inside: avoid; }
    .an-card-head { display: flex; align-items: flex-start; gap: 10px; }
    .an-card-head > div { flex: 1; min-width: 0; }
    .an-card-title { font-size: 14px; font-weight: 700; color: var(--an-ink); }
    .an-card-sub { font-size: 11.5px; color: var(--an-ink-2); margin-top: 2px; margin-bottom: 10px; }
    .an-dl { width: 30px; height: 30px; border-radius: 8px; border: 1px solid var(--an-line); background: var(--an-surface); color: var(--an-ink-2); display: inline-flex; align-items: center; justify-content: center; cursor: pointer; flex-shrink: 0; }
    .an-dl:hover { color: var(--an-navy); background: #f4f6fb; }
    .an-dl svg { width: 15px; height: 15px; }
    .an-plot { position: relative; height: 220px; }
    .an-scroll { max-height: 320px; overflow-y: auto; }
    .an-empty { flex: 1; display: flex; align-items: center; justify-content: center; text-align: center; min-height: 160px; color: #98a2b3; font-size: 13px; padding: 10px; }

    .an-donut-wrap { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; flex: 1; }
    .an-donut { position: relative; width: 160px; height: 160px; flex-shrink: 0; margin: 0 auto; }
    .an-donut-center { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; pointer-events: none; }
    .an-donut-center b { font-size: 24px; font-weight: 800; color: var(--an-ink); line-height: 1; }
    .an-donut-center span { font-size: 11px; color: var(--an-ink-2); margin-top: 3px; }
    .an-legend { flex: 1; min-width: 150px; display: flex; flex-direction: column; gap: 8px; }
    .an-legend-row { display: flex; align-items: center; gap: 8px; font-size: 12px; color: var(--an-ink); }
    .an-legend-row i { width: 10px; height: 10px; border-radius: 3px; flex-shrink: 0; }
    .an-legend-row .n { margin-left: auto; font-weight: 700; }
    .an-series-legend { display: flex; gap: 14px; flex-wrap: wrap; font-size: 11.5px; color: var(--an-ink-2); margin-bottom: 6px; }
    .an-series-legend span { display: inline-flex; align-items: center; gap: 6px; }
    .an-series-legend i { width: 10px; height: 10px; border-radius: 3px; }
    .an-series-legend i.line { width: 14px; height: 3px; border-radius: 2px; }
    .an-note { font-size: 11.5px; color: var(--an-ink-2); margin-top: 8px; }

    .an-data { margin-top: 8px; font-size: 12px; color: var(--an-ink-2); }
    .an-data summary { cursor: pointer; font-weight: 600; color: var(--an-navy); }
    .an-data table { width: 100%; border-collapse: collapse; margin-top: 8px; }
    .an-data th, .an-data td { text-align: left; padding: 6px; border-bottom: 1px solid #f1f3f8; vertical-align: top; }
    .an-data .late { color: #b91c1c; font-weight: 700; }

    @media (max-width: 900px) { .an-grid.wide-first { grid-template-columns: 1fr; } }
    @media (max-width: 560px) { .an-grid { grid-template-columns: 1fr; } }
    /* Print / Save as PDF: only the report */
    @media print {
        aside.sidebar, .sidebar, .topnav, .an-actions-buttons, .an-dl, .an-data summary, .page-header form, #sf-loading, .sf-toasts { display: none !important; }
        body, .main, .content { display: block !important; height: auto !important; overflow: visible !important; background: #fff !important; }
        .an-card, .an-tile { box-shadow: none !important; }
        .an-scroll { max-height: none; overflow: visible; }
    }
</style>

<div class="an">
    <div class="an-actions">
        <span>All charts follow the term selected above.</span>
        <div class="an-actions-buttons">
            <button type="button" class="an-btn" onclick="anDownloadAll()">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 15V3"/><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/></svg>
                Download all charts
            </button>
            <button type="button" class="an-btn" onclick="window.print()">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                Print report
            </button>
        </div>
    </div>

    <div class="an-tiles">
        @foreach($tiles as [$label, $value, $sub, $icon, $tone, $list])
            <a class="an-tile" href="{{ $listBase . '/' . $list . '?' . $listQuery }}" title="See the list: {{ $label }}">
                <div><div class="an-tile-label">{{ $label }}</div><div class="an-tile-value">{{ $value }}</div><div class="an-tile-sub">{{ $sub }}</div></div>
                <span class="an-tile-icon {{ $tone }}">{!! \App\Support\SidebarMenu::icon($icon, 'an-ico') !!}</span>
            </a>
        @endforeach
    </div>

    {{-- 1. Instructional Compliance Report --}}
    <div class="an-section">Instructional Compliance Report</div>
    <div class="an-section-sub">Required files in Submissions and Deadline, and course files checked in Course Filing.</div>
    <div class="an-grid">
        <div class="an-card" data-chart="Status of Required Files">
            <div class="an-card-head"><div><div class="an-card-title">Status of Required Files</div><div class="an-card-sub">Every file that must be sent this term</div></div>{!! $dl !!}</div>
            @include('partials.analytics.donut', ['id' => 'anStatus', 'rows' => $statusRows, 'unit' => 'files', 'empty' => 'No required files for this term yet.'])
        </div>
        <div class="an-card" data-chart="Course Files Checked by the Secretary">
            <div class="an-card-head"><div><div class="an-card-title">Course Files Checked by the Secretary</div><div class="an-card-sub">As checked in Course Filing</div></div>{!! $dl !!}</div>
            @include('partials.analytics.donut', ['id' => 'anFiling', 'rows' => $filingRows, 'unit' => 'course files', 'empty' => 'No course files required this term.'])
        </div>
        <div class="an-card" data-chart="Files Submitted per Requirement">
            <div class="an-card-head"><div><div class="an-card-title">Files Submitted per Requirement</div><div class="an-card-sub">Share submitted, lowest first</div></div>{!! $dl !!}</div>
            @if($reqRows->isNotEmpty())
                <div class="an-scroll"><div class="an-plot" style="height:{{ $barHeight($reqRows->count()) }}px"><canvas id="anReqs" role="img" aria-label="Files submitted per requirement"></canvas></div></div>
            @else
                <div class="an-empty">No required files for this term yet.</div>
            @endif
        </div>
        @if($own)
            <div class="an-card" data-chart="Your Files Not Yet Submitted">
                <div class="an-card-head"><div><div class="an-card-title">Your Files Not Yet Submitted</div><div class="an-card-sub">Per requirement</div></div>{!! $dl !!}</div>
                @include('partials.analytics.missing', ['bars' => $missingBars, 'outstanding' => $outstanding, 'own' => true, 'total' => $compliance['total_expected'], 'height' => $barHeight($missingBars->count())])
            </div>
        @endif
    </div>

    {{-- 2. Assessment Coverage Report --}}
    <div class="an-section">Assessment Coverage Report</div>
    <div class="an-section-sub">Exams built in the Assessment Generator and how their questions follow the TOS.</div>
    <div class="an-grid wide-first">
        <div class="an-card" data-chart="Exam Questions by Bloom's Level">
            <div class="an-card-head"><div><div class="an-card-title">Exam Questions by Bloom's Level</div><div class="an-card-sub">Actual questions vs. the TOS target</div></div>{!! $dl !!}</div>
            @if($hasBloom)
                <div class="an-series-legend"><span><i style="background:var(--an-s1)"></i>Actual</span><span><i style="background:var(--an-s2)"></i>TOS target</span></div>
                <div class="an-plot"><canvas id="anBloom" role="img" aria-label="Exam questions by Bloom's level"></canvas></div>
            @else
                <div class="an-empty">No finalized exams this term yet.</div>
            @endif
        </div>
        <div class="an-card" data-chart="Lower vs. Higher Order Thinking">
            <div class="an-card-head"><div><div class="an-card-title">Lower vs. Higher Order Thinking</div><div class="an-card-sub">Questions in finalized exams</div></div>{!! $dl !!}</div>
            @if($lots + $hots > 0)
                <div class="an-donut-wrap">
                    <div class="an-donut"><canvas id="anLotsHots" role="img" aria-label="Lower vs higher order thinking"></canvas>
                        <div class="an-donut-center"><b>{{ $lots + $hots }}</b><span>questions</span></div></div>
                    <div class="an-legend">
                        <div class="an-legend-row"><i style="background:var(--an-s1)"></i>Lower order (Remembering, Understanding)<span class="n">{{ $pct($lots, $lots + $hots) }}%</span></div>
                        <div class="an-legend-row"><i style="background:var(--an-s2)"></i>Higher order (Applying to Creating)<span class="n">{{ $pct($hots, $lots + $hots) }}%</span></div>
                    </div>
                </div>
                <div class="an-note">The TOS plans {{ \App\Support\BloomLevels::LOTS_PERCENT }}% lower order and {{ \App\Support\BloomLevels::HOTS_PERCENT }}% higher order.</div>
            @else
                <div class="an-empty">No finalized exams this term yet.</div>
            @endif
        </div>
    </div>
    <div class="an-grid wide-first">
        <div class="an-card" data-chart="Exam Questions per Course">
            <div class="an-card-head"><div><div class="an-card-title">Exam Questions per Course</div><div class="an-card-sub">Questions in finalized exams vs. the number planned in the TOS</div></div>{!! $dl !!}</div>
            @if($courseCoverage->isNotEmpty())
                <div class="an-series-legend"><span><i style="background:var(--an-s1)"></i>Actual</span><span><i style="background:var(--an-s2)"></i>TOS target</span></div>
                <div class="an-scroll"><div class="an-plot" style="height:{{ max(160, 44 * $courseCoverage->count() + 50) }}px"><canvas id="anCourseCoverage" role="img" aria-label="Exam questions per course"></canvas></div></div>
            @else
                <div class="an-empty">No finalized exams this term yet.</div>
            @endif
        </div>
        <div class="an-card" data-chart="Question Types Used">
            <div class="an-card-head"><div><div class="an-card-title">Question Types Used</div><div class="an-card-sub">In finalized exams</div></div>{!! $dl !!}</div>
            @if($types->isNotEmpty())
                <div class="an-plot" style="height:{{ $barHeight($types->count()) }}px"><canvas id="anTypes" role="img" aria-label="Question types used"></canvas></div>
            @else
                <div class="an-empty">No finalized exams this term yet.</div>
            @endif
        </div>
    </div>

    {{-- 3. Faculty Activity Summary: document submissions, assessment outputs and course coordination activities --}}
    <div class="an-section">{{ $own ? 'Your Activity Summary' : 'Faculty Activity Summary' }}</div>
    <div class="an-section-sub">{{ $own ? 'What you added' : 'What each faculty member did' }} this term: required files, exams and course coordination work. For monitoring only, not a rating.</div>
    @if($own)
        <div class="an-grid">@include('partials.analytics.coordination')</div>
    @else
        <div class="an-grid">
            <div class="an-card" data-chart="Files Not Yet Submitted per Faculty">
                <div class="an-card-head"><div><div class="an-card-title">Files Not Yet Submitted per Faculty</div><div class="an-card-sub">Most files first</div></div>{!! $dl !!}</div>
                @include('partials.analytics.missing', ['bars' => $missingBars, 'outstanding' => $outstanding, 'own' => false, 'total' => $compliance['total_expected'], 'height' => $barHeight($missingBars->count())])
            </div>
            <div class="an-card" data-chart="Exams per Faculty">
                <div class="an-card-head"><div><div class="an-card-title">Exams per Faculty</div><div class="an-card-sub">Ready to print vs. not yet finalized</div></div>{!! $dl !!}</div>
                @if($examBars->sum(fn ($r) => $r['ready'] + $r['draft']) > 0)
                    <div class="an-series-legend"><span><i style="background:var(--an-good)"></i>Ready to print</span><span><i style="background:var(--an-none)"></i>Not yet finalized</span></div>
                    <div class="an-scroll"><div class="an-plot" style="height:{{ $barHeight($examBars->count()) }}px"><canvas id="anExams" role="img" aria-label="Exams per faculty"></canvas></div></div>
                @else
                    <div class="an-empty">No exams built this term yet.</div>
                @endif
            </div>
            @include('partials.analytics.coordination')
        </div>
    @endif

    {{-- 4. Course Coordination Status Report: alignment of instructional materials across sections --}}
    <div class="an-section">Course Coordination Status Report</div>
    <div class="an-section-sub">{{ $own ? 'Your courses' : 'Courses' }} taught by two or more faculty: whether the materials all sections share are in place (Course Oversight).</div>
    @if($coord->isNotEmpty())
        <div class="an-grid wide-first">
            <div class="an-card" data-chart="Shared Course Materials in Place">
                <div class="an-card-head"><div><div class="an-card-title">Shared Course Materials in Place</div><div class="an-card-sub">How many of the {{ $coord->count() }} shared course{{ $coord->count() === 1 ? '' : 's' }} have each item</div></div>{!! $dl !!}</div>
                <div class="an-series-legend"><span><i style="background:var(--an-good)"></i>In place</span><span><i style="background:var(--an-none)"></i>Not yet</span></div>
                <div class="an-plot"><canvas id="anAlignItems" role="img" aria-label="Shared course materials in place"></canvas></div>
            </div>
            <div class="an-card" data-chart="Shared Courses Aligned">
                <div class="an-card-head"><div><div class="an-card-title">Shared Courses Aligned</div><div class="an-card-sub">Aligned = every item is in place</div></div>{!! $dl !!}</div>
                @include('partials.analytics.donut', ['id' => 'anAligned', 'rows' => [['Aligned', $alignedCount, 'good'], ['Not yet aligned', $coord->count() - $alignedCount, 'warn']], 'unit' => 'shared courses', 'empty' => ''])
            </div>
        </div>
        <div class="an-card full">
            <div class="an-card-title">Shared Courses</div>
            <div class="an-card-sub">Not yet aligned first. Exams: sections that finalized the exam for each period.</div>
            <div class="an-data" style="margin-top:0">
                <table><thead><tr><th>Course</th><th>Faculty</th><th>Still missing</th>@foreach($periods as $p)<th>{{ $p }} exam</th>@endforeach</tr></thead><tbody>
                    @foreach($coord as $row)
                        <tr><td>{{ $row['course'] }}</td><td>{{ implode(', ', $row['faculty']) }}</td>
                            <td class="{{ $row['aligned'] ? '' : 'late' }}">{{ $row['aligned'] ? 'None — aligned' : implode(', ', $row['missing']) }}</td>
                            @foreach($periods as $p)<td>{{ $row['exams'][$p] }} of {{ $row['sections'] }}</td>@endforeach</tr>
                    @endforeach
                </tbody></table>
            </div>
        </div>
    @else
        <div class="an-card full"><div class="an-empty">{{ $own ? 'You have no shared courses this term.' : 'No courses with two or more faculty this term.' }}</div></div>
    @endif
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
(function () {
    if (!window.Chart) return;
    var data = @json($chartData);
    var css = getComputedStyle(document.querySelector('.an'));
    var c = function (n) { return css.getPropertyValue('--an-' + n).trim(); };
    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.font.size = 11;
    Chart.defaults.color = c('ink-2');
    var tooltip = { backgroundColor: '#191919', padding: 10, cornerRadius: 6, boxPadding: 4, titleFont: { weight: '700' } };
    var short = function (t) { return t.length > 26 ? t.slice(0, 25) + '…' : t; };
    var grid = { color: c('grid') };

    var donut = function (id, labels, values, colors) {
        var el = document.getElementById(id); if (!el) return;
        new Chart(el, { type: 'doughnut',
            data: { labels: labels, datasets: [{ data: values, backgroundColor: colors, borderColor: c('surface'), borderWidth: 2, hoverOffset: 4 }] },
            options: { maintainAspectRatio: false, cutout: '64%', plugins: { legend: { display: false }, tooltip: Object.assign({}, tooltip, { callbacks: { label: function (ctx) {
                var t = ctx.dataset.data.reduce(function (a, b) { return a + b; }, 0); return ' ' + ctx.label + ': ' + ctx.parsed + ' (' + (t ? Math.round(ctx.parsed / t * 100) : 0) + '%)'; } } }) } } });
    };
    var bars = function (id, labels, datasets, opts) {
        var el = document.getElementById(id); if (!el) return;
        opts = opts || {};
        var vertical = !opts.horizontal;
        var valueAxis = { stacked: !!opts.stacked, beginAtZero: true, grid: grid, border: { display: false }, ticks: { precision: 0 } };
        if (opts.percent) { valueAxis.max = 100; valueAxis.ticks.callback = function (v) { return v + '%'; }; }
        var catAxis = { stacked: !!opts.stacked, grid: { display: false }, border: { color: c('axis') }, ticks: { color: c('ink') } };
        new Chart(el, { type: 'bar',
            data: { labels: labels.map(short), datasets: datasets.map(function (d) { return Object.assign({ borderRadius: 4, borderSkipped: 'start', borderColor: c('surface'),
                borderWidth: vertical ? { left: 1, right: 1 } : { right: 2 }, maxBarThickness: vertical ? 30 : 16 }, d); }) },
            options: { indexAxis: vertical ? 'x' : 'y', maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
                plugins: { legend: { display: false }, tooltip: Object.assign({}, tooltip, { callbacks: Object.assign({ title: function (i) { return labels[i[0].dataIndex]; } }, opts.callbacks || {}) }) },
                scales: vertical ? { x: catAxis, y: valueAxis } : { x: valueAxis, y: catAxis } } });
    };
    var pick = function (rows, key) { return rows.map(function (r) { return r[key]; }); };

    donut('anStatus', data.statusLabels, data.status, data.statusTones.map(c));
    donut('anFiling', data.filingLabels, data.filing, data.filingTones.map(c));
    donut('anAligned', ['Aligned', 'Not yet aligned'], data.aligned, [c('good'), c('warn')]);
    donut('anLotsHots', ['Lower order', 'Higher order'], data.lotsHots, [c('s1'), c('s2')]);

    bars('anReqs', pick(data.reqs, 'title'), [{ label: 'Submitted', data: pick(data.reqs, 'rate'), backgroundColor: c('s1') }],
        { horizontal: true, percent: true, callbacks: { label: function (ctx) { var r = data.reqs[ctx.dataIndex]; return ' ' + r.submitted + ' of ' + r.expected + ' files (' + r.rate + '%)'; } } });
    var levels = Object.keys(data.bloom);
    bars('anBloom', levels, [
        { label: 'Actual', data: levels.map(function (l) { return data.bloom[l].actual; }), backgroundColor: c('s1') },
        { label: 'TOS target', data: levels.map(function (l) { return data.bloom[l].target; }), backgroundColor: c('s2') }]);
    bars('anTypes', pick(data.types, 'label'), [{ label: 'Questions', data: pick(data.types, 'value'), backgroundColor: c('s1') }], { horizontal: true });
    bars('anMissing', pick(data.missing, 'label'), [{ label: 'Not yet submitted', data: pick(data.missing, 'value'), backgroundColor: c('critical') }], { horizontal: true });
    bars('anExams', pick(data.exams, 'label'), [
        { label: 'Ready to print', data: pick(data.exams, 'ready'), backgroundColor: c('good') },
        { label: 'Not yet finalized', data: pick(data.exams, 'draft'), backgroundColor: c('none') }], { horizontal: true, stacked: true });
    bars('anCourseCoverage', pick(data.courseCoverage, 'label'), [
        { label: 'Actual', data: pick(data.courseCoverage, 'actual'), backgroundColor: c('s1') },
        { label: 'TOS target', data: pick(data.courseCoverage, 'target'), backgroundColor: c('s2') }], { horizontal: true });
    bars('anCoord', pick(data.coordBars, 'label'), [{ label: 'Activities', data: pick(data.coordBars, 'value'), backgroundColor: c('s1') }],
        { horizontal: true, callbacks: { afterBody: function (i) { return data.coordBars[i[0].dataIndex].parts || []; } } });
    bars('anAlignItems', pick(data.alignBars, 'label'), [
        { label: 'In place', data: pick(data.alignBars, 'ready'), backgroundColor: c('good') },
        { label: 'Not yet', data: pick(data.alignBars, 'draft'), backgroundColor: c('none') }], { horizontal: true, stacked: true });
})();

// Download one chart as a PNG with its title on a white background.
function anChartImage(card) {
    var canvas = card.querySelector('canvas');
    if (!canvas) return null;
    var title = card.getAttribute('data-chart') || 'Chart';
    var pad = 24, head = 40;
    var out = document.createElement('canvas');
    out.width = canvas.width + pad * 2; out.height = canvas.height + pad * 2 + head;
    var ctx = out.getContext('2d');
    ctx.fillStyle = '#ffffff'; ctx.fillRect(0, 0, out.width, out.height);
    ctx.fillStyle = '#191919'; ctx.font = 'bold 18px ' + getComputedStyle(document.body).fontFamily;
    ctx.fillText(title, pad, pad + 18);
    ctx.drawImage(canvas, pad, pad + head);
    return { name: title.replace(/[^A-Za-z0-9]+/g, '-').replace(/^-|-$/g, '') + '.png', url: out.toDataURL('image/png') };
}
function anSave(img) { var a = document.createElement('a'); a.href = img.url; a.download = img.name; document.body.appendChild(a); a.click(); a.remove(); }
function anDownload(button) {
    var img = anChartImage(button.closest('.an-card'));
    if (img) anSave(img); else if (window.showToast) window.showToast('This chart has no data to download yet.', 'info');
}
function anDownloadAll() {
    var imgs = Array.prototype.map.call(document.querySelectorAll('.an-card[data-chart]'), anChartImage).filter(Boolean);
    if (!imgs.length) { if (window.showToast) window.showToast('There are no charts with data to download yet.', 'info'); return; }
    imgs.forEach(function (img, i) { setTimeout(function () { anSave(img); }, i * 300); });
}
</script>
