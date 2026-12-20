<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One scanned requirement of a new hire. Which requirements exist: App\Support\NewHireRequirements. */
class NewHireFile extends Model
{
    protected $fillable = ['user_id', 'requirement', 'file_path', 'original_name', 'size'];
}
