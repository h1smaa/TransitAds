@extends('layout')
@section('title','Инфраструктура')
@section('content')
<header class="page-heading"><div><h1>Мониторинг инфраструктуры</h1><p>Состояние на {{ now()->format('d.m.Y H:i:s') }}</p></div><a class="button" href="{{ route('monitoring') }}">Обновить</a></header>
<div class="metrics monitor-metrics"><div class="card"><h2>Сервер Laravel</h2>@include('status',['status'=>'online'])</div><div class="card"><h2>База SQLite</h2>@include('status',['status'=>$ready ? 'online' : 'error'])</div><div class="card"><h2>Экраны онлайн</h2><strong>{{ $screens->filter->connected()->count() }} / {{ $screens->count() }}</strong></div></div>
<section class="card extra topology"><h2>Схема взаимодействия</h2>
<p class="muted">Раскройте компонент, чтобы узнать его роль.</p>
<h3>Компоненты приложения</h3>
<div class="topology-row">
@foreach(['Административная панель'=>'Администратор управляет парком, кампаниями и состоянием устройств.','Сервер Laravel'=>'Обрабатывает запросы, вычисляет очередь и проверяет подтверждения показов.','База SQLite'=>'Хранит пользователей, кампании, расписания, сигналы и показы.','Хранилище материалов'=>'Содержит загруженные изображения. Сервер выдаёт их по проверенному запросу.','API устройств'=>'Принимает сигналы активности, отдаёт очередь и регистрирует показы.'] as $label=>$description)<details><summary>{{ $label }}</summary><p>{{ $description }}</p></details>@endforeach
</div>
<div class="connector" aria-hidden="true">↕</div><h3>Моделируемая инфраструктура</h3>
<div class="topology-row simulation">@foreach(['Канал связи'=>'Запросы к Laravel имитируют мобильное подключение. Статусы офлайн и ошибка останавливают обмен.','Экраны в такси'=>'Виртуальный плеер воспроизводит расписание назначенных ему кампаний.','Экраны в автобусах'=>'Используют тот же протокол. Назначения учитывают тип транспорта.'] as $label=>$description)<details><summary>{{ $label }}</summary><p>{{ $description }}</p></details>@endforeach</div>
</section>
<div class="dashboard-grid extra"><section class="card"><h2>Последние сигналы устройств</h2><div class="timeline">@forelse($screens as $screen)<div><a href="{{ route('player',$screen->code) }}">{{ $screen->code }}</a><time>{{ $screen->last_seen?->format('d.m H:i:s') ?? 'Нет сигнала' }}</time>@include('status',['status'=>$screen->status === 'error' ? 'error' : ($screen->connected() ? 'online' : 'offline')])</div>@empty<p class="muted">Нет доступных сведений.</p>@endforelse</div></section>
<section class="card"><h2>Журнал событий</h2><div class="timeline">@forelse($events as $event)<div><span>@if($event->level==='error')<strong class="danger">Ошибка. </strong>@endif{{ $event->message }}</span><time>{{ $event->created_at->format('d.m H:i:s') }}</time></div>@empty<p class="muted">Нет доступных событий.</p>@endforelse</div></section></div>
@endsection