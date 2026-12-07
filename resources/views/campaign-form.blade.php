@extends('layout')
@section('title','Настройка кампании')
@section('content')
<header class="page-heading"><div><a href="{{ route('campaigns.index') }}">← Все кампании</a><h1>{{ $item->exists ? $item->name : 'Новая кампания' }}</h1></div></header>
@php($selected = array_map('intval', old('screen_ids', $errors->any() ? [] : $item->screens->modelKeys()) ?? []))
@php($days = array_map('intval', old('days', $errors->any() ? [] : ($item->days ?? range(1,7))) ?? []))
<form method="post" enctype="multipart/form-data" action="{{ $item->exists ? route('campaigns.update',$item) : route('campaigns.store') }}" class="stack">@csrf @if($item->exists) @method('PATCH') @endif
<div class="dashboard-grid">
<section class="card stack"><h2>Рекламный материал</h2><label>Название<input name="name" value="{{ old('name',$item->name) }}" required maxlength="120"></label><label>Описание<textarea name="description" required maxlength="3000" rows="4">{{ old('description',$item->description) }}</textarea></label>
<label>Изображение<input name="image" type="file" accept="image/png,image/jpeg,image/webp" data-preview @required(!$item->exists)></label><small>JPEG, PNG или WebP, до 5 МБ и 5000 × 5000 пикселей.</small>
<img class="preview" data-preview-image @if($item->exists) src="{{ $item->mediaUrl() }}" @else hidden @endif alt="Предварительный просмотр материала">
</section>
<section class="card stack"><h2>Расписание показов</h2>
<div class="form-grid"><label>Дата начала<input name="starts_on" type="date" value="{{ old('starts_on',$item->starts_on ?? now()->toDateString()) }}" required></label><label>Дата окончания<input name="ends_on" type="date" value="{{ old('ends_on',$item->ends_on ?? now()->addMonth()->toDateString()) }}" required></label>
<label>Время начала<input name="from_time" type="time" value="{{ old('from_time',$item->from_time ?? '00:00') }}" required></label><label>Время окончания<input name="to_time" type="time" value="{{ old('to_time',$item->to_time ?? '23:59') }}" required></label></div>
<fieldset><legend>Дни недели</legend><div class="checks">@foreach(['Пн','Вт','Ср','Чт','Пт','Сб','Вс'] as $i=>$day)<label><input type="checkbox" name="days[]" value="{{ $i+1 }}" @checked(in_array($i+1,$days,true))>{{ $day }}</label>@endforeach</div></fieldset>
<small>Часовой пояс {{ config('app.timezone') }}. Для показа через полночь используйте две кампании.</small>
<label>Статус<select name="status">@foreach(['draft','active','paused','finished'] as $status)<option value="{{ $status }}" @selected(old('status',$item->status)===$status)>{{ __('transit.'.$status) }}</option>@endforeach</select></label>
</section>
</div>
<section class="card stack"><h2>Экраны</h2><label>Тип транспорта<select name="transport" data-transport>@foreach(['all','taxi','bus'] as $type)<option value="{{ $type }}" @selected(old('transport',$item->transport)===$type)>{{ __('transit.'.$type) }}</option>@endforeach</select></label>
<fieldset><legend>Назначение</legend><div class="checks device-checks">@forelse($screens as $screen)<label data-screen-type="{{ $screen->vehicle->type }}"><input name="screen_ids[]" type="checkbox" value="{{ $screen->id }}" @checked(in_array($screen->id,$selected,true))>{{ $screen->code }} <small>{{ $screen->vehicle->plate }}</small></label>@empty<p>Доступных экранов пока нет.</p>@endforelse</div></fieldset><small>Для воспроизведения отметьте хотя бы один экран.</small></section>
<div class="actions"><button class="button primary">Сохранить кампанию</button><a class="button" href="{{ route('campaigns.index') }}">Отмена</a></div></form>
@endsection