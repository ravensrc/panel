<?php

namespace ravensrc\Http\Controllers\Admin;

use ravensrc\Models\Egg;
use Illuminate\View\View;
use ravensrc\Models\Node;
use ravensrc\Models\User;
use Illuminate\Http\Request;
use ravensrc\Jobs\MonitorNode;
use ravensrc\Services\Monitor;
use ravensrc\Models\ActivityLog;
use Illuminate\Support\Facades\Cache;

class WorkspaceController
{
    public function eggs(Request $request): View
    {
        $filters = $request->validate(['q' => 'nullable|string|max:100', 'category' => 'nullable|string|max:80']);
        $eggs = Egg::withCount('servers')
            ->when($filters['q'] ?? null, fn ($query, $q) => $query->where('name', 'like', "%$q%"))
            ->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category', $category))
            ->orderBy('name')->paginate(24)->withQueryString();

        return view('admin.eggs.catalog', ['eggs' => $eggs, 'categories' => Egg::whereNotNull('category')->distinct()->orderBy('category')->pluck('category')]);
    }

    public function activity(Request $request): View
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100', 'type' => 'nullable|string|max:32',
            'from' => 'nullable|date_format:Y-m-d', 'until' => 'nullable|date_format:Y-m-d',
        ]);
        $events = ActivityLog::with(['actor', 'subjects'])
            ->when($filters['q'] ?? null, fn ($query, $q) => $query->where(fn ($match) => $match
                ->where('event', 'like', "%$q%")
                ->orWhereHasMorph('actor', [User::class], fn ($user) => $user->where('username', 'like', "%$q%"))
                ->orWhereHas('subjects', fn ($rows) => $rows->where('subject_id', ctype_digit($q) ? $q : -1))))
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('event', 'like', "$type:%"))
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->where('timestamp', '>=', $date))
            ->when($filters['until'] ?? null, fn ($query, $date) => $query->where('timestamp', '<', \Carbon\Carbon::parse($date)->addDay()))
            ->orderByDesc('timestamp')->orderByDesc('id')->paginate(40)->withQueryString();

        return view('admin.activity', compact('events'));
    }

    public function checkServices(Monitor $monitor): View
    {
        $monitor->collect();

        return view('admin.diagnostics', $monitor->snapshot());
    }

    public function checkNode(Node $node, Monitor $monitor): View
    {
        $lock = Cache::lock('monitor:direct:' . $node->id, 80);
        abort_unless($lock->get(), 409);
        try {
            app()->call([new MonitorNode($node->id), 'handle']);
            $sample = $monitor->sample($node);
            abort_if($sample['state'] === 'pending', 503);
            $node->loadCount('servers');
            foreach (['memory', 'disk', 'cpu'] as $field) {
                $node->loadSum('servers', $field);
            }

            return view('admin.node-reading', compact('node', 'sample'));
        } finally {
            $lock->release();
        }
    }

    public function health(Request $request, Monitor $monitor): View
    {
        return view($request->query('snapshot') === '1' ? 'admin.diagnostics' : 'admin.health', $monitor->snapshot());
    }
}
