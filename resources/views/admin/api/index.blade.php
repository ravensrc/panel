@extends('layouts.admin')
@section('title','Application API')
@section('content-header')
<h1>Application credentials</h1>
@endsection
@section('content')
<section class="register">
<div class="controls">
<div class="tools"><input class="control" type="search" data-find aria-label="Find credential" placeholder="Filter by memo or owner"><output></output></div>
<a href="{{ route('admin.api.new') }}" class="action primary">Create credential</a>
</div>
<div class="scroll"><table class="records"><thead><tr><th>Credential</th><th>Owner</th><th>Created</th><th>Last used</th><th>Access</th></tr></thead><tbody>
@forelse($keys as $key)
<tr>
<td><b>{{ $key->memo }}</b><small>{{ $key->identifier }}</small>
@if(Auth::user()->is($key->user))
<details><summary>Reveal key</summary><code>{{ $key->identifier . decrypt($key->token) }}</code></details>
@endif</td>

<td><a href="{{ route('admin.users.view',$key->user->id) }}">{{ $key->user->username }}</a></td>

<td>@datetimeHuman($key->created_at)</td>

<td>@if($key->last_used_at) @datetimeHuman($key->last_used_at) @else Never @endif</td>

<td><button class="action danger" data-action="revoke-key" data-attr="{{ $key->identifier }}">Revoke</button></td>
</tr>
@empty
<tr class="blank"><td colspan="5"><i class="ui-icon i-search"></i>
<p>No credentials issued. Create an application key for a trusted integration and limit it to the permissions it needs.</p>
</td></tr>
@endforelse
</tbody></table></div>
</section>
@endsection
@section('footer-scripts')
    @parent
    <script>
        $(document).ready(function() {
            $('[data-action="revoke-key"]').click(function (event) {
                var self = $(this);
                event.preventDefault();
                ravenPrompt({
                    type: 'error',
                    title: 'Revoke API Key',
                    text: 'Once this API key is revoked any applications currently using it will stop working.',
                    showCancelButton: true,
                    allowOutsideClick: true,
                    closeOnConfirm: false,
                    confirmButtonText: 'Revoke',
                    confirmButtonColor: '#d9534f',
                    showLoaderOnConfirm: true
                }, function () {
                    $.ajax({
                        method: 'DELETE',
                        url: '/admin/api/revoke/' + self.data('attr'),
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        }
                    }).done(function () {
                        ravenPrompt({
                            type: 'success',
                            title: '',
                            text: 'API Key has been revoked.'
                        });
                        self.parent().parent().slideUp();
                    }).fail(function (jqXHR) {
                        console.error(jqXHR);
                        ravenPrompt({
                            type: 'error',
                            title: 'Whoops!',
                            text: 'An error occurred while attempting to revoke this key.'
                        });
                    });
                });
            });
        });
    </script>
@endsection
