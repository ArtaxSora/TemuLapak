<?php

namespace App\Models;

use App\Support\ListingPhotos;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class PendingPhoto extends Model
{
    use HasUuids;

    protected $fillable = ['user_id', 'url', 'expires_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    public static function pruneExpired(): int
    {
        $count = 0;
        self::where('expires_at', '<=', now())->limit(100)->pluck('id')->each(function ($id) use (&$count) {
            self::resolveConnection()->transaction(function () use ($id, &$count) {
                $photo = self::whereKey($id)->where('expires_at', '<=', now())->lockForUpdate()->first();
                if ($photo && ListingPhotos::delete($photo->url)) {
                    $photo->delete();
                    $count++;
                }
            });
        });

        return $count;
    }
}
