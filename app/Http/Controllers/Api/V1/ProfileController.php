<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PlayerResource;
use Illuminate\Http\Request;

/**
 * @group Profil Pemain
 */
class ProfileController extends Controller
{
    /**
     * Profil & statistik saya
     *
     * @response 200 {"data":{"id":1,"name":"Rani Putri","email":"rani@student.telkomuniversity.ac.id","avatar_url":null,"created_at":"2026-12-07T10:00:00+07:00","stats":{"monsters_captured":4,"encounters":9,"photos":3,"achievements":2,"points":30}}}
     */
    public function show(Request $request): PlayerResource
    {
        return new PlayerResource($request->user());
    }
}
