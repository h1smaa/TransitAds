@extends('layout')
@php($group = $equipment ? 'screens' : 'vehicles')
@section('title', $equipment ? 'Настройка экрана' : 'Карточка транспорта')
@section('content')
<header class="page-heading"><div><a href="{{ route($group.'.index') }}">← {{ $equipment ? 'Все экраны' : 'Весь транспорт' }}</a><h1>{{ $item->exists ? ($equipment ? $item->code : $item->plate) : ($equipment ? 'Новый экран' : 'Новый транспорт') }}</h1></div></header>
<form class="card stack form-card" method="post" action="{{ $item->exists ? route($group.'.update',$item) : route($group.'.store') }}">@csrf @if($item->exists) @method('PATCH') @endif
@if($equipment)
<label>Идентификатор устройства<input name="code" value="{{ old('code',$item->code) }}" required maxlength="40" pattern="[a-zA-Z0-9_-]+" placeholder="Например, TX-021"></label>
<label>Транспорт<select name="vehicle_id" required><option value="">Выберите транспорт</option>@foreach($vehicles as $vehicle)<option value="{{ $vehicle->id }}" @selected(old('vehicle_id',$item->vehicle_id)==$vehicle->id)>{{ $vehicle->plate }} · {{ $vehicle->route }}</option>@endforeach</select></label>
@if($vehicles->isEmpty())<p><a href="{{ route('vehicles.new') }}">Сначала добавьте транспорт</a></p>@endif
@else
<label>Тип транспорта<select name="type">@foreach(['taxi','bus'] as $value)<option value="{{ $value }}" @selected(old('type',$item->type)===$value)>{{ __('transit.'.$value) }}</option>@endforeach</select></label>
<div class="form-grid">@foreach(['make'=>'Марка','model'=>'Модель','plate'=>'Госномер','route'=>'Город или маршрут'] as $key=>$label)<label>{{ $label }}<input name="{{ $key }}" value="{{ old($key,$item->$key) }}" required maxlength="{{ ['make'=>60,'model'=>60,'plate'=>20,'route'=>150][$key] }}"></label>@endforeach</div>
<label>Эксплуатация<select name="status">@foreach(['service','maintenance'] as $value)<option value="{{ $value }}" @selected(old('status',$item->status)===$value)>{{ __('transit.'.$value) }}</option>@endforeach</select></label>
@endif
<div class="actions"><button class="button primary">Сохранить</button><a class="button" href="{{ route($group.'.index') }}">Отмена</a></div></form>
@if($equipment && $item->exists)
<section class="card stack form-card extra"><h2>Подключение устройства</h2>
<form method="post" action="{{ route('screens.status',$item) }}" class="stack">@csrf<label>Симуляция состояния<select name="status">@foreach(['online','offline','error'] as $status)<option value="{{ $status }}" @selected($status===$item->status)>{{ __('transit.'.$status) }}</option>@endforeach</select></label><button class="button">Применить состояние</button></form>
<form method="post" action="{{ route('screens.token',$item) }}" data-confirm="Выпустить новый токен? Старый токен перестанет действовать.">@csrf<button class="button">Выпустить токен API</button></form>
<a href="{{ route('player',$item->code) }}">Открыть виртуальный экран ↗</a></section>
@endif
@endsection