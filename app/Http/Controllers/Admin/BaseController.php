<?php

namespace ravensrc\Http\Controllers\Admin;

use Illuminate\View\View;
use ravensrc\Http\Controllers\Controller;
use ravensrc\Services\Helpers\SoftwareVersionService;

class BaseController extends Controller
{
    /**
     * BaseController constructor.
     */
    public function __construct(private SoftwareVersionService $version)
    {
    }

    /**
     * Return the admin index view.
     */
    public function index(\ravensrc\Services\Monitor $monitor): View
    {
        $snapshot = $monitor->snapshot();
        $counts = \ravensrc\Models\Server::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $power = [];
        foreach ($snapshot['samples'] as $item) {
            if ($item['state'] === 'online') {
                foreach ($item['states'] ?? [] as $state) {
                    $power[$state] = ($power[$state] ?? 0) + 1;
                }
            }
        }

        return view('admin.index', $snapshot + [
            'release' => $this->version->status('panel', config('app.version')),
            'events' => \ravensrc\Models\ActivityLog::with(['actor', 'subjects'])->orderByDesc('timestamp')->limit(9)->get(),
            'statuses' => $counts, 'power' => $power,
            'version' => $this->version,
            'counts' => ['servers' => \ravensrc\Models\Server::count(), 'users' => \ravensrc\Models\User::count(), 'nodes' => \ravensrc\Models\Node::count(), 'eggs' => \ravensrc\Models\Egg::count()],
        ]);
    }
}
