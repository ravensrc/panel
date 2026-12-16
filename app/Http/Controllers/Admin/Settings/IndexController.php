<?php

namespace ravensrc\Http\Controllers\Admin\Settings;

use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Prologue\Alerts\AlertsMessageBag;
use Illuminate\Contracts\Console\Kernel;
use ravensrc\Http\Controllers\Controller;
use ravensrc\Traits\Helpers\AvailableLanguages;
use ravensrc\Services\Helpers\SoftwareVersionService;
use ravensrc\Contracts\Repository\SettingsRepositoryInterface;
use ravensrc\Http\Requests\Admin\Settings\BaseSettingsFormRequest;

class IndexController extends Controller
{
    use AvailableLanguages;

    /**
     * IndexController constructor.
     */
    public function __construct(
        private AlertsMessageBag $alert,
        private Kernel $kernel,
        private SettingsRepositoryInterface $settings,
        private SoftwareVersionService $versionService,
    ) {
    }

    /**
     * Render the UI for basic Panel settings.
     */
    public function index(): View
    {
        return view('admin.settings.index', [
            'version' => $this->versionService,
            'languages' => $this->getAvailableLanguages(true),
        ]);
    }

    /**
     * Handle settings update.
     *
     * @throws \ravensrc\Exceptions\Model\DataValidationException
     * @throws \ravensrc\Exceptions\Repository\RecordNotFoundException
     */
    public function update(BaseSettingsFormRequest $request): RedirectResponse
    {
        abort_if(config('ravensrc.load_environment_only'), 403, 'Settings are managed through the environment file.');

        foreach ($request->normalize() as $key => $value) {
            $this->settings->set('settings::' . $key, $value);
        }

        $this->kernel->call('queue:restart');
        $this->alert->success('Panel settings saved.')->flash();

        return redirect()->route('admin.settings');
    }
}
