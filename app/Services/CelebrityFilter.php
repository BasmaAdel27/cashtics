<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;

class CelebrityFilter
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


    public function country_id($value)
    {
        if ($value !== 'All Countries') {
            $this->builder->where('country_id', $value);
        }
    }


    protected function search($value)
    {
        $this->builder->where('username', 'like', '%'.$value.'%')
            ->orWhere('f_name', 'like', '%'.$value.'%')
           ->orWhere('l_name', 'like', '%'.$value.'%');
    }
}
