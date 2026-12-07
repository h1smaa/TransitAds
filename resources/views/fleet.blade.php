@extends('layout')
@php($group = $equipment ? 'screens' : 'vehicles')
@section('title', $equipment ? 'Экраны' : 'Транспорт')
@section('content')
<header class="page-heading"><div><h1>{{ $equipment ? 'Рекламные экраны' : 'Транспортный парк' }}</h1><p>{{ $equipment ? 'Подключения, назначенные кампании и виртуальный плеер' : 'Такси и автобусы, подключённые к рекламной сети' }}</p></div><a class="button primary" href="{{ route($group.'.new') }}">{{ $equipment ? '+ Зарегистрировать экран' : '+ Добавить транспорт' }}</a></header>
@if(session('device_token'))<div class="notice"><strong>Токен экрана {{ session('device_code') }}</strong><p>Скопируйте токен. После обновления страницы он исчезнет.</p><code class="token">{{ session('device_token') }}</code></div>@endif
<div class="card table-card"><div class="table-scroll" tabindex="0"><table><thead><tr>
@if($equipment)<th>Экран</th><th>Транспорт</th><th>Статус</th><th>Последний сигнал</th><th>Кампании</th>@else<th>Госномер</th><th>Тип / модель</th><th>Город / маршрут</th><th>Статус</th><th>Экраны</th>@endif<th>Действия</th></tr></thead><tbody>
@forelse($items as $item)<tr>
@if($equipment)
<th scope="row"><a href="{{ route('player',$item->code) }}">{{ $item->code }}</a></th><td>{{ $item->vehicle->plate }}<small>{{ $item->vehicle->route }}</small></td><td>@include('status',['status'=>$item->status === 'error' ? 'error' : ($item->connected() ? 'online' : 'offline')])</td><td>{{ $item->last_seen?->format('d.m.Y H:i:s') ?? 'Сигналов нет' }}</td><td>{{ $item->campaigns->pluck('name')->join(', ') ?: 'Без назначений' }}</td>
@else
<th scope="row">{{ $item->plate }}</th><td>{{ $item->make }} {{ $item->model }}<small>{{ __('transit.'.$item->type) }}</small></td><td>{{ $item->route }}</td><td>@include('status',['status'=>$item->status])</td><td>{{ $item->screens->pluck('code')->join(', ') ?: '—' }}</td>
@endif
<td><div class="row-actions"><a href="{{ route($group.'.edit',$item) }}">Изменить</a>
@if($equipment)<a href="{{ route('player',$item->code) }}">Плеер</a>@endif
<form method="post" action="{{ route($group.'.delete',$item) }}" data-confirm="Удалить запись?">@csrf @method('DELETE')<button class="text-button danger">Удалить</button></form></div></td></tr>
@empty<tr><td colspan="6">Записей пока нет.</td></tr>@endforelse
</tbody></table></div>@include('pagination')</div>
@endsection