<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SecurityQuestion extends Model
{
    use HasFactory;

    protected $primaryKey = 'securityQuestionID';
    protected $fillable = ['questionText'];

    public function users()
    {
        return $this->hasMany(User::class, 'securityQuestionID', 'securityQuestionID');
    }
}