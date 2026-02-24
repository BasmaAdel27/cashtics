<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\UpdateSocailLinksRequest;
use App\Http\Resources\UserResource;
use App\Models\SocialLinkUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AccountSettingController extends Controller
{


    public function changePassword(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'old_password' => 'required',
            'new_password' => 'required|string|min:8|regex:/[A-Z]/|regex:/[a-z]/|regex:/[0-9]/|regex:/[~!@#$%^&*()_+]/',

        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if (!Hash::check($request->old_password, $user->password)) {
            return $this->errorResponse(null, message: trans('api.Current_password_is_incorrect'));
        }

        $user->password = Hash::make($request->new_password);
        $user->save();

        return $this->successResponse(UserResource::make($user), message: trans('api.Password_updated_successfully'));
    }



    public function deleteAccount(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'password' => 'required'
        ]);

        if (!Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Password is incorrect.'
            ], 403);
        }

        $user->tokens()->delete();

        $user->delete();

        return $this->successResponse(null, message: trans('api.Account_deleted_successfully'));

    }



    public function accountDetails(Request $request){
         $user = $request->user();
        $validator = Validator::make($request->all(), [
            'f_name'   => 'required|string|min:2',
            'l_name'   => 'required|string|min:2',
            'username' => 'required|string|unique:users,username,' . $user->id,
            'email'    => 'required|email|unique:users,email,' . $user->id,
            'phone'    => 'required|numeric|unique:users,phone,' . $user->id,
            'bio'      => 'nullable|string',
            'avatar'=>'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048'
        ]);


        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data=$validator->validated();
        $image=$data['avatar'] ?? null;
        unset($data['avatar']);
        $user->fill($data)->save();
        if ($request->hasFile('avatar')) {
            $user
                ->addMedia($request->file('avatar'))
                ->toMediaCollection('personal-account');
        }
        return $this->successResponse(UserResource::make($user), message: trans('api.Account_updated_successfully'));
    }
    public function personalDetails(Request $request){
         $user = $request->user();
        $validator = Validator::make($request->all(), [
            'gender' => 'required',
            'birth_of_date' => 'required|date',
            'country_id' => 'required|integer',
            'city_id' => 'required|integer',
        ]);


        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user->update($validator->validated());
        return $this->successResponse(UserResource::make($user), message: trans('api.Account_updated_successfully'));
    }

    public function socialLinks(UpdateSocailLinksRequest $request)
    {
        $user = $request->user();
        $validated = $request->validated();
        $socialLinks = $validated['social_links'] ?? [];

        foreach ($socialLinks as $social => $data) {
            $socialName = ucfirst($social);

            if (!empty($data['social_link'])) {
                SocialLinkUser::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'social_name' => ucfirst($social),
                    ],
                    [
                        'social_link' => $data['social_link'],
                        'followers_numbers' => $data['followers_numbers'] ?? 0,
                    ]
                );
            }else{
                SocialLinkUser::where('user_id', $user->id)
                    ->where('social_name', $socialName)
                    ->delete();
            }
        }

        return $this->successResponse(UserResource::make($user), message: trans('api.Account_updated_successfully'));
    }



}
