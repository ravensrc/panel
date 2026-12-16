@include('partials/admin.settings.notice')
@section('settings::nav')
@yield('settings::notice')
<nav class="context" aria-label="Panel settings">
@foreach(['basic'=>['General','admin.settings'],'mail'=>['Email delivery','admin.settings.mail'],'advanced'=>['Advanced','admin.settings.advanced']] as $key=>[$label,$target])
<a href="{{ route($target) }}" @if($activeTab===$key) aria-current="page" @endif>{{ $label }}</a>
@endforeach
</nav>
@endsection
