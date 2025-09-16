<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompileModule extends Model
{
    protected $table = 'compiled_module_results';
    
    protected $fillable = [
        'user_id',
        'role_id',
        'total_questions',
        'total_correct_answers',
        'total_percentage',
        'status',
        'hiring_status'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }
}
