<?php

namespace ravensrc\Http\Controllers\Admin\Nodes;

use Illuminate\View\View;
use ravensrc\Models\Node;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\QueryBuilder;
use ravensrc\Http\Controllers\Controller;

class NodeController extends Controller
{
    /**
     * Returns a listing of nodes on the system.
     */
    public function index(Request $request): View
    {
        $nodes = QueryBuilder::for(
            Node::query()->with('location')->withCount('servers')->withSum('servers', 'memory')->withSum('servers', 'disk')->withSum('servers', 'cpu')
        )
            ->allowedFilters(['uuid', 'name'])
            ->allowedSorts(['id'])
            ->paginate(25);

        return view('admin.nodes.index', ['nodes' => $nodes]);
    }
}
