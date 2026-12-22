<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SiteController extends Controller
{
    private const JSON_FIELDS = ['company', 'services', 'clients', 'homeSections'];

    public function show(): JsonResponse
    {
        $s = DB::table('site_settings')->first();
        return response()->json($s ? $this->siteToArray($s) : []);
    }

    public function update(Request $request): JsonResponse
    {
        $request->validate([
            'contactPanelMode' => 'sometimes|in:details,text,image',
            'contactPanelText' => 'nullable|string|max:10000',
            'contactPanelImage' => 'nullable|string|max:2048',
            'contactPanelImage2' => 'nullable|string|max:2048',
        ]);
        $data = $request->json()->all();
        $s = DB::table('site_settings')->first();

        if (!$s) {
            DB::table('site_settings')->insert($data);
            $s = DB::table('site_settings')->first();
            return response()->json($this->siteToArray($s));
        }

        foreach (self::JSON_FIELDS as $k) {
            if (array_key_exists($k, $data) && is_array($data[$k])) {
                $data[$k] = json_encode($data[$k]);
            }
        }

        DB::table('site_settings')->where('id', $s->id)->update($data);
        $updated = DB::table('site_settings')->where('id', $s->id)->first();
        return response()->json($this->siteToArray($updated));
    }

    private function siteToArray($s): array
    {
        return [
            'id' => $s->id,
            'name' => $s->name,
            'intro' => $s->intro,
            'twitterUrl' => $s->twitterUrl,
            'twitterText' => $s->twitterText,
            'email' => $s->email,
            'address' => $s->address,
            'phone' => $s->phone,
            'company' => $s->company ? json_decode($s->company, true) : null,
            'services' => $s->services ? json_decode($s->services, true) : null,
            'clients' => $s->clients ? json_decode($s->clients, true) : null,
            'homeSections' => $s->homeSections ? json_decode($s->homeSections, true) : null,
            'logoUrl' => $s->logoUrl,
            'businessLead' => $s->businessLead,
            'businessIntro' => $s->businessIntro,
            'businessNote' => $s->businessNote,
            'rightsIntro' => $s->rightsIntro,
            'rightsProcess' => $s->rightsProcess,
            'rightsClosing' => $s->rightsClosing,
            'contactPanelMode' => $s->contactPanelMode,
            'contactPanelText' => $s->contactPanelText,
            'contactPanelImage' => $s->contactPanelImage,
            'contactPanelImage2' => $s->contactPanelImage2,
        ];
    }
}
