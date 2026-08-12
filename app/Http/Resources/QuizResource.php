<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class QuizResource extends JsonResource
{
   
    

public function toArray($request)
{
    return [
        'id' => $this->id,
        'title' => $this->title,
        'questions' => $this->questions->map(function ($question) {
            return [
                'id' => $question->id,
                'text' => $question->text,
                'options' => $question->options->map(function ($option) {
                    return [
                        'id' => $option->id,
                        'text' => $option->text,
                       
                    ];
                }),
            ];
        }),
    ];
}
}