{{-- The list behind an Analytics tile (AnalyticsListController), for the Dean, Program Head and Faculty.
     Params: $title, $description, $page, $columns, $rows, $schoolYear, $semester, $program, $backUrl --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} – CBMA System</title>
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

        .page-header { display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 20px; }
        .page-title { font-size: 20px; font-weight: 700; color: #1a1a2e; margin-bottom: 3px; }
        .page-sub { font-size: 11.5px; color: #888; }
        .report-panel { background: #fff; border: 1px solid #e8e8e8; border-radius: 8px; padding: 16px 18px; margin-bottom: 16px; }
        .report-title { font-size: 13px; font-weight: 700; color: #1a1a2e; margin-bottom: 2px; }
        .report-sub { font-size: 11px; color: #888; margin-bottom: 14px; }
        .report-table { width: 100%; border-collapse: collapse; font-size: 12px; }
        .report-table thead tr { border-bottom: 1px solid #eee; }
        .report-table th { padding: 8px 10px; text-align: left; font-size: 10.5px; font-weight: 700; color: #666; text-transform: uppercase; }
        .report-table td { padding: 9px 10px; border-bottom: 1px solid #f5f5f5; color: #333; }
        .report-table tbody tr:last-child td { border-bottom: none; }
        .report-table .empty-row { text-align: center; color: #999; padding: 20px 10px; }
        .pill { display: inline-block; font-size: 10.5px; font-weight: 600; padding: 2px 9px; border-radius: 10px; }
        .pill-ok { background: #dcfce7; color: #166534; }
        .pill-warn { background: #fef3c7; color: #92400e; }
        .pill-bad { background: #fee2e2; color: #991b1b; }
        .report-panel { overflow-x: auto; }
        .report-table a { color: #1d4ed8; font-weight: 600; text-decoration: none; }
        .report-table a:hover { text-decoration: underline; }
        .pill { white-space: nowrap; }
        .back-link { display: inline-block; font-size: 12.5px; font-weight: 600; color: #1d4ed8; text-decoration: none; margin-bottom: 10px; }
        .back-link:hover { text-decoration: underline; }
        .page-header { gap: 12px; flex-wrap: wrap; }
        .open-page { background: #0f2557; color: #fff; font-size: 12.5px; font-weight: 700; padding: 9px 16px; border-radius: 8px; text-decoration: none; }
        .open-page:hover { background: #1b3d7a; }

        svg { display: inline-block; vertical-align: middle; }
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

            <a class="back-link" href="{{ $backUrl }}">← Back to Analytics</a>
            <div class="page-header">
                <div>
                    <div class="page-title">{{ $title }}</div>
                    <div class="page-sub">{{ $description }}</div>
                    <div class="page-sub">{{ $program ? $program . ' · ' : '' }}{{ $semester }}, A.Y. {{ $schoolYear }} · {{ $rows->count() }} in the list</div>
                </div>
                @if($page && ($navPermissions[$page[0]] ?? true))
                    <a class="open-page" href="{{ url($page[2]) }}">{{ $page[1] }}</a>
                @endif
            </div>

            <div class="report-panel">
                <table class="report-table">
                    <thead><tr>@foreach($columns as $column)<th>{{ $column }}</th>@endforeach</tr></thead>
                    <tbody>
                        @forelse($rows as $row)
                            <tr>
                                @foreach($row as $cell)
                                    <td>
                                        @if(!is_array($cell)){{ $cell }}
                                        @elseif(isset($cell['url']))<a href="{{ $cell['url'] }}">{{ $cell['text'] }}</a>
                                        @else<span class="pill pill-{{ $cell['tone'] }}">{{ $cell['text'] }}</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr><td class="empty-row" colspan="{{ count($columns) }}">Nothing here for this term yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        </div>
    </div>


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
