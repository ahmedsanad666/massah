<?php

declare(strict_types=1);

namespace Modules\Settings\Data\Enums;

enum SettingGroup: string
{
    case General = 'general';
    case Seo = 'seo';
    case Social = 'social';
    case Contact = 'contact';
    case Analytics = 'analytics';
    case Brand = 'brand';
}
