<?php

namespace App\Providers;


use App\Models\Course;
use App\Models\Video;
use App\Policies\VideoPolicy;
use App\Policies\AddVideoPolicy;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\Request;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
       

    }

    public function boot(): void
    {
     \App\Models\Section::observe(\App\Observers\SectionObserver::class);
    Course::observe(\App\Observers\CourseObserver::class);
    \App\Models\Evaluation::observe(\App\Observers\EvaluationObserver::class);
    \App\Models\Teacher::observe(\App\Observers\TeacherObserver::class);
    Video::observe(\App\Observers\VideoObserver::class);
       Gate::policy(Course::class, VideoPolicy::class);

      Gate::policy(Video::class, AddVideoPolicy::class); 
      Relation::morphMap([
        'teacher' => \App\Models\Teacher::class, 
     
        'student' => \App\Models\User::class,
    ]);
   
     

       RateLimiter::for('login', function (Request $request) {

    $key = $request->ip();

    return Limit::perMinute(5)
        ->by($key)
        ->response(function () use ($key) {

            return response()->json([
                'message' => 'حاول بعد دقيقة',
           
            ], 429);

        });
});
    }
}
