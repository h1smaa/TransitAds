<!doctype html>
<html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}"><title>@yield('title', 'TransitAds') — TransitAds</title><link rel="icon" href="{{ asset('mark.svg') }}"><link rel="stylesheet" href="{{ asset('app.css') }}"><script src="{{ asset('app.js') }}" defer></script></head>
<body class="@yield('body', 'site')">
@hasSection('public')
<header class="site-header"><a class="brand" href="/"><img src="{{ asset('mark.svg') }}" alt="">Transit<span>Ads</span></a><nav aria-label="Аккаунт">@auth<a class="button primary" href="{{ route('dashboard') }}">Открыть кабинет</a>@else<a class="quiet" href="{{ route('login') }}">Войти</a><a class="button primary" href="{{ route('register') }}">Регистрация</a>@endauth</nav></header>
@yield('content')
@else
<a class="skip" href="#main">Перейти к содержимому</a>
<aside class="rail" id="menu"><a class="brand" href="/"><img src="{{ asset('mark.svg') }}" alt="">Transit<span>Ads</span></a><p class="rail-caption">Управление сетью</p><nav aria-label="Разделы">
@php($links = ['dashboard'=>['Обзор','dashboard'], 'vehicles.index'=>['Транспорт','vehicles'], 'screens.index'=>['Экраны','screens'], 'campaigns.index'=>['Кампании','campaigns'], 'analytics'=>['Аналитика','analytics'], 'monitoring'=>['Инфраструктура','monitoring'], 'profile'=>['Профиль','profile']])
@foreach($links as $page => [$label,$icon])
@if(auth()->user()->is_admin || !in_array($icon,['vehicles','screens','monitoring'],true))
<a href="{{ route($page) }}" @class(['selected'=>request()->routeIs(explode('.',$page)[0].'*')])><x-icon :name="$icon"/>{{ $label }}</a>
@endif
@endforeach</nav><div class="rail-foot"><span class="dot"></span> Учебная среда</div></aside>
<div class="workspace"><header class="app-header"><button type="button" class="menu-toggle button" data-menu aria-controls="menu" aria-expanded="false">Меню</button><span class="crumb">TransitAds <span>/</span> @yield('title')</span><a class="identity" href="{{ route('profile') }}"><span class="avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span><span>{{ auth()->user()->name }}<small>{{ auth()->user()->is_admin ? 'Администратор' : 'Рекламодатель' }}</small></span></a></header>
<main id="main" class="content">@include('messages')@yield('content')</main></div>
@endif
</body></html>