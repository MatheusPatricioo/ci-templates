<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;

final class PlantedController
{
    /** @return array<mixed> */
    public function select(Request $request): array
    {
        $n = $request->input('n');

        return DB::select("select * from users where name = '$n'");
    }

    public function whereRaw(Request $request): mixed
    {
        return DB::table('users')->whereRaw("name = '".$request->input('n')."'")->get();
    }

    public function xss(Request $request): Response
    {
        return response('<h1>'.$request->input('n').'</h1>');
    }

    public function command(Request $request): void
    {
        Process::run('ping '.$request->input('host'));
    }

    public function exec(Request $request): void
    {
        exec('ping '.$request->input('host'));
    }

    public function blade(Request $request): mixed
    {
        return view('planted', ['n' => $request->input('n')]);
    }
}
