<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        return view('admin.settings.index', [
            'permissions' => Setting::rolePermissions(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'company_name' => 'required|string|max:255',
            'company_tagline' => 'nullable|string|max:255',
            'company_phone' => 'nullable|string|max:50',
            'company_whatsapp' => 'nullable|string|max:50',
            'company_email' => 'nullable|email|max:255',
            'company_address' => 'nullable|string|max:1000',
            'company_facebook' => 'nullable|url|max:500',
            'company_map' => 'nullable|string|max:3000',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
        ], [], [
            'company_name' => __('Site / Company Name'), 'company_tagline' => __('Tagline'), 'company_phone' => __('Mobile / Phone'),
            'company_whatsapp' => __('WhatsApp Number'), 'company_email' => __('Email'), 'company_address' => __('Office Address'),
            'company_facebook' => __('Facebook Page Link'), 'company_map' => __('Google Map location'), 'logo' => __('Logo'),
        ]);

        $data['company_map'] = map_embed_url($data['company_map'] ?? null);
        foreach (collect($data)->except('logo') as $key => $value) {
            Setting::put($key, $value);
        }
        if ($request->hasFile('logo')) {
            Setting::put('company_logo', $request->file('logo')->store('branding', 'uploads'));
        }
        if ($request->boolean('remove_logo')) {
            Setting::put('company_logo', '');
        }
        ActivityLog::record('settings_updated', null, 'Company settings updated');

        return back()->with('success', __('Settings saved.'));
    }

    /** Website header: background (image / video / default), title, subtitle and colours */
    public function website(Request $request)
    {
        $video = config('crm.upload.video_max_kb');
        $data = $request->validate([
            'hero_bg_type' => 'required|in:default,image,video',
            'hero_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:' . config('crm.upload.photo_max_kb'),
            'hero_video' => 'nullable|file|mimes:mp4,webm|max:' . $video,
            'hero_title' => 'nullable|string|max:200',
            'hero_subtitle' => 'nullable|string|max:300',
            'hero_title_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'hero_text_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'hero_overlay_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'hero_overlay' => 'required|integer|min:0|max:90',
        ], [
            'hero_image.*' => __('The header image must be a JPG, PNG or WEBP up to :mb MB.', ['mb' => round(config('crm.upload.photo_max_kb') / 1024)]),
            'hero_video.*' => __('The header video must be an MP4 or WEBM up to :mb MB.', ['mb' => round($video / 1024)]),
        ]);

        foreach (['hero_image' => 'hero_image', 'hero_video' => 'hero_video'] as $field => $key) {
            if ($request->hasFile($field)) {
                $old = setting($key);
                Setting::put($key, $request->file($field)->store('branding', 'uploads'));
                if ($old) \Illuminate\Support\Facades\Storage::disk('uploads')->delete($old);
            }
            if ($request->boolean('remove_' . $field) && setting($key)) {
                \Illuminate\Support\Facades\Storage::disk('uploads')->delete(setting($key));
                Setting::put($key, '');
            }
        }
        if ($data['hero_bg_type'] !== 'default' && ! setting($data['hero_bg_type'] === 'image' ? 'hero_image' : 'hero_video')) {
            return back()->withInput(uid_original_input())->with('error', __('Please upload the header :type first.', ['type' => $data['hero_bg_type'] === 'image' ? __('image') : __('video')]))->withFragment('website');
        }
        foreach (collect($data)->except(['hero_image', 'hero_video']) as $key => $value) {
            Setting::put($key, $value ?? '');
        }
        ActivityLog::record('settings_updated', null, 'Website header settings updated');

        return redirect(route('admin.settings.index') . '#website')->with('success', __('Website header saved.'));
    }

    /** Role => modules permission matrix (Super Admin only) */
    public function permissions(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $modules = array_keys(config('crm.modules'));
        $matrix = [];
        foreach (array_keys(config('crm.roles')) as $role) {
            if ($role === 'super_admin') continue;
            $matrix[$role] = array_values(array_intersect($modules, (array) $request->input("perm.$role", [])));
        }
        Setting::put('role_permissions', $matrix);
        ActivityLog::record('permissions_updated', null, 'Role permissions updated', ['new' => $matrix]);

        return back()->with('success', __('Role permissions saved.'))->withFragment('permissions');
    }
}
