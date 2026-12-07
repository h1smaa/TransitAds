@extends('layout')
@section('title','Аналитика')
@section('content')
<header class="page-heading"><div><h1>Аналитика показов</h1><p>Статистика по дням, кампаниям и типам транспорта</p></div><a class="button" href="{{ route('analytics.csv',['from'=>$start->toDateString(),'to'=>$end->toDateString(),'kind'=>$kind]) }}">Скачать CSV</a></header>
<form method="get" action="{{ route('analytics') }}" class="card filters"><label>С<input type="date" name="from" value="{{ $start->toDateString() }}" required></label><label>По<input type="date" name="to" value="{{ $end->toDateString() }}" required></label><label>Источник<select name="kind">@foreach(['all'=>'Все показы','live'=>'Виртуальный экран','demo'=>'Демонстрационные'] as $value=>$label)<option value="{{ $value }}" @selected($kind===$value)>{{ $label }}</option>@endforeach</select></label><button class="button primary">Применить</button></form>
<section class="card extra"><header class="section-heading"><div><h2>Показы по дням</h2><p>Всего {{ array_sum($series) }} · демонстрационных {{ $demo }}</p></div></header>@include('chart')</section>
<div class="dashboard-grid extra">
<section class="card"><h2>По кампаниям</h2><div class="timeline">@forelse($campaigns as $campaign)<div><span>{{ $campaign->name }}</span><strong>{{ $campaign->total }}</strong></div>@empty<p class="muted">В этом периоде нет показов.</p>@endforelse</div></section>
<section class="card"><h2>По транспорту</h2><div class="timeline">@foreach(['taxi','bus'] as $type)<div><span>{{ __('transit.'.$type) }}</span><strong>{{ $transport[$type] ?? 0 }}</strong></div>@endforeach</div></section>
</div>
@endsection