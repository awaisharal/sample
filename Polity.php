<?php

namespace App\Models;

use App\Traits\ActivityLogEnabled;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Polity extends Model
{
    use ActivityLogEnabled;
    use HasFactory;

    protected $table = 'polities';

    public $timestamps = true;

    protected $fillable = ['name', 'lookups_polity_category_id', 'polity_boundary_id', 'gpew_id'];

    public function addresses(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany('App\Models\Address', 'link_addresses_polities', 'polity_id', 'address_id');
    }

    public function areas(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany('App\Models\PolityArea', 'polity_id');
    }

    public function boundary(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo('App\Models\PolityBoundary', 'polity_boundary_id');
    }

    public function category(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo('App\Models\Lookup', 'lookups_polity_category_id');
    }

    public function elections(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany('App\Models\Election', 'polity_id');
    }

    public function localParties(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany('App\Models\LocalParty', 'link_local_parties_polities', 'polity_id', 'local_party_id');
    }

    public function activeElections(): \Illuminate\Database\Eloquent\Collection
    {
        return $this->elections()->active()->get();
    }

    public function scopeInCategory(\Illuminate\Database\Eloquent\Builder $query, string $categoryName): \Illuminate\Database\Eloquent\Builder
    {
        $categoryID = Lookup::where('lookup_value', $categoryName)
            ->where('lookup_type', 'polity_category')
            ->first()
            ->id;

        $polityIDs = Polity::where('lookups_polity_category_id', $categoryID)->pluck('id')->toArray();

        return $query->whereIn('polity_id', $polityIDs);
    }

    public function getVotersCount(): int
    {
        return DB::table('voters')
            ->whereIn('address_id', function ($query): void {
                $query->select('address_id')
                    ->from('link_addresses_polities')
                    ->where('polity_id', $this->id);
            })->count();
    }
}
