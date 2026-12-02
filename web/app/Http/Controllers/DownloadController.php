<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class DownloadController extends Controller
{
    /**
     * The release workflow attaches the desktop builds to every GitHub release under these fixed names,
     * so "latest" always serves the newest build.
     */
    private const RELEASES_URL = 'https://github.com/donmilorad87/fotobook/releases/latest/download/';

    private const FILES = [
        'windows' => 'fotobook-windows-x64.zip',
        'macos' => 'fotobook-macos.zip',
        'linux' => 'fotobook-linux-x64.tar.gz',
    ];

    /**
     * Show the desktop app download page.
     */
    public function index(): View
    {
        // Detect user's operating system for recommended download
        $userAgent = request()->header('User-Agent', '');
        $os = $this->detectOS($userAgent);

        return view('download.index', [
            'detectedOS' => $os,
            'downloads' => array_map(fn (string $file) => self::RELEASES_URL.$file, self::FILES),
        ]);
    }

    /**
     * Detect operating system from user agent.
     */
    private function detectOS(string $userAgent): string
    {
        if (stripos($userAgent, 'Windows') !== false) {
            return 'windows';
        }

        if (stripos($userAgent, 'Mac') !== false) {
            return 'macos';
        }

        if (stripos($userAgent, 'Linux') !== false) {
            return 'linux';
        }

        return 'unknown';
    }
}
