<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Pengaturan extends Model
{
    protected $table = 'pengaturan';

    protected $fillable = [
        'kunci',
        'nilai',
        'deskripsi',
    ];

    public static function nilai(string $kunci, string $default = ''): string
    {
        $tersimpan = static::query()->where('kunci', $kunci)->value('nilai');

        return $tersimpan ?? $default;
    }

    public static function posterDisplay(): ?string
    {
        $disk = Storage::disk('public');
        $path = static::nilai('display_poster_path');

        if ($path !== '' && $disk->exists($path)) {
            return $path;
        }

        $path = collect($disk->files('display'))
            ->filter(fn (string $file) => preg_match('/\.(jpe?g|png|webp)$/i', $file) === 1)
            ->mapWithKeys(fn (string $file) => [$file => $disk->lastModified($file)])
            ->sortDesc()
            ->keys()
            ->first();

        if ($path === null) {
            return null;
        }

        static::query()->updateOrCreate(
            ['kunci' => 'display_poster_path'],
            ['nilai' => $path, 'deskripsi' => 'Path poster yang ditampilkan di layar display.'],
        );

        return $path;
    }
}
