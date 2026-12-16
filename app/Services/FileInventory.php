<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class FileInventory
{
    public function entries(): iterable
    {
        $local = Storage::disk('local');
        foreach (DB::table('tai_lieu')->orderBy('ma_tai_lieu')->cursor() as $item) {
            if ($item->deleted_at) {
                if ($item->trash_path) {
                    yield [$local->path($item->trash_path), $item->ma_khoa, 'trash'];
                }
            } else {
                yield [public_path(ltrim($item->duong_dan_file, '/')), $item->ma_khoa, 'current'];
            }
        }
        foreach (DB::table('document_versions')->join('tai_lieu', 'document', '=', 'ma_tai_lieu')->cursor() as $version) {
            yield [$local->path($version->path), $version->ma_khoa, 'version'];
        }
        foreach (DB::table('document_drafts')->cursor() as $draft) {
            yield [$local->path($draft->path), json_decode($draft->metadata)->ma_khoa ?? null, 'draft'];
        }
    }

    public function summary(): array
    {
        $paths = [];
        foreach ($this->entries() as [$file, $department, $type]) {
            $key = realpath($file) ?: $file;
            $department = $department ?? '(unassigned)';
            if (isset($paths[$key]) && $paths[$key][0] !== $department) {
                $department = '(shared)';
            }
            $paths[$key] = [$department, $type];
        }
        $groups = [];
        foreach ($paths as $file => [$department, $type]) {
            $bytes = is_file($file) && is_readable($file) ? filesize($file) : false;
            $key = $department . ':' . $type;
            $groups[$key] ??= [$department, $type, 0, 0, 0];
            $groups[$key][2]++;
            $groups[$key][3] += $bytes === false ? 0 : $bytes;
            $groups[$key][4] += $bytes === false ? 1 : 0;
        }
        return array_values($groups);
    }
}
