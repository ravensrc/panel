@extends('layouts.admin')
@section('title','Locations')
@section('content-header')
<h1>Locations <small>{{ count($locations) }}</small></h1>
@endsection
@section('content')
<section class="register">
<div class="controls">
<div class="tools"><input class="control" type="search" data-find aria-label="Filter Locations" placeholder="Filter Locations"><output></output></div>
<button class="action primary" data-open data-target="#newLocationModal">Add location</button>
</div>
<div class="scroll"><table class="records"><thead><tr><th>Region</th><th>Description</th><th>Nodes</th><th>Servers</th></tr></thead><tbody>
@forelse($locations as $location)
<tr>
<td><a href="/admin/locations/view/{{ $location->id }}">{{ $location->short }}</a><small>Location #{{ $location->id }}</small></td>
<td>{{ $location->long }}</td>
<td>{{ $location->nodes_count }} nodes</td>
<td>{{ $location->servers_count }} servers</td>
</tr>
@empty
<tr class="blank"><td colspan="4"><i class="ui-icon i-search"></i>
<p class="caption">No locations to display.</p>
</td></tr>
@endforelse
</tbody></table></div>
</section>
<dialog class="drawer" id="newLocationModal">
    <form action="{{ route('admin.locations') }}" method="POST">
        <header>
            <button type="button" class="close" data-close aria-label="Close"><i class="ui-icon i-x" aria-hidden="true"></i></button>
            <h4 class="modal-title">Create Location</h4>
        </header>
        <div class="fields">
                    <label for="pShortModal" class="form-label">Short Code</label>
                    <input type="text" name="short" id="pShortModal" class="control" />
                    <p class="text-muted small">A short identifier used to distinguish this location from others. Must be between 1 and 60 characters, for example, <code>us.nyc.lvl3</code>.</p>
                    <label for="pLongModal" class="form-label">Description</label>
                    <textarea name="long" id="pLongModal" class="control" rows="4"></textarea>
                    <p class="text-muted small">A longer description of this location. Must be less than 191 characters.</p>
        </div>
        <footer class="actions">
            {!! csrf_field() !!}
            <button type="button" class="action secondary" data-close>Cancel</button>
            <button type="submit" class="action primary">Create</button>
        </footer>
    </form>
</dialog>
@endsection
