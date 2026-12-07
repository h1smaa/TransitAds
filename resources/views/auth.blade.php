@extends('layout')
@section('public', '1')
@section('title', $register ? 'Регистрация' : 'Вход')
@section('content')
<main class="auth-wrap"><section class="card auth-card"><h1>{{ $register ? 'Создайте аккаунт' : 'Вход в кабинет' }}</h1><p class="muted">{{ $register ? 'Аккаунт рекламодателя даёт доступ к кампаниям и статистике.' : 'Управляйте кампаниями, экранами и расписанием.' }}</p>@include('messages')
<form method="post" action="{{ $register ? route('register') : route('login') }}" class="stack">@csrf
@if($register)<label>Имя<input name="name" value="{{ old('name') }}" autocomplete="name" required maxlength="100"></label>@endif
<label>Электронная почта<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required></label>
<label>Пароль<input type="password" name="password" autocomplete="{{ $register ? 'new-password' : 'current-password' }}" required @if($register) minlength="8" @endif></label>
@if($register)<label>Повторите пароль<input type="password" name="password_confirmation" autocomplete="new-password" required minlength="8"></label>@endif
<button class="button primary">{{ $register ? 'Зарегистрироваться' : 'Войти' }}</button></form>
<p><a href="{{ $register ? route('login') : route('register') }}">{{ $register ? 'Уже есть аккаунт? Войти' : 'Создать аккаунт' }}</a></p></section></main>
@endsection