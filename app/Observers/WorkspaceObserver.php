<?php

namespace ravensrc\Observers;

use ravensrc\Models\User;
use ravensrc\Models\Backup;
use ravensrc\Models\Server;
use ravensrc\Services\Inbox;
use ravensrc\Facades\Activity;
use Illuminate\Database\Eloquent\Model;

final class WorkspaceObserver
{
    public function created(Model $model): void
    {
        $this->record($model, 'created');
    }

    public function deleted(Model $model): void
    {
        $this->record($model, 'deleted');
        if ($model instanceof User && $model->avatar_path) {
            $path = $model->avatar_path;
            \Illuminate\Support\Facades\DB::afterCommit(fn () => \Illuminate\Support\Facades\Storage::disk('local')->delete($path));
        }
    }

    public function updated(Model $model): void
    {
        $this->record($model, 'updated');
        if ($model instanceof User && $model->wasChanged(['email', 'password', 'use_totp'])) {
            Inbox::send($model, 'Account security settings changed');
        }
        if ($model instanceof Backup && $model->wasChanged('completed_at') && $model->completed_at) {
            $this->notifyOwner($model->server, $model->is_successful ? 'Backup completed' : 'Backup failed', $model->uuid);
        }
        if ($model instanceof Server && $model->wasChanged('status')) {
            $message = match ($model->status) {
                Server::STATUS_SUSPENDED => 'Server suspended',
                Server::STATUS_INSTALL_FAILED, Server::STATUS_REINSTALL_FAILED => 'Installation failed',
                null => match ($model->getOriginal('status')) {
                    Server::STATUS_INSTALLING => 'Installation completed',
                    Server::STATUS_SUSPENDED => 'Server reactivated',
                    default => null,
                },
                default => null,
            };
            if ($message) {
                $this->notifyOwner($model, $message);
            }
        }
    }

    private function notifyOwner(?Server $server, string $message, ?string $key = null): void
    {
        $owner = $server?->user;
        if ($owner) {
            Inbox::send($owner, $message, $server, $key);
        }
    }

    private function record(Model $model, string $verb): void
    {
        if (!request()->is('admin/*', 'api/application/*')) {
            return;
        }
        // User creation is already audited by UserCreationService. Token usage updates on every request.
        if (($model instanceof User && $verb === 'created')
            || ($model instanceof \ravensrc\Models\ApiKey && $verb === 'updated')) {
            return;
        }
        $resource = strtolower(class_basename($model));
        Activity::event("admin:$resource.$verb")->subject($model)->log();
    }
}
