{{-- Analytics shared by the Dean, Program Head and Faculty pages: only what helps them act —
     which required files are in, who still owes them, whether course files are checked, and
     whether exams are ready and follow their TOS. Every number comes from the system's records
     for the selected term (Submissions and Deadline, Course Filing, Exam Builder / TOS).
     Params: $compliance, $coverage, $trends, $filing, $activity, $coordination,
             $scope ('institution' | 'program' | 'own') --}}
@php
    $scope = $scope ?? 'institution';
    $own = $scope === 'own';
    $st = $compliance['status'] ?? ['on_time' => 0, 'late' => 0, 'missing' => 0];
    $fs = $filing['status'];
    $filingTotal = array_sum($fs);
    $statusTotal = array_sum($st);
    $examTotal = $trends['exam_total'] ?? 0;
    $examFinal = $trends['exam_finalized_total'] ?? 0;
    $pct = fn ($n, $of) => $of > 0 ? round($n / $of * 100) : 0;
    $reqRows = collect($compliance['by_requirement'] ?? [])->map(fn ($r) => $r + ['rate' => $pct($r['submitted'], $r['expected'])])
        ->sortBy('rate')->values();
    $bloomHasData = collect($coverage['by_level'])->sum(fn ($r) => $r['actual'] + $r['target']) > 0;
    $trendHasData = count($trends['months']) > 0 && (array_sum($trends['submitted_on_time']) + array_sum($trends['submitted_late'])) > 0;
    $statusRows = [
        ['Submitted on time', $st['on_time'], 'var(--an-good)'],
        ['Submitted late', $st['late'], 'var(--an-warn)'],
        ['Not yet submitted', $st['missing'], 'var(--an-critical)'],
    ];
    $filingRows = [
        ['Checked and validated', $fs['validated'], 'var(--an-good)'],
        ['Waiting to be checked', $fs['pending'], 'var(--an-warn)'],
        ['Returned for changes', $fs['returned'], 'var(--an-serious)'],
        ['Not yet submitted', $fs['missing'], 'var(--an-none)'],
    ];
    $chartData = [
        'trends' => $trends,
        'status' => array_column($statusRows, 1),
        'filing' => array_column($filingRows, 1),
        'reqs'   => $reqRows,
        'bloom'  => $coverage['by_level'],
    ];
@endphp

<style>
    .an { --an-surface: #ffffff; --an-ink: #191919; --an-ink-2: #666666; --an-grid: #e7e7e7; --an-axis: #c2c2c2;
          --an-s1: #257de0; --an-s2: #f47230; --an-good: #0aac23; --an-warn: #fbb315; --an-serious: #f18a59; --an-critical: #dc3c3d; --an-none: #c2c2c2;
          --an-navy: #0f2557; --an-line: #e4e7ee; }
    .an-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 14px; margin-bottom: 8px; }
    .an-kpi { background: var(--an-surface); border: 1px solid var(--an-line); border-radius: 12px; padding: 16px 18px; min-width: 0; }
    .an-kpi-label { font-size: 13px; font-weight: 700; color: var(--an-ink); }
    .an-kpi-value { font-size: 30px; font-weight: 800; color: var(--an-navy); line-height: 1.1; margin-top: 8px; }
    .an-kpi-value small { font-size: 15px; color: #98a2b3; font-weight: 700; }
    .an-kpi-sub { font-size: 12px; color: var(--an-ink-2); margin-top: 4px; line-height: 1.4; }
    .an-meter { height: 6px; border-radius: 3px; background: #eef1f6; margin-top: 10px; overflow: hidden; }
    .an-meter span { display: block; height: 100%; border-radius: 3px; background: var(--an-navy); }

    .an-section { font-size: 16px; font-weight: 800; color: var(--an-ink); margin: 26px 0 4px; }
    .an-section-sub { font-size: 12.5px; color: var(--an-ink-2); margin-bottom: 12px; }
    .an-grid { display: grid; gap: 16px; margin-bottom: 16px; grid-template-columns: repeat(auto-fit, minmax(420px, 1fr)); }
    .an-card { background: var(--an-surface); border: 1px solid var(--an-line); border-radius: 12px; padding: 18px 20px 16px; min-width: 0; display: flex; flex-direction: column; margin-bottom: 16px; }
    .an-grid .an-card { margin-bottom: 0; }
    .an-card-title { font-size: 14px; font-weight: 700; color: var(--an-ink); }
    .an-card-sub { font-size: 12px; color: var(--an-ink-2); margin-top: 3px; margin-bottom: 12px; line-height: 1.45; }
    .an-plot { position: relative; height: 240px; }
    .an-empty { flex: 1; display: flex; align-items: center; justify-content: center; text-align: center; min-height: 120px; color: #98a2b3; font-size: 13px; padding: 10px; }

    .an-donut-wrap { display: flex; align-items: center; gap: 18px; flex-wrap: wrap; }
    .an-donut { position: relative; width: 170px; height: 170px; flex-shrink: 0; margin: 0 auto; }
    .an-donut-center { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; pointer-events: none; }
    .an-donut-center b { font-size: 24px; font-weight: 800; color: var(--an-ink); line-height: 1; }
    .an-donut-center span { font-size: 11px; color: var(--an-ink-2); margin-top: 3px; }
    .an-legend { flex: 1; min-width: 170px; display: flex; flex-direction: column; gap: 9px; }
    .an-legend-row { display: flex; align-items: center; gap: 8px; font-size: 12.5px; color: var(--an-ink); }
    .an-legend-row i { width: 10px; height: 10px; border-radius: 3px; flex-shrink: 0; }
    .an-legend-row .n { margin-left: auto; font-weight: 700; }
    .an-legend-row .p { color: var(--an-ink-2); font-size: 11.5px; width: 38px; text-align: right; }

    .an-series-legend { display: flex; gap: 16px; flex-wrap: wrap; font-size: 12px; color: var(--an-ink-2); margin-bottom: 8px; }
    .an-series-legend span { display: inline-flex; align-items: center; gap: 6px; }
    .an-series-legend i { width: 14px; height: 3px; border-radius: 2px; }
    .an-series-legend i.box { width: 10px; height: 10px; border-radius: 3px; }

    .an-table-wrap { overflow-x: auto; }
    .an-table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
    .an-table th { text-align: left; font-size: 11.5px; font-weight: 700; color: var(--an-ink-2); padding: 9px 10px; border-bottom: 1px solid var(--an-line); background: #fafbfd; white-space: nowrap; }
    .an-table td { padding: 10px; border-bottom: 1px solid #f1f3f8; color: var(--an-ink); vertical-align: top; }
    .an-table td.num, .an-table th.num { text-align: right; white-space: nowrap; }
    .an-table .muted { color: var(--an-ink-2); font-size: 11.5px; }
    .an-tag { display: inline-block; font-size: 10.5px; font-weight: 700; padding: 2px 8px; border-radius: 10px; white-space: nowrap; }
    .an-tag.late { background: #fee2e2; color: #b91c1c; }
    .an-tag.open { background: #eef2fa; color: var(--an-navy); }
    .an-tag.ok { background: #ecfdf3; color: #15803d; }
    .an-tag.warn { background: #fff7e6; color: #b45309; }

    .an-data { margin-top: 10px; font-size: 12px; color: var(--an-ink-2); }
    .an-data summary { cursor: pointer; font-weight: 600; color: var(--an-navy); }
    .an-data table { width: 100%; border-collapse: collapse; margin-top: 8px; }
    .an-data th, .an-data td { text-align: left; padding: 5px 6px; border-bottom: 1px solid #f1f3f8; }
    .an-data td + td, .an-data th + th { text-align: right; }
    @media (max-width: 560px) { .an-grid { grid-template-columns: 1fr; } }
</style>

<div class="an">
    {{-- ── At a glance ── --}}
    <div class="an-kpis">
        <div class="an-kpi">
            <div class="an-kpi-label">Required Files Submitted</div>
            <div class="an-kpi-value">{{ $pct($compliance['total_submitted'], $compliance['total_expected']) }}%</div>
            <div class="an-kpi-sub">{{ $compliance['total_submitted'] }} of {{ $compliance['total_expected'] }} files {{ $own ? 'you need to submit' : 'faculty need to submit' }} this term</div>
            <div class="an-meter"><span style="width:{{ $pct($compliance['total_submitted'], $compliance['total_expected']) }}%"></span></div>
        </div>
        <div class="an-kpi">
            <div class="an-kpi-label">Submitted on Time</div>
            <div class="an-kpi-value">{{ $pct($st['on_time'], $compliance['total_expected']) }}%</div>
            <div class="an-kpi-sub">{{ $st['on_time'] }} of {{ $compliance['total_expected'] }} files were sent before the deadline</div>
            <div class="an-meter"><span style="width:{{ $pct($st['on_time'], $compliance['total_expected']) }}%"></span></div>
        </div>
        <div class="an-kpi">
            <div class="an-kpi-label">Exams Ready to Print</div>
            <div class="an-kpi-value">{{ $examFinal }}<small> of {{ $examTotal }}</small></div>
            <div class="an-kpi-sub">{{ $own ? 'Your exams' : 'Exams' }} this term that are finalized</div>
            <div class="an-meter"><span style="width:{{ $pct($examFinal, $examTotal) }}%"></span></div>
        </div>
        <div class="an-kpi">
            <div class="an-kpi-label">Courses with Complete Files</div>
            <div class="an-kpi-value">{{ $filing['courses_filed'] }}<small> of {{ $filing['courses'] }}</small></div>
            <div class="an-kpi-sub">{{ $own ? 'Your courses' : 'Courses' }} where every required file was checked by the Secretary</div>
            <div class="an-meter"><span style="width:{{ $pct($filing['courses_filed'], $filing['courses']) }}%"></span></div>
        </div>
    </div>

    {{-- ── Required files ── --}}
    <div class="an-section">Required Files</div>
    <div class="an-section-sub">The files {{ $own ? 'you' : 'faculty' }} must send in Submissions and Deadline this term.</div>
    <div class="an-grid">
        <div class="an-card">
            <div class="an-card-title">Status of Required Files</div>
            <div class="an-card-sub">How many were sent on time, sent late, or not sent yet</div>
            @if($statusTotal > 0)
                <div class="an-donut-wrap">
                    <div class="an-donut"><canvas id="anSubmissionDonut" role="img" aria-label="Status of required files"></canvas>
                        <div class="an-donut-center"><b>{{ $statusTotal }}</b><span>files</span></div></div>
                    <div class="an-legend">
                        @foreach($statusRows as $row)
                            <div class="an-legend-row"><i style="background:{{ $row[2] }}"></i>{{ $row[0] }}<span class="n">{{ $row[1] }}</span><span class="p">{{ $pct($row[1], $statusTotal) }}%</span></div>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="an-empty">No required files for this term yet.</div>
            @endif
        </div>
        <div class="an-card">
            <div class="an-card-title">Files Submitted per Requirement</div>
            <div class="an-card-sub">Lowest first, so the requirements that need follow-up are on top</div>
            @if($reqRows->isNotEmpty())
                <div class="an-plot" style="height:{{ max(150, 40 * $reqRows->count() + 40) }}px"><canvas id="anReqBars" role="img" aria-label="Files submitted per requirement"></canvas></div>
            @else
                <div class="an-empty">No required files for this term yet.</div>
            @endif
        </div>
    </div>

    <div class="an-card">
        <div class="an-card-title">{{ $own ? 'Your Files Not Yet Submitted' : 'Not Yet Submitted' }}</div>
        <div class="an-card-sub">{{ $own ? 'Required files you still need to send.' : 'Faculty who still need to send a required file.' }} Overdue ones are marked in red.</div>
        @if(count($compliance['outstanding']))
            <div class="an-table-wrap">
                <table class="an-table">
                    <thead><tr>@unless($own)<th>Faculty</th>@endunless<th>Course</th><th>Required file</th><th>Deadline</th><th></th></tr></thead>
                    <tbody>
                        @foreach(collect($compliance['outstanding'])->sortByDesc('is_overdue') as $row)
                            <tr>
                                @unless($own)<td>{{ $row['faculty'] }}</td>@endunless
                                <td>{!! $row['course'] ? e($row['course']) : '<span class="muted">—</span>' !!}</td>
                                <td>{{ $row['requirement'] }}</td>
                                <td>{{ $row['deadline'] }}</td>
                                <td class="num"><span class="an-tag {{ $row['is_overdue'] ? 'late' : 'open' }}">{{ $row['is_overdue'] ? 'Overdue' : 'Not yet due' }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="an-empty">{{ $own ? 'You have submitted every required file.' : 'Every required file has been submitted.' }} 🎉</div>
        @endif
    </div>

    <div class="an-grid">
        <div class="an-card">
            <div class="an-card-title">Course Files Checked by the Secretary</div>
            <div class="an-card-sub">Files sent for each course, and whether the Secretary has checked them in Course Filing</div>
            @if($filingTotal > 0)
                <div class="an-donut-wrap">
                    <div class="an-donut"><canvas id="anFilingDonut" role="img" aria-label="Course files checked by the Secretary"></canvas>
                        <div class="an-donut-center"><b>{{ $filingTotal }}</b><span>course files</span></div></div>
                    <div class="an-legend">
                        @foreach($filingRows as $row)
                            <div class="an-legend-row"><i style="background:{{ $row[2] }}"></i>{{ $row[0] }}<span class="n">{{ $row[1] }}</span><span class="p">{{ $pct($row[1], $filingTotal) }}%</span></div>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="an-empty">No course files required this term.</div>
            @endif
        </div>
        <div class="an-card">
            <div class="an-card-title">Files Submitted per Month</div>
            <div class="an-card-sub">When files came in during the term, on time vs. late</div>
            @if($trendHasData)
                <div class="an-series-legend"><span><i style="background:var(--an-s1)"></i>On time</span><span><i style="background:var(--an-s2)"></i>Late</span></div>
                <div class="an-plot"><canvas id="anSubmissionTrend" role="img" aria-label="Files submitted per month, on time and late"></canvas></div>
                <details class="an-data"><summary>View numbers</summary>
                    <table><thead><tr><th>Month</th><th>On time</th><th>Late</th></tr></thead><tbody>
                        @foreach($trends['months'] as $i => $m)<tr><td>{{ $m }}</td><td>{{ $trends['submitted_on_time'][$i] }}</td><td>{{ $trends['submitted_late'][$i] }}</td></tr>@endforeach
                    </tbody></table>
                </details>
            @else
                <div class="an-empty">No files submitted this term yet.</div>
            @endif
        </div>
    </div>

    {{-- ── Faculty (Dean and Program Head) ── --}}
    @unless($own)
        <div class="an-section">Faculty Progress</div>
        <div class="an-section-sub">Each faculty member's courses this term, the required files they still owe, and their finalized exams.</div>
        <div class="an-card">
            @if(count($activity['faculty']))
                <div class="an-table-wrap">
                    <table class="an-table">
                        <thead><tr><th>Faculty</th><th class="num">Courses</th><th class="num">Files not yet submitted</th><th class="num">Exams ready to print</th></tr></thead>
                        <tbody>
                            @foreach(collect($activity['faculty'])->sortByDesc('files_missing') as $row)
                                <tr>
                                    <td>{{ $row['faculty'] }}</td>
                                    <td class="num">{{ $row['courses'] }}</td>
                                    <td class="num">@if($row['files_missing'] > 0)<span class="an-tag late">{{ $row['files_missing'] }}</span>@else<span class="an-tag ok">None</span>@endif</td>
                                    <td class="num">{{ $row['exams_finalized'] }} of {{ $row['exams_created'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="an-empty">No faculty accounts yet.</div>
            @endif
        </div>
    @endunless

    {{-- ── Exams ── --}}
    <div class="an-section">Exams</div>
    <div class="an-section-sub">Whether finalized exams follow their Table of Specifications (TOS).</div>
    <div class="an-card">
        <div class="an-card-title">Exam Questions by Bloom's Level</div>
        <div class="an-card-sub"><b>Actual</b> = questions in finalized exams. <b>TOS target</b> = how many the TOS planned for each level. Bars of about the same height mean the exams follow the TOS. ({{ $coverage['exams_analyzed'] }} finalized exam{{ $coverage['exams_analyzed'] == 1 ? '' : 's' }} this term)</div>
        @if($bloomHasData)
            <div class="an-series-legend"><span><i class="box" style="background:var(--an-s1)"></i>Actual</span><span><i class="box" style="background:var(--an-s2)"></i>TOS target</span></div>
            <div class="an-plot"><canvas id="anBloom" role="img" aria-label="Exam questions by Bloom's level, actual and TOS target"></canvas></div>
            <details class="an-data"><summary>View numbers</summary>
                <table><thead><tr><th>Bloom's level</th><th>Actual</th><th>TOS target</th></tr></thead><tbody>
                    @foreach($coverage['by_level'] as $level => $row)<tr><td>{{ $level }}</td><td>{{ $row['actual'] }}</td><td>{{ $row['target'] }}</td></tr>@endforeach
                </tbody></table>
            </details>
        @else
            <div class="an-empty">No finalized exams this term yet.</div>
        @endif
    </div>

    <div class="an-grid">
        <div class="an-card">
            <div class="an-card-title">Exam Questions per Course</div>
            <div class="an-card-sub">Questions in finalized exams compared with the number planned in the TOS</div>
            @if(count($coverage['per_course']))
                <div class="an-table-wrap">
                    <table class="an-table">
                        <thead><tr><th>Course</th><th class="num">Questions</th><th class="num">Planned in TOS</th><th></th></tr></thead>
                        <tbody>
                            @foreach($coverage['per_course'] as $course => $row)
                                <tr>
                                    <td>{{ $course }}</td>
                                    <td class="num">{{ $row['actual'] }}</td>
                                    <td class="num">{{ $row['target'] }}</td>
                                    <td class="num">@if($row['actual'] >= $row['target'])<span class="an-tag ok">Complete</span>@else<span class="an-tag warn">{{ $row['target'] - $row['actual'] }} short</span>@endif</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="an-empty">No finalized exams this term yet.</div>
            @endif
        </div>
        <div class="an-card">
            <div class="an-card-title">Exam Progress of Shared Courses</div>
            <div class="an-card-sub">Courses taught by two or more faculty: how many of them have finalized their exam for each period</div>
            @if(count($coordination['courses']))
                <div class="an-table-wrap">
                    <table class="an-table">
                        <thead><tr><th>Course</th><th class="num">Prelim</th><th class="num">Midterm</th><th class="num">Final</th></tr></thead>
                        <tbody>
                            @foreach($coordination['courses'] as $row)
                                <tr>
                                    <td>{{ $row['course'] }}<div class="muted">{{ implode(', ', $row['faculty']) }}</div></td>
                                    @foreach(['Prelim', 'Midterm', 'Final'] as $period)
                                        @php($p = $row['periods'][$period])
                                        <td class="num"><span class="an-tag {{ $p['finalized'] >= $p['of'] ? 'ok' : 'open' }}">{{ $p['finalized'] }} of {{ $p['of'] }}</span></td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="an-empty">{{ $own ? 'You have no shared courses this term.' : 'No courses with two or more faculty this term.' }}</div>
            @endif
        </div>
    </div>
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
    var withLabel = function (fn, title) { var cb = { label: fn }; if (title) cb.title = title; return Object.assign({}, tooltip, { callbacks: cb }); };
    var axes = function (opts) {
        opts = opts || {};
        return {
            x: Object.assign({ grid: { display: false }, border: { color: c('axis') }, ticks: { color: c('ink-2') } }, opts.x),
            y: Object.assign({ beginAtZero: true, grid: { color: c('grid') }, border: { display: false }, ticks: { precision: 0, color: c('ink-2') } }, opts.y)
        };
    };
    var crosshair = { id: 'anCrosshair', afterDraw: function (chart) {
        var active = chart.tooltip && chart.tooltip.getActiveElements();
        if (!active || !active.length) return;
        var x = active[0].element.x, ctx = chart.ctx, area = chart.chartArea;
        ctx.save(); ctx.strokeStyle = c('axis'); ctx.lineWidth = 1;
        ctx.beginPath(); ctx.moveTo(x, area.top); ctx.lineTo(x, area.bottom); ctx.stroke(); ctx.restore();
    } };
    var donut = function (id, labels, values, colors) {
        var el = document.getElementById(id); if (!el) return;
        new Chart(el, {
            type: 'doughnut',
            data: { labels: labels, datasets: [{ data: values, backgroundColor: colors, borderColor: c('surface'), borderWidth: 2, hoverOffset: 4 }] },
            options: { maintainAspectRatio: false, cutout: '68%', plugins: { legend: { display: false }, tooltip: withLabel(function (ctx) {
                var total = ctx.dataset.data.reduce(function (a, b) { return a + b; }, 0);
                return ' ' + ctx.label + ': ' + ctx.parsed + ' (' + (total ? Math.round(ctx.parsed / total * 100) : 0) + '%)';
            }) } }
        });
    };

    donut('anSubmissionDonut', ['Submitted on time', 'Submitted late', 'Not yet submitted'], data.status, [c('good'), c('warn'), c('critical')]);
    donut('anFilingDonut', ['Checked and validated', 'Waiting to be checked', 'Returned for changes', 'Not yet submitted'], data.filing, [c('good'), c('warn'), c('serious'), c('none')]);

    var reqs = data.reqs;
    var reqEl = document.getElementById('anReqBars');
    if (reqEl) {
        var short = function (t) { return t.length > 30 ? t.slice(0, 29) + '…' : t; };
        new Chart(reqEl, {
            type: 'bar',
            data: { labels: reqs.map(function (r) { return short(r.title); }), datasets: [{ label: 'Submitted', data: reqs.map(function (r) { return r.rate; }),
                    backgroundColor: c('s1'), borderRadius: 4, borderSkipped: 'start', barThickness: 16 }] },
            options: { indexAxis: 'y', maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: withLabel(
                    function (ctx) { var r = reqs[ctx.dataIndex]; return ' ' + r.submitted + ' of ' + r.expected + ' files submitted (' + r.rate + '%)'; },
                    function (items) { var r = reqs[items[0].dataIndex]; return r.title + (r.deadline ? ' — due ' + r.deadline : ''); }) },
                scales: axes({
                    x: { min: 0, max: 100, grid: { color: c('grid'), display: true }, border: { display: false }, ticks: { callback: function (v) { return v + '%'; }, color: c('ink-2') } },
                    y: { grid: { display: false }, border: { color: c('axis') }, ticks: { color: c('ink') } }
                }) }
        });
    }

    var t = data.trends;
    var trendEl = document.getElementById('anSubmissionTrend');
    if (trendEl) {
        var series = [{ label: 'On time', data: t.submitted_on_time, color: c('s1') }, { label: 'Late', data: t.submitted_late, color: c('s2') }];
        new Chart(trendEl, {
            type: 'line',
            data: { labels: t.months, datasets: series.map(function (s) {
                return { label: s.label, data: s.data, borderColor: s.color, backgroundColor: s.color, borderWidth: 2, tension: 0.3,
                         pointRadius: 4, pointHoverRadius: 6, pointBackgroundColor: s.color, pointBorderColor: c('surface'), pointBorderWidth: 2 };
            }) },
            options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
                       plugins: { legend: { display: false }, tooltip: tooltip }, scales: axes() },
            plugins: [crosshair]
        });
    }

    var bloom = data.bloom;
    var bloomEl = document.getElementById('anBloom');
    if (bloomEl) {
        var levels = Object.keys(bloom);
        var bar = function (label, key, color) {
            return { label: label, data: levels.map(function (l) { return bloom[l][key]; }), backgroundColor: color, borderRadius: 4, borderSkipped: 'start',
                     borderColor: c('surface'), borderWidth: { left: 1, right: 1 }, maxBarThickness: 34 };
        };
        new Chart(bloomEl, {
            type: 'bar',
            data: { labels: levels, datasets: [bar('Actual', 'actual', c('s1')), bar('TOS target', 'target', c('s2'))] },
            options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false }, plugins: { legend: { display: false }, tooltip: tooltip }, scales: axes() }
        });
    }
})();
</script>
