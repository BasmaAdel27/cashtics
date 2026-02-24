<?php

namespace App\Http\Resources;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WithdrawResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $source = $this->source;
        $typeName = '-';
        $earning='-';
    $earn_commission=optional(Setting::first())->earn_commission ?? 0;
        if ($source instanceof \App\Models\Task) {
            $typeName = optional($source->ServiceName)->name;
            $earning=round($source->amount_per_person - ($source->amount_per_person *($earn_commission/100)),2);
        } elseif ($source instanceof \App\Models\SpecialOrder) {
            $typeName = optional($source->service->serviceName)->name;
            $earning=$source->submissionSpecialOrder?->amount;

        }

        $data= [
            'id' => $this->id,
            'amount' => $this->amount,
            'commission' => $this->commission ?? 0,
            'total_deduct' => $this->total_deduct ?? $this->amount,
            'status' => $this->status,
            'type' => ucfirst($this->type),
            'pay_method'=>$this->pay_method,
            'created_at' => \Carbon\Carbon::parse($this->created_at)->format('d/m/Y - h:i a'),
        ];

        if ($this->type != 'withdraw') {
            $data['task_name']= $typeName;
        }
        if($this->type  == 'earning')
        {
            $data['earning']= $earning;

        }
        return $data;

    }
}
