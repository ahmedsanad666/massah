<?php

declare(strict_types=1);

namespace Modules\Listings\Data\database\seeders;

// MODULE: Listings | LAYER: Data (seeders)
// WHY: The repository keeps only this list of Wikimedia Commons file titles, never the photos.
// `php artisan massah:fetch-demo-images` downloads them into a git-ignored folder for local testing.
final class DemoImageManifest
{
    /**
     * Local file key (the file is saved as "{key}.jpg") => Commons file title.
     * All files are freely licensed; the command writes author and license into CREDITS.md.
     *
     * @var array<string, string>
     */
    public const FILES = [
        // Total stations
        'ts16-front' => 'Leica Viva TS16 total station front view.jpg',
        'ts16-rear' => 'Leica Viva TS16 total station rear view.jpg',
        'ts16-side' => 'Leica Viva TS16 total station side view.jpg',
        'leica-total-station' => 'Total station made by Leica Geosystems.jpg',
        'total-station-site' => 'Active total station on a construction site.jpg',
        'total-station-prism' => 'Surveying prism and total station, for land surveying, in Shibuya-ku.jpg',
        'total-station-sunset' => 'Total station construction set-out at sunset.jpg',
        'total-station-sea' => 'TS by The sea.jpg',
        'total-station-robotic' => 'Robotic-surveying-total-station-257041.jpg',
        'nikon-dtm-1' => 'DTM-A20LG-01.jpg',
        'nikon-dtm-2' => 'DTM-A20LG-04.jpg',
        'sokkia-1' => 'Sokkia 1.JPG',
        'sokkia-2' => 'Sokkia 2.jpg',
        'sokkia-3' => 'Sokkia 3.jpg',
        'sokkia-field' => 'Sokkia Philippines 06.jpg',

        // Theodolites
        'topcon-gts-1' => 'Teodolito Topcon GTS-1 (1).jpg',
        'topcon-gts-2' => 'Teodolito Topcon GTS-1 (2).jpg',
        'topcon-gts-3' => 'Teodolito Topcon GTS-1 (3).jpg',
        'sokkisha-tm20h-1' => 'Taquímetro Sokkisha TM20H (1).jpg',
        'sokkisha-tm20h-2' => 'Taquímetro Sokkisha TM20H (2).jpg',

        // Levels
        'leica-dna-1' => 'LeicaDNA3 01.JPG',
        'leica-dna-2' => 'LeicaDNA3 02.JPG',
        'leica-dna-3' => 'LeicaDNA3 03.JPG',
        'leica-dna-4' => 'Leica Geosystems DNA 03.JPG',

        // GNSS
        'trimble-r980' => 'Trimble GNSS Messausrüstung R980 Empfänger.jpg',
        'gnss-rtk-rover' => 'Surveyor Using GNSS Receiver with RTK Solution.jpg',
        'gnss-receiver' => 'GNSS receiver Hoogengraven.jpg',

        // Drones
        'dji-phantom-1' => 'DJI Phantom (Unsplash).jpg',
        'dji-phantom-2' => 'DJI Phantom 4 Pro - 03.jpg',
        'dji-phantom-3' => 'DJI Phantom 4K drone in action.jpg',
        'dji-phantom-4' => 'DJI phantom Drone.jpg',

        // Laser scanners
        'leica-scanner-1' => 'Leica 3D-Laserscanner Blockform1.jpg',
        'leica-scanner-2' => 'Leica 3D-Laserscanner Blockform2.jpg',
        'trimble-x9' => 'Trimble X9 3D-Laserscanning System.jpg',
        'terrestrial-scanner' => 'Terrestrial laserscanner.jpg',
    ];
}
