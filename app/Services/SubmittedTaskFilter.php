<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;

class SubmittedTaskFilter
{
    protected $builder;
    protected $filters;
    public function __construct(Builder $builder, array $filters)
    {
        $this->builder = $builder;
        $this->filters = $filters;
    }

    public function apply()
    {
        foreach ($this->filters as $name => $value) {
            if (method_exists($this, $name) && !empty($value)) {
                $this->$name($value);
            }
        }

        return $this->builder;
    }

    protected function social_id($value)
    {
        $this->builder->wherehas('task',function($query) use ($value) {
            $query->where('social_id', $value);
        });
    }
    protected function price_from($value)
    {
        $this->builder->where('total_amount', '>=', $value);
    }

    protected function price_to($value)
    {
        $this->builder->where('total_amount', '<=', $value);
    }

    protected function status($value)
    {
        $this->builder->where('status', $value);
    }

    protected function created_at($value)
    {
        $this->builder->whereDate('created_at', $value);
    }


}
