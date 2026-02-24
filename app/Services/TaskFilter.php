<?php

namespace App\Services;


use Illuminate\Database\Eloquent\Builder;

class TaskFilter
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
    protected function country_id($value)
    {
        if ($value !== 'All Countries') {
            $this->builder->where('country_id', $value);
        }
    }

    protected function social_id($value)
    {
        $this->builder->where('social_id', $value);
    }

    protected function search($value)
    {
        $this->builder->wherehas('serviceName',function($query) use ($value) {
            $query->where('service_name', 'like', '%'.$value.'%');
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

    protected function ageRange_id($value)
    {
        $this->builder->where('ageRange_id', $value);

    }


}
