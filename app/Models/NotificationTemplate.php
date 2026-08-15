<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationTemplate extends Model
{
    protected $fillable = ['code', 'name', 'subject', 'body'];

    // Render body message by replacing placeholders
    public function render(array $data): string
    {
        $message = $this->body;
        foreach ($data as $key => $value) {
            $message = str_replace('{' . $key . '}', $value, $message);
        }
        return $message;
    }
}
