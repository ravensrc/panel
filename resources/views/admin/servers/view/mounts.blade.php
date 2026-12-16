@extends('layouts.admin')
@section('title')
    Server — {{ $server->name }}: Mounts
@endsection
@section('content-header')
    <h1>{{ $server->name }}</h1>
@endsection
@section('content')
    @include('admin.context')
    <section class="collection">
        <header>
            <h2>Volume assignments</h2>
        </header>
        <div class="scroll"><table class="records">
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Source</th>
                    <th>Target</th>
                    <th>Status</th>
                    <th></th>
                </tr>
                @foreach ($mounts as $mount)
                    <tr>
                        <td class="middle"><code>{{ $mount->id }}</code></td>
                        <td class="middle"><a href="{{ route('admin.mounts.view', $mount->id) }}">{{ $mount->name }}</a></td>
                        <td class="middle"><code>{{ $mount->source }}</code></td>
                        <td class="middle"><code>{{ $mount->target }}</code></td>
                        @if (! in_array($mount->id, $server->mounts->pluck('id')->toArray()))
                            <td class="middle">
                                <span class="label label-primary">Unmounted</span>
                            </td>
                            <td class="middle">
                                <form action="{{ route('admin.servers.view.mounts.store', [ 'server' => $server->id ]) }}" method="POST">
                                    {!! csrf_field() !!}
                                    <input type="hidden" value="{{ $mount->id }}" name="mount_id" />
                                    <button type="submit" class="action primary" aria-label="Add"><i class="ui-icon i-plus"></i></button>
                                </form>
                            </td>
                        @else
                            <td class="middle">
                                <span class="label label-success">Mounted</span>
                            </td>
                            <td class="middle">
                                <form action="{{ route('admin.servers.view.mounts.delete', [ 'server' => $server->id, 'mount' => $mount->id ]) }}" method="POST">
                                    @method('DELETE')
                                    {!! csrf_field() !!}
                                    <button type="submit" class="action danger" aria-label="Remove"><i class="ui-icon i-x"></i></button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </table>
        </div>
    </section>
@endsection
