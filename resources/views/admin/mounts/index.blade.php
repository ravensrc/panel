@extends('layouts.admin')
@section('title','Mounts')
@section('content-header')
<h1>Mounts <small>{{ count($mounts) }}</small></h1>
@endsection
@section('content')
<section class="register">
<div class="controls">
<div class="tools"><input class="control" type="search" data-find aria-label="Filter Mounts" placeholder="Filter Mounts"><output></output></div>
<button class="action primary" data-open data-target="#newMountModal">Add mount</button>
</div>
<div class="scroll"><table class="records"><thead><tr><th>Volume</th><th>Source</th><th>Destination</th><th>Attached resources</th></tr></thead><tbody>
@forelse($mounts as $mount)
<tr>
<td><a href="/admin/mounts/view/{{ $mount->id }}">{{ $mount->name }}</a><small>Mount #{{ $mount->id }}</small></td>
<td><code>{{ $mount->source }}</code></td>
<td><code>{{ $mount->target }}</code></td>
<td>{{ $mount->eggs_count }} eggs<small>{{ $mount->nodes_count }} nodes &middot; {{ $mount->servers_count }} servers</small></td>
</tr>
@empty
<tr class="blank"><td colspan="4"><i class="ui-icon i-search"></i>
<p class="caption">No mounts to display.</p>
</td></tr>
@endforelse
</tbody></table></div>
</section>
<dialog class="drawer" id="newMountModal">
        <form action="{{ route('admin.mounts') }}" method="POST">
            <header>
                <button type="button" class="close" data-close aria-label="Close">
                    <i class="ui-icon i-x" aria-hidden="true"></i>
                </button>
                <h4 class="modal-title">Create Mount</h4>
            </header>
            <div class="fields">
                        <label for="pName" class="form-label">Name</label>
                        <input type="text" id="pName" name="name" class="control" />
                        <p class="text-muted small">Unique name used to separate this mount from another.</p>
                        <label for="pDescription" class="form-label">Description</label>
                        <textarea id="pDescription" name="description" class="control" rows="4"></textarea>
                        <p class="text-muted small">A longer description for this mount, must be less than 191 characters.</p>
                        <label for="pSource" class="form-label">Source</label>
                        <input type="text" id="pSource" name="source" class="control" />
                        <p class="text-muted small">File path on the host system to mount to a container.</p>
                        <label for="pTarget" class="form-label">Target</label>
                        <input type="text" id="pTarget" name="target" class="control" />
                        <p class="text-muted small">Where the mount will be accessible inside a container.</p>
                        <label class="form-label">Read Only</label>
                        <div>
                            <div class="radio radio-success radio-inline">
                                <input type="radio" id="pReadOnlyFalse" name="read_only" value="0" checked>
                                <label for="pReadOnlyFalse">False</label>
                            </div>
                            <div class="radio radio-warning radio-inline">
                                <input type="radio" id="pReadOnly" name="read_only" value="1">
                                <label for="pReadOnly">True</label>
                            </div>
                        </div>
                        <p class="text-muted small">Is the mount read only inside the container?</p>
                        <label class="form-label">User Mountable</label>
                        <div>
                            <div class="radio radio-success radio-inline">
                                <input type="radio" id="pUserMountableFalse" name="user_mountable" value="0" checked>
                                <label for="pUserMountableFalse">False</label>
                            </div>
                            <div class="radio radio-warning radio-inline">
                                <input type="radio" id="pUserMountable" name="user_mountable" value="1">
                                <label for="pUserMountable">True</label>
                            </div>
                        </div>
                        <p class="text-muted small">Should users be able to mount this themselves?</p>
            </div>
            <footer class="actions">
                {!! csrf_field() !!}
                <button type="button" class="action secondary" data-close>Cancel</button>
                <button type="submit" class="action primary">Create</button>
            </footer>
        </form>
    </dialog>
@endsection
