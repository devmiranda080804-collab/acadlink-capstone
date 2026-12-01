{{-- Analytics shared by the Dean, Program Head and Faculty pages, shown as charts: are the
     required files in, who still owes them, are course files checked, and are the exams ready
     and following their TOS. Every number comes from the selected term's records (Submissions
     and Deadline, Course Filing, Exam Builder / TOS).
     Params: $compliance, $coverage, $trends, $filing, $activity, $scope ('institution' | 'program' | 'own') --}}
@php
    $scope = $scope ?? 'institution';
    $own = $scope === 'own';
    $pct = fn ($n, $of) => $of > 0 ? round($n / $of * 100) : 0;
    $st = $compliance['status'] ?? ['on_time' => 0, 'late' => 0, 'missing' => 0];
    $fs = $filing['status'];
    $examTotal = $trends['exam_total'] ?? 0;
    $examFinal = $trends['exam_finalized_total'] ?? 0;

    $rings = [
        ['Required Files Submitted', $compliance['total_submitted'], $compliance['total_expected'], 'files submitted'],
        ['Exams Ready to Print', $examFinal, $examTotal, 'exams finalized'],
        ['Courses with Complete Files', $filing['courses_filed'], $filing['courses'], 'courses checked'],
    ];
    $statusRows = [['Submitted on time', $st['on_time'], 'good'], ['Submitted late', $st['late'], 'warn'], ['Not yet submitted', $st['missing'], 'critical']];
    $filingRows = [['Checked and validated', $fs['validated'], 'good'], ['Waiting to be checked', $fs['pending'], 'warn'], ['Returned for changes', $fs['returned'], 'serious'], ['Not yet submitted', $fs['missing'], 'none']];

    // Who still owes files: per faculty member (Dean, Program Head) or per requirement (faculty).
    $outstanding = collect($compliance['outstanding']);
    $missingBars = $own
        ? $outstanding->groupBy('requirement')->map(fn ($g, $req) => ['label' => $req, 'value' => $g->count()])->values()
        : collect($activity['faculty'])->where('files_missing', '>', 0)->map(fn ($r) => ['label' => $r['faculty'], 'value' => $r['files_missing']])->values();
    $missingBars = $missingBars->sortByDesc('value')->values();
    $examBars = collect($activity['faculty'])->where('courses', '>', 0)
        ->map(fn ($r) => ['label' => $r['faculty'], 'ready' => $r['exams_finalized'], 'draft' => max(0, $r['exams_created'] - $r['exams_finalized'])])
        ->sortByDesc(fn ($r) => $r['ready'] + $r['draft'])->values();

    $bloomHasData = collect($coverage['by_level'])->sum(fn ($r) => $r['actual'] + $r['target']) > 0;
    $chartData = [
        'status'  => array_column($statusRows, 1), 'statusLabels' => array_column($statusRows, 0), 'statusTones' => array_column($statusRows, 2),
        'filing'  => array_column($filingRows, 1), 'filingLabels' => array_column($filingRows, 0), 'filingTones' => array_column($filingRows, 2),
        'missing' => $missingBars, 'exams' => $examBars, 'bloom' => $coverage['by_level'],
    ];
    $barHeight = fn ($n) => max(140, 30 * $n + 50);
@endphp

<style>
    .an { --an-surface: #ffffff; --an-ink: #191919; --an-ink-2: #666666; --an-grid: #e7e7e7; --an-axis: #c2c2c2; --an-track: #eef1f6;
          --an-s1: #257de0; --an-s2: #f47230; --an-good: #0aac23; --an-warn: #fbb315; --an-serious: #f18a59; --an-critical: #dc3c3d; --an-none: #c2c2c2;
          --an-navy: #0f2557; --an-line: #e4e7ee; }
    .an-grid { display: grid; gap: 16px; margin-bottom: 16px; grid-template-columns: repeat(auto-fit, minmax(380px, 1fr)); }
    .an-grid.rings { grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); }
    .an-card { background: var(--an-surface); border: 1px solid var(--an-line); border-radius: 12px; padding: 18px 20px 16px; min-width: 0; display: flex; flex-direction: column; }
    .an-card.full { margin-bottom: 16px; }
    .an-card-title { font-size: 14px; font-weight: 700; color: var(--an-ink); }
    .an-card-sub { font-size: 12px; color: var(--an-ink-2); margin-top: 3px; margin-bottom: 12px; }
    .an-plot { position: relative; height: 230px; }
    .an-scroll { max-height: 340px; overflow-y: auto; }
    .an-empty { flex: 1; display: flex; align-items: center; justify-content: center; text-align: center; min-height: 140px; color: #98a2b3; font-size: 13px; padding: 10px; }

    /* progress rings */
    .an-ring-card { flex-direction: row; align-items: center; gap: 16px; }
    .an-ring { --p: 0; --tone: var(--an-navy); width: 92px; height: 92px; border-radius: 50%; flex-shrink: 0; display: grid; place-items: center;
               background: conic-gradient(var(--tone) calc(var(--p) * 1%), var(--an-track) 0); }
    .an-ring::before { content: ""; grid-area: 1 / 1; width: 70px; height: 70px; border-radius: 50%; background: var(--an-surface); }
    .an-ring b { grid-area: 1 / 1; font-size: 20px; font-weight: 800; color: var(--an-ink); z-index: 1; }
    .an-ring-label { font-size: 13.5px; font-weight: 700; color: var(--an-ink); }
    .an-ring-sub { font-size: 12px; color: var(--an-ink-2); margin-top: 4px; }
    .an-ring-sub strong { color: var(--an-ink); font-size: 15px; }

    /* donuts */
    .an-donut-wrap { display: flex; align-items: center; gap: 18px; flex-wrap: wrap; flex: 1; }
    .an-donut { position: relative; width: 180px; height: 180px; flex-shrink: 0; margin: 0 auto; }
    .an-donut-center { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; pointer-events: none; }
    .an-donut-center b { font-size: 26px; font-weight: 800; color: var(--an-ink); line-height: 1; }
    .an-donut-center span { font-size: 11px; color: var(--an-ink-2); margin-top: 3px; }
    .an-legend { flex: 1; min-width: 160px; display: flex; flex-direction: column; gap: 9px; }
    .an-legend-row { display: flex; align-items: center; gap: 8px; font-size: 12.5px; color: var(--an-ink); }
    .an-legend-row i { width: 10px; height: 10px; border-radius: 3px; flex-shrink: 0; }
    .an-legend-row .n { margin-left: auto; font-weight: 700; }

    .an-series-legend { display: flex; gap: 16px; flex-wrap: wrap; font-size: 12px; color: var(--an-ink-2); margin-bottom: 8px; }
    .an-series-legend span { display: inline-flex; align-items: center; gap: 6px; }
    .an-series-legend i { width: 10px; height: 10px; border-radius: 3px; }

    .an-data { margin-top: 10px; font-size: 12px; color: var(--an-ink-2); }
    .an-data summary { cursor: pointer; font-weight: 600; color: var(--an-navy); }
    .an-data table { width: 100%; border-collapse: collapse; margin-top: 8px; }
    .an-data th, .an-data td { text-align: left; padding: 6px; border-bottom: 1px solid #f1f3f8; vertical-align: top; }
    .an-data .late { color: #b91c1c; font-weight: 700; }
    @media (max-width: 560px) { .an-grid { grid-template-columns: 1fr; } }
</style>

<div class="an">
    {{-- Progress at a glance --}}
    <div class="an-grid rings">
        @foreach($rings as [$label, $n, $of, $unit])
            <div class="an-card an-ring-card">
                <div class="an-ring" style="--p: {{ $pct($n, $of) }}" role="img" aria-label="{{ $label }}: {{ $pct($n, $of) }}%"><b>{{ $pct($n, $of) }}%</b></div>
                <div>
                    <div class="an-ring-label">{{ $label }}</div>
                    <div class="an-ring-sub"><strong>{{ $n }}</strong> of {{ $of }} {{ $unit }}</div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Where the files stand --}}
    <div class="an-grid">
        <div class="an-card">
            <div class="an-card-title">Status of Required Files</div>
            <div class="an-card-sub">Files {{ $own ? 'you' : 'faculty' }} must send in Submissions and Deadline</div>
            @if(array_sum(array_column($statusRows, 1)) > 0)
                <div class="an-donut-wrap">
                    <div class="an-donut"><canvas id="anStatus" role="img" aria-label="Status of required files"></canvas>
                        <div class="an-donut-center"><b>{{ array_sum(array_column($statusRows, 1)) }}</b><span>files</span></div></div>
                    <div class="an-legend">
                        @foreach($statusRows as $row)
                            <div class="an-legend-row"><i style="background:var(--an-{{ $row[2] }})"></i>{{ $row[0] }}<span class="n">{{ $row[1] }}</span></div>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="an-empty">No required files for this term yet.</div>
            @endif
        </div>
        <div class="an-card">
            <div class="an-card-title">Course Files Checked by the Secretary</div>
            <div class="an-card-sub">Files sent for each course, as checked in Course Filing</div>
            @if(array_sum(array_column($filingRows, 1)) > 0)
                <div class="an-donut-wrap">
                    <div class="an-donut"><canvas id="anFiling" role="img" aria-label="Course files checked by the Secretary"></canvas>
                        <div class="an-donut-center"><b>{{ array_sum(array_column($filingRows, 1)) }}</b><span>course files</span></div></div>
                    <div class="an-legend">
                        @foreach($filingRows as $row)
                            <div class="an-legend-row"><i style="background:var(--an-{{ $row[2] }})"></i>{{ $row[0] }}<span class="n">{{ $row[1] }}</span></div>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="an-empty">No course files required this term.</div>
            @endif
        </div>
    </div>

    {{-- Who to follow up, and exam readiness --}}
    <div class="an-grid">
        <div class="an-card">
            <div class="an-card-title">{{ $own ? 'Your Files Not Yet Submitted' : 'Files Not Yet Submitted per Faculty' }}</div>
            <div class="an-card-sub">{{ $own ? 'Per requirement' : 'Who to follow up, most files first' }}</div>
            @if($missingBars->isNotEmpty())
                <div class="an-scroll"><div class="an-plot" style="height:{{ $barHeight($missingBars->count()) }}px"><canvas id="anMissing" role="img" aria-label="Files not yet submitted"></canvas></div></div>
                <details class="an-data"><summary>View list ({{ $outstanding->count() }})</summary>
                    <table><thead><tr>@unless($own)<th>Faculty</th>@endunless<th>Course</th><th>Required file</th><th>Deadline</th></tr></thead><tbody>
                        @foreach($outstanding->sortByDesc('is_overdue') as $row)
                            <tr>@unless($own)<td>{{ $row['faculty'] }}</td>@endunless<td>{{ $row['course'] ?? '—' }}</td><td>{{ $row['requirement'] }}</td>
                                <td class="{{ $row['is_overdue'] ? 'late' : '' }}">{{ $row['deadline'] }}{{ $row['is_overdue'] ? ' · Overdue' : '' }}</td></tr>
                        @endforeach
                    </tbody></table>
                </details>
            @elseif($compliance['total_expected'] === 0)
                <div class="an-empty">No required files for this term yet.</div>
            @else
                <div class="an-empty">{{ $own ? 'You have submitted every required file.' : 'Every required file has been submitted.' }} 🎉</div>
            @endif
        </div>
        @if($own)
            <div class="an-card">
                <div class="an-card-title">Exam Questions by Bloom's Level</div>
                <div class="an-card-sub">Questions in your finalized exams vs. what the TOS planned</div>
                @include('partials.analytics.bloom', ['hasData' => $bloomHasData, 'byLevel' => $coverage['by_level']])
            </div>
        @else
            <div class="an-card">
                <div class="an-card-title">Exams per Faculty</div>
                <div class="an-card-sub">Exams ready to print vs. not yet finalized</div>
                @if($examBars->sum(fn ($r) => $r['ready'] + $r['draft']) > 0)
                    <div class="an-series-legend"><span><i style="background:var(--an-good)"></i>Ready to print</span><span><i style="background:var(--an-none)"></i>Not yet finalized</span></div>
                    <div class="an-scroll"><div class="an-plot" style="height:{{ $barHeight($examBars->count()) }}px"><canvas id="anExams" role="img" aria-label="Exams per faculty"></canvas></div></div>
                @else
                    <div class="an-empty">No exams built this term yet.</div>
                @endif
            </div>
        @endif
    </div>

    @unless($own)
        <div class="an-card full">
            <div class="an-card-title">Exam Questions by Bloom's Level</div>
            <div class="an-card-sub">Questions in finalized exams vs. what the TOS planned — bars of about the same height mean the exams follow the TOS</div>
            @include('partials.analytics.bloom', ['hasData' => $bloomHasData, 'byLevel' => $coverage['by_level']])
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
    var short = function (t) { return t.length > 26 ? t.slice(0, 25) + '…' : t; };

    var donut = function (id, labels, values, tones) {
        var el = document.getElementById(id); if (!el) return;
        new Chart(el, {
            type: 'doughnut',
            data: { labels: labels, datasets: [{ data: values, backgroundColor: tones.map(c), borderColor: c('surface'), borderWidth: 2, hoverOffset: 4 }] },
            options: { maintainAspectRatio: false, cutout: '64%', plugins: { legend: { display: false }, tooltip: Object.assign({}, tooltip, { callbacks: { label: function (ctx) {
                var total = ctx.dataset.data.reduce(function (a, b) { return a + b; }, 0);
                return ' ' + ctx.label + ': ' + ctx.parsed + ' (' + (total ? Math.round(ctx.parsed / total * 100) : 0) + '%)';
            } } }) } }
        });
    };
    donut('anStatus', data.statusLabels, data.status, data.statusTones);
    donut('anFiling', data.filingLabels, data.filing, data.filingTones);

    var hbar = function (id, labels, datasets, stacked) {
        var el = document.getElementById(id); if (!el) return;
        new Chart(el, {
            type: 'bar',
            data: { labels: labels.map(short), datasets: datasets },
            options: { indexAxis: 'y', maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
                plugins: { legend: { display: false }, tooltip: Object.assign({}, tooltip, { callbacks: { title: function (items) { return labels[items[0].dataIndex]; } } }) },
                scales: { x: { stacked: !!stacked, beginAtZero: true, grid: { color: c('grid') }, border: { display: false }, ticks: { precision: 0 } },
                          y: { stacked: !!stacked, grid: { display: false }, border: { color: c('axis') }, ticks: { color: c('ink') } } } }
        });
    };
    var barStyle = { borderRadius: 4, borderSkipped: 'start', barThickness: 16, borderColor: c('surface'), borderWidth: { right: 2 } };
    hbar('anMissing', data.missing.map(function (r) { return r.label; }),
        [Object.assign({ label: 'Not yet submitted', data: data.missing.map(function (r) { return r.value; }), backgroundColor: c('critical') }, barStyle)]);
    hbar('anExams', data.exams.map(function (r) { return r.label; }), [
        Object.assign({ label: 'Ready to print', data: data.exams.map(function (r) { return r.ready; }), backgroundColor: c('good') }, barStyle),
        Object.assign({ label: 'Not yet finalized', data: data.exams.map(function (r) { return r.draft; }), backgroundColor: c('none') }, barStyle)
    ], true);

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
