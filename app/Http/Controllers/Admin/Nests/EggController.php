<?php

namespace ravensrc\Http\Controllers\Admin\Nests;

use ravensrc\Models\Egg;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use ravensrc\Services\Eggs\EggMedia;
use Illuminate\Http\RedirectResponse;
use Prologue\Alerts\AlertsMessageBag;
use ravensrc\Http\Controllers\Controller;
use Illuminate\View\Factory as ViewFactory;
use ravensrc\Services\Eggs\EggUpdateService;
use ravensrc\Services\Eggs\EggCreationService;
use ravensrc\Services\Eggs\EggDeletionService;
use ravensrc\Http\Requests\Admin\Egg\EggFormRequest;
use ravensrc\Contracts\Repository\EggRepositoryInterface;

class EggController extends Controller
{
    /**
     * EggController constructor.
     */
    public function __construct(
        protected AlertsMessageBag $alert,
        protected EggCreationService $creationService,
        protected EggDeletionService $deletionService,
        protected EggRepositoryInterface $repository,
        protected EggUpdateService $updateService,
        protected ViewFactory $view,
    ) {
    }

    /**
     * Handle a request to display the Egg creation page.
     *
     * @throws \ravensrc\Exceptions\Repository\RecordNotFoundException
     */
    public function create(): View
    {

        return view('admin.eggs.new', ['eggs' => Egg::orderBy('name')->get()]);
    }

    /**
     * Handle request to store a new Egg.
     *
     * @throws \ravensrc\Exceptions\Model\DataValidationException
     * @throws \ravensrc\Exceptions\Service\Egg\NoParentConfigurationFoundException
     */
    public function store(EggFormRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['docker_images'] = $this->normalizeDockerImages($data['docker_images'] ?? null);

        $egg = DB::transaction(function () use ($data, $request) {
            $egg = $this->creationService->handle($data);
            app(EggMedia::class)->apply($request, $egg);

            return $egg;
        });
        $this->alert->success(trans('admin/nests.eggs.notices.egg_created'))->flash();

        return redirect()->route('admin.nests.egg.view', $egg->id);
    }

    /**
     * Handle request to view a single Egg.
     */
    public function view(Egg $egg): View
    {
        return view('admin.eggs.view', [
            'eggs' => Egg::where('id', '!=', $egg->id)->orderBy('name')->get(),
            'egg' => $egg,
            'images' => array_map(
                fn ($key, $value) => $key === $value ? $value : "$key|$value",
                array_keys($egg->docker_images),
                $egg->docker_images,
            ),
        ]);
    }

    /**
     * Handle request to update an Egg.
     *
     * @throws \ravensrc\Exceptions\Model\DataValidationException
     * @throws \ravensrc\Exceptions\Repository\RecordNotFoundException
     * @throws \ravensrc\Exceptions\Service\Egg\NoParentConfigurationFoundException
     */
    public function update(EggFormRequest $request, Egg $egg): RedirectResponse
    {
        $data = $request->validated();
        $data['docker_images'] = $this->normalizeDockerImages($data['docker_images'] ?? null);

        DB::transaction(function () use ($egg, $data, $request) {
            $egg = Egg::lockForUpdate()->findOrFail($egg->id);
            $this->updateService->handle($egg, $data);
            app(EggMedia::class)->apply($request, $egg);
        });
        $this->alert->success(trans('admin/nests.eggs.notices.updated'))->flash();

        return redirect()->route('admin.nests.egg.view', $egg->id);
    }

    /**
     * Handle request to destroy an egg.
     *
     * @throws \ravensrc\Exceptions\Service\Egg\HasChildrenException
     * @throws \ravensrc\Exceptions\Service\HasActiveServersException
     */
    public function destroy(Egg $egg): RedirectResponse
    {
        $this->deletionService->handle($egg->id);
        app(EggMedia::class)->discard([$egg->logo_file, $egg->cover_file]);
        $this->alert->success(trans('admin/nests.eggs.notices.deleted'))->flash();

        return redirect()->route('admin.eggs');
    }

    /**
     * Normalizes a string of docker image data into the expected egg format.
     */
    protected function normalizeDockerImages(?string $input = null): array
    {
        $data = array_map(fn ($value) => trim($value), explode("\n", $input ?? ''));

        $images = [];
        // Iterate over the image data provided and convert it into a name => image
        // pairing that is used to improve the display on the front-end.
        foreach ($data as $value) {
            $parts = explode('|', $value, 2);
            $images[$parts[0]] = empty($parts[1]) ? $parts[0] : $parts[1];
        }

        return $images;
    }
}
