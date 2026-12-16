
@extends('layouts.admin')
@section('title')
    Mounts &rarr; View &rarr; {{ $mount->id }}
@endsection
@section('content-header')
    <h1>{{ $mount->name }}</h1>
@endsection
@section('content')
    <section class="chapter">
        <header>
            <h2>Filesystem mapping</h2>
        </header>
        <form action="{{ route('admin.mounts.view', $mount->id) }}" method="POST">
            <div class="fields">
                <div class="field">
                    <label for="PUniqueID" class="form-label">Unique ID</label>
                    <input type="text" id="PUniqueID" class="control" value="{{ $mount->uuid }}" disabled />
                </div>
                <div class="field">
                    <label for="pName" class="form-label">Name</label>
                    <input type="text" id="pName" name="name" class="control" value="{{ $mount->name }}" />
                </div>
                <div class="field">
                    <label for="pDescription" class="form-label">Description</label>
                    <textarea id="pDescription" name="description" class="control" rows="4">{{ $mount->description }}</textarea>
                </div>
                    <div class="field">
                        <label for="pSource" class="form-label">Source</label>
                        <input type="text" id="pSource" name="source" class="control" value="{{ $mount->source }}" />
                    </div>
                    <div class="field">
                        <label for="pTarget" class="form-label">Target</label>
                        <input type="text" id="pTarget" name="target" class="control" value="{{ $mount->target }}" />
                    </div>
                    <div class="field">
                        <label class="form-label">Read Only</label>
                        <div>
                            <div class="radio radio-success radio-inline">
                                <input type="radio" id="pReadOnlyFalse" name="read_only" value="0" @if(!$mount->read_only) checked @endif>
                                <label for="pReadOnlyFalse">False</label>
                            </div>
                            <div class="radio radio-warning radio-inline">
                                <input type="radio" id="pReadOnly" name="read_only" value="1" @if($mount->read_only) checked @endif>
                                <label for="pReadOnly">True</label>
                            </div>
                        </div>
                    </div>
                    <div class="field">
                        <label class="form-label">User Mountable</label>
                        <div>
                            <div class="radio radio-success radio-inline">
                                <input type="radio" id="pUserMountableFalse" name="user_mountable" value="0" @if(!$mount->user_mountable) checked @endif>
                                <label for="pUserMountableFalse">False</label>
                            </div>
                            <div class="radio radio-warning radio-inline">
                                <input type="radio" id="pUserMountable" name="user_mountable" value="1" @if($mount->user_mountable) checked @endif>
                                <label for="pUserMountable">True</label>
                            </div>
                        </div>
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
    <section class="collection"><header><h2>Eggs</h2>
            <div class="tools">
                <button class="action primary" data-open data-target="#addEggsModal">Add Eggs</button>
            </div>
        </header>
        <div class="scroll">
            <table class="records">
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th></th>
                </tr>
                @foreach ($mount->eggs as $egg)
                    <tr>
                        <td class="middle"><code>{{ $egg->id }}</code></td>
                        <td class="middle"><a href="{{ route('admin.nests.egg.view', $egg->id) }}">{{ $egg->name }}</a></td>
                        <td class="middle">
                            <button aria-label="Detach egg" data-action="detach-egg" data-id="{{ $egg->id }}" class="action danger"><i class="ui-icon i-trash2"></i></button>
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>
    </section>
    <section class="collection">
        <header>
            <h2>Nodes</h2>
            <div class="tools">
                <button class="action primary" data-open data-target="#addNodesModal">Add Nodes</button>
            </div>
        </header>
        <div class="scroll">
            <table class="records">
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>FQDN</th>
                    <th></th>
                </tr>
                @foreach ($mount->nodes as $node)
                    <tr>
                        <td class="middle"><code>{{ $node->id }}</code></td>
                        <td class="middle"><a href="{{ route('admin.nodes.view', $node->id) }}">{{ $node->name }}</a></td>
                        <td class="middle"><code>{{ $node->fqdn }}</code></td>
                        <td class="middle">
                            <button aria-label="Detach node" data-action="detach-node" data-id="{{ $node->id }}" class="action danger"><i class="ui-icon i-trash2"></i></button>
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>
    </section>
    <dialog class="drawer" id="addEggsModal">
        <form action="{{ route('admin.mounts.eggs', $mount->id) }}" method="POST">
            <header>
                <button type="button" class="close" data-close aria-label="Close">
                    <i class="ui-icon i-x" aria-hidden="true"></i>
                </button>
                <h4 class="modal-title">Add Eggs</h4>
            </header>
            <div class="fields">
                    <div class="field wide">
                        <label for="pEggs">Eggs</label>
                        <select id="pEggs" name="eggs[]" class="control" multiple>
                                    @foreach ($eggs as $egg)
                                        @if (! in_array($egg->id, $mount->eggs->pluck('id')->toArray()))
                                            <option value="{{ $egg->id }}">{{ $egg->name }}</option>
                                        @endif
                                    @endforeach
                        </select>
                    </div>
            </div>
            <footer class="actions">
                {!! csrf_field() !!}
                <button type="button" class="action secondary" data-close>Cancel</button>
                <button type="submit" class="action primary">Add</button>
            </footer>
        </form>
    </dialog>
    <dialog class="drawer" id="addNodesModal">
        <form action="{{ route('admin.mounts.nodes', $mount->id) }}" method="POST">
            <header>
                <button type="button" class="close" data-close aria-label="Close">
                    <i class="ui-icon i-x" aria-hidden="true"></i>
                </button>
                <h4 class="modal-title">Add Nodes</h4>
            </header>
            <div class="fields">
                    <div class="field wide">
                        <label for="pNodes">Nodes</label>
                        <select id="pNodes" name="nodes[]" class="control" multiple>
                            @foreach ($locations as $location)
                                <optgroup label="{{ $location->long }} ({{ $location->short }})">
                                    @foreach ($location->nodes as $node)
                                        @if (! in_array($node->id, $mount->nodes->pluck('id')->toArray()))
                                            <option value="{{ $node->id }}">{{ $node->name }}</option>
                                        @endif
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
            </div>
            <footer class="actions">
                {!! csrf_field() !!}
                <button type="button" class="action secondary" data-close>Cancel</button>
                <button type="submit" class="action primary">Add</button>
            </footer>
        </form>
    </dialog>
@endsection
@section('footer-scripts')
    @parent

    <script>
        $(document).ready(function() {
            $('#pEggs').select2({
                dropdownParent: $('#addEggsModal'),
                placeholder: 'Select eggs..',
            });

            $('#pNodes').select2({
                dropdownParent: $('#addNodesModal'),
                placeholder: 'Select nodes..',
            });

            $('button[data-action="detach-egg"]').click(function (event) {
                event.preventDefault();

                const element = $(this);
                const eggId = $(this).data('id');

                $.ajax({
                    method: 'DELETE',
                    url: '/admin/mounts/' + {{ $mount->id }} + '/eggs/' + eggId,
                    headers: { 'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content') },
                }).done(function () {
                    element.parent().parent().addClass('warning').delay(100).fadeOut();
                    ravenPrompt({ type: 'success', title: 'Egg detached.' });
                }).fail(function (jqXHR) {
                    console.error(jqXHR);
                    ravenPrompt({
                        title: 'Whoops!',
                        text: jqXHR.responseJSON.error,
                        type: 'error'
                    });
                });
            });

            $('button[data-action="detach-node"]').click(function (event) {
                event.preventDefault();

                const element = $(this);
                const nodeId = $(this).data('id');

                $.ajax({
                    method: 'DELETE',
                    url: '/admin/mounts/' + {{ $mount->id }} + '/nodes/' + nodeId,
                    headers: { 'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content') },
                }).done(function () {
                    element.parent().parent().addClass('warning').delay(100).fadeOut();
                    ravenPrompt({ type: 'success', title: 'Node detached.' });
                }).fail(function (jqXHR) {
                    console.error(jqXHR);
                    ravenPrompt({
                        title: 'Whoops!',
                        text: jqXHR.responseJSON.error,
                        type: 'error'
                    });
                });
            });
        });
    </script>
@endsection
