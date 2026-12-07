@extends('layout')
@section('title','Кампании')
@section('content')
<header class="page-heading"><div><h1>Рекламные кампании</h1><p>Материалы, целевые экраны и расписания размещения</p></div><a class="button primary" href="{{ route('campaigns.new') }}">+ Новая кампания</a></header>
<div class="card table-card"><div class="table-scroll" tabindex="0"><table><thead><tr><th>Кампания</th><th>Период</th><th>Транспорт</th><th>Экраны</th><th>Статус</th><th>Действия</th></tr></thead><tbody>
@forelse($items as $item)<tr><th scope="row"><div class="material"><img src="{{ $item->mediaUrl() }}" alt="" loading="lazy"><a href="{{ route('campaigns.edit',$item) }}">{{ $item->name }}</a></div></th><td>{{ $item->starts_on }} — {{ $item->ends_on }}<small>{{ $item->from_time }}–{{ $item->to_time }}</small></td><td>{{ __('transit.'.$item->transport) }}</td><td>{{ $item->screens_count }}</td><td>@include('status',['status'=>$item->status])</td><td><div class="row-actions"><a href="{{ route('campaigns.edit',$item) }}">Изменить</a><form method="post" action="{{ route('campaigns.delete',$item) }}" data-confirm="Удалить кампанию?">@csrf @method('DELETE')<button class="text-button danger">Удалить</button></form></div></td></tr>
@empty<tr><td colspan="6">Кампаний пока нет. Создайте первую кампанию.</td></tr>@endforelse
</tbody></table></div>@include('pagination')</div>
@endsection