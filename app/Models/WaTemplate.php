<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WaTemplate extends Model
{
    protected $guarded = [];

    /** Variabel resmi: {nama_warga} {nama_koperasi} {total_tagihan} {tanggal_jatuh_tempo} {kontak_koperasi} */
    public function render(array $vars): string
    {
        $out = $this->body;
        foreach ($vars as $k => $v) {
            $out = str_replace('{'.$k.'}', (string) $v, $out);
        }

        return $out;
    }
}
