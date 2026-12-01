{{-- Analytics shared by the Dean, Program Head and Faculty pages. Kept to what answers three
     questions: are the required files in, who still owes them, and are the exams ready and
     following their TOS. Every number comes from the selected term's records (Submissions and
     Deadline, Course Filing, Exam Builder / TOS).
     Params: $compliance, $coverage, $trends, $filing, $activity, $scope ('institution' | 'program' | 'own') --}}
@php
    $scope = $scope ?? 'institution';
    $own = $scope === 'own';
    $st = $compliance['status'] ?? ['on_time' => 0, 'late' => 0, 'missing' => 0];
    $statusTotal = array_sum($st);
    $examTotal = $trends['exam_total'] ?? 0;
    $examFinal = $trends['exam_finalized_total'] ?? 0;
    $pct = fn ($n, $of) => $of > 0 ? round($n / $of * 100) : 0;
    $bloomHasData = collect($coverage['by_level'])->sum(fn ($r) => $r['actual'] + $r['target']) > 0;
    $statusRows = [
        ['Submitted on time', $st['on_time'], 'var(--an-good)'],
        ['Submitted late', $st['late'], 'var(--an-warn)'],
        ['Not yet submitted', $st['missing'], 'var(--an-critical)'],
    ];
    $chartData = ['status' => array_column($statusRows, 1), 'bloom' => $coverage['by_level']];
@endphp

<style>
    .an { --an-surface: #ffffff; --an-ink: #191919; --an-ink-2: #666666; --an-grid: #e7e7e7; --an-axis: #c2c2c2;
          --an-s1: #257de0; --an-s2: #f47230; --an-good: #0aac23; --an-warn: #fbb315; --an-critical: #dc3c3d;
          --an-navy: #0f2557; --an-line: #e4e7ee; }
    .an-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; margin-bottom: 16px; }
    .an-kpi { background: var(--an-surface); border: 1px solid var(--an-line); border-radius: 12px; padding: 16px 18px; min-width: 0; }
    .an-kpi-label { font-size: 13px; font-weight: 700; color: var(--an-ink); }
    .an-kpi-value { font-size: 30px; font-weight: 800; color: var(--an-navy); line-height: 1.1; margin-top: 8px; }
    .an-kpi-value small { font-size: 15px; color: #98a2b3; font-weight: 700; }
    .an-kpi-sub { font-size: 12px; color: var(--an-ink-2); margin-top: 4px; line-height: 1.4; }
    .an-meter { height: 6px; border-radius: 3px; background: #eef1f6; margin-top: 10px; overflow: hidden; }
    .an-meter span { display: block; height: 100%; border-radius: 3px; background: var(--an-navy); }

    .an-grid { display: grid; gap: 16px; margin-bottom: 16px; grid-template-columns: minmax(320px, 2fr) minmax(380px, 3fr); }
    .an-card { background: var(--an-surface); border: 1px solid var(--an-line); border-radius: 12px; padding: 18px 20px 16px; min-width: 0; display: flex; flex-direction: column; margin-bottom: 16px; }
    .an-grid .an-card { margin-bottom: 0; }
    .an-card-title { font-size: 14px; font-weight: 700; color: var(--an-ink); }
    .an-card-sub { font-size: 12px; color: var(--an-ink-2); margin-top: 3px; margin-bottom: 12px; line-height: 1.45; }
    .an-plot { position: relative; height: 230px; }
    .an-empty { flex: 1; display: flex; align-items: center; justify-content: center; text-align: center; min-height: 120px; color: #98a2b3; font-size: 13px; padding: 10px; }

    .an-donut-wrap { display: flex; align-items: center; gap: 18px; flex-wrap: wrap; flex: 1; }
    .an-donut { position: relative; width: 170px; height: 170px; flex-shrink: 0; margin: 0 auto; }
    .an-donut-center { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; pointer-events: none; }
    .an-donut-center b { font-size: 24px; font-weight: 800; color: var(--an-ink); line-height: 1; }
    .an-donut-center span { font-size: 11px; color: var(--an-ink-2); margin-top: 3px; }
    .an-legend { flex: 1; min-width: 160px; display: flex; flex-direction: column; gap: 9px; }
    .an-legend-row { display: flex; align-items: center; gap: 8px; font-size: 12.5px; color: var(--an-ink); }
    .an-legend-row i { width: 10px; height: 10px; border-radius: 3px; flex-shrink: 0; }
    .an-legend-row .n { margin-left: auto; font-weight: 700; }
    .an-legend-row .p { color: var(--an-ink-2); font-size: 11.5px; width: 38px; text-align: right; }

    .an-series-legend { display: flex; gap: 16px; flex-wrap: wrap; font-size: 12px; color: var(--an-ink-2); margin-bottom: 8px; }
    .an-series-legend span { display: inline-flex; align-items: center; gap: 6px; }
    .an-series-legend i { width: 10px; height: 10px; border-radius: 3px; }

    .an-table-wrap { overflow-x: auto; }
    .an-table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
    .an-table th { text-align: left; font-size: 11.5px; font-weight: 700; color: var(--an-ink-2); padding: 9px 10px; border-bottom: 1px solid var(--an-line); background: #fafbfd; white-space: nowrap; }
    .an-table td { padding: 10px; border-bottom: 1px solid #f1f3f8; color: var(--an-ink); vertical-align: top; }
    .an-table td.num, .an-table th.num { text-align: right; white-space: nowrap; }
    .an-table .muted { color: var(--an-ink-2); }
    .an-tag { display: inline-block; font-size: 10.5px; font-weight: 700; padding: 2px 8px; border-radius: 10px; white-space: nowrap; }
    .an-tag.late { background: #fee2e2; color: #b91c1c; }
    .an-tag.open { background: #eef2fa; color: var(--an-navy); }
    .an-tag.ok { background: #ecfdf3; color: #15803d; }

    .an-data { margin-top: 10px; font-size: 12px; color: var(--an-ink-2); }
    .an-data summary { cursor: pointer; font-weight: 600; color: var(--an-navy); }
    .an-data table { width: 100%; border-collapse: collapse; margin-top: 8px; }
    .an-data th, .an-data td { text-align: left; padding: 5px 6px; border-bottom: 1px solid #f1f3f8; }
    .an-data td + td, .an-data th + th { text-align: right; }
    @media (max-width: 900px) { .an-grid { grid-template-columns: 1fr; } }
</style>

<div class="an">
    {{-- At a glance --}}
    <div class="an-kpis">
        <div class="an-kpi">
            <div class="an-kpi-label">Required Files Submitted</div>
            <div class="an-kpi-value">{{ $compliance['total_submitted'] }}<small> of {{ $compliance['total_expected'] }}</small></div>
            <div class="an-kpi-sub">Files {{ $own ? 'you need' : 'faculty need' }} to send in Submissions and Deadline this term</div>
            <div class="an-meter"><span style="width:{{ $pct($compliance['total_submitted'], $compliance['total_expected']) }}%"></span></div>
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
            <div class="an-card-title">Exam Questions by Bloom's Level</div>
            <div class="an-card-sub"><b>Actual</b> = questions in finalized exams. <b>TOS target</b> = how many the TOS planned. Bars of about the same height mean the exams follow the TOS.</div>
            @if($bloomHasData)
                <div class="an-series-legend"><span><i style="background:var(--an-s1)"></i>Actual</span><span><i style="background:var(--an-s2)"></i>TOS target</span></div>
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
    </div>

    <div class="an-card">
        <div class="an-card-title">{{ $own ? 'Your Files Not Yet Submitted' : 'Not Yet Submitted' }}</div>
        <div class="an-card-sub">{{ $own ? 'Required files you still need to send.' : 'Faculty who still need to send a required file.' }} Overdue ones are listed first.</div>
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

    @unless($own)
        <div class="an-card">
            <div class="an-card-title">Faculty Progress</div>
            <div class="an-card-sub">Each faculty member's courses this term, the required files they still owe, and their finalized exams.</div>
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

    var donutEl = document.getElementById('anSubmissionDonut');
    if (donutEl) {
        new Chart(donutEl, {
            type: 'doughnut',
            data: { labels: ['Submitted on time', 'Submitted late', 'Not yet submitted'],
                    datasets: [{ data: data.status, backgroundColor: [c('good'), c('warn'), c('critical')], borderColor: c('surface'), borderWidth: 2, hoverOffset: 4 }] },
            options: { maintainAspectRatio: false, cutout: '68%', plugins: { legend: { display: false }, tooltip: Object.assign({}, tooltip, { callbacks: { label: function (ctx) {
                var total = ctx.dataset.data.reduce(function (a, b) { return a + b; }, 0);
                return ' ' + ctx.label + ': ' + ctx.parsed + ' (' + (total ? Math.round(ctx.parsed / total * 100) : 0) + '%)';
            } } }) } }
        });
    }

    var bloomEl = document.getElementById('anBloom');
    if (bloomEl) {
        var bloom = data.bloom, levels = Object.keys(bloom);
        var bar = function (label, key, color) {
            return { label: label, data: levels.map(function (l) { return bloom[l][key]; }), backgroundColor: color, borderRadius: 4, borderSkipped: 'start',
                     borderColor: c('surface'), borderWidth: { left: 1, right: 1 }, maxBarThickness: 30 };
        };
        new Chart(bloomEl, {
            type: 'bar',
            data: { labels: levels, datasets: [bar('Actual', 'actual', c('s1')), bar('TOS target', 'target', c('s2'))] },
            options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false }, plugins: { legend: { display: false }, tooltip: tooltip },
                       scales: { x: { grid: { display: false }, border: { color: c('axis') } },
                                 y: { beginAtZero: true, grid: { color: c('grid') }, border: { display: false }, ticks: { precision: 0 } } } }
        });
    }
})();
</script>
