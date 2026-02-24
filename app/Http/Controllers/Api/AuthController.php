<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ChangePasswordRequest;
use App\Http\Requests\Api\ForgetPasswordRequest;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Requests\Api\RegisterStepOneRequest;
use App\Http\Requests\Api\RegisterStepTwoRequest;
use App\Http\Resources\UserResource;
use App\Mail\SendOtpMail;
use App\Models\SocialLinkUser;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AuthController extends Controller
{
    public function registerStepOne(RegisterStepOneRequest $request)
    {
        $data = $request->validated();
        $otp = random_int(100000, 999999);
        $user = User::create(array_merge($data, ['otp' => $otp, 'type' => 'user', 'otp_created_at' => now()]));
        session(['user_id' => $user->id]);
        $name = $user->username;
        $otp = $user->otp;
        $email = $user->email;

        try {
            Mail::to($email)->send(new SendOtpMail($otp, $name));
        } catch (\Exception $e) {
            Log::error('Failed to send OTP email in registerStepOne', [
                'user_id' => $user->id,
                'email' => $email,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return $this->errorResponse(
                message: 'Failed to send OTP email. Please try again.',
                code: 500
            );
        }

        return $this->successResponse(['user_id' => $user->id, 'otp' => $user->otp, 'email' => $user->email], message: trans('api.otp_sent_successfully'));
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
            'otp' => 'required',
        ]);

        $user = User::where('email', $request->email)->where('otp', $request->otp)->first();

        if (! $user) {
            return $this->errorResponse(trans('api.invalid_otp'), message: trans('api.invalid_otp'));
        }
        // if ($user->otp_created_at && $user->otp_created_at->diffInMinutes(now()) > 10) {
        //     return $this->errorResponse(trans('api.invalid_otp'), message: trans('api.invalid_otp'));
        // }

        $user->update([
            'otp' => null,
            'otp_created_at' => null,
        ]);

        return $this->successResponse(['user_id' => $user->id], message: trans('api.otp_verified_successfully'));
    }

    public function resendOtp(Request $request)
    {
        $user = User::where('email', $request->email)->first();
        if (! $user) {
            return $this->errorResponse(trans('api.user_does_not_exist'), message: trans('api.user_does_not_exist'));
        }

        if ($user->otp == null) {
            return $this->errorResponse(trans('api.otp_verified_already'), message: trans('api.otp_verified_already'));
        }

        $otp = random_int(100000, 999999);
        $user->update(['otp' => $otp,'otp_created_at' => now()]);
        $name = $user->username;
        $otp = $user->otp;
        $email = $user->email;

        try {
            Mail::to($email)->send(new SendOtpMail($otp, $name));
        } catch (\Exception $e) {
            Log::error('Failed to send OTP email in resendOtp', [
                'user_id' => $user->id,
                'email' => $email,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return $this->errorResponse(
                message: 'Failed to send OTP email. Please try again.',
                code: 500
            );
        }

        return $this->successResponse(['user_id' => $user->id, 'otp' => $user->otp, 'email' => $user->email], message: trans('api.otp_sent_successfully'));
    }

    public function registerStepTwo(RegisterStepTwoRequest $request)
    {
        $validated = $request->validated();
        $user = User::find($request->user_id);
        $user->fill(Arr::except($validated, ['social_links', 'user_id', 'password_confirmation']))->save();

        $socialLinks = $validated['social_links'] ?? [];

        foreach ($socialLinks as $social => $data) {
            if (! empty($data['social_link'])) {
                SocialLinkUser::create([
                    'user_id' => $user->id,
                    'social_name' => $social,
                    'social_link' => $data['social_link'],
                    'followers_numbers' => $data['followers_numbers'] ?? 0,
                ]);
            }
        }

        $token = $user->createToken('cashtics')->plainTextToken;

        return $this->successResponse(data: [
            'user' => UserResource::make($user),
            'token' => $token,
        ], message: trans('api.registered_successfully'));
    }

    public function login(LoginRequest $request)
    {
        $user = User::where('email', $request->email)->first();
        if ($user) {
            if ($user->is_blocked){
                return $this->errorResponse(message:trans('api.you_have_been_blocked'));

            }
            if ($user->password == null) {
                return $this->errorResponse(message:trans('api.please_complete_your_data'));
            }
            if (Hash::check($request->password, $user->password)) {
                if ($user->otp != null) {
                    return $this->errorResponse(message:trans('api.verification_code_must_be_entered'));
                }

                $this->updateDeviceToken($user, $request->device_token);
                $token = $user->createToken('cashtics')->plainTextToken;

                return $this->successResponse(data: [
                    'user' => UserResource::make($user),
                    'token' => $token,
                ], message: trans('api.logged_in_successfully'));
            }

            return $this->errorResponse(message:trans('api.password'));
        }

        return $this->errorResponse(message:trans('api.user_does_not_exist'));
    }

    private function updateDeviceToken($user, $device_token)
    {
        $user->device_token = $device_token;
        $user->save();

        return true;
    }

    // reset password
    public function forgetPassword(ForgetPasswordRequest $request)
    {
        $user = User::where('email', $request->email)->first();
        if (! $user) {
            return $this->errorResponse(trans('api.user_does_not_exist'));
        }

        if ($user->otp != null) {
            return $this->errorResponse(trans('api.verification_code_must_be_entered'));
        }
        $otp = random_int(100000, 999999);
        $user->update(['otp' => $otp]);
        $name = $user->username;
        $otp = $user->otp;
        $email = $user->email;

        try {
            Mail::to($email)->send(new SendOtpMail($otp, $name));
        } catch (\Exception $e) {
            Log::error('Failed to send OTP email in forgetPassword', [
                'user_id' => $user->id,
                'email' => $email,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return $this->errorResponse(
                message: 'Failed to send OTP email. Please try again.',
                code: 500
            );
        }

        return $this->successResponse(['otp' => $otp, 'user_id' => $user->id], message: trans('api.otp_sent_successfully'));
    }

    public function changePassword(ChangePasswordRequest $request)
    {
        $user = User::where('email', $request->email)->first();
        if (! $user) {
            return $this->errorResponse(trans('api.user_does_not_exist'));
        }
        $user->update([
            'password' => $request->password,
        ]);

        return $this->successResponse(message: trans('api.password_changed_successfully'));
    }

    public function logout(Request $request)
    {
        auth()->user()->tokens()->delete();

        return $this->successResponse(message: trans('api.logout'));
    }
}
