<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submissions and Deadline – CBMA System</title>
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
        .alert-success { background: #dcfce7; color: #166534; padding: 12px 16px; margin-bottom: 16px; border: 1px solid #bbf7d0; border-radius: 8px; font-size: 13px; }
        .alert-error { background: #fee2e2; color: #b91c1c; padding: 12px 16px; margin-bottom: 16px; border: 1px solid #fca5a5; border-radius: 8px; font-size: 13px; }

        .page-header { display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 20px; }
        .page-title { font-size: 20px; font-weight: 700; color: #1a1a2e; margin-bottom: 3px; }
        .page-sub { font-size: 11.5px; color: #888; }
        .btn-add { display: flex; align-items: center; gap: 6px; background: #0f2557; color: #fff; border: none; border-radius: 6px; font-size: 12.5px; font-weight: 600; padding: 9px 18px; cursor: pointer; white-space: nowrap; }
        .btn-add:hover { background: #1a3a7a; }

        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 16px; margin-bottom: 22px; }
        .stat-card { background: #fff; border: 1px solid #e4e4e4; border-radius: 10px; padding: 18px 20px; display: flex; align-items: center; gap: 14px; }
        .stat-icon { width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .stat-icon svg { width: 22px; height: 22px; }
        .stat-icon.blue { background: #dbeafe; color: #1d4ed8; }
        .stat-icon.red { background: #fee2e2; color: #dc2626; }
        .stat-icon.amber { background: #fef3c7; color: #b45309; }
        .stat-icon.green { background: #d1fae5; color: #059669; }
        .stat-info .stat-value { font-size: 24px; font-weight: 700; color: #1a1a2e; line-height: 1.1; }
        .stat-info .stat-label { font-size: 11.5px; color: #888; margin-top: 2px; }

        .filter-tabs { display: flex; gap: 4px; margin-bottom: 18px; }
        .list-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 18px; }
        .list-toolbar .filter-tabs { margin-bottom: 0; flex-wrap: wrap; }
        .sort-control { display: flex; align-items: center; gap: 6px; font-size: 12px; color: #666; }
        .sort-control select { padding: 6px 10px; border: 1px solid #ddd; border-radius: 6px; font-size: 12px; color: #333; background: #fff; font-family: Arial, sans-serif; cursor: pointer; }
        .priority-badge { display: inline-block; font-size: 9.5px; font-weight: 700; letter-spacing: .3px; text-transform: uppercase; padding: 2px 8px; border-radius: 10px; margin-right: 6px; vertical-align: middle; }
        .priority-urgent { background: #fee2e2; color: #b91c1c; }
        .priority-important { background: #fef3c7; color: #92400e; }
        .priority-standard { background: #f1f2f5; color: #666; }
        .modal-hint { font-size: 10.5px; color: #999; margin-top: 4px; }
        .filter-tab { padding: 7px 16px; font-size: 12px; color: #666; background: #fff; border: 1px solid #e0e0e0; border-radius: 6px; cursor: pointer; user-select: none; }
        .filter-tab:hover { border-color: #0f2557; color: #0f2557; }
        .filter-tab.active { background: #0f2557; color: #fff; border-color: #0f2557; font-weight: 600; }

        .req-card { background: #fff; border: 1px solid #e4e4e4; border-radius: 10px; padding: 18px 20px; margin-bottom: 14px; display: flex; gap: 16px; }
        .req-card.overdue { border-left: 4px solid #ef4444; }
        .req-card.soon { border-left: 4px solid #f59e0b; }
        .req-card.ok { border-left: 4px solid #10b981; }
        .req-type-icon { width: 40px; height: 40px; border-radius: 9px; background: #eef2ff; color: #0f2557; display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 18px; }
        .req-body { flex: 1; min-width: 0; }
        .req-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; margin-bottom: 8px; }
        .req-title { font-size: 14px; font-weight: 700; color: #1a1a2e; margin-bottom: 3px; }
        .req-type { font-size: 11px; color: #888; }
        .req-desc { font-size: 12px; color: #666; margin: 8px 0; line-height: 1.5; }
        .req-deadline-badge { display: inline-flex; align-items: center; gap: 5px; font-size: 11px; font-weight: 700; padding: 5px 12px; border-radius: 14px; white-space: nowrap; }
        .req-deadline-badge svg { width: 11px; height: 11px; }
        .badge-overdue { background: #fee2e2; color: #991b1b; }
        .badge-soon { background: #fef3c7; color: #92400e; }
        .badge-ok { background: #d1fae5; color: #065f46; }

        .req-progress { display: flex; align-items: center; gap: 10px; margin: 12px 0; }
        .progress-track { flex: 1; height: 8px; background: #eee; border-radius: 4px; overflow: hidden; }
        .progress-fill { height: 100%; background: #0f2557; border-radius: 4px; }
        .progress-text { font-size: 11.5px; color: #666; font-weight: 600; white-space: nowrap; }

        .req-actions { display: flex; gap: 8px; margin-top: 10px; }
        .btn-mini { font-size: 11px; font-weight: 600; padding: 5px 12px; border-radius: 5px; cursor: pointer; border: 1px solid; background: #fff; }
        .btn-mini-toggle { color: #0f2557; border-color: #cdd7ec; }
        .btn-mini-toggle:hover { background: #f0f4ff; }
        .btn-mini-edit { color: #0f2557; border-color: #cdd7ec; }
        .btn-mini-edit:hover { background: #f0f4ff; }
        .btn-mini-del { color: #ef4444; border-color: #fca5a5; }
        .btn-mini-del:hover { background: #fee2e2; }

        .submitters-list { display: none; margin-top: 12px; border-top: 1px solid #f0f0f0; padding-top: 12px; }
        .submitters-list.open { display: block; }
        .submitter-row { display: flex; align-items: center; justify-content: space-between; padding: 7px 0; font-size: 12px; }
        .per-instructor { margin-top: 10px; padding-top: 10px; border-top: 1px dashed #e4e7ee; }
        .per-instructor-title { font-size: 11px; font-weight: 800; color: #0f2557; text-transform: uppercase; letter-spacing: .4px; margin-bottom: 2px; }
        .per-instructor-title span { text-transform: none; letter-spacing: 0; font-weight: 500; color: #6b7280; margin-left: 6px; }
        .per-count { font-size: 11px; font-weight: 700; padding: 2px 9px; border-radius: 999px; background: #fef3c7; color: #92400e; white-space: nowrap; }
        .per-count.done { background: #dcfce7; color: #166534; }
        .submitter-name { color: #333; font-weight: 600; }
        .submitter-status { font-size: 10px; font-weight: 700; padding: 3px 9px; border-radius: 10px; }
        .status-submitted { background: #d1fae5; color: #065f46; }
        .status-late { background: #fee2e2; color: #991b1b; }
        .status-pending { background: #f3f4f6; color: #6b7280; }
        .submitter-link { font-size: 11px; color: #1d4ed8; text-decoration: none; font-weight: 600; }
        .submitter-link:hover { text-decoration: underline; }

        .empty-state { text-align: center; padding: 50px 20px; color: #bbb; font-size: 13px; background: #fff; border: 1px solid #e4e4e4; border-radius: 10px; }

        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.45); z-index: 999; align-items: center; justify-content: center; }
        .modal-overlay.open { display: flex; }
        .modal { background: #fff; border-radius: 10px; padding: 24px 26px; width: 460px; max-width: 95vw; box-shadow: 0 8px 32px rgba(0,0,0,0.25); }
        .modal-title { font-size: 15px; font-weight: 700; color: #1a1a2e; margin-bottom: 18px; }
        .modal-field { margin-bottom: 13px; }
        .modal-field label { display: block; font-size: 11.5px; font-weight: 700; color: #333; margin-bottom: 4px; }
        .modal-field input, .modal-field select, .modal-field textarea { width: 100%; padding: 8px 10px; border: 1px solid #ccc; border-radius: 5px; font-size: 12.5px; color: #333; outline: none; font-family: Arial, sans-serif; }
        .modal-field input:focus, .modal-field select:focus, .modal-field textarea:focus { border-color: #0f2557; }
        .modal-field textarea { resize: vertical; min-height: 60px; }
        .modal-field select { appearance: none; -webkit-appearance: none; background: #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='10' viewBox='0 0 10 10'%3E%3Cpath fill='%23666' d='M5 7L0 2h10z'/%3E%3C/svg%3E") no-repeat right 10px center; cursor: pointer; }
        .modal-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .modal-actions { display: flex; gap: 8px; justify-content: flex-end; margin-top: 18px; }
        .btn-cancel { background: #fff; border: 1px solid #ccc; color: #444; font-size: 12.5px; font-weight: 600; padding: 8px 18px; border-radius: 5px; cursor: pointer; }
        .btn-cancel:hover { background: #f5f5f5; }
        .btn-save { background: #0f2557; color: #fff; border: none; font-size: 12.5px; font-weight: 600; padding: 8px 20px; border-radius: 5px; cursor: pointer; }
        .btn-save:hover { background: #1a3a7a; }
        .btn-danger { background: #ef4444; color: #fff; border: none; font-size: 12.5px; font-weight: 600; padding: 8px 20px; border-radius: 5px; cursor: pointer; }
        .btn-danger:hover { background: #dc2626; }
        .delete-warning { display: flex; gap: 10px; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; border-radius: 7px; padding: 10px 12px; font-size: 12px; line-height: 1.5; margin: 14px 0; }
        .delete-warning svg { width: 16px; height: 16px; flex-shrink: 0; margin-top: 1px; }
        .delete-target { font-size: 13px; color: #555; }
        .delete-target strong { color: #1a1a2e; }

        svg { display: inline-block; vertical-align: middle; }
        .file-type-options { display: flex; flex-wrap: wrap; gap: 6px 14px; }
        .file-type-option { display: flex; align-items: center; gap: 6px; font-size: 12.5px; font-weight: 500; cursor: pointer; margin: 0; }
        .file-type-option input { width: auto; margin: 0; }
        .file-type-option span { color: #999; font-size: 11px; }
    </style>
</head>
<body>

    @include('partials.sidebar')

    <div class="main">
        <div class="topnav">
            <div class="topnav-right" style="margin-left:auto;">
                @include('partials.topnav-user', ['switcher' => true])
            </div>
        </div>

        <div class="content">
            @if($errors->any())
                <div class="alert-error">{{ $errors->first() }}</div>
            @endif
            @if(session('success'))
                <div class="alert-success">{{ session('success') }}</div>
            @endif

            <div class="page-header">
                <div>
                    <div class="page-title">Submissions and Deadline</div>
                    <div class="page-sub">Requirements for the program: <strong>{{ $myProgram }}</strong> · sorted by nearest deadline</div>
                </div>
                <button class="btn-add" onclick="openAddModal()">+ Add Requirement</button>
            </div>

            @php
                $overdueTotal = $requirements->filter(fn($r) => $r->days_left < 0)->count();
                $soonTotal = $requirements->filter(fn($r) => $r->is_due_soon)->count();
                $fullySubmittedTotal = $requirements->filter(fn($r) => $r->expected > 0 && $r->submitted_count >= $r->expected)->count();
            @endphp

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"/></svg></div>
                    <div class="stat-info"><div class="stat-value">{{ $requirements->count() }}</div><div class="stat-label">Total Requirements</div></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg></div>
                    <div class="stat-info"><div class="stat-value">{{ $overdueTotal }}</div><div class="stat-label">Overdue</div></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon amber"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></div>
                    <div class="stat-info"><div class="stat-value">{{ $soonTotal }}</div><div class="stat-label">Due Soon</div></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg></div>
                    <div class="stat-info"><div class="stat-value">{{ $fullySubmittedTotal }}</div><div class="stat-label">Fully Submitted</div></div>
                </div>
            </div>

            <div class="list-toolbar">
                <div class="filter-tabs">
                    <span class="filter-tab active" onclick="filterReqs('all', this)">All</span>
                    <span class="filter-tab" onclick="filterReqs('overdue', this)">Overdue</span>
                    <span class="filter-tab" onclick="filterReqs('soon', this)">Due Soon</span>
                </div>
                <div class="sort-control">
                    <label for="sort-reqs">Sort by</label>
                    <select id="sort-reqs" onchange="sortReqs(this.value)">
                        <option value="priority">Priority</option>
                        <option value="deadline">Nearest deadline</option>
                    </select>
                </div>
            </div>

            <div id="req-list">
            @forelse($requirements as $req)
                @php
                    $daysLeft = $req->days_left;
                    $submittedCount = $req->submitted_count;
                    $lateCount = $req->submissions->where('status', 'late')->count();
                    $pct = $req->expected > 0 ? round(min(1, $submittedCount / $req->expected) * 100) : 0;

                    if ($daysLeft < 0) { $cardClass = 'overdue'; $badgeClass = 'badge-overdue'; $badgeText = abs($daysLeft) . ' day(s) overdue'; }
                    elseif ($req->is_due_soon) { $cardClass = 'soon'; $badgeClass = 'badge-soon'; $badgeText = $daysLeft == 0 ? 'Due today' : $daysLeft . ' day(s) left'; }
                    else { $cardClass = 'ok'; $badgeClass = 'badge-ok'; $badgeText = $daysLeft . ' day(s) left'; }

                    $typeIcon = \App\Models\SubmissionRequirement::typeIcon($req->type);
                @endphp
                <div class="req-card {{ $cardClass }}" data-status="{{ $cardClass }}" data-priority-rank="{{ \App\Models\SubmissionRequirement::priorityRank($req->priority) }}" data-deadline="{{ $req->deadline->format('Y-m-d') }}">
                    <div class="req-type-icon">{{ $typeIcon }}</div>
                    <div class="req-body">
                        <div class="req-top">
                            <div>
                                <div class="req-title"><span class="priority-badge priority-{{ $req->priority }}">{{ \App\Models\SubmissionRequirement::priorityLabel($req->priority) }}</span>{{ $req->title }}</div>
                                <div class="req-type">{{ \App\Models\SubmissionRequirement::typeLabel($req->type) }} · {{ $req->fileTypesLabel() }} · Due {{ $req->deadline->format('M d, Y') }} · {{ $req->per_course ? 'For each course in ' . $req->termLabel() : 'One per faculty member' }}</div>
                            </div>
                            <span class="req-deadline-badge {{ $badgeClass }}">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                {{ $badgeText }}
                            </span>
                        </div>

                        @if($req->description)
                            <div class="req-desc">{{ $req->description }}</div>
                        @endif

                        <div class="req-progress">
                            <div class="progress-track"><div class="progress-fill" style="width: {{ $pct }}%;"></div></div>
                            <span class="progress-text">{{ $submittedCount }} / {{ $req->expected }} {{ $req->per_course ? 'courses' : '' }} submitted{{ $lateCount > 0 ? " ({$lateCount} late)" : '' }}</span>
                        </div>

                        <div class="req-actions">
                            <button class="btn-mini btn-mini-toggle" onclick="toggleSubmitters({{ $req->id }})">View Submitters</button>
                            <button class="btn-mini btn-mini-edit" onclick='editRequirement(@json($req))'>Edit</button>
                            <button type="button" class="btn-mini btn-mini-del" onclick="openDeleteModal({{ $req->id }}, @js($req->title), {{ $req->submissions->count() }})">Delete</button>
                        </div>

                        <div class="submitters-list" id="submitters-{{ $req->id }}">
                            @forelse($req->submissions as $sub)
                                <div class="submitter-row">
                                    <span class="submitter-name">@if($sub->course)<strong>{{ $sub->course->code }}</strong> · @elseif($req->per_course)<em>No course chosen</em> · @endif{{ $sub->faculty->name ?? 'A former faculty member' }}</span>
                                    <div style="display:flex; align-items:center; gap:8px;">
                                        <a class="submitter-link" href="{{ \App\Support\FileLinks::view('submission', $sub->id) }}">View</a>
                                        <span class="submitter-status status-{{ $sub->status }}">{{ ucfirst($sub->status) }}</span>
                                    </div>
                                </div>
                            @empty
                                @if($req->covered->isEmpty())
                                    <div style="font-size:12px; color:#bbb;">No one has submitted yet.</div>
                                @endif
                            @endforelse
                            @if($req->per_course && $req->per_instructor->isNotEmpty())
                                <div class="per-instructor">
                                    <div class="per-instructor-title">Per instructor <span>A course's file counts for everyone who teaches that course.</span></div>
                                    @foreach($req->per_instructor as $row)
                                        <div class="submitter-row">
                                            <span class="submitter-name">{{ $row['faculty']->name }}
                                                @if($row['from_others'])<span style="color:#6b7280;font-size:11px;"> · {{ $row['from_others'] }} from a co-instructor</span>@endif
                                            </span>
                                            <span class="per-count {{ $row['counted'] >= $row['courses'] ? 'done' : '' }}">{{ $row['counted'] }} of {{ $row['courses'] }} {{ $row['courses'] === 1 ? 'course' : 'courses' }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                            @foreach($req->covered as $sub)
                                <div class="submitter-row">
                                    <span class="submitter-name">{{ $sub->faculty->name }} <span style="color:#6b7280;font-size:11px;">· counted from {{ $sub->requirement->program }} – {{ $sub->requirement->title }} (teaches in more than one program)</span></span>
                                    <div style="display:flex; align-items:center; gap:8px;">
                                        <a class="submitter-link" href="{{ \App\Support\FileLinks::view('submission', $sub->id) }}">View</a>
                                        <span class="submitter-status status-{{ $sub->status }}">{{ ucfirst($sub->status) }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @empty
                <div class="empty-state">No submission requirements yet. Click "Add Requirement" to get started.</div>
            @endforelse
            </div>
        </div>
    </div>

    <div class="modal-overlay" id="req-overlay">
        <div class="modal">
            <form id="req-form" method="POST" action="{{ url('/program-head/submissions') }}">
                @csrf
                <div class="modal-title" id="modal-title">Add Requirement</div>

                <div class="modal-row">
                    <div class="modal-field">
                        <label for="f-type">Type</label>
                        <select name="type" id="f-type" onchange="onTypeChange()">
                            @foreach(\App\Models\SubmissionRequirement::typeOptions() as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="modal-field">
                        <label>Deadline <span style="color:#ef4444">*</span></label>
                        <input type="date" name="deadline" id="f-deadline" required>
                    </div>
                </div>

                {{-- Filled in from the type (panel comment, CAPS2 Phase 1, Minor #3), still editable. --}}
                <div class="modal-field">
                    <label for="f-title">Title <span style="color:#ef4444">*</span></label>
                    <input type="text" name="title" id="f-title" placeholder="e.g. Syllabus – 1st Sem, A.Y. 2026-2027" required>
                    <div class="modal-hint">Filled in from the type you pick. You can change it.</div>
                </div>

                <div class="modal-field">
                    {{-- Unticked sends "standard"; ticked sends "urgent" (the later field wins). --}}
                    <input type="hidden" name="priority" value="standard">
                    <label style="display:flex;align-items:center;gap:8px;font-weight:600;cursor:pointer;">
                        <input type="checkbox" name="priority" value="urgent" id="f-urgent" style="width:auto;margin:0;">
                        Mark as urgent
                    </label>
                    <div class="modal-hint">Urgent requirements are listed first for faculty and marked in red. Leave it unticked for a standard requirement.</div>
                </div>

                <div class="modal-field">
                    <label>File type <span style="color:#ef4444">*</span></label>
                    <div class="file-type-options">
                        @foreach(\App\Models\SubmissionRequirement::FILE_TYPES as $key => $ft)
                            <label class="file-type-option">
                                <input type="checkbox" name="file_types[]" value="{{ $key }}" class="f-file-type" @checked(in_array($key, \App\Models\SubmissionRequirement::DEFAULT_FILE_TYPES, true))>
                                {{ $ft['label'] }} <span>({{ implode(', ', array_map(fn ($e) => '.' . $e, $ft['extensions'])) }})</span>
                            </label>
                        @endforeach
                    </div>
                    <div class="modal-hint">Faculty can only upload these types. PDF and Word are chosen by default.</div>
                </div>

                <div class="modal-field">
                    <input type="hidden" name="per_course" value="0">
                    <label style="display:flex;align-items:center;gap:8px;font-weight:600;cursor:pointer;">
                        <input type="checkbox" name="per_course" value="1" id="f-per-course" checked style="width:auto;margin:0;">
                        Submit for each course
                    </label>
                    <div class="modal-hint" id="f-per-course-hint">Faculty submit one file for every course they teach this term, and it counts in the Secretary's Course Filing. Uncheck for something each faculty member submits once, like a clearance.</div>
                </div>

                <div class="modal-field">
                    <label>Description</label>
                    <textarea name="description" id="f-description" placeholder="Optional instructions..."></textarea>
                </div>

                <div class="modal-actions">
                    <button type="button" class="btn-cancel" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn-save">Save</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="delete-overlay">
        <div class="modal" style="width:420px;">
            <div class="modal-title">Delete Requirement</div>
            <div class="delete-target">Delete <strong id="delete-target-title"></strong>?</div>
            <div class="delete-warning" id="delete-warning" style="display:none;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <span><span id="delete-warning-count"></span> faculty member(s) already submitted files for this requirement. Deleting it will also permanently delete those submitted files.</span>
            </div>
            <form id="delete-form" method="POST">
                @csrf
                @method('DELETE')
                <div class="modal-actions">
                    <button type="button" class="btn-cancel" onclick="closeDeleteModal()">Cancel</button>
                    <button type="submit" class="btn-danger">Delete Requirement</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openDeleteModal(id, title, submittedCount) {
            document.getElementById('delete-target-title').textContent = title;
            document.getElementById('delete-form').action = BASE + '/' + id;
            const warning = document.getElementById('delete-warning');
            if (submittedCount > 0) {
                document.getElementById('delete-warning-count').textContent = submittedCount;
                warning.style.display = 'flex';
            } else {
                warning.style.display = 'none';
            }
            document.getElementById('delete-overlay').classList.add('open');
        }
        function closeDeleteModal() { document.getElementById('delete-overlay').classList.remove('open'); }
        document.getElementById('delete-overlay').addEventListener('click', function(e) { if (e.target === this) closeDeleteModal(); });
    </script>

    <script>
        const BASE = '{{ url('/program-head/submissions') }}';

        // Priority first (Urgent, Important, Standard) with the nearest deadline first
        // inside each, or by deadline alone.
        function sortReqs(mode) {
            var list = document.getElementById('req-list');
            var cards = Array.from(list.querySelectorAll('.req-card'));
            cards.sort(function (a, b) {
                var byDeadline = a.dataset.deadline.localeCompare(b.dataset.deadline);
                if (mode === 'deadline') return byDeadline;
                return (a.dataset.priorityRank - b.dataset.priorityRank) || byDeadline;
            });
            cards.forEach(function (card) { list.appendChild(card); });
        }

        function filterReqs(status, el) {
            document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
            el.classList.add('active');
            document.querySelectorAll('#req-list .req-card').forEach(card => {
                card.style.display = (status === 'all' || card.dataset.status === status) ? '' : 'none';
            });
        }

        function toggleSubmitters(id) {
            document.getElementById('submitters-' + id).classList.toggle('open');
        }

        const TEMPLATE_TYPE_LABELS = @json(collect(\App\Models\TemplateType::catalog())->map(fn ($type) => $type['label']));

        function removeHiddenTypeOption() {
            document.querySelectorAll('#f-type option[data-hidden-type]').forEach((o) => o.remove());
        }

        const FILE_TYPE_DEFAULTS = @json(\App\Models\SubmissionRequirement::DEFAULT_FILE_TYPES);
        function setFileTypes(types) {
            document.querySelectorAll('.f-file-type').forEach((box) => { box.checked = types.includes(box.value); });
        }
        // At least one type must stay chosen.
        document.getElementById('req-form').addEventListener('submit', function (e) {
            if (!document.querySelector('.f-file-type:checked')) {
                e.preventDefault();
                showToast('Choose at least one file type faculty can submit.', 'error');
            }
        });

        // Title filled in from the type, e.g. "Syllabus – 1st Sem, A.Y. 2026-2027". It follows the
        // type while the Program Head hasn't written their own title; a written title is kept,
        // with the old type's name swapped for the new one if it appears in it.
        const REQ_TYPE_LABELS = @json(\App\Models\SubmissionRequirement::typeOptions());
        const CURRENT_TERM = @json(\App\Support\AcademicTerm::shortLabel(\App\Support\AcademicTerm::currentSemester(), \App\Support\AcademicTerm::currentSchoolYear()));
        let titleTerm = CURRENT_TERM;
        let titleType = null;
        function typeName(type) { return REQ_TYPE_LABELS[type] || TEMPLATE_TYPE_LABELS[type] || ''; }
        function suggestedTitle(type) {
            if (!type || type === 'other') return '';
            return typeName(type) + (titleTerm ? ' – ' + titleTerm : '');
        }
        function onTypeChange() {
            const title = document.getElementById('f-title');
            const type = document.getElementById('f-type').value;
            const current = title.value.trim();
            const oldName = titleType ? typeName(titleType) : '';
            if (!current || current === suggestedTitle(titleType)) {
                title.value = suggestedTitle(type);
            } else if (oldName && type !== 'other' && current.includes(oldName)) {
                title.value = current.replace(oldName, typeName(type));
            }
            titleType = type;
        }

        function openAddModal() {
            document.getElementById('modal-title').textContent = 'Add Requirement';
            document.getElementById('req-form').action = BASE;
            const m = document.getElementById('edit-method'); if (m) m.remove();
            document.getElementById('f-title').value = '';
            document.getElementById('f-deadline').value = '';
            document.getElementById('f-deadline').min = @json(now()->toDateString());
            document.getElementById('f-description').value = '';
            removeHiddenTypeOption();
            document.getElementById('f-type').selectedIndex = 0;
            titleTerm = CURRENT_TERM;
            titleType = null;
            onTypeChange();
            document.getElementById('f-urgent').checked = false;
            document.getElementById('f-per-course').checked = true;
            document.getElementById('f-per-course').disabled = false;
            setFileTypes(FILE_TYPE_DEFAULTS);
            document.getElementById('req-overlay').classList.add('open');
        }

        function editRequirement(req) {
            document.getElementById('modal-title').textContent = 'Edit Requirement';
            document.getElementById('req-form').action = BASE + '/' + req.id;
            let m = document.getElementById('edit-method');
            if (!m) {
                m = document.createElement('input');
                m.type = 'hidden'; m.name = '_method'; m.value = 'PUT'; m.id = 'edit-method';
                document.getElementById('req-form').appendChild(m);
            }
            document.getElementById('f-title').value = req.title;
            document.getElementById('f-deadline').value = req.deadline.split('T')[0];
            document.getElementById('f-deadline').removeAttribute('min');
            document.getElementById('f-description').value = req.description || '';
            removeHiddenTypeOption();
            const typeSelect = document.getElementById('f-type');
            if (![...typeSelect.options].some((o) => o.value === req.type)) {
                // A type the Admin has since hidden stays selectable on the requirement using it.
                const option = new Option(TEMPLATE_TYPE_LABELS[req.type] || req.type, req.type);
                option.dataset.hiddenType = '1';
                typeSelect.add(option);
            }
            typeSelect.value = req.type;
            // The saved title stays; changing the type later fills it in the same way.
            const SEM = { 'First Semester': '1st Sem', 'Second Semester': '2nd Sem', 'Summer': 'Summer' };
            titleTerm = req.semester || req.school_year
                ? [SEM[req.semester] || req.semester, req.school_year ? 'A.Y. ' + req.school_year : null].filter(Boolean).join(', ')
                : CURRENT_TERM;
            titleType = req.type;
            document.getElementById('f-urgent').checked = req.priority === 'urgent';
            document.getElementById('f-per-course').checked = !!req.per_course;
            setFileTypes(req.file_types && req.file_types.length ? req.file_types : FILE_TYPE_DEFAULTS);
            // Who submits what can only change before anything is submitted.
            document.getElementById('f-per-course').disabled = !!(req.submissions && req.submissions.length);
            document.getElementById('req-overlay').classList.add('open');
        }

        function closeModal() { document.getElementById('req-overlay').classList.remove('open'); }
        document.getElementById('req-overlay').addEventListener('click', function(e) { if (e.target === this) closeModal(); });
    </script>


    <div id="logout-confirm-overlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.45);z-index:9999;align-items:center;justify-content:center;">
        <div style="background:#fff;border-radius:10px;padding:24px 26px;width:360px;max-width:92vw;box-shadow:0 8px 32px rgba(0,0,0,0.25);font-family:Arial,sans-serif;">
            <div style="font-size:15px;font-weight:700;color:#1a1a2e;margin-bottom:8px;">Sign out?</div>
            <div style="font-size:13px;color:#555;margin-bottom:20px;">Are you sure you want to sign out of your account?</div>
            <div style="display:flex;gap:8px;justify-content:flex-end;">
                <button type="button" onclick="document.getElementById('logout-confirm-overlay').style.display='none';" style="background:#fff;border:1px solid #ccc;color:#444;font-size:12.5px;font-weight:600;padding:8px 18px;border-radius:5px;cursor:pointer;font-family:Arial,sans-serif;">Cancel</button>
            <button type="button" onclick="document.getElementById('logout-form').submit();" style="background:#ef4444;color:#fff;border:none;font-size:12.5px;font-weight:600;padding:8px 18px;border-radius:5px;cursor:pointer;font-family:Arial,sans-serif;">Sign Out</button>
            </div>
        </div>
    </div>
    <script>
        function openLogoutModal() { document.getElementById('logout-confirm-overlay').style.display = 'flex'; }
        document.getElementById('logout-confirm-overlay').addEventListener('click', function(e) { if (e.target === this) this.style.display = 'none'; });
    </script>

    @include('partials.system-feedback')
</body>
</html>