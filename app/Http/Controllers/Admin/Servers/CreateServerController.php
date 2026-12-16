<?php

namespace ravensrc\Http\Controllers\Admin\Servers;

use ravensrc\Models\Egg;
use Illuminate\View\View;
use ravensrc\Models\Node;
use ravensrc\Models\Location;
use Illuminate\Http\RedirectResponse;
use Prologue\Alerts\AlertsMessageBag;
use ravensrc\Http\Controllers\Controller;
use ravensrc\Repositories\Eloquent\NodeRepository;
use ravensrc\Http\Requests\Admin\ServerFormRequest;
use ravensrc\Services\Servers\ServerCreationService;

class CreateServerController extends Controller
{
    /**
     * CreateServerController constructor.
     */
    public function __construct(
        private AlertsMessageBag $alert,
        private NodeRepository $nodeRepository,
        private ServerCreationService $creationService,
    ) {
    }

    /**
     * Displays the create server page.
     *
     * @throws \ravensrc\Exceptions\Repository\RecordNotFoundException
     */
    public function index(): View|RedirectResponse
    {
        $nodes = Node::all();
        if (count($nodes) < 1) {
            $this->alert->warning(trans('admin/server.alerts.node_required'))->flash();

            return redirect()->route('admin.nodes');
        }

        $eggs = Egg::with('variables')->orderBy('name')->get()->keyBy('id');

        \JavaScript::put([
            'nodeData' => $this->nodeRepository->getNodesForServerCreation(),
            'eggs' => $eggs,
        ]);

        return view('admin.servers.new', [
            'locations' => Location::all(),
            'eggs' => $eggs,
        ]);
    }

    /**
     * Create a new server on the remote system.
     *
     * @throws \Illuminate\Validation\ValidationException
     * @throws \ravensrc\Exceptions\DisplayException
     * @throws \ravensrc\Exceptions\Service\Deployment\NoViableAllocationException
     * @throws \ravensrc\Exceptions\Service\Deployment\NoViableNodeException
     * @throws \Throwable
     */
    public function store(ServerFormRequest $request): RedirectResponse
    {
        $data = $request->except(['_token']);
        if (!empty($data['custom_image'])) {
            $data['image'] = $data['custom_image'];
            unset($data['custom_image']);
        }

        $server = $this->creationService->handle($data);

        $this->alert->success(trans('admin/server.alerts.server_created'))->flash();

        return new RedirectResponse('/admin/servers/view/' . $server->id);
    }
}
