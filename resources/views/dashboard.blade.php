@extends('layout')
@section('title','Обзор')
@section('content')
<header class="page-heading"><div><h1>Состояние сети</h1><p>Транспорт, кампании и статистика показов</p></div><a class="button primary" href="{{ route('campaigns.new') }}">+ Новая кампания</a></header>
<div class="metrics">@foreach($totals as [$label,$value,$icon,$note])<article class="card metric"><div><span>{{ $label }}</span><span class="tile-icon"><x-icon :name="$icon"/></span></div><strong>{{ number_format($value,0,',',' ') }}</strong><small>{{ $note }}</small></article>@endforeach</div>
<div class="dashboard-grid">
<section class="card"><header class="section-heading"><div><h2>Динамика показов</h2><p>Последние 7 дней @if($demo) · включая демоданные @endif</p></div><a href="{{ route('analytics') }}">Аналитика</a></header>@include('chart')</section>
<section class="card"><header class="section-heading"><div><h2>Быстрые действия</h2><p>Управление размещением</p></div></header><div class="quick">
<a href="{{ route('campaigns.new') }}"><x-icon name="campaigns"/> Создать кампанию <span>↗</span></a>
@if(auth()->user()->is_admin)<a href="{{ route('vehicles.new') }}"><x-icon name="vehicles"/> Добавить транспорт <span>↗</span></a><a href="{{ route('screens.index') }}"><x-icon name="screens"/> Открыть экраны <span>↗</span></a><a href="{{ route('monitoring') }}"><x-icon name="monitoring"/> Проверить инфраструктуру <span>↗</span></a>@else<a href="{{ route('analytics') }}"><x-icon name="analytics"/> Посмотреть статистику <span>↗</span></a>@endif</div></section>
<section class="card"><header class="section-heading"><h2>Последние кампании</h2><a href="{{ route('campaigns.index') }}">Все кампании</a></header><div class="timeline">@forelse($campaigns as $campaign)<div><a href="{{ route('campaigns.edit',$campaign) }}">{{ $campaign->name }}</a>@include('status',['status'=>$campaign->status])</div>@empty<p class="muted">Создайте первую кампанию.</p>@endforelse</div></section>
@if(auth()->user()->is_admin)<section class="card"><header class="section-heading"><h2>Последние события</h2><a href="{{ route('monitoring') }}">Журнал</a></header><div class="timeline">@forelse($events as $event)<div><span>{{ $event->message }}</span><time datetime="{{ $event->created_at->toAtomString() }}">{{ $event->created_at->format('d.m H:i') }}</time></div>@empty<p class="muted">Событий пока нет.</p>@endforelse</div></section>@endif
</div>
@endsection