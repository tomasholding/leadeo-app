<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TodoList extends Model
{
    protected $fillable = ['user_id', 'name'];

    public function todos(): HasMany
    {
        return $this->hasMany(Todo::class);
    }
}
