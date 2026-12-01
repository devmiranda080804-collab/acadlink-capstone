{{-- Files not yet submitted: a bar chart with the full list folded under it (drawn by
     partials.analytics.overview). Params: $bars, $outstanding, $own, $total (files required), $height --}}
@if($bars->isNotEmpty())
    <div class="an-scroll"><div class="an-plot" style="height:{{ $height }}px"><canvas id="anMissing" role="img" aria-label="Files not yet submitted"></canvas></div></div>
    <details class="an-data"><summary>View list ({{ $outstanding->count() }})</summary>
        <table><thead><tr>@unless($own)<th>Faculty</th>@endunless<th>Course</th><th>Required file</th><th>Deadline</th></tr></thead><tbody>
            @foreach($outstanding->sortByDesc('is_overdue') as $row)
                <tr>@unless($own)<td>{{ $row['faculty'] }}</td>@endunless<td>{{ $row['course'] ?? '—' }}</td><td>{{ $row['requirement'] }}</td>
                    <td class="{{ $row['is_overdue'] ? 'late' : '' }}">{{ $row['deadline'] }}{{ $row['is_overdue'] ? ' · Overdue' : '' }}</td></tr>
            @endforeach
        </tbody></table>
    </details>
@elseif($total === 0)
    <div class="an-empty">No required files for this term yet.</div>
@else
    <div class="an-empty">{{ $own ? 'You have submitted every required file.' : 'Every required file has been submitted.' }} 🎉</div>
@endif
