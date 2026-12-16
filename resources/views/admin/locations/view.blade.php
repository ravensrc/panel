@extends('layouts.admin')
@section('title')
    Locations &rarr; View &rarr; {{ $location->short }}
@endsection
@section('content-header')
    <h1>{{ $location->short }}</h1>
@endsection
@section('content')
<section class="chapter">
    <header>
        <h2>Region profile</h2>
    </header>
    <form action="{{ route('admin.locations.view', $location->id) }}" method="POST">
        <div class="fields">
            <div class="field">
                <label for="pShort" class="form-label">Short Code</label>
                <input type="text" id="pShort" name="short" class="control" value="{{ $location->short }}" />
            </div>
            <div class="field">
                <label for="pLong" class="form-label">Description</label>
                <textarea id="pLong" name="long" class="control" rows="4">{{ $location->long }}</textarea>
            </div>
        </div>
        <footer class="actions">
            {!! csrf_field() !!}
            {!! method_field('PATCH') !!}
            <button name="action" value="edit" class="action primary">Save</button>
            <button name="action" value="delete" class="action danger muted muted-hover" aria-label="Delete"><i class="ui-icon i-trash2"></i></button>
        </footer>
    </form>
</section>
<section class="collection"><header><h2>Nodes</h2></header><div class="scroll">
        <table class="records">
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>FQDN</th>
                <th>Servers</th>
            </tr>
            @foreach($location->nodes as $node)
                <tr>
                    <td><code>{{ $node->id }}</code></td>
                    <td><a href="{{ route('admin.nodes.view', $node->id) }}">{{ $node->name }}</a></td>
                    <td><code>{{ $node->fqdn }}</code></td>
                    <td>{{ $node->servers->count() }}</td>
                </tr>
            @endforeach
        </table>
    </div>
</section>
@endsection
