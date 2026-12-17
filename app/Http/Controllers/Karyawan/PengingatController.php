<?php

namespace App\Http\Controllers\Karyawan;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class PengingatController
{
    public function __invoke(Request $request): Response
    {
        $nik = $request->user('karyawan')->nik;
        $data = $request->validate([
            'endpoint' => ['required', 'string', 'max:2048',
                'regex:~\Ahttps://(?:fcm\.googleapis\.com|(?:[a-z0-9-]+\.)*push\.services\.mozilla\.com|(?:[a-z0-9-]+\.)*push\.apple\.com|(?:[a-z0-9-]+\.)+notify\.windows\.com)/[a-zA-Z0-9_:.%/?=&+-]+\z~'],
            'keys' => ['required', 'array:p256dh,auth'],
            'keys.p256dh' => ['required', 'regex:/^[A-Za-z0-9_-]{87}$/'],
            'keys.auth' => ['required', 'regex:/^[A-Za-z0-9_-]{22}$/'],
        ]);
        $id = hash('sha256', $data['endpoint']);
        $query = DB::table('pengingat_pulang')->where('perangkat', $id)->where('nik', $nik);
        if ($request->isMethod('delete')) {
            $query->delete();
        } elseif ($request->boolean('cek')) {
            return response()->json(['aktif' => $query->exists()]);
        } else {
            DB::table('pengingat_pulang')->upsert([[
                'perangkat' => $id, 'nik' => $nik, 'langganan' => encrypt($data),
            ]], ['perangkat'], ['nik', 'langganan']);
        }

        return response()->noContent();
    }
}
