<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KiemTraSanPham extends Model
{
    protected $table = 'kiemtrasanpham';

    protected $primaryKey = 'id_kiemtra';

    public $timestamps = false;

    protected $fillable = [
        'id_sanpham',
        'ten_sanpham',
        'danhmuc',
        'gia',
        'hinhanh',
        'thongtin',
    ];

    public function sanpham()
    {
        return $this->belongsTo(
            SanPham::class,
            'id_sanpham',
            'id_sanpham'
        );
    }
}
