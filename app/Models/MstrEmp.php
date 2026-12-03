<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class MstrEmp extends Authenticatable
{
    use HasApiTokens;

    protected $table = 'mstr_emp';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $guarded = [];
}
