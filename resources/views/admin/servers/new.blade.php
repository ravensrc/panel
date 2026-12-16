@extends('layouts.admin')
@section('title')
    New Server
@endsection
@section('content-header')
    <h1>Create Server</h1>
@endsection
@section('content')
<form data-setup action="{{ route('admin.servers.new') }}" method="POST">
    <section class="chapter" data-step="Placement">
        <header>
            <h2>Identity & ownership</h2>
        </header>
        <div class="fields">
                <div class="field">
                    <label for="pName">Server Name</label>
                    <input type="text" class="control" id="pName" name="name" value="{{ old('name') }}" placeholder="Server Name">
                    <p class="small text-muted">Character limits: <code>a-z A-Z 0-9 _ - .</code> and <code>[Space]</code>.</p>
                </div>
                <div class="field">
                    <label for="pUserId">Server Owner</label>
                    <select id="pUserId" name="owner_id" class="control" style="padding-left:0;"></select>
                    <p class="small text-muted">Email address of the Server Owner.</p>
                </div>
                <div class="field">
                    <label for="pDescription" class="control-label">Server Description</label>
                    <textarea id="pDescription" name="description" rows="3" class="control">{{ old('description') }}</textarea>
                    <p class="text-muted small">A brief description of this server.</p>
                </div>
                <div class="field">
                    <div class="checkbox checkbox-primary">
                        <input id="pStartOnCreation" name="start_on_completion" type="checkbox" {{ \ravensrc\Helpers\Utilities::checked('start_on_completion', 1) }} />
                        <label for="pStartOnCreation" class="strong">Start Server when Installed</label>
                    </div>
                </div>
        </div>
    </section>
    <section class="chapter" data-step="Placement">
        <div class="overlay" id="allocationLoader" style="display:none;"><i class="ui-icon i-refresh-cw is-spinning"></i></div>
        <header>
            <h2>Network bindings</h2>
        </header>
        <div class="fields">
            <div class="field">
                <label for="pNodeId">Node</label>
                <select name="node_id" id="pNodeId" class="control">
                    @foreach($locations as $location)
                        <optgroup label="{{ $location->long }} ({{ $location->short }})">
                        @foreach($location->nodes as $node)
                        <option value="{{ $node->id }}"
                            @if($location->id === old('location_id')) selected @endif
                        >{{ $node->name }}</option>
                        @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <p class="small text-muted">The node which this server will be deployed to.</p>
            </div>
            <div class="field">
                <label for="pAllocation">Default Allocation</label>
                <select id="pAllocation" name="allocation_id" class="control"></select>
                <p class="small text-muted">The main allocation that will be assigned to this server.</p>
            </div>
            <div class="field">
                <label for="pAllocationAdditional">Additional Allocation(s)</label>
                <select id="pAllocationAdditional" name="allocation_additional[]" class="control" multiple></select>
                <p class="small text-muted">Additional allocations to assign to this server on creation.</p>
            </div>
        </div>
    </section>
    <section class="chapter" data-step="Limits">
        <div class="overlay" id="allocationLoader" style="display:none;"><i class="ui-icon i-refresh-cw is-spinning"></i></div>
        <header>
            <h2>Service quotas</h2>
        </header>
        <div class="fields">
            <div class="field">
                <label for="pDatabaseLimit" class="control-label">Database Limit</label>
                <div>
                    <input type="text" id="pDatabaseLimit" name="database_limit" class="control" value="{{ old('database_limit', 0) }}"/>
                </div>
                <p class="text-muted small">The total number of databases a user is allowed to create for this server.</p>
            </div>
            <div class="field">
                <label for="pAllocationLimit" class="control-label">Allocation Limit</label>
                <div>
                    <input type="text" id="pAllocationLimit" name="allocation_limit" class="control" value="{{ old('allocation_limit', 0) }}"/>
                </div>
                <p class="text-muted small">The total number of allocations a user is allowed to create for this server.</p>
            </div>
            <div class="field">
                <label for="pBackupLimit" class="control-label">Backup Limit</label>
                <div>
                    <input type="text" id="pBackupLimit" name="backup_limit" class="control" value="{{ old('backup_limit', 0) }}"/>
                </div>
                <p class="text-muted small">The total number of backups that can be created for this server.</p>
            </div>
        </div>
    </section>
    <section class="chapter" data-step="Limits">
        <header>
            <h2>Compute & storage</h2>
        </header>
        <div class="fields">
            @include('admin.servers.partials.limit', ['id'=>'pCPU','name'=>'cpu','label'=>'CPU limit','hint'=>'100% allows one logical thread. Use 50% for half a thread.','unit'=>'%','default'=>0])
            <div class="field">
                <label for="pThreads">CPU Pinning</label>
                <div>
                    <input type="text" id="pThreads" name="threads" class="control" value="{{ old('threads') }}" />
                </div>
                <p class="text-muted small"><strong>Advanced:</strong> Enter the specific CPU threads that this process can run on, or leave blank to allow all threads. This can be a single number, or a comma separated list. Example: <code>0</code>, <code>0-1,3</code>, or <code>0,1,3,4</code>.</p>
            </div>
        </div>
        <div class="fields">
            @include('admin.servers.partials.limit', ['id'=>'pMemory','name'=>'memory','label'=>'Memory','hint'=>'Maximum RAM available to this container.'])
            @include('admin.servers.partials.limit', ['id'=>'pSwap','name'=>'swap','label'=>'Swap','hint'=>'Use 0 to disable swap.','default'=>0,'unlimited'=>-1])
        </div>
        <div class="fields">
            @include('admin.servers.partials.limit', ['id'=>'pDisk','name'=>'disk','label'=>'Disk space','hint'=>'Exceeding this limit stops the server and prevents it from starting.'])
            <div class="field">
                <label for="pIO">Block IO Weight</label>
                <div>
                    <input type="text" id="pIO" name="io" class="control" value="{{ old('io', 500) }}" />
                </div>
                <p class="text-muted small"><strong>Advanced</strong>: The IO performance of this server relative to other <em>running</em> containers on the system. Value should be between <code>10</code> and <code>1000</code>. Please see <a href="https://docs.docker.com/engine/reference/run/#block-io-bandwidth-blkio-constraint" target="_blank">this documentation</a> for more information about it.</p>
            </div>
            <div class="field wide">
                <div class="checkbox checkbox-primary">
                    <input type="checkbox" id="pOomDisabled" name="oom_disabled" value="0" {{ \ravensrc\Helpers\Utilities::checked('oom_disabled', 0) }} />
                    <label for="pOomDisabled" class="strong">Enable OOM Killer</label>
                </div>
                <p class="small text-muted">Terminates the server if it breaches the memory limits. Enabling OOM killer may cause server processes to exit unexpectedly.</p>
            </div>
        </div>
    </section>
    <section class="chapter egg-picker" data-step="Application">
        <header>
            <h2>Choose an application</h2>
            <input type="search" id="find-egg" placeholder="Search eggs or categories" aria-label="Search eggs or categories">
        </header>
        <div class="catalog" role="radiogroup" aria-label="Application">
            @foreach ($eggs as $egg)
                <article class="egg-card">
                    <label>
                        <input type="radio" name="egg_id" value="{{ $egg->id }}" required
                            @checked(old('egg_id', $eggs->first()?->id) == $egg->id)>
                        @include('admin.eggs.art')
                        <span class="egg-name">{{ $egg->name }}</span>
                        <small>{{ $egg->category ?: 'Uncategorized' }}</small>
                    </label>
                </article>
            @endforeach
        </div>
        <p id="no-eggs" hidden>No matching eggs.</p>
        <div id="egg-options">
            <label for="pDefaultContainer">Container image</label>
            <select id="pDefaultContainer" name="image" class="control"></select>
            <label for="pDefaultContainerCustom">Custom image override</label>
            <input id="pDefaultContainerCustom" name="custom_image" value="{{ old('custom_image') }}" placeholder="Optional registry image">
            <label><input type="checkbox" name="skip_scripts" value="1" @checked(old('skip_scripts'))> Skip install script</label>
        </div>
    </section>
    <section class="chapter" data-step="Launch">
        <header>
            <h2>Launch command</h2>
        </header>
        <div class="fields">
            <div class="field wide">
                <label for="pStartup">Startup Command</label>
                <input type="text" id="pStartup" name="startup" value="{{ old('startup') }}" class="control" />
                <p class="small text-muted">The following data substitutes are available for the startup command: <code>@{{SERVER_MEMORY}}</code>, <code>@{{SERVER_IP}}</code>, and <code>@{{SERVER_PORT}}</code>. They will be replaced with the allocated memory, server IP, and server port respectively.</p>
            </div>
        </div>
</section>
<section class="chapter" data-step="Launch">
        <header>
            <h2>Environment</h2>
        </header>
        <div class="fields" id="appendVariablesTo"></div>

    </section>
<footer class="commit">
            {!! csrf_field() !!}
            <input type="submit" class="action primary" value="Create Server" />
        </footer>
</form>
@endsection
@section('footer-scripts')
    @parent
    {!! Theme::js('vendor/lodash/lodash.js') !!}

    <script type="application/javascript">
        function serviceVariablesUpdated(eggId, ids) {
            if (String(eggId) !== String(@json(old('egg_id')))) return;
            const values = @json(old('environment', []));
            for (const [key, id] of Object.entries(ids)) {
                if (Object.hasOwn(values, key)) document.getElementById(id).value = values[key];
            }
            const image = @json(old('image'));
            const select = document.getElementById('pDefaultContainer');
            if (Array.from(select.options).some(option => option.value === image)) select.value = image;
            @if(old('startup') !== null)
                $('#pStartup').val(@json(old('startup')));
            @endif
        }
    </script>

    {!! Theme::js('js/admin/new-server.js?v=grid3') !!}

    <script type="application/javascript">
        $(document).ready(function() {
            // Persist 'Server Owner' select2
            @if (old('owner_id'))
                $.ajax({
                    url: '/admin/users/accounts.json?user_id={{ old('owner_id') }}',
                    dataType: 'json',
                }).then(function (data) {
                    initUserIdSelect([ data ]);
                });
            @else
                initUserIdSelect();
            @endif
            // END Persist 'Server Owner' select2

            // Persist 'Node' select2
            @if (old('node_id'))
                $('#pNodeId').val('{{ old('node_id') }}').change();

                // Persist 'Default Allocation' select2
                @if (old('allocation_id'))
                    $('#pAllocation').val('{{ old('allocation_id') }}').change();
                @endif
                // END Persist 'Default Allocation' select2

                // Persist 'Additional Allocations' select2
                @if (old('allocation_additional'))
                    const additional_allocations = [];

                    @for ($i = 0; $i < count(old('allocation_additional')); $i++)
                        additional_allocations.push('{{ old('allocation_additional.'.$i)}}');
                    @endfor

                    $('#pAllocationAdditional').val(additional_allocations).change();
                @endif
                // END Persist 'Additional Allocations' select2
            @endif
            // END Persist 'Node' select2
        });
    </script>
@endsection
