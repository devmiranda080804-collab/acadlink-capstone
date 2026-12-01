{{-- A donut with its legend (drawn by partials.analytics.overview).
     Params: $id (canvas id), $rows ([label, count, tone]), $unit (word under the total), $empty --}}
@php($total = array_sum(array_column($rows, 1)))
@if($total > 0)
    <div class="an-donut-wrap">
        <div class="an-donut"><canvas id="{{ $id }}" role="img" aria-label="{{ $unit }}"></canvas>
            <div class="an-donut-center"><b>{{ $total }}</b><span>{{ $unit }}</span></div></div>
        <div class="an-legend">
            @foreach($rows as $row)
                <div class="an-legend-row"><i style="background:var(--an-{{ $row[2] }})"></i>{{ $row[0] }}<span class="n">{{ $row[1] }}</span></div>
            @endforeach
        </div>
    </div>
@else
    <div class="an-empty">{{ $empty }}</div>
@endif
