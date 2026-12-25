<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LookupOption;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Settings -> Dropdown Options: property types, purposes, expense categories */
class LookupOptionController extends Controller
{
    public function index(Request $request)
    {
        $lists = config('crm.dynamic_lists');
        $list = array_key_exists($request->list, $lists) ? $request->list : array_key_first($lists);

        $options = LookupOption::where('list', $list)->orderBy('sort')->orderBy('id')->get()
            ->each(fn ($o) => $o->usage = $o->usageCount());
        $counts = LookupOption::selectRaw('list, COUNT(*) total')->groupBy('list')->pluck('total', 'list');

        return view('admin.settings.options', [
            'lists' => $lists, 'list' => $list, 'options' => $options, 'counts' => $counts,
            'editing' => $request->edit ? LookupOption::where('list', $list)->where('unique_id', (string) $request->edit)->first() : null,
        ]);
    }

    public function store(Request $request)
    {
        $list = $request->validate(['list' => ['required', Rule::in(array_keys(config('crm.dynamic_lists')))]])['list'];
        $data = $this->validated($request, $list);

        // the same name typed again: reuse that option (switching it back on) instead of a duplicate
        $same = LookupOption::where('list', $list)->whereRaw('LOWER(label_en) = ?', [mb_strtolower($data['label_en'])])->first();
        if ($same) {
            if (! $same->is_active) $same->update(['is_active' => true]);
            if ($request->expectsJson()) return response()->json($this->payload($same) + ['existing' => true]);

            return redirect()->route('admin.options.index', ['list' => $list])->with('success', __('This option already exists, so it was not added again.'));
        }

        $base = Str::limit(Str::slug($data['label_en'], '_'), 40, '') ?: 'option';
        $key = $base;
        for ($i = 2; LookupOption::where('list', $list)->where('key', $key)->exists(); $i++) {
            $key = $base . '_' . $i;
        }

        $data['sort'] = $data['sort'] ?? ((int) LookupOption::where('list', $list)->max('sort') + 1);
        if (config("crm.dynamic_lists.$list.short_code") && empty($data['short_code'])) $data['short_code'] = $this->freeShortCode($list, $data['label_en']);
        $option = LookupOption::create($data + ['list' => $list, 'key' => $key, 'is_active' => true]);
        if ($request->expectsJson()) return response()->json($this->payload($option), 201);

        return redirect()->route('admin.options.index', ['list' => $list])->with('success', __('Option added.'));
    }

    public function update(Request $request, LookupOption $option)
    {
        $data = $this->validated($request, $option->list, $option);
        $data['sort'] = $data['sort'] ?? $option->sort;
        if (config("crm.dynamic_lists.{$option->list}.short_code") && empty($data['short_code'])) $data['short_code'] = $this->freeShortCode($option->list, $data['label_en'], $option->id);
        $option->update($data);

        return redirect()->route('admin.options.index', ['list' => $option->list])->with('success', __('Option updated.'));
    }

    public function toggle(LookupOption $option)
    {
        if ($option->is_active && LookupOption::where('list', $option->list)->where('is_active', true)->count() <= 1) {
            if (request()->expectsJson()) return response()->json(['message' => __('At least one option must stay active.')], 422);

            return back()->with('error', __('At least one option must stay active.'));
        }
        $option->update(['is_active' => ! $option->is_active]);
        if (request()->expectsJson()) return response()->json($this->payload($option));

        return back()->with('success', $option->is_active ? __('Option activated.') : __('Option deactivated. It is hidden from new entries; old records keep their value.'));
    }

    public function destroy(LookupOption $option)
    {
        if ($option->is_system) {
            return back()->with('error', __('This option is used by the system and cannot be deleted. You can rename it.'));
        }
        if (($used = $option->usageCount()) > 0) {
            return back()->with('error', __('This option is used by :count record(s), so it cannot be deleted. Deactivate it instead.', ['count' => $used]));
        }
        if (LookupOption::where('list', $option->list)->where('is_active', true)->where('id', '!=', $option->id)->doesntExist()) {
            return back()->with('error', __('At least one option must stay active.'));
        }
        $option->delete();

        return back()->with('success', __('Option deleted.'));
    }

    /** What the quick-add modal and the status switch need back */
    private function payload(LookupOption $o): array
    {
        $label = app()->getLocale() === 'bn' && $o->label_bn ? $o->label_bn : __($o->label_en);

        return ['id' => $o->unique_id, 'list' => $o->list, 'key' => $o->key, 'label' => $label, 'icon' => $o->icon, 'short_code' => $o->short_code, 'is_active' => $o->is_active,
            'message' => $o->is_active ? __('Option activated.') : __('Option deactivated. It is hidden from new entries; old records keep their value.')];
    }

    private function validated(Request $request, string $list, ?LookupOption $option = null): array
    {
        $withCode = (bool) config("crm.dynamic_lists.$list.short_code");
        if ($withCode) $request->merge(['short_code' => $request->filled('short_code') ? strtoupper(trim((string) $request->input('short_code'))) : null]);
        $data = $request->validate([
            'short_code' => $withCode ? ['nullable', 'regex:/^[A-Z0-9]{1,5}$/', Rule::unique('lookup_options', 'short_code')->where('list', $list)->ignore($option?->id)] : ['prohibited'],
            'label_en' => 'required|string|max:100',
            'label_bn' => 'nullable|string|max:100',
            'icon' => ['nullable', 'string', 'max:50', 'regex:/^bi-[a-z0-9-]+$/'],
            'sort' => 'nullable|integer|min:0|max:9999',
        ], [
            'icon.regex' => __('Icon must be a Bootstrap icon name such as bi-house.'),
            'short_code.regex' => __('Short code: 1 to 5 letters or numbers, e.g. F.'),
            'short_code.unique' => __('Another option already uses this short code.'),
        ], ['short_code' => __('Short code')]);

        return $this->clean($data);
    }

    /** A short code nobody in the list uses yet: first letter of the name, then two letters, then letter + number */
    private function freeShortCode(string $list, string $label, ?int $ignoreId = null): string
    {
        $letters = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $label)) ?: 'X';
        $taken = LookupOption::where('list', $list)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->pluck('short_code')->filter()->all();
        $tries = [$letters[0], substr($letters, 0, 2), substr($letters, 0, 3)];
        for ($n = 2; $n < 100; $n++) $tries[] = $letters[0] . $n;
        foreach ($tries as $code) {
            if (! in_array($code, $taken, true)) return $code;
        }

        return substr($letters, 0, 5);
    }
}
