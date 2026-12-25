<?php

namespace App\Models\Concerns;

/**
 * Gives a model an automatic, human friendly unique code such as CLT-00012.
 * The model must define: protected static string $codePrefix = 'CLT';
 * A model may define autoCode() to build it differently (Property: type short code, e.g. F-00012).
 */
trait HasCode
{
    public static function bootHasCode(): void
    {
        static::created(function ($model) {
            if (empty($model->code)) {
                $model->code = method_exists($model, 'autoCode')
                    ? $model->autoCode()
                    : static::$codePrefix . '-' . str_pad((string) $model->id, 5, '0', STR_PAD_LEFT);
                $model->saveQuietly();
            }
        });
    }
}
