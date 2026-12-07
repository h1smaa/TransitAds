@extends('layout')
@section('public','1')
@section('title','Доступ ограничен')
@section('content')
<main class="auth-wrap"><section class="card auth-card"><h1>Доступ ограничен</h1><p>У вашей учётной записи нет прав для этого действия.</p><a class="button primary" href="{{ route('dashboard') }}">В кабинет</a></section></main>
@endsection