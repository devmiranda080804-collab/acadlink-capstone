{{-- Analytics charts shared by the Dean, Program Head and Faculty pages. Every number comes from
     the system's own records for the selected term: Submissions and Deadline (compliance, monthly
     submissions), Course Filing (filing status), the Exam Builder (monthly exams) and finalized
     exams against each course's TOS (Bloom's coverage).
     Params: $compliance, $coverage, $trends, $filing, $scope ('institution'|'program'|'own') --}}
@php
    $scope = $scope ?? 'institution';
    $own = $scope === 'own';
    $st = $compliance['status'] ?? ['on_time' => 0, 'late' => 0, 'missing' => 0];
    $fs = $filing['status'];
    $filingTotal = array_sum($fs);
    $statusTotal = array_sum($st);
    $examTotal = $trends['exam_total'] ?? 0;
    $examFinal = $trends['exam_finalized_total'] ?? 0;
    $typeRows = collect($compliance['by_type'])->map(fn ($r, $t) => [
        'label' => \App\Models\SubmissionRequirement::typeLabel($t),
        'rate'  => $r['expected'] > 0 ? round($r['submitted'] / $r['expected'] * 100) : 0,
        'submitted' => $r['submitted'], 'expected' => $r['expected'],
    ])->sortByDesc('rate')->values();
    $bloomHasData = collect($coverage['by_level'])->sum(fn ($r) => $r['actual'] + $r['target']) > 0;
    $hasTrend = count($trends['months']) > 0;
    $statusRows = [
        ['On time', $st['on_time'], 'var(--an-good)'],
        ['Late', $st['late'], 'var(--an-warn)'],
        ['Not yet submitted', $st['missing'], 'var(--an-critical)'],
    ];
    $filingRows = [
        ['Validated', $fs['validated'], 'var(--an-good)'],
        ['Waiting for check', $fs['pending'], 'var(--an-warn)'],
        ['Returned', $fs['returned'], 'var(--an-serious)'],
        ['Not yet submitted', $fs['missing'], 'var(--an-none)'],
    ];
    $chartData = [
        'trends'  => $trends,
        'status'  => array_column($statusRows, 1),
        'filing'  => array_column($filingRows, 1),
        'types'   => $typeRows,
        'bloom'   => $coverage['by_level'],
    ];
@endphp

<style>
    .an { --an-surface: #ffffff; --an-ink: #191919; --an-ink-2: #666666; --an-grid: #e7e7e7; --an-axis: #c2c2c2;
          --an-s1: #257de0; --an-s2: #f47230; --an-good: #0aac23; --an-warn: #fbb315; --an-serious: #f18a59; --an-critical: #dc3c3d; --an-none: #c2c2c2;
          --an-navy: #0f2557; --an-line: #e4e7ee; }
    .an-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; margin-bottom: 18px; }
    .an-kpi { background: var(--an-surface); border: 1px solid var(--an-line); border-radius: 12px; padding: 16px 18px; min-width: 0; }
    .an-kpi-label { font-size: 12px; font-weight: 700; color: var(--an-ink-2); text-transform: uppercase; letter-spacing: .4px; }
    .an-kpi-value { font-size: 30px; font-weight: 800; color: var(--an-navy); line-height: 1.1; margin-top: 8px; }
    .an-kpi-value small { font-size: 16px; color: #98a2b3; font-weight: 700; }
    .an-kpi-sub { font-size: 12px; color: var(--an-ink-2); margin-top: 4px; }
    .an-meter { height: 6px; border-radius: 3px; background: #eef1f6; margin-top: 10px; overflow: hidden; }
    .an-meter span { display: block; height: 100%; border-radius: 3px; background: var(--an-navy); }

    .an-section { font-size: 15px; font-weight: 800; color: var(--an-ink); margin: 22px 0 4px; }
    .an-section-sub { font-size: 12.5px; color: var(--an-ink-2); margin-bottom: 12px; }
    .an-grid { display: grid; gap: 16px; margin-bottom: 16px; }
    .an-grid.two { grid-template-columns: repeat(auto-fit, minmax(420px, 1fr)); }
    .an-grid.three { grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); }
    .an-card { background: var(--an-surface); border: 1px solid var(--an-line); border-radius: 12px; padding: 18px 20px 16px; min-width: 0; display: flex; flex-direction: column; }
    .an-card-title { font-size: 14px; font-weight: 700; color: var(--an-ink); }
    .an-card-sub { font-size: 12px; color: var(--an-ink-2); margin-top: 3px; margin-bottom: 12px; }
    .an-plot { position: relative; height: 240px; }
    .an-empty { flex: 1; display: flex; align-items: center; justify-content: center; text-align: center; min-height: 160px; color: #98a2b3; font-size: 13px; padding: 10px; }

    .an-donut-wrap { display: flex; align-items: center; gap: 18px; flex-wrap: wrap; }
    .an-donut { position: relative; width: 170px; height: 170px; flex-shrink: 0; margin: 0 auto; }
    .an-donut-center { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; pointer-events: none; }
    .an-donut-center b { font-size: 24px; font-weight: 800; color: var(--an-ink); line-height: 1; }
    .an-donut-center span { font-size: 11px; color: var(--an-ink-2); margin-top: 3px; }
    .an-legend { flex: 1; min-width: 150px; display: flex; flex-direction: column; gap: 8px; }
    .an-legend-row { display: flex; align-items: center; gap: 8px; font-size: 12.5px; color: var(--an-ink); }
    .an-legend-row i { width: 10px; height: 10px; border-radius: 3px; flex-shrink: 0; }
    .an-legend-row .n { margin-left: auto; font-weight: 700; }
    .an-legend-row .p { color: var(--an-ink-2); font-size: 11.5px; width: 38px; text-align: right; }

    .an-series-legend { display: flex; gap: 16px; flex-wrap: wrap; font-size: 12px; color: var(--an-ink-2); margin-bottom: 8px; }
    .an-series-legend span { display: inline-flex; align-items: center; gap: 6px; }
    .an-series-legend i { width: 14px; height: 3px; border-radius: 2px; }
    .an-series-legend i.box { width: 10px; height: 10px; border-radius: 3px; }

    .an-data { margin-top: 10px; font-size: 12px; color: var(--an-ink-2); }
    .an-data summary { cursor: pointer; font-weight: 600; color: var(--an-navy); }
    .an-data table { width: 100%; border-collapse: collapse; margin-top: 8px; }
    .an-data th, .an-data td { text-align: left; padding: 5px 6px; border-bottom: 1px solid #f1f3f8; }
    .an-data td + td, .an-data th + th { text-align: right; }
    @media (max-width: 560px) { .an-grid.two { grid-template-columns: 1fr; } }
</style>

<div class="an">
    {{-- Headline numbers --}}
    <div class="an-kpis">
        <div class="an-kpi">
            <div class="an-kpi-label">Compliance rate</div>
            <div class="an-kpi-value">{{ $compliance['compliance_rate'] }}%</div>
            <div class="an-kpi-sub">{{ $compliance['total_submitted'] }} of {{ $compliance['total_expected'] }} required files submitted</div>
            <div class="an-meter"><span style="width:{{ min(100, $compliance['compliance_rate']) }}%"></span></div>
        </div>
        <div class="an-kpi">
            <div class="an-kpi-label">On-time rate</div>
            <div class="an-kpi-value">{{ $compliance['on_time_rate'] }}%</div>
            <div class="an-kpi-sub">{{ $st['on_time'] }} submitted before the deadline</div>
            <div class="an-meter"><span style="width:{{ min(100, $compliance['on_time_rate']) }}%"></span></div>
        </div>
        <div class="an-kpi">
            <div class="an-kpi-label">Exams finalized</div>
            <div class="an-kpi-value">{{ $examFinal }}<small> / {{ $examTotal }}</small></div>
            <div class="an-kpi-sub">{{ $own ? 'Your exams' : 'Exams' }} built this term that are finalized</div>
            <div class="an-meter"><span style="width:{{ $examTotal ? round($examFinal / $examTotal * 100) : 0 }}%"></span></div>
        </div>
        <div class="an-kpi">
            <div class="an-kpi-label">Courses fully filed</div>
            <div class="an-kpi-value">{{ $filing['courses_filed'] }}<small> / {{ $filing['courses'] }}</small></div>
            <div class="an-kpi-sub">{{ $own ? 'Your courses' : 'Courses' }} with every required file validated</div>
            <div class="an-meter"><span style="width:{{ $filing['courses'] ? round($filing['courses_filed'] / $filing['courses'] * 100) : 0 }}%"></span></div>
        </div>
    </div>

    {{-- Trends --}}
    <div class="an-section">Activity over the term</div>
    <div class="an-section-sub">Month by month, from the first recorded activity of the selected term.</div>
    <div class="an-grid two">
        <div class="an-card">
            <div class="an-card-title">Submissions per month</div>
            <div class="an-card-sub">Files sent for Submissions and Deadline requirements, on time vs. late</div>
            @if($hasTrend && (array_sum($trends['submitted_on_time']) + array_sum($trends['submitted_late'])) > 0)
                <div class="an-series-legend"><span><i style="background:var(--an-s1)"></i>On time</span><span><i style="background:var(--an-s2)"></i>Late</span></div>
                <div class="an-plot"><canvas id="anSubmissionTrend" role="img" aria-label="Submissions per month, on time and late"></canvas></div>
                <details class="an-data"><summary>View data</summary>
                    <table><thead><tr><th>Month</th><th>On time</th><th>Late</th></tr></thead><tbody>
                        @foreach($trends['months'] as $i => $m)<tr><td>{{ $m }}</td><td>{{ $trends['submitted_on_time'][$i] }}</td><td>{{ $trends['submitted_late'][$i] }}</td></tr>@endforeach
                    </tbody></table>
                </details>
            @else
                <div class="an-empty">No files submitted for this term's requirements yet.</div>
            @endif
        </div>
        <div class="an-card">
            <div class="an-card-title">Exams per month</div>
            <div class="an-card-sub">Exams started in the Exam Builder vs. exams finalized</div>
            @if($hasTrend && (array_sum($trends['exams_created']) + array_sum($trends['exams_finalized'])) > 0)
                <div class="an-series-legend"><span><i style="background:var(--an-s1)"></i>Created</span><span><i style="background:var(--an-s2)"></i>Finalized</span></div>
                <div class="an-plot"><canvas id="anExamTrend" role="img" aria-label="Exams created and finalized per month"></canvas></div>
                <details class="an-data"><summary>View data</summary>
                    <table><thead><tr><th>Month</th><th>Created</th><th>Finalized</th></tr></thead><tbody>
                        @foreach($trends['months'] as $i => $m)<tr><td>{{ $m }}</td><td>{{ $trends['exams_created'][$i] }}</td><td>{{ $trends['exams_finalized'][$i] }}</td></tr>@endforeach
                    </tbody></table>
                </details>
            @else
                <div class="an-empty">No exams built for this term yet.</div>
            @endif
        </div>
    </div>

    {{-- Where things stand --}}
    <div class="an-section">Where things stand</div>
    <div class="an-section-sub">Current status of this term's requirements and course files.</div>
    <div class="an-grid three">
        <div class="an-card">
            <div class="an-card-title">Submission status</div>
            <div class="an-card-sub">Every required file this term</div>
            @if($statusTotal > 0)
                <div class="an-donut-wrap">
                    <div class="an-donut"><canvas id="anSubmissionDonut" role="img" aria-label="Submission status"></canvas>
                        <div class="an-donut-center"><b>{{ $statusTotal }}</b><span>required</span></div></div>
                    <div class="an-legend">
                        @foreach($statusRows as $row)
                            <div class="an-legend-row"><i style="background:{{ $row[2] }}"></i>{{ $row[0] }}<span class="n">{{ $row[1] }}</span><span class="p">{{ round($row[1] / $statusTotal * 100) }}%</span></div>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="an-empty">No submission requirements for this term.</div>
            @endif
        </div>
        <div class="an-card">
            <div class="an-card-title">Course filing status</div>
            <div class="an-card-sub">Per-course files and the Secretary's check</div>
            @if($filingTotal > 0)
                <div class="an-donut-wrap">
                    <div class="an-donut"><canvas id="anFilingDonut" role="img" aria-label="Course filing status"></canvas>
                        <div class="an-donut-center"><b>{{ $filingTotal }}</b><span>course files</span></div></div>
                    <div class="an-legend">
                        @foreach($filingRows as $row)
                            <div class="an-legend-row"><i style="background:{{ $row[2] }}"></i>{{ $row[0] }}<span class="n">{{ $row[1] }}</span><span class="p">{{ round($row[1] / $filingTotal * 100) }}%</span></div>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="an-empty">No per-course requirements for this term.</div>
            @endif
        </div>
        <div class="an-card">
            <div class="an-card-title">Compliance by requirement type</div>
            <div class="an-card-sub">Share of required files submitted</div>
            @if($typeRows->isNotEmpty())
                <div class="an-plot" style="height:{{ max(160, 44 * $typeRows->count() + 40) }}px"><canvas id="anTypeBars" role="img" aria-label="Compliance by requirement type"></canvas></div>
            @else
                <div class="an-empty">No submission requirements for this term.</div>
            @endif
        </div>
    </div>

    {{-- Assessment quality --}}
    <div class="an-section">Assessment coverage</div>
    <div class="an-section-sub">Items in finalized exams by Bloom's level, against each course's Table of Specifications target.</div>
    <div class="an-card" style="margin-bottom:16px;">
        <div class="an-card-title">Bloom's Taxonomy — actual vs. TOS target</div>
        <div class="an-card-sub">{{ $coverage['exams_analyzed'] }} finalized exam{{ $coverage['exams_analyzed'] == 1 ? '' : 's' }} this term</div>
        @if($bloomHasData)
            <div class="an-series-legend"><span><i class="box" style="background:var(--an-s1)"></i>Actual items</span><span><i class="box" style="background:var(--an-s2)"></i>TOS target</span></div>
            <div class="an-plot"><canvas id="anBloom" role="img" aria-label="Bloom's levels, actual items and TOS target"></canvas></div>
            <details class="an-data"><summary>View data</summary>
                <table><thead><tr><th>Bloom's level</th><th>Actual items</th><th>TOS target</th></tr></thead><tbody>
                    @foreach($coverage['by_level'] as $level => $row)<tr><td>{{ $level }}</td><td>{{ $row['actual'] }}</td><td>{{ $row['target'] }}</td></tr>@endforeach
                </tbody></table>
            </details>
        @else
            <div class="an-empty">No finalized exams with a TOS target for this term yet.</div>
        @endif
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
    var withLabel = function (fn) { return Object.assign({}, tooltip, { callbacks: { label: fn } }); };
    var axes = function (opts) {
        opts = opts || {};
        return {
            x: Object.assign({ grid: { display: false }, border: { color: c('axis') }, ticks: { color: c('ink-2') } }, opts.x),
            y: Object.assign({ beginAtZero: true, grid: { color: c('grid') }, border: { display: false }, ticks: { precision: 0, color: c('ink-2') } }, opts.y)
        };
    };
    // A thin vertical guide under the pointer on the line charts.
    var crosshair = { id: 'anCrosshair', afterDraw: function (chart) {
        var active = chart.tooltip && chart.tooltip.getActiveElements();
        if (!active || !active.length) return;
        var x = active[0].element.x, ctx = chart.ctx, area = chart.chartArea;
        ctx.save(); ctx.strokeStyle = c('axis'); ctx.lineWidth = 1;
        ctx.beginPath(); ctx.moveTo(x, area.top); ctx.lineTo(x, area.bottom); ctx.stroke(); ctx.restore();
    } };
    var line = function (id, labels, series) {
        var el = document.getElementById(id); if (!el) return;
        new Chart(el, {
            type: 'line',
            data: { labels: labels, datasets: series.map(function (s) {
                return { label: s.label, data: s.data, borderColor: s.color, backgroundColor: s.color, borderWidth: 2, tension: 0.3,
                         pointRadius: 4, pointHoverRadius: 6, pointBackgroundColor: s.color, pointBorderColor: c('surface'), pointBorderWidth: 2 };
            }) },
            options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
                       plugins: { legend: { display: false }, tooltip: tooltip }, scales: axes() },
            plugins: [crosshair]
        });
    };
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

    var t = data.trends;
    line('anSubmissionTrend', t.months, [
        { label: 'On time', data: t.submitted_on_time, color: c('s1') },
        { label: 'Late', data: t.submitted_late, color: c('s2') }
    ]);
    line('anExamTrend', t.months, [
        { label: 'Created', data: t.exams_created, color: c('s1') },
        { label: 'Finalized', data: t.exams_finalized, color: c('s2') }
    ]);

    donut('anSubmissionDonut', ['On time', 'Late', 'Not yet submitted'], data.status, [c('good'), c('warn'), c('critical')]);
    donut('anFilingDonut', ['Validated', 'Waiting for check', 'Returned', 'Not yet submitted'], data.filing, [c('good'), c('warn'), c('serious'), c('none')]);

    var types = data.types;
    var typeEl = document.getElementById('anTypeBars');
    if (typeEl) {
        new Chart(typeEl, {
            type: 'bar',
            data: { labels: types.map(function (r) { return r.label; }), datasets: [{ label: 'Submitted', data: types.map(function (r) { return r.rate; }),
                    backgroundColor: c('s1'), borderRadius: 4, borderSkipped: 'start', barThickness: 18 }] },
            options: { indexAxis: 'y', maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: withLabel(function (ctx) { var r = types[ctx.dataIndex]; return ' ' + r.rate + '% (' + r.submitted + ' of ' + r.expected + ' files)'; }) },
                scales: axes({
                    x: { min: 0, max: 100, grid: { color: c('grid'), display: true }, border: { display: false }, ticks: { callback: function (v) { return v + '%'; }, color: c('ink-2') } },
                    y: { grid: { display: false }, border: { color: c('axis') }, ticks: { color: c('ink') } }
                }) }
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
            data: { labels: levels, datasets: [bar('Actual items', 'actual', c('s1')), bar('TOS target', 'target', c('s2'))] },
            options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false }, plugins: { legend: { display: false }, tooltip: tooltip }, scales: axes() }
        });
    }
})();
</script>
