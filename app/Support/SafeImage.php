<?php

namespace App\Support;

use Filament\Forms\Components\BaseFileUpload;

class SafeImage
{
    /**
     * Raster images only: SVG and HTML can carry scripts that run on our own origin.
     * The extension is checked too, because it decides how the stored file is served.
     *
     * @template T of BaseFileUpload
     *
     * @param  T  $upload
     * @return T
     */
    public static function apply(BaseFileUpload $upload, bool $allowIco = false): BaseFileUpload
    {
        return $upload
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', ...($allowIco ? ['image/x-icon', 'image/vnd.microsoft.icon'] : [])])
            ->nestedRecursiveRule('extensions:jpg,jpeg,png,webp'.($allowIco ? ',ico' : ''))
            ->maxSize(1024);
    }
}
