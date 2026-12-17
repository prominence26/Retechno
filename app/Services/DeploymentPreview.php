<?php
namespace App\Services;

class DeploymentPreview
{
    public static function hosted(): bool
    {
        return app()->environment('preview') && config('retecho.hosted_preview');
    }

    public static function catalog(): bool
    {
        return self::allowsDemo() && (bool) config('retecho.demo_catalog');
    }

    public static function allowsDemo(): bool
    {
        return app()->environment('local', 'testing') || self::hosted();
    }
}
