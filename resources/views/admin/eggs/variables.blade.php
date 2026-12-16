@extends('layouts.admin')
@section('title')
    Egg &rarr; {{ $egg->name }} &rarr; Variables
@endsection
@section('content-header')
    <h1>{{ $egg->name }}</h1>
@endsection
@section('content')
@include('admin.context')
<div class="tools"><a href="#" class="action primary" data-open data-target="#newVariableModal">Create New Variable</a></div>
    @foreach($egg->variables as $variable)
    <details class="variable"><summary>{{ $variable->name }} <code>{{ $variable->env_variable }}</code></summary>
        <form action="{{ route('admin.nests.egg.variables.edit', ['egg' => $egg->id, 'variable' => $variable->id]) }}" method="POST">
            <div class="fields">
                <div class="field">
                    <label class="form-label">Name</label>
                    <input type="text" name="name" value="{{ $variable->name }}" class="control" />
                </div>
                <div class="field">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="control" rows="3">{{ $variable->description }}</textarea>
                </div>
                    <div class="field">
                        <label class="form-label">Environment Variable</label>
                        <input type="text" name="env_variable" value="{{ $variable->env_variable }}" class="control" />
                    </div>
                    <div class="field">
                        <label class="form-label">Default Value</label>
                        <input type="text" name="default_value" value="{{ $variable->default_value }}" class="control" />
                    </div>
                        <p class="text-muted small">This variable can be accessed in the startup command by using <code>{{ $variable->env_variable }}</code>.</p>
                <div class="field">
                    <label class="form-label">Permissions</label>
                    <select name="options[]" class="pOptions control" multiple>
                        <option value="user_viewable" {{ (! $variable->user_viewable) ?: 'selected' }}>Users Can View</option>
                        <option value="user_editable" {{ (! $variable->user_editable) ?: 'selected' }}>Users Can Edit</option>
                    </select>
                </div>
                <div class="field">
                    <label class="form-label">Input Rules</label>
                    <input type="text" name="rules" class="control" value="{{ $variable->rules }}" />
                    <p class="text-muted small">These rules are defined using standard <a href="https://laravel.com/docs/11.x/validation#available-validation-rules" target="_blank">Laravel Framework validation rules</a>.</p>
                </div>
            </div>
            <footer class="actions">
                {!! csrf_field() !!}
                <button class="action primary" name="_method" value="PATCH" type="submit">Save</button>
                <button class="action danger muted muted-hover" data-action="delete" name="_method" value="DELETE" type="submit" aria-label="Delete"><i class="ui-icon i-trash2"></i></button>
            </footer>
        </form>
    </details>
    @endforeach
<dialog class="drawer" id="newVariableModal">
    <header>
        <button type="button" class="close" data-close aria-label="Close"><i class="ui-icon i-x" aria-hidden="true"></i></button>
        <h4 class="modal-title">Create New Egg Variable</h4>
    </header>
    <form action="{{ route('admin.nests.egg.variables', $egg->id) }}" method="POST">
        <div class="fields">
            <div class="field">
                <label class="control-label">Name <span class="field-required"></span></label>
                <input type="text" name="name" class="control" value="{{ old('name') }}"/>
            </div>
            <div class="field">
                <label class="control-label">Description</label>
                <textarea name="description" class="control" rows="3">{{ old('description') }}</textarea>
            </div>
                <div class="field">
                    <label class="control-label">Environment Variable <span class="field-required"></span></label>
                    <input type="text" name="env_variable" class="control" value="{{ old('env_variable') }}" />
                </div>
                <div class="field">
                    <label class="control-label">Default Value</label>
                    <input type="text" name="default_value" class="control" value="{{ old('default_value') }}" />
                </div>
                    <p class="text-muted small">This variable can be accessed in the startup command by entering <code>@{{environment variable value}}</code>.</p>
            <div class="field">
                <label class="control-label">Permissions</label>
                <select name="options[]" class="pOptions control" multiple>
                    <option value="user_viewable">Users Can View</option>
                    <option value="user_editable">Users Can Edit</option>
                </select>
            </div>
            <div class="field">
                <label class="control-label">Input Rules <span class="field-required"></span></label>
                <input type="text" name="rules" class="control" value="{{ old('rules', 'required|string|max:20') }}" placeholder="required|string|max:20" />
                <p class="text-muted small">These rules are defined using standard <a href="https://laravel.com/docs/11.x/validation#available-validation-rules" target="_blank">Laravel Framework validation rules</a>.</p>
            </div>
        </div>
        <footer class="actions">
            {!! csrf_field() !!}
            <button type="button" class="action secondary" data-close>Close</button>
            <button type="submit" class="action primary">Create Variable</button>
        </footer>
    </form>
</dialog>
@endsection
@section('footer-scripts')
    @parent
    <script>
        $('.pOptions').each(function () { $(this).select2({dropdownParent: $(this).closest('dialog').length ? $(this).closest('dialog') : $(document.body)}); });

    </script>
@endsection
