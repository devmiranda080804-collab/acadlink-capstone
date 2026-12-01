{{-- The Bloom's level chart body (drawn by partials.analytics.overview). Params: $hasData, $byLevel --}}
@if($hasData)
    <div class="an-series-legend"><span><i style="background:var(--an-s1)"></i>Actual (in finalized exams)</span><span><i style="background:var(--an-s2)"></i>TOS target</span></div>
    <div class="an-plot"><canvas id="anBloom" role="img" aria-label="Exam questions by Bloom's level, actual and TOS target"></canvas></div>
    <details class="an-data"><summary>View numbers</summary>
        <table><thead><tr><th>Bloom's level</th><th>Actual</th><th>TOS target</th></tr></thead><tbody>
            @foreach($byLevel as $level => $row)<tr><td>{{ $level }}</td><td>{{ $row['actual'] }}</td><td>{{ $row['target'] }}</td></tr>@endforeach
        </tbody></table>
    </details>
@else
    <div class="an-empty">No finalized exams this term yet.</div>
@endif
