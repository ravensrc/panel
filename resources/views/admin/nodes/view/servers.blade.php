@extends('layouts.admin')
@section('title')
    {{ $node->name }}: Servers
@endsection
@section('content-header')
    <h1>{{ $node->name }}</h1>
@endsection
@section('content')
@include('admin.context')
<section class="collection"><header><h2>Hosted servers</h2></header><div class="scroll">
        <table class="records">
            <tr>
                <th>ID</th>
                <th>Server Name</th>
                <th>Owner</th>
                <th>Egg</th>
            </tr>
            @foreach($servers as $server)
                <tr data-server="{{ $server->uuid }}">
                    <td><code>{{ $server->uuidShort }}</code></td>
                    <td><a href="{{ route('admin.servers.view', $server->id) }}">{{ $server->name }}</a></td>
                    <td><a href="{{ route('admin.users.view', $server->owner_id) }}">{{ $server->user->username }}</a></td>
                    <td>{{ $server->egg->name }}</td>
                </tr>
            @endforeach
        </table>
        @if($servers->hasPages())
            <footer class="actions">
                {!! $servers->links('admin.pages') !!}
            </footer>
        @endif
    </div>
</section>
@endsection
