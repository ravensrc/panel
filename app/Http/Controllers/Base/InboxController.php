<?php

namespace ravensrc\Http\Controllers\Base;

use ravensrc\Models\Server;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InboxController
{
    private function visible(Request $request)
    {
        $id = $request->user()->id;

        return DB::table('inbox')->where('user_id', $id)->where(fn ($query) => $query->whereNull('server_id')
            ->orWhereIn('server_id', Server::where('owner_id', $id)->select('id')));
    }

    public function index(Request $request)
    {
        $query = $this->visible($request);
        $page = (clone $query)->orderByDesc('id')->simplePaginate(15);
        $servers = Server::where('owner_id', $request->user()->id)->whereIn('id', $page->pluck('server_id'))->get()->keyBy('id');
        $items = $page->getCollection()->map(function ($item) use ($servers) {
            $server = $servers->get($item->server_id);
            $identifier = $server && config('ravensrc.features.new_server_identifiers') ? $server->identifier : $server?->uuidShort;

            return [
                'id' => $item->id, 'title' => $item->event,
                'type' => $item->server_id ? 'server' : 'security',
                'severity' => match (true) {
                    str_ends_with($item->event, 'failed') => 'critical',
                    str_ends_with($item->event, 'suspended'), str_ends_with($item->event, 'removed') => 'warning',
                    default => 'info',
                }, 'server' => $server?->name,
                'url' => $server ? '/server/' . $identifier : '/account',
                'read' => (bool) $item->read_at, 'time' => \Carbon\Carbon::parse($item->created_at)->toISOString(),
            ];
        });

        return ['items' => $items, 'more' => $page->hasMorePages(), 'unread' => $query->whereNull('read_at')->count(),
            'enabled' => (bool) $request->user()->server_notifications];
    }

    public function read(Request $request)
    {
        $request->validate(['id' => 'required_without:all|integer|min:1', 'all' => 'sometimes|accepted']);
        $this->visible($request)->whereNull('read_at')->when(!$request->boolean('all'), fn ($q) => $q->where('id', $request->input('id')))
            ->update(['read_at' => now()]);

        return response()->noContent();
    }

    public function preferences(Request $request)
    {
        $request->validate(['enabled' => 'required|boolean']);
        $request->user()->forceFill(['server_notifications' => $request->boolean('enabled')])->saveOrFail();

        return response()->noContent();
    }
}
