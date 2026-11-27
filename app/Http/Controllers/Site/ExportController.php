<?php

namespace App\Http\Controllers\Site;

use App\Services\Site\Backup;

/** Downloads of your own data: spreadsheets (CSV) and a .sql file. */
class ExportController extends SiteController
{
    public function csv(string $what)
    {
        if (! isset(Backup::EXPORTS[$what])) {
            return response('Unknown export.', 404);
        }
        $name = 'steady-ground-'.Backup::EXPORTS[$what][1].'-'.date('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($what) {
            $out = fopen('php://output', 'w');
            Backup::csv($what, $out);
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    public function backup()
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            Backup::dump($out);
            fclose($out);
        }, 'steady-ground-'.date('Y-m-d').'.sql', ['Content-Type' => 'application/sql; charset=utf-8']);
    }
}
