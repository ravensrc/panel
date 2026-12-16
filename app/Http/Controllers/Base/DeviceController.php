<?php

namespace ravensrc\Http\Controllers\Base;

use Illuminate\Http\Request;
use ravensrc\Facades\Activity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use ravensrc\Services\BrowserSessions as Devices;

final class DeviceController
{
    public function index(Request $request)
    {
        $user = $request->user();
        $current = $request->session()->get(Devices::KEY);

        return response()->json(DB::table('browser_sessions')->where('user_id', $user->id)->where('expires_at', '>', now())
            ->where('password_stamp', Devices::stamp($user))->orderByDesc('last_active')->get()->map(function ($d) use ($current) {
                $browser = 'Unknown browser';
                $system = 'Unknown system';
                foreach (['EdgA?' => 'Edge', 'OPR' => 'Opera', 'Firefox|FxiOS' => 'Firefox', 'Chrome|CriOS' => 'Chrome', 'Version' => 'Safari'] as $pattern => $name) {
                    if (preg_match("~(?:$pattern)/([0-9.]+)~", $d->agent, $m)) {
                        $browser = $name . ' ' . $m[1];
                        break;
                    }
                }
                if (preg_match('~(Windows NT|Android|(?:iPhone )?OS|Mac OS X|CrOS \S+) ([0-9._]+)~i', $d->agent, $m)) {
                    $system = ($m[1] === 'Windows NT' && $m[2] === '10.0') ? 'Windows 10 or 11' : str_replace(['iPhone OS', 'Mac OS X'], ['iOS', 'macOS'], $m[1]) . ' ' . str_replace('_', '.', $m[2]);
                } elseif (str_contains($d->agent, 'Linux')) {
                    $system = 'Linux';
                }
                $type = preg_match('/iPad|Tablet|Android(?!.*Mobile)/i', $d->agent) ? 'Tablet' : (preg_match('/Mobile|iPhone/i', $d->agent) ? 'Phone' : ($system === 'Unknown system' ? 'Unknown' : 'Desktop'));

                return ['id' => $d->id, 'name' => $d->name, 'browser' => $browser, 'system' => $system, 'type' => $type, 'ip' => $d->ip,
                    'current' => $current === $d->binding, 'remember' => is_null($d->remember) ? null : (bool) $d->remember, 'method' => $d->method,
                    'signed_in' => $d->signed_in ? date(DATE_ATOM, strtotime($d->signed_in)) : null, 'last_active' => date(DATE_ATOM, strtotime($d->last_active))];
            }))->header('Cache-Control', 'private, no-store');
    }

    public function rename(Request $request, string $id)
    {
        $data = $request->validate(['name' => 'required|string|max:64']);
        $query = DB::table('browser_sessions')->where('user_id', $request->user()->id)->where('id', $id);
        abort_unless($query->exists(), 404);
        $query->update($data);
        Activity::event('user:device.rename')->subject($request->user())->log();

        return response()->noContent();
    }

    public function revoke(Request $request, string $id)
    {
        $request->validate(['password' => 'required|string|current_password:web']);
        $user = $request->user();
        $current = $request->session()->get(Devices::KEY);
        $logout = DB::transaction(function () use ($user, $current, $id) {
            DB::table('users')->where('id', $user->id)->update(['tracked_only' => true]);
            $query = DB::table('browser_sessions')->where('user_id', $user->id);
            if ($id === 'others') {
                $query->where('binding', '<>', $current);
            } elseif ($id !== 'all') {
                $query->where('id', $id);
            }
            $rows = $query->lockForUpdate()->pluck('binding');
            abort_if($rows->isEmpty() && !in_array($id, ['others', 'all'], true), 404);
            DB::table('browser_sessions')->whereIn('binding', $rows)->delete();
            Activity::event('user:device.revoke')->property('count', $rows->count())->subject($user)->log();

            return $id === 'all' || $rows->contains($current);
        });
        if ($logout) {
            Auth::guard('web')->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['signed_out' => $logout]);
    }
}
