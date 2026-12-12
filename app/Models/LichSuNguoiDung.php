<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LichSuNguoiDung extends Model
{
    protected $table = 'lichsunguoidung';

    protected $primaryKey = 'id_lichsu';

    public $timestamps = false;

    protected $fillable = [
        'id_nguoidung',
        'loaihanhdong',
        'id_sanpham',
        'tukhoa',
    ];

    public function nguoidung()
    {
        return $this->belongsTo(
            NguoiDung::class,
            'id_nguoidung',
            'id_nguoidung'
        );
    }

    public function sanpham()
    {
        return $this->belongsTo(
            SanPham::class,
            'id_sanpham',
            'id_sanpham'
        );
    }
}