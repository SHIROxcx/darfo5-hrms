<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApplicantDocument extends Model
{
    /** The kinds that make up the trainings and certificates list (at most MAX_DOCUMENTS of them). */
    public const TYPES = ['training', 'certificate', 'other'];

    /** One of each per applicant, kept for HR next to the PDS: a new upload replaces the old one. */
    public const MAIN_TYPES = ['resume' => 'Resume', 'letter_of_intent' => 'Letter of intent'];

    protected $fillable = ['user_id', 'title', 'type', 'issuer', 'issued_on', 'hours', 'file_path', 'original_name', 'size'];

    protected $casts = ['issued_on' => 'date:Y-m-d'];
}
