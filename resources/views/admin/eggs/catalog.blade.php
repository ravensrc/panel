@extends('layouts.admin')
@section('title', 'Eggs')
@section('content-header')
<h1>Eggs</h1>
<a class="action primary" href="{{ route('admin.nests.egg.new') }}"><i class="ui-icon i-plus"></i> Create egg</a>
@endsection
@section('content')
<form class="tools">
    <input aria-label="Search eggs" class="control" name="q" placeholder="Search eggs" value="{{ request('q') }}">
    <select aria-label="Category" class="control" name="category">
        <option value="">All categories</option>
        @foreach ($categories as $category)
            <option @selected(request('category') === $category)>{{ $category }}</option>
        @endforeach
    </select>
    <button class="action secondary">Filter</button>
<button type="button" data-open data-target="#import">Import JSON</button></form>
<dialog id="import" class="drawer"><header><h2>Import egg</h2><button type="button" class="close" data-close aria-label="Close"><i class="ui-icon i-x" aria-hidden="true"></i></button></header>
    <form action="{{ route('admin.nests.egg.import') }}" method="post" class="tools" enctype="multipart/form-data">
        @csrf
        <input aria-label="Egg JSON" type="file" name="import_file" accept=".json" required>
        <button class="action primary">Import egg</button>
    </form>
</dialog>
<section class="catalog">
@forelse ($eggs as $egg)
    <article class="egg-card">
        <a class="art-link" href="{{ route('admin.nests.egg.view', $egg) }}" aria-label="Configure {{ $egg->name }}">@include('admin.eggs.art')</a>
        <header>
            <small>{{ $egg->category ?: 'Uncategorized' }} <span>#{{ $egg->id }}</span></small>
            <h3><a href="{{ route('admin.nests.egg.view', $egg) }}">{{ $egg->name }}</a></h3>
        </header>
        <p>{{ \Illuminate\Support\Str::limit($egg->description ?? '', 110) }}</p>
        <div class="egg-meta">
            <small><i class="ui-icon i-server"></i> {{ $egg->servers_count }} {{ $egg->servers_count===1?'server':'servers' }}</small>
            <small><i class="ui-icon i-package"></i> {{ count($egg->docker_images ?? []) }} {{ count($egg->docker_images ?? [])===1?'image':'images' }}</small>
        </div>
        <details>
            <summary>Details</summary>
            <small>{{ $egg->author }}<br>Created {{ $egg->created_at?->toDateString() }} &middot; Updated {{ $egg->updated_at?->toDateString() }}</small>
        </details>
        <nav aria-label="{{ $egg->name }} actions">
            <a href="{{ route('admin.nests.egg.view', $egg) }}">Configure</a>
            <a href="{{ route('admin.nests.egg.variables', $egg) }}">Variables</a>
            <a href="{{ route('admin.nests.egg.scripts', $egg) }}">Install</a>
            <a href="{{ route('admin.nests.egg.export', $egg) }}" title="Export JSON" aria-label="Export {{ $egg->name }}"><i class="ui-icon i-download"></i></a>
        </nav>
    </article>
@empty
    <p>No eggs match this search.</p>
@endforelse
</section>
{{ $eggs->links('admin.pages') }}
@endsection
