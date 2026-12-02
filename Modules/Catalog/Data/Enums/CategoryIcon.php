<?php

declare(strict_types=1);

namespace Modules\Catalog\Data\Enums;

// WHY: The icon set is controlled by the app, not uploaded by admins.
// Each case value is the file name in public/svg/categories-icons/{value}.svg,
// so validation (Rule::enum) can never accept a key that has no file.
enum CategoryIcon: string
{
    case TotalStation = 'total-station';
    case Theodolite = 'theodolite';
    case Level = 'level';
    case GpsGnss = 'gps-gnss';
    case Drone = 'drone';
    case Laser = 'laser';
    case DistanceMeter = 'distance-meter';
    case Prism = 'prism';
    case Tripod = 'tripod';
    case StaffRod = 'staff-rod';
    case SurveyFlag = 'survey-flag';
    case PlumbBob = 'plumb-bob';
    case MeasuringTape = 'measuring-tape';
    case MeasuringWheel = 'measuring-wheel';
    case Ruler = 'ruler';
    case Compass = 'compass';
    case Camera = 'camera';
    case MetalDetector = 'metal-detector';
    case WalkieTalkie = 'walkie-talkie';
    case SafetyVest = 'safety-vest';
    case CableCharger = 'cable-charger';
    case CaseBag = 'case-bag';
    case SpareParts = 'spare-parts';
    case Accessories = 'accessories';
    case Software = 'software';
    case MapPlans = 'map-plans';
}
