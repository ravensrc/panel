@extends('layouts.admin')
@section('title','Create credential')
@section('content-header')
<h1>Create credential</h1>
@endsection
@section('content')
<form method="POST" action="{{ route('admin.api.new') }}">
@csrf
<section class="chapter">
<header><h2>Integration</h2><p>Permissions are permanent. To change them, revoke this key and issue another.</p></header>
<label>Description<input name="memo" value="{{ old('memo') }}" required placeholder="Which service will use this key?"></label>
</section>
<section class="chapter">
<header><h2>Resource access</h2><p>Start with no access and grant only what the integration needs.</p>
<div class="tools">@foreach(['n'=>'Clear all','r'=>'Read all','rw'=>'Write all'] as $code=>$label)
<button type="button" data-grant="{{ $code }}">{{ $label }}</button>
@endforeach</div></header>
<div>
@foreach($resources as $resource)
<div class="permission" role="group" aria-label="{{ $resource }}">
<b>{{ str_replace('_',' ',title_case($resource)) }}</b>
<div class="segments">
@foreach(['n'=>'None','r'=>'Read','rw'=>'Read & write'] as $code=>$label)
<label><input type="radio" data-level="{{ $code }}" name="r_{{ $resource }}" value="{{ $permissions[$code] }}" @checked(old('r_'.$resource,$permissions['n'])==$permissions[$code])>{{ $label }}</label>
@endforeach
</div></div>
@endforeach
</div></section>
<footer class="commit"><a href="{{ route('admin.api.index') }}">Cancel</a><button class="primary">Create credential</button></footer>
</form>
@endsection
