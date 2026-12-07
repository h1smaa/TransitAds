@extends('layout')
@section('title','Профиль')
@section('content')
<header class="page-heading"><div><h1>Профиль</h1><p>{{ auth()->user()->is_admin ? 'Администратор' : 'Рекламодатель' }}</p></div><form method="post" action="{{ route('logout') }}">@csrf<button class="button">Выйти из аккаунта</button></form></header>
<div class="dashboard-grid">
<form class="card stack" method="post" action="{{ route('profile') }}">@csrf @method('PATCH')<h2>Личные данные</h2><label>Имя<input name="name" value="{{ old('name',auth()->user()->name) }}" autocomplete="name" required></label><label>Электронная почта<input type="email" name="email" value="{{ old('email',auth()->user()->email) }}" autocomplete="email" required></label><button class="button primary">Сохранить профиль</button></form>
<form class="card stack" method="post" action="/profile/password">@csrf @method('PATCH')<h2>Изменение пароля</h2><label>Текущий пароль<input type="password" name="current_password" autocomplete="current-password" required></label><label>Новый пароль<input type="password" name="password" autocomplete="new-password" required minlength="8"></label><label>Повторите новый пароль<input type="password" name="password_confirmation" autocomplete="new-password" required minlength="8"></label><button class="button primary">Изменить пароль</button></form>
</div>
@endsection