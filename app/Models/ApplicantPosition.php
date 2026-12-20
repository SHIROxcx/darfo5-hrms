<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApplicantPosition extends Model
{
    public const PAST = 'past';

    public const DESIRED = 'desired';

    protected $fillable = ['user_id', 'kind', 'position', 'division', 'unit', 'year_from', 'year_to', 'sort_order'];
}
