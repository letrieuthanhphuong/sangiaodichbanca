<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoaiCa extends Model
{
    protected $table = 'loaica';
    protected $primaryKey = 'id_loaica';
    public $timestamps = false;

    protected $fillable = [
        'id_danhmuc', 'tenloaica', 'tenkhoahoc', 'kichthuoctruongthanh', 'nhietdo',
        'ph', 'dokhonuoi', 'tinhcach', 'moitruongsong', 'huongdansoc',
    ];
    public function soThichNguoiDung()
    {
        return $this->hasMany(
            SoThichNguoiDung::class,
            'id_loaica',
            'id_loaica'
        );
    }

    public function sanPham()
    {
        return $this->hasMany(
            SanPham::class,
            'id_loaica',
            'id_loaica'
        );
    }

    public function danhMuc()
    {
        return $this->belongsTo(
            DanhMuc::class,
            'id_danhmuc',
            'id_danhmuc'
        );
    }
}