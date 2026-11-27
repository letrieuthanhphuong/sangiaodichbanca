<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KiemTraHoSo extends Model
{
    protected $table = 'kiemtrahoso';

    protected $primaryKey = 'id_kiemtra';

    public $timestamps = false;

    protected $fillable = [
        'id_nhacungcap','email','sodienthoai',
        'diachi','hinhanh','noidung',
    ];

    public function nhacungcap()
    {
        return $this->belongsTo(
            NhaCungCap::class,
            'id_nhacungcap',
            'id_nhacungcap'
        );
    }
}