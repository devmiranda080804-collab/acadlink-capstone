{{-- Course coordination activities (drawn by partials.analytics.overview): topics and hours,
     course materials, shared documents and Shared Library resources added for the term's courses.
     Uses the overview's $own, $coordBars, $activityRows, $activityParts, $barHeight, $dl --}}
<div class="an-card" data-chart="{{ $own ? 'Your Course Coordination Activities' : 'Course Coordination Activities per Faculty' }}">
    <div class="an-card-head"><div>
        <div class="an-card-title">{{ $own ? 'Your Course Coordination Activities' : 'Course Coordination Activities per Faculty' }}</div>
        <div class="an-card-sub">Topics and hours, course materials, shared documents and Shared Library resources added</div>
    </div>{!! $dl !!}</div>
    @if($coordBars->sum('value') > 0)
        <div class="an-scroll"><div class="an-plot" style="height:{{ $barHeight($coordBars->count()) }}px"><canvas id="anCoord" role="img" aria-label="Course coordination activities"></canvas></div></div>
        @unless($own)
            <details class="an-data"><summary>View per faculty</summary>
                <table><thead><tr><th>Faculty</th>@foreach($activityParts as $label)<th>{{ $label }}</th>@endforeach</tr></thead><tbody>
                    @foreach($activityRows->where('courses', '>', 0) as $row)
                        <tr><td>{{ $row['faculty'] }}</td>@foreach($activityParts as $key => $label)<td>{{ $row[$key] }}</td>@endforeach</tr>
                    @endforeach
                </tbody></table>
            </details>
        @endunless
    @else
        <div class="an-empty">No course coordination activity this term yet.</div>
    @endif
</div>
