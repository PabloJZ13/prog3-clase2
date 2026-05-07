<?php

use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    // Nombre de la tabla en la base de datos
    protected $table = 'items';

    // Campos que se pueden asignar en masa (create/update)
    protected $fillable = ['name', 'quantity', 'price'];

    // Eloquent maneja automáticamente created_at y updated_at
    public $timestamps = true;
}
