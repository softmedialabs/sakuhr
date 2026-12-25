<?php

namespace App\Contracts;

interface BrandingResolverContract
{
    public function appName(): string;

    public function attributionHtml(): string;

    public function logoUrl(): ?string;
}
