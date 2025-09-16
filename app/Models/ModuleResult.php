<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModuleResult extends Model
{
    protected $fillable = [
        'user_id',
        'module_id',
        'title',
        'role_id',
        'name',
        'correct_answers',
        'total_questions',
        'created_at',
        'updated_at'
    ];

    protected $dates = [
        'created_at',
        'updated_at'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function module()
    {
        return $this->belongsTo(Module::class);
    }
}
