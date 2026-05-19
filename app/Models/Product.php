<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'desc', 'price', 'img', 'quantity', 'category', 'is_special'];

    protected $casts = ['is_special' => 'boolean'];

    public function imgUrl(): ?string
    {
        if (!$this->img) {
            return null;
        }
        if (\Illuminate\Support\Str::startsWith($this->img, ['http://', 'https://'])) {
            return $this->img;
        }
        return \Illuminate\Support\Str::startsWith($this->img, 'images/')
            ? asset($this->img)
            : asset('storage/' . $this->img);
    }
}
