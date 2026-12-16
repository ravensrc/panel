@extends('layouts.admin')
@section('title','Users')
@section('content-header')
<h1>Users <small>{{ $users->total() }}</small></h1>

@endsection
@section('content')
<section class="register">
<div class="controls">
<form class="tools" method="get"><input class="control" type="search" aria-label="Search Users" name="filter[email]" value="{{ request('filter')['email']??'' }}" placeholder="Search by email"><button class="action secondary">Search</button>@if(request('filter'))<a href="{{ url()->current() }}">Reset</a>@endif</form>
<a class="action primary" href="/admin/users/new">Create user</a>
</div>
<div class="scroll"><table class="records"><thead><tr><th>Account</th><th>Full name</th><th>Role</th><th>Two-factor</th><th>Servers</th></tr></thead><tbody>
@forelse($users as $user)

<tr>
<td><div class="person"><img class="round" width="34" height="34" alt="" src="/profile/avatar/{{ $user->uuid }}"><div><a href="/admin/users/view/{{ $user->id }}">{{ $user->username }}</a><small>{{ $user->email }}</small></div></div></td>

<td><small>#{{ $user->id }}</small>{{ $user->name_first }} {{ $user->name_last }}</td>
<td><span class="signal">{{ $user->root_admin?'Administrator':'User' }}</span></td>
<td>{{ $user->use_totp?'Enabled':'Off' }}</td>

<td><a href="{{ route('admin.servers',['filter[owner_id]'=>$user->id]) }}">{{ $user->servers_count }} owned</a><small>{{ $user->subuser_of_count }} shared</small></td>
</tr>
@empty
<tr class="blank"><td colspan="5"><i class="ui-icon i-search"></i>
<p class="caption">No users to display.</p>
</td></tr>
@endforelse
</tbody></table></div>
</section>
{{ $users->withQueryString()->links('admin.pages') }}
@endsection
