<?php

namespace App\Models;

use Axcore\CoreSaas\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceCategory extends Model
{
    use BelongsToOrganization;

    protected $fillable = ['organization_id', 'name', 'sort', 'active'];

    protected $casts = ['active' => 'boolean'];

    public function services(): HasMany
    {
        return $this->hasMany(Service::class, 'category_id')->orderBy('sort')->orderBy('name');
    }
}
