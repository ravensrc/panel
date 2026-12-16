<?php

namespace ravensrc\Http\Controllers\Base;

use ravensrc\Models\User;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use ravensrc\Facades\Activity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProfileController
{
    public function settings(Request $request)
    {
        $user = $request->user();

        return response()->json($user->only(['username', 'name_first', 'name_last', 'email', 'language', 'gravatar']) + [
            'languages' => $user->getAvailableLanguages(true), 'custom_avatar' => (bool) $user->avatar_path,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'username' => ['required', 'string', 'max:191', new \ravensrc\Rules\Username(), \Illuminate\Validation\Rule::unique('users', 'username')->ignore($user->id)],
            'name_first' => 'required|string|max:191', 'name_last' => 'required|string|max:191',
            'language' => ['required', \Illuminate\Validation\Rule::in(array_keys($user->getAvailableLanguages()))],
            'gravatar' => 'required|boolean', 'password' => 'required|string|current_password:web',
        ]);
        unset($data['password']);
        $user->fill($data);
        $fields = array_keys($user->getDirty());
        if ($fields) {
            $user->saveOrFail();
            Activity::event('user:profile.updated')->property('fields', $fields)->subject($user)->log();
        }

        return $this->settings($request);
    }

    public function avatar(Request $request, string $uuid)
    {
        $viewer = $request->user();
        $user = $viewer->uuid === $uuid ? $viewer : User::where('uuid', $uuid)->firstOrFail();
        abort_unless($viewer->is($user) || $viewer->root_admin
            || $viewer->accessibleServers()->whereIn('servers.id', $user->accessibleServers()->select('servers.id'))->exists(), 404);

        if ($user->avatar_path && Storage::disk('local')->exists($user->avatar_path)) {
            return Storage::disk('local')->response($user->avatar_path, 'avatar.png', [
                'Content-Type' => 'image/png', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        $hash = hash('sha256', strtolower(trim($user->email)));

        return redirect()->away($user->gravatar ? "https://www.gravatar.com/avatar/$hash?s=256&d=404" : url('/avatar.svg'))
            ->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function upload(Request $request)
    {
        $request->validate(['avatar' => 'required|file|max:4096|mimes:jpeg,jpg,png,webp|dimensions:min_width=32,min_height=32,max_width=4096,max_height=4096']);
        $file = $request->file('avatar');
        [$width, $height] = getimagesize($file->getRealPath());
        $image = $width * $height <= 10000000 ? @imagecreatefromstring($file->get()) : false;
        if (!$image) {
            throw ValidationException::withMessages(['avatar' => 'Choose a valid image up to 10 megapixels.']);
        }
        $side = min($width, $height);
        $output = imagecreatetruecolor(384, 384);
        imagecopyresampled($output, $image, 0, 0, intdiv($width - $side, 2), intdiv($height - $side, 2), 384, 384, $side, $side);
        $path = 'avatars/' . Str::uuid() . '.png';
        ob_start();
        imagepng($output);
        $bytes = ob_get_clean();
        abort_unless($bytes && Storage::disk('local')->put($path, $bytes, 'private'), 500);

        return $this->replace($request, $path);
    }

    public function remove(Request $request)
    {
        return $this->replace($request, null);
    }

    private function replace(Request $request, ?string $path)
    {
        $old = DB::transaction(function () use ($request, $path) {
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            $old = $user->avatar_path;
            $user->forceFill(['avatar_path' => $path])->saveOrFail();
            Activity::event($path ? 'user:avatar.update' : 'user:avatar.remove')->subject($user)->log();

            return $old;
        });
        if ($old) {
            Storage::disk('local')->delete($old);
        }

        return response()->noContent();
    }
}
