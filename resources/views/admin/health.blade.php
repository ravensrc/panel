@extends('layouts.admin')
@section('title','Health')
@section('content-header')
<h1>Health</h1><div class="tools"><span id="sync-state" role="status">Automatic checks enabled</span><button class="action secondary" id="read-snapshot">Run checks</button></div>
@endsection
@section('content')
<div id="snapshot">@include('admin.diagnostics')</div>
@endsection
