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
        return 'Powered by <a href="https://github.com/softmedialabs/sakuhr" target="_blank" rel="noopener noreferrer">SakuHR</a>';
    }

    public function logoUrl(): ?string
    {
        return null;
    }
}
