@php($max = max(1, ...array_values($series)))
<div class="chart" role="group" aria-label="Показы по дням">
@foreach($series as $day=>$total)<div class="bar-column"><span>{{ number_format($total, 0, ',', ' ') }}</span><div class="bar-track"><i style="--height:{{ round($total/$max*100) }}%"></i></div><small>{{ $day }}</small></div>@endforeach
</div>