@extends('layouts.admin')
@include('partials/admin.settings.nav', ['activeTab' => 'basic'])
@section('title','Panel settings')
@section('content-header')
<h1>Panel settings</h1>
@endsection
@section('content')
@yield('settings::nav')
<form class="general" action="{{ route('admin.settings') }}" method="POST">
<fieldset class="settings-fields" @disabled(config('ravensrc.load_environment_only'))>
@csrf
@method('PATCH')
<section class="chapter">
<header><h2><label for="company">Organization</label></h2><p>This name appears in the panel and outgoing email.</p></header>
<div><input class="control" id="company" maxlength="191" required name="app:name" value="{{ old('app:name',config('app.name')) }}"></div>
</section>
<section class="chapter">
<header><h2><label for="locale">Default language</label></h2><p>Users can choose an installed translation in their personal settings.</p></header>
<div><select id="locale" name="app:locale" class="control">
@foreach($languages as $code=>$name)
<option value="{{ $code }}" @selected(old('app:locale',config('app.locale'))===$code)>{{ $name }}</option>
@endforeach
</select></div>
</section>
<section class="chapter">
<header><h2 id="policy">Two-step verification</h2><p>Choose who must set up an authenticator before using the panel.</p></header>
<div class="policy" role="radiogroup" aria-labelledby="policy">
@foreach(['Optional for everyone','Required for administrators','Required for all users'] as $key=>$option)
<label><input type="radio" name="ravensrc:auth:2fa_required" value="{{ $key }}" @checked(old('ravensrc:auth:2fa_required',config('ravensrc.auth.2fa_required'))==$key)> {{ $option }}</label>
@endforeach
</div>
</section>
<div class="commit"><button type="submit" class="action primary">Save settings</button><button type="reset" class="action secondary">Discard changes</button></div>
</fieldset>
</form>
@endsection
