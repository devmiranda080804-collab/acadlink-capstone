<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submission Tracking – CBMA System</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background-color: #f0f0f0; display: flex; height: 100vh; overflow: hidden; }
        .sidebar { width: 210px; background-color: #0f2557; display: flex; flex-direction: column; flex-shrink: 0; overflow-y: auto; }
        .sidebar-logo { display: flex; flex-direction: column; align-items: center; padding: 22px 16px 16px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-logo img { width: 72px; height: 72px; border-radius: 50%; object-fit: contain; background: #1b3d7a; }
        .sidebar-logo .brand { color: #fff; font-size: 15px; font-weight: 700; margin-top: 8px; }
        .sidebar-logo .brand-sub { color: #a0b4d6; font-size: 10px; margin-top: 2px; }
        .nav-list { list-style: none; padding: 10px 0; flex: 1; }
        .nav-list li a { display: flex; align-items: center; gap: 11px; padding: 11px 20px; color: #c8d6ec; text-decoration: none; font-size: 13px; transition: background 0.15s, color 0.15s; }
        .nav-list li a:hover { background-color: rgba(255,255,255,0.08); color: #fff; }
        .nav-list li.active a { background-color: rgba(255,255,255,0.08); color: #fff; border-left: 3px solid #fff; }
        .nav-list li a svg { width: 18px; height: 18px; flex-shrink: 0; opacity: 0.85; }
        .nav-badge { display: inline-flex; align-items: center; justify-content: center; min-width: 16px; height: 16px; padding: 0 4px; margin-left: auto; background: #ef4444; color: #fff; font-size: 10px; font-weight: 700; border-radius: 999px; }
        .sidebar-logout { padding: 12px 0; border-top: 1px solid rgba(255,255,255,0.1); }
        .sidebar-logout a { display: flex; align-items: center; gap: 11px; padding: 11px 20px; color: #c8d6ec; text-decoration: none; font-size: 13px; transition: background 0.15s; }
        .sidebar-logout a:hover { background-color: rgba(255,255,255,0.08); color: #fff; }

        .main { flex: 1; display: flex; flex-direction: column; overflow: hidden; background-color: #f5f6fa; }
        .topnav { background: #fff; border-bottom: 1px solid #e0e0e0; padding: 0 24px; height: 52px; display: flex; align-items: center; justify-content: space-between; flex-shrink: 0; }
        .topnav .label { font-size: 12px; color: #666; }
        .topnav-right { display: flex; align-items: center; gap: 12px; }
        .role-badge { background-color: #0f2557; color: #fff; font-size: 12px; font-weight: 600; padding: 5px 16px; border-radius: 20px; }
        .user-info { display: flex; align-items: center; gap: 8px; }
        .user-text { text-align: right; }
        .user-name { font-size: 12px; font-weight: 600; color: #222; }
        .user-email { font-size: 10px; color: #888; }
        .user-avatar { width: 34px; height: 34px; border-radius: 50%; background-color: #0f2557; color: #fff; font-size: 12px; font-weight: 700; display: flex; align-items: center; justify-content: center; }

        .content { flex: 1; overflow-y: auto; padding: 24px 28px 28px; }
        .page-title { font-size: 20px; font-weight: 700; color: #1a1a2e; margin-bottom: 3px; }
        .page-sub { font-size: 11.5px; color: #888; margin-bottom: 20px; }

        .filters-row { display: flex; gap: 10px; margin-bottom: 18px; }
        .filter-select { height: 36px; padding: 0 32px 0 12px; border: 1px solid #ccc; border-radius: 6px; font-size: 12.5px; color: #333; background: #fff; outline: none; appearance: none; -webkit-appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='10' viewBox='0 0 10 10'%3E%3Cpath fill='%23666' d='M5 7L0 2h10z'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 12px center; cursor: pointer; min-width: 150px; }
        .filter-select:focus { border-color: #0f2557; }

        .filing-panel { background: #fff; border: 1px solid #e4e4e4; border-radius: 10px; overflow: hidden; }
        .filing-table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
        .filing-table thead tr { background: #fafafa; border-bottom: 1px solid #eee; }
        .filing-table th { padding: 12px 16px; text-align: left; font-size: 11.5px; font-weight: 700; color: #666; }

        .summary-row { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 12px; margin-bottom: 18px; }
        .summary-card { background: #fff; border: 1px solid #e4e4e4; border-radius: 10px; padding: 14px 16px; display: flex; align-items: center; gap: 12px; cursor: pointer; text-align: left; font: inherit; transition: border-color .15s, box-shadow .15s; }
        .summary-card:hover { border-color: #c7d2e8; box-shadow: 0 3px 10px rgba(15,37,87,.07); }
        .summary-card.active { border-color: #0f2557; box-shadow: 0 0 0 1px #0f2557 inset; }
        .summary-icon { width: 36px; height: 36px; border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .summary-icon svg { width: 17px; height: 17px; }
        .summary-num { font-size: 20px; font-weight: 700; color: #1a1a2e; line-height: 1.1; }
        .summary-label { font-size: 11px; color: #777; margin-top: 2px; }
        @media (max-width: 1100px) { .summary-row { grid-template-columns: repeat(3, minmax(0, 1fr)); } }

        .filters-row { display: flex; gap: 10px; margin-bottom: 14px; flex-wrap: wrap; align-items: center; }
        .filter-select { height: 36px; padding: 0 32px 0 12px; border: 1px solid #ccc; border-radius: 6px; font-size: 12.5px; color: #333; background: #fff; outline: none; appearance: none; -webkit-appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='10' viewBox='0 0 10 10'%3E%3Cpath fill='%23666' d='M5 7L0 2h10z'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 12px center; cursor: pointer; min-width: 150px; }
        .search-input { height: 36px; padding: 0 12px; border: 1px solid #ccc; border-radius: 6px; font-size: 12.5px; min-width: 240px; flex: 1; max-width: 360px; outline: none; }
        .search-input:focus, .filter-select:focus { border-color: #0f2557; }

        .track-panel { background: #fff; border: 1px solid #e4e4e4; border-radius: 10px; overflow-x: auto; }
        .track-table { width: 100%; border-collapse: collapse; font-size: 12.5px; min-width: 900px; }
        .track-table thead tr { background: #fafafa; border-bottom: 1px solid #eee; }
        .track-table th { padding: 12px 14px; text-align: left; font-size: 11.5px; font-weight: 700; color: #666; white-space: nowrap; }
        .track-table td { padding: 12px 14px; border-bottom: 1px solid #f5f5f5; color: #333; vertical-align: middle; }
        .track-table tbody tr:last-child td { border-bottom: none; }
        .track-table tbody tr:hover { background: #fafbff; }
        .track-table td.empty-row { text-align: center; color: #999; padding: 40px 16px; }
        .doc-title { font-weight: 700; color: #1a1a2e; display: flex; align-items: center; gap: 8px; }
        .doc-title a { color: inherit; text-decoration: none; }
        .doc-title a:hover { text-decoration: underline; }
        .doc-meta { font-size: 11px; color: #888; margin-top: 3px; }
        .ver-tag { display: inline-block; font-size: 10.5px; font-weight: 700; padding: 2px 8px; border-radius: 10px; background: #f0f4ff; color: #0f2557; }
        .pill { display: inline-flex; align-items: center; gap: 5px; font-size: 11px; font-weight: 700; padding: 3px 10px; border-radius: 999px; white-space: nowrap; }
        .pill.good { background: #d1fae5; color: #047857; }
        .pill.wait { background: #fef3c7; color: #b45309; }
        .pill.bad { background: #fee2e2; color: #b91c1c; }
        .pill.info { background: #e0ecff; color: #1d4ed8; }
        .pill.muted { background: #f3f4f6; color: #6b7280; }
        .sub-when { font-size: 10.5px; color: #999; margin-top: 3px; }
        .prog-tags { display: flex; gap: 4px; flex-wrap: wrap; }
        .prog-tag { font-size: 10px; font-weight: 600; padding: 2px 7px; border-radius: 10px; background: #f0f4ff; color: #0f2557; }
        .none { color: #bbb; }
        .reach { display: flex; align-items: center; gap: 8px; }
        .reach-track { width: 60px; height: 6px; background: #eee; border-radius: 3px; overflow: hidden; }
        .reach-fill { height: 100%; background: #059669; border-radius: 3px; }
        .reach-text { font-size: 11px; color: #666; font-weight: 600; white-space: nowrap; }
        .btn-track { display: inline-flex; align-items: center; gap: 6px; background: #0f2557; color: #fff; border: none; font-size: 11.5px; font-weight: 600; padding: 7px 13px; border-radius: 6px; cursor: pointer; white-space: nowrap; }
        .btn-track:hover { background: #1b3d7a; }
        .btn-track svg { width: 13px; height: 13px; }

        /* Tracker modal */
        .st-overlay { display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.5); z-index: 900; align-items: center; justify-content: center; padding: 20px; }
        .st-overlay.open { display: flex; }
        .st-modal { background: #fff; border-radius: 12px; width: 560px; max-width: 100%; max-height: 92vh; display: flex; flex-direction: column; box-shadow: 0 20px 50px rgba(0,0,0,0.25); overflow: hidden; }
        .st-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; padding: 18px 22px; border-bottom: 1px solid #eee; }
        .st-title { font-size: 16px; font-weight: 700; color: #1a1a2e; }
        .st-sub { font-size: 12px; color: #777; margin-top: 3px; }
        .st-close { background: none; border: none; font-size: 22px; line-height: 1; color: #999; cursor: pointer; padding: 2px 6px; border-radius: 6px; }
        .st-close:hover { background: #f3f4f6; color: #333; }
        .st-body { overflow-y: auto; padding: 18px 22px 20px; }
        .steps { list-style: none; position: relative; }
        .step { position: relative; padding: 0 0 18px 34px; }
        .step:last-child { padding-bottom: 0; }
        .step::before { content: ''; position: absolute; left: 10px; top: 22px; bottom: -2px; width: 2px; background: #e5e7eb; }
        .step:last-child::before { display: none; }
        .step-dot { position: absolute; left: 0; top: 0; width: 22px; height: 22px; border-radius: 50%; display: flex; align-items: center; justify-content: center; background: #e5e7eb; color: #fff; }
        .step-dot svg { width: 12px; height: 12px; }
        .step.done .step-dot { background: #059669; }
        .step.current .step-dot { background: #f59e0b; }
        .step.returned .step-dot { background: #dc2626; }
        .step.skipped .step-dot { background: #9ca3af; }
        .step-label { font-size: 13px; font-weight: 700; color: #1a1a2e; padding-top: 2px; }
        .step.current .step-label { color: #b45309; }
        .step.returned .step-label { color: #b91c1c; }
        .step-meta { font-size: 11.5px; color: #888; margin-top: 2px; }
        .step-note { font-size: 12px; color: #7f1d1d; background: #fef2f2; border-left: 3px solid #ef4444; border-radius: 4px; padding: 6px 9px; margin-top: 6px; white-space: pre-wrap; word-break: break-word; }
        .st-foot { padding: 12px 22px; border-top: 1px solid #eee; background: #fafafa; display: flex; justify-content: space-between; align-items: center; gap: 10px; font-size: 11.5px; color: #777; }
        .st-foot a { color: #1f4fbf; font-weight: 600; text-decoration: none; }
        .st-foot a:hover { text-decoration: underline; }
    </style>
</head>
<body>

    @include('partials.sidebar')

    <div class="main">
        <div class="topnav">
            <div class="topnav-right" style="margin-left:auto;">
                @include('partials.topnav-user')
            </div>
        </div>

        <div class="content">
            <div class="page-title">Submission Tracking</div>
            <div class="page-sub">Every template you sent to the Dean and where it is now: waiting, returned, approved, sent to programs, and opened by faculty. Click Track to see each step.</div>

            @php
                $stageIcons = [
                    'waiting'  => ['#fef3c7', '#b45309', '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>'],
                    'returned' => ['#fee2e2', '#b91c1c', '<polyline points="9 14 4 9 9 4"/><path d="M20 20v-7a4 4 0 00-4-4H4"/>'],
                    'approved' => ['#d1fae5', '#047857', '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>'],
                    'sent'     => ['#e0ecff', '#1d4ed8', '<line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>'],
                    'replaced' => ['#f3f4f6', '#6b7280', '<polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/>'],
                ];
                $stageTone = ['waiting' => 'wait', 'returned' => 'bad', 'approved' => 'good', 'sent' => 'info', 'replaced' => 'muted'];
            @endphp

            <div class="summary-row">
                @foreach($stages as $key => $label)
                    <button type="button" class="summary-card" data-stage="{{ $key }}" onclick="pickStage('{{ $key }}')" aria-pressed="false">
                        <div class="summary-icon" style="background:{{ $stageIcons[$key][0] }};color:{{ $stageIcons[$key][1] }};"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">{!! $stageIcons[$key][2] !!}</svg></div>
                        <div><div class="summary-num">{{ $counts[$key] }}</div><div class="summary-label">{{ $label }}</div></div>
                    </button>
                @endforeach
            </div>

            @include('partials.term-filter', ['term' => $term, 'count' => $rows->count()])

            <div class="filters-row">
                <input type="search" id="st-search" class="search-input" placeholder="Search by template title..." oninput="applyFilters()" aria-label="Search templates">
                <select id="st-stage" class="filter-select" onchange="applyFilters()" aria-label="Status">
                    <option value="">All statuses</option>
                    @foreach($stages as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
                <select id="st-who" class="filter-select" onchange="applyFilters()" aria-label="Submitted by">
                    <option value="">Submitted by anyone</option>
                    <option value="mine">Submitted by me</option>
                </select>
            </div>

            <div class="track-panel">
                <table class="track-table">
                    <thead>
                        <tr>
                            <th>Template</th>
                            <th>Version</th>
                            <th>Sent to the Dean</th>
                            <th>Dean's Decision</th>
                            <th>Sent to Programs</th>
                            <th>Opened by Faculty</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $row)
                            <tr class="st-row" data-stage="{{ $row['stage'] }}" data-mine="{{ $row['mine'] ? 1 : 0 }}" data-title="{{ mb_strtolower($row['title']) }}">
                                <td>
                                    <div class="doc-title"><span aria-hidden="true">{{ $row['icon'] }}</span>
                                        @if($row['viewUrl'])<a href="{{ $row['viewUrl'] }}" target="_blank" rel="noopener">{{ $row['title'] }}</a>@else{{ $row['title'] }}@endif
                                    </div>
                                    <div class="doc-meta">{{ $row['type'] }}</div>
                                </td>
                                <td><span class="ver-tag">v{{ $row['version'] }}</span></td>
                                <td>{{ $row['submitted'] ?? '—' }}<div class="sub-when">by {{ $row['by'] ?? 'Secretary' }}</div></td>
                                <td>
                                    <span class="pill {{ $row['dean']['tone'] }}">{{ $row['dean']['label'] }}</span>
                                    @if($row['dean']['detail'])<div class="sub-when">{{ $row['dean']['detail'] }}</div>@endif
                                </td>
                                <td>
                                    @if($row['programs'])
                                        <div class="prog-tags">@foreach($row['programs'] as $p)<span class="prog-tag">{{ $p }}</span>@endforeach</div>
                                    @else
                                        <span class="none">Not yet</span>
                                    @endif
                                </td>
                                <td>
                                    @if($row['opened'])
                                        <div class="reach">
                                            <div class="reach-track"><div class="reach-fill" style="width:{{ $row['opened']['of'] ? round($row['opened']['count'] / $row['opened']['of'] * 100) : 0 }}%"></div></div>
                                            <span class="reach-text">{{ $row['opened']['count'] }} of {{ $row['opened']['of'] }}</span>
                                        </div>
                                    @else
                                        <span class="none">—</span>
                                    @endif
                                </td>
                                <td><span class="pill {{ $stageTone[$row['stage']] }}">{{ $row['stageLabel'] }}</span></td>
                                <td>
                                    <button type="button" class="btn-track" onclick="openTrack({{ $row['id'] }})">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                        Track
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="empty-row">No templates sent to the Dean for this term yet.</td></tr>
                        @endforelse
                        @if($rows->isNotEmpty())
                            <tr id="st-no-match" style="display:none;"><td colspan="8" class="empty-row">No templates match these filters.</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="st-overlay" id="st-overlay" role="dialog" aria-modal="true" aria-labelledby="st-title" onclick="if (event.target === this) closeTrack()">
        <div class="st-modal">
            <div class="st-head">
                <div>
                    <div class="st-title" id="st-title"></div>
                    <div class="st-sub" id="st-sub"></div>
                </div>
                <button type="button" class="st-close" onclick="closeTrack()" aria-label="Close">&times;</button>
            </div>
            <div class="st-body"><ol class="steps" id="st-steps"></ol></div>
            <div class="st-foot"><span id="st-status"></span><a id="st-view" href="#" target="_blank" rel="noopener">View file</a></div>
        </div>
    </div>

    <script>
        var ST_ROWS = @json($rows->keyBy('id'));
        var ST_ICONS = {
            done: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>',
            current: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><circle cx="12" cy="12" r="3"/></svg>',
            returned: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="9 14 4 9 9 4"/><path d="M20 20v-7a4 4 0 00-4-4H4"/></svg>',
            skipped: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><line x1="5" y1="12" x2="19" y2="12"/></svg>'
        };
        function stEsc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }

        function openTrack(id) {
            var r = ST_ROWS[id]; if (!r) return;
            document.getElementById('st-title').textContent = r.title;
            document.getElementById('st-sub').textContent = r.type + ' · Version ' + r.version;
            document.getElementById('st-status').textContent = 'Now: ' + r.stageLabel;
            var view = document.getElementById('st-view');
            view.style.display = r.viewUrl ? '' : 'none';
            if (r.viewUrl) view.href = r.viewUrl;
            document.getElementById('st-steps').innerHTML = r.steps.map(function (s) {
                var meta = [s.when, s.by ? (s.when ? 'by ' : '') + s.by : null].filter(Boolean).join(' · ');
                return '<li class="step ' + s.state + '"><span class="step-dot">' + (ST_ICONS[s.state] || '') + '</span>'
                    + '<div class="step-label">' + stEsc(s.label) + '</div>'
                    + (meta ? '<div class="step-meta">' + stEsc(meta) + '</div>' : '')
                    + (s.note ? '<div class="step-note">' + stEsc(s.note) + '</div>' : '') + '</li>';
            }).join('');
            document.getElementById('st-overlay').classList.add('open');
        }
        function closeTrack() { document.getElementById('st-overlay').classList.remove('open'); }
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeTrack(); });

        function pickStage(key) {
            var sel = document.getElementById('st-stage');
            sel.value = sel.value === key ? '' : key;
            applyFilters();
        }
        function applyFilters() {
            var q = document.getElementById('st-search').value.trim().toLowerCase();
            var stage = document.getElementById('st-stage').value;
            var mine = document.getElementById('st-who').value === 'mine';
            var shown = 0;
            document.querySelectorAll('.st-row').forEach(function (tr) {
                var ok = (!q || tr.dataset.title.indexOf(q) !== -1) && (!stage || tr.dataset.stage === stage) && (!mine || tr.dataset.mine === '1');
                tr.style.display = ok ? '' : 'none';
                if (ok) shown++;
            });
            var none = document.getElementById('st-no-match');
            if (none) none.style.display = shown ? 'none' : '';
            document.querySelectorAll('.summary-card').forEach(function (c) {
                var on = c.dataset.stage === stage;
                c.classList.toggle('active', on);
                c.setAttribute('aria-pressed', on ? 'true' : 'false');
            });
        }
    </script>
</body>
</html>
