<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\PlatformSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminSettingsController extends Controller
{
    public function index(): JsonResponse
    {
        $settings = PlatformSetting::orderBy('group')->orderBy('key')->get();
        return $this->success($settings);
    }

    public function show(string $key): JsonResponse
    {
        $setting = PlatformSetting::where('key', $key)->firstOrFail();
        return $this->success($setting);
    }

    public function update(Request $request): JsonResponse
    {
        if (!$request->user()->hasRole('super_admin')) {
            return $this->error('Only super administrators can modify platform settings.', 403, null, 'SUPER_ADMIN_REQUIRED');
        }

        $payload = $request->all();
        $updated = [];

        foreach ($payload as $key => $value) {
            if (!is_string($key) || $key === '') {
                continue;
            }
            $existing = PlatformSetting::where('key', $key)->first();
            $type     = $existing?->type ?? (is_bool($value) ? 'boolean' : (is_array($value) ? 'json' : 'string'));
            $group    = $existing?->group ?? 'general';

            $updated[$key] = PlatformSetting::setValue($key, $value, $type, $group);
        }

        AuditLog::create([
            'admin_id'   => $request->user()->id,
            'action'     => 'admin.settings.updated',
            'model_type' => PlatformSetting::class,
            'new_values' => array_keys($updated),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return $this->success(array_values($updated), 'Platform settings updated successfully.');
    }

    public function updateKey(Request $request, string $key): JsonResponse
    {
        if (!$request->user()->hasRole('super_admin')) {
            return $this->error('Only super administrators can modify platform settings.', 403, null, 'SUPER_ADMIN_REQUIRED');
        }

        $validated = $request->validate([
            'value' => ['required'],
            'type'  => ['sometimes', 'in:string,integer,decimal,boolean,json,array'],
            'group' => ['sometimes', 'string', 'max:50'],
        ]);

        $existing = PlatformSetting::where('key', $key)->first();
        $oldValue = $existing?->value;

        $setting = PlatformSetting::setValue(
            $key,
            $validated['value'],
            $validated['type'] ?? $existing?->type ?? 'string',
            $validated['group'] ?? $existing?->group ?? 'general'
        );

        AuditLog::create([
            'admin_id'   => $request->user()->id,
            'action'     => 'admin.settings.key_updated',
            'model_type' => PlatformSetting::class,
            'model_id'   => $setting->id,
            'old_values' => ['value' => $oldValue],
            'new_values' => ['value' => $setting->value],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return $this->success($setting, "Setting '{$key}' updated.");
    }
}
