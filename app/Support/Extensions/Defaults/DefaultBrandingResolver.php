<?php

namespace App\Support\Extensions\Defaults;

use App\Contracts\BrandingResolverContract;

class DefaultBrandingResolver implements BrandingResolverContract
{
    public function appName(): string
    {
        return 'SakuHR';
    }

    public function attributionHtml(): string
    {
        return 'Powered by <a href="https://github.com/softmedialabs" target="_blank" rel="noopener noreferrer">Softmedia Labs</a>';
    }

    public function logoUrl(): ?string
    {
        return null;
    }
}
