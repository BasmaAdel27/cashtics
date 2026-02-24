<?php

namespace App\Http\Resources;

use App\Models\Country;
use App\Models\Order;
use App\Models\SocialLinkUser;
use App\Models\User;
use App\Models\WithdrawRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array

    {
        $user=User::find($this->id);
        $withdraw_amounts = WithdrawRequest::where('user_id', auth()->id())->where('type', 'earning')->where('status', 'completed')->sum('amount');
        $specialOrders_amounts = Order::where('celebrity_id', auth()->id())->sum('total_price');
        $data = [
            'id' => $this->id,
            'uuid'=>$this->uuid,
            'f_name' => $this->f_name,
            'l_name' => $this->l_name,
            'username' => $this->username,
            'email' => $this->email,
            'phone' => $this->phone,
            'type'=>$this->type,
            'bio'=>$this->bio,
            'gender' => __('filament.' . $this->gender),
            'birth_of_date' => $this->birth_of_date,
            'country' =>[
                'id'=>$this->country->id,
                'emoji'=>$this->country->emoji,
                'name'=>$this->country->name,
                ],
            'city' =>CityResource::make($this->city),
            'social_media' => UserSocialResource::collection($this->socialLinks),
            'avatar' => $this->hasMedia('personal-account')
                ? $this->getFirstMediaUrl('personal-account')
                : $this->getUserAvatar(),
            'total_followers_numbers' => (function () {
                $number = $this->socialLinks->sum('followers_numbers');

                if ($number >= 1000000) {
                    return number_format($number / 1000000, ($number % 1000000 === 0 ? 0 : 1)) . 'M';
                }

                if ($number >= 1000) {
                    return number_format($number / 1000, ($number % 1000 === 0 ? 0 : 1)) . 'K';
                }

                return (string) $number;
            })(),
            ];


        if (auth()->check() && $user->type == 'celebrity' && $user->is_popular==true)
        {
            $data['total_earning']=$withdraw_amounts + $specialOrders_amounts;
            $data['services_count']=$this->services->count();
        }else{
            $data['total_earning']=$withdraw_amounts;
        }
        return $data;
    }

}

