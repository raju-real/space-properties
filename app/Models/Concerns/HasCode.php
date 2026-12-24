<?php

namespace App\Models\Concerns;

/**
 * Gives a model an automatic, human friendly unique code such as PRP-00012.
 * The model must define: protected static string $codePrefix = 'PRP';
 */
trait HasCode
{
    public static function bootHasCode(): void
    {
        static::created(function ($model) {
            if (empty($model->code)) {
                $model->code = static::$codePrefix . '-' . str_pad((string) $model->id, 5, '0', STR_PAD_LEFT);
                $model->saveQuietly();
            }
        });
    }
}
