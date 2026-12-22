<?php

namespace App\Http\Controllers;

use App\Audit;
use App\Brand;
use App\BulkSmsNigeria;
use App\MemberMessages;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function session(Request $r)
    {
        $user = $r->user();
        if ($user && ! $user->enabled) {
            $this->logout($r);
            $user = null;
        }

        return response()->json(['user' => $user, 'csrf' => csrf_token()])->header('Cache-Control', 'no-store');
    }

    private function enter(Request $r, User $u)
    {
        Auth::login($u);
        $r->session()->regenerate();
        Audit::record($u, 'login', "user:$u->id");

        return $this->session($r);
    }

    public function login(Request $r)
    {
        $r->validate(['email' => 'required|string|email|max:254', 'password' => 'required|string|max:128']);
        $lookup = User::lookup($r->email);
        $u = User::whereEmailLookup($lookup)->whereEnabled(true)->first();
        if (RateLimiter::tooManyAttempts($lookup, 8)) {
            abort(429);
        }
        if (! $u || ! Hash::check($r->password, $u->password)) {
            RateLimiter::hit($lookup, 300);
            throw ValidationException::withMessages(['email' => 'Check your email and password.']);
        }
        RateLimiter::clear($lookup);
        $r->session()->forget('challenge');
        if ($u->role !== 'member' && (config('gym.staff_otp') || app()->isProduction())) {
            $code = (string) random_int(100000, 999999);
            $r->session()->regenerate();
            $r->session()->put('challenge', [$u->id, Hash::make($code), time() + 300, hash('sha256', $u->password)]);
            $name = Brand::current()['name'];
            Mail::raw("Your $name sign-in code is $code. It expires in five minutes.", fn ($m) => $m->to($u->email)->subject($name.' sign-in'));

            return ['challenge' => true, 'csrf' => csrf_token()];
        }

        return $this->enter($r, $u);
    }

    public function challenge(Request $r)
    {
        $r->validate(['code' => 'required|digits:6']);
        $data = $r->session()->pull('challenge');
        if (! $data || time() > $data[2] || ! Hash::check((string) $r->code, $data[1])) {
            abort(422, 'Invalid or expired code. Sign in again.');
        }
        $u = User::whereEnabled(true)->findOrFail($data[0]);
        abort_unless(hash_equals($data[3], hash('sha256', $u->password)), 403);

        return $this->enter($r, $u);
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return ['user' => null, 'csrf' => csrf_token()];
    }

    public function forgot(Request $r)
    {
        $r->validate(['email' => 'required|email|max:254']);
        Password::sendResetLink(['email_lookup' => User::lookup($r->email), 'enabled' => true]);

        return ['ok' => true];
    }

    public function reset(Request $r)
    {
        $r->validate(['email' => 'required|email|max:254', 'token' => 'required|string', 'password' => 'required|string|min:12|max:72|confirmed']);
        $result = Password::reset(['email_lookup' => User::lookup($r->email), 'enabled' => true, 'token' => $r->token, 'password' => $r->password], function (User $user, $password) {
            $user->update(['password' => $password, 'remember_token' => Str::random(60)]);
            DB::table('sessions')->whereUserId($user->id)->delete();
            Audit::record($user, 'password.reset', "user:$user->id");
        });
        abort_unless($result === Password::PASSWORD_RESET, 422, 'Link invalid or expired. Request another link.');

        return ['ok' => true];
    }

    private function fields(Request $r)
    {
        return $r->validate(['email_alerts' => 'sometimes|boolean', 'sms_alerts' => 'sometimes|boolean', 'name' => 'required|string|max:160', 'phone' => ['required', 'regex:/^[+0-9 ()-]{7,25}$/', 'regex:/[0-9].*[0-9].*[0-9].*[0-9].*[0-9].*[0-9].*[0-9]/'], 'emergency' => 'nullable|string|min:5|max:200', 'gender' => 'nullable|string|max:40', 'dob' => 'nullable|date_format:Y-m-d|before_or_equal:'.now('Africa/Lagos')->subYears(18)->toDateString(), 'photo' => 'nullable|image|mimes:jpeg,png,webp|max:2048|dimensions:max_width=4096,max_height=4096']);
    }

    private function saveMember(Request $r, User $u, Member $member, array $fields)
    {
        $new = !$member->exists;
        $previous = [$member->email_alerts, (bool) $member->sms_opted_at];
        if ($new) {
            $fields['email_alerts'] = $r->boolean('email_alerts');
        }
        $old = $member->photo;
        $u->update(['name' => $fields['name']]);
        unset($fields['name'],$fields['photo']);
        if ($r->hasFile('photo')) {
            $fields['photo'] = $r->file('photo')->store('photos', 'local');
            abort_unless($fields['photo'], 500);
            if ($old) {
                DB::afterCommit(fn () => Storage::disk('local')->delete($old));
            }
        }
        $different = $member->exists && Member::phoneKey($member->phone ?? '') !== Member::phoneKey($fields['phone']);
        if ($different) {
            $member->sms_opted_at = null;
        }
        if (array_key_exists('sms_alerts', $fields)) {
            if ($r->boolean('sms_alerts') && ! BulkSmsNigeria::number($fields['phone'])) {
                throw ValidationException::withMessages(['phone' => 'Use a Nigerian mobile number to receive SMS alerts.']);
            }
            $member->sms_opted_at = $r->boolean('sms_alerts') ? ($member->sms_opted_at ?? now()) : null;
        }
        unset($fields['sms_alerts']);
        $member->fill($fields)->save();
        $choices = [(bool) $member->email_alerts, (bool) $member->sms_opted_at];
        if ($new || $choices !== [(bool) $previous[0], $previous[1]]) {
            Audit::record($r->user() ?? $u, $new ? 'privacy.notice' : 'alerts.preferences', "member:$member->id", [
                'version' => 'NG-preview-1', 'adult_confirmed' => $new ? true : null,
                'email_updates' => $choices[0], 'sms_updates' => $choices[1],
                'source' => $new ? ($r->user() ? 'reception' : 'registration') : 'profile',
            ]);
        }

        return $member;
    }

    private function create(Request $r, $actor = null, $role = 'member')
    {
        $r->validate(['name' => 'required|string|max:160', 'email' => 'required|email|max:254', 'password' => $actor ? 'prohibited' : 'required|string|min:12|max:72|confirmed']);
        if ($role === 'member') {
            $r->validate(['adult' => 'required|accepted', 'privacy_seen' => 'required|accepted']);
        }
        $fields = $role === 'member' ? $this->fields($r) : [];
        if (User::whereEmailLookup(User::lookup($r->email))->exists()) {
            abort(422, 'Email already registered. Try password recovery.');
        }
        try {
            $user = DB::transaction(function () use ($r, $actor, $role, $fields) {
                $user = User::create(['name' => $r->name, 'email' => mb_strtolower($r->email), 'branch_id' => $actor?->branch_id ?? 1, 'password' => $actor ? Str::random(48) : $r->password, 'role' => $role]);
                if ($role === 'member') {
                    $member = new Member(['user_id' => $user->id, 'member_no' => 'AU-'.strtoupper(bin2hex(random_bytes(6)))]);
                    $this->saveMember($r, $user, $member, $fields);
                    MemberMessages::enqueue($member->refresh(), 'welcome', 'Welcome! Your gym account is ready. Sign in to your member portal to choose a plan.');
                }
                Audit::record($actor ?? $user, 'account.created', "user:$user->id", ['role' => $role]);

                return $user->refresh();
            });
        } catch (UniqueConstraintViolationException) {
            abort(422, 'Account already exists.');
        }
        if ($actor) {
            Password::sendResetLink(['email_lookup' => $user->email_lookup]);
        }

        return $user->refresh();
    }

    public function register(Request $r)
    {
        return $this->enter($r, $this->create($r));
    }

    public function walkin(Request $r)
    {
        abort_if($r->user()->role === 'member', 403);

        return $this->create($r, $r->user())->member;
    }

    public function profile(Request $r)
    {
        $u = $r->user();
        abort_unless($u->role === 'member', 403);
        $fields = $this->fields($r);
        DB::transaction(function () use ($r, $u, $fields) {
            $this->saveMember($r, $u, $u->member, $fields);
            Audit::record($u, 'profile.updated', "user:$u->id");
        });

        return $this->session($r);
    }

    public function photo(Request $r, $id)
    {
        $u = $r->user();
        $m = Member::at($u->branch_id)->findOrFail($id);
        abort_if($u->role === 'member' && $u->id !== $m->user_id, 403);
        abort_unless($m->photo, 404);

        return Storage::disk('local')->response($m->photo, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function staff(Request $r)
    {
        abort_unless($r->user()->role === 'super', 403);

        return User::whereBranchId($r->user()->branch_id)->where('role', '!=', 'member')->get();
    }

    public function invite(Request $r)
    {
        abort_unless($r->user()->role === 'super', 403);
        $r->validate(['role' => 'required|in:admin,receptionist']);

        return $this->create($r, $r->user(), $r->role);
    }

    public function access(Request $r, $id)
    {
        $u = $r->user();
        abort_unless($u->role === 'super', 403);
        $r->validate(['enabled' => 'required|boolean']);

        return DB::transaction(function () use ($r, $u, $id) {
            $staff = User::whereBranchId($u->branch_id)->whereIn('role', ['admin', 'receptionist'])->lockForUpdate()->findOrFail($id);
            $staff->update(['enabled' => $r->boolean('enabled')]);
            DB::table('sessions')->whereUserId($staff->id)->delete();
            Audit::record($u, 'staff.access', "user:$id", ['enabled' => $staff->enabled]);

            return $staff;
        });
    }
}
