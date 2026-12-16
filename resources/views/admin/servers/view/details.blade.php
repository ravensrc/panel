@extends('layouts.admin')
@section('title')
    Server — {{ $server->name }}: Details
@endsection
@section('content-header')
    <h1>{{ $server->name }}</h1>
@endsection
@section('content')
@include('admin.context')
<section class="chapter">
    <header>
        <h2>Ownership & metadata</h2>
    </header>
    <form action="{{ route('admin.servers.view.details', $server->id) }}" method="POST">
        <div class="fields">
            <div class="field">
                <label for="name" class="control-label">Server Name <span class="field-required"></span></label>
                <input type="text" name="name" value="{{ old('name', $server->name) }}" class="control" />
                <p class="text-muted small">Character limits: <code>a-zA-Z0-9_-</code> and <code>[Space]</code>.</p>
            </div>
            <div class="field">
                <label for="external_id" class="control-label">External Identifier</label>
                <input type="text" name="external_id" value="{{ old('external_id', $server->external_id) }}" class="control" />
                <p class="text-muted small">Leave empty to not assign an external identifier for this server. The external ID should be unique to this server and not be in use by any other servers.</p>
            </div>
            <div class="field">
                <label for="pUserId" class="control-label">Server Owner <span class="field-required"></span></label>
                <select name="owner_id" class="control" id="pUserId">
                    <option value="{{ $server->owner_id }}" selected>{{ $server->user->email }}</option>
                </select>
                <p class="text-muted small">You can change the owner of this server by changing this field to an email matching another use on this system. If you do this a new daemon security token will be generated automatically.</p>
            </div>
            <div class="field">
                <label for="description" class="control-label">Server Description</label>
                <textarea name="description" rows="3" class="control">{{ old('description', $server->description) }}</textarea>
                <p class="text-muted small">A brief description of this server.</p>
            </div>
        </div>
        <footer class="actions">
            {!! csrf_field() !!}
            {!! method_field('PATCH') !!}
            <input type="submit" class="action primary" value="Update Details" />
        </footer>
    </form>
</section>
@endsection
@section('footer-scripts')
    @parent
    <script>
    function escapeHtml(str) {
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }

    $('#pUserId').select2({
        ajax: {
            url: '/admin/users/accounts.json',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    filter: { email: params.term },
                    page: params.page,
                };
            },
            processResults: function (data, params) {
                return { results: data };
            },
            cache: true,
        },
        escapeMarkup: function (markup) { return markup; },
        minimumInputLength: 2,
        templateResult: function (data) {
            if (data.loading) return escapeHtml(data.text);

            return '<div class="user-block"> \
                <img class="img-circle img-bordered-xs" src="/profile/avatar/' + encodeURIComponent(data.uuid) + '" alt="User Image"> \
                <span class="username"> \
                    <a href="#">' + escapeHtml(data.name_first) + ' ' + escapeHtml(data.name_last) +'</a> \
                </span> \
                <span class="description"><strong>' + escapeHtml(data.email) + '</strong> - ' + escapeHtml(data.username) + '</span> \
            </div>';
        },
        templateSelection: function (data) {
            if (typeof data.name_first === 'undefined') {
                data = {
                    uuid: '{{ $server->user->uuid }}',
                    name_first: '{{ $server->user->name_first }}',
                    name_last: '{{ $server->user->name_last }}',
                    email: '{{ $server->user->email }}',
                    id: {{ $server->owner_id }}
                };
            }

            return '<div> \
                <span> \
                    <img class="img-rounded img-bordered-xs" src="/profile/avatar/' + encodeURIComponent(data.uuid) + '" style="height:28px;margin-top:-4px;" alt="User Image"> \
                </span> \
                <span style="padding-left:5px;"> \
                    ' + escapeHtml(data.name_first) + ' ' + escapeHtml(data.name_last) + ' (<strong>' + escapeHtml(data.email) + '</strong>) \
                </span> \
            </div>';
        }
    });
    </script>
@endsection
