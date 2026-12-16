@extends('layouts.admin')
@section('title',$feature)
@section('content-header')
<h1>{{ $feature }}</h1>
@endsection
@section('content')
<section class="chapter"><header><h2>{{ $feature==='Plugins'?'Integrations':'Color scheme' }}</h2><p>Built into this release</p></header>
@if($feature==='Plugins')
<div class="pair"><div><b>Application API</b><p>Manage access for external services.</p></div><a href="{{ route('admin.api.index') }}">Credentials &rarr;</a></div>
@else
<div class="themes samples" role="group" aria-label="Appearance">
@foreach(['dark'=>'moon','light'=>'sun','system'=>'monitor'] as $mode=>$icon)
<button data-mode="{{ $mode }}"><span></span><i class="ui-icon i-{{ $icon }}"></i>{{ ucfirst($mode) }}</button>
@endforeach
</div>
@endif
</section>
<section class="chapter"><header><h2>Roadmap</h2></header><div><span class="signal">Planned</span>
<p>{{ $feature==='Plugins'?'Installing and running plugins is unavailable in this release.':'Custom theme installation is unavailable in this release.' }}</p>
<a href="https://github.com/RavenSRC/Panel/releases">Release notes &rarr;</a> @if($feature==='Themes') · <a href="{{ route('admin.settings') }}">Panel settings</a>@endif</div></section>
@endsection
