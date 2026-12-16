@extends('layouts.admin')
@section('title', 'Activity')
@section('content-header')
<h1>Activity</h1>
@endsection
@section('content')
<form method="get" class="tools event-filter">
<label>Search<input class="control" name="q" placeholder="Event, username or resource ID" value="{{ request('q') }}"></label>
<label>Source<select class="control" name="type"><option value="">All events</option>
@foreach (['admin','server','user','auth','event'] as $type)
<option @selected(request('type') === $type)>{{ $type }}</option>
@endforeach
</select></label>
<label>From<input type="date" class="control" name="from" value="{{ request('from') }}"></label>
<label>Through<input type="date" class="control" name="until" value="{{ request('until') }}"></label>
<button class="action primary">Filter</button><a href="{{ route('admin.activity') }}">Reset</a>
</form>
<section class='history'>@include('admin.timeline')</section>
{{ $events->links('admin.pages') }}
@endsection
