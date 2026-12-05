<?php

namespace App\Providers;

use App\Rules\IntegerAmount;
use App\Support\Amount;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $helpers = app_path('Support/helpers.php');
        if (is_file($helpers)) {
            require_once $helpers;
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // utf8mb4 indexes: varchar(255) PK can exceed older MySQL/MariaDB key limits
        Schema::defaultStringLength(191);

        // App UI is Bootstrap; Laravel defaults to Tailwind pagination markup.
        Paginator::useBootstrapFive();

        // System-wide display format: dd-mm-yyyy
        Blade::directive('sehatDate', function ($expression) {
            return "<?php echo \\App\\Support\\SehatDate::format($expression); ?>";
        });
        Blade::directive('sehatDateTime', function ($expression) {
            return "<?php echo \\App\\Support\\SehatDate::format($expression, \\App\\Support\\SehatDate::DISPLAY_DATETIME); ?>";
        });
        Blade::directive('sehatDateInput', function ($expression) {
            return "<?php echo \\App\\Support\\SehatDate::input($expression); ?>";
        });

        // Global reusable amount rule: integer_amount / integer_amount:min,max
        Validator::extend('integer_amount', function (string $attribute, mixed $value, array $parameters) {
            $min = isset($parameters[0]) ? (int) $parameters[0] : 0;
            $max = isset($parameters[1]) ? (int) $parameters[1] : Amount::MAX;
            $failed = false;
            (new IntegerAmount($min, $max, false))->validate(
                $attribute,
                $value,
                function () use (&$failed) {
                    $failed = true;
                }
            );

            return ! $failed;
        });

        Validator::replacer('integer_amount', function (string $message, string $attribute) {
            return str_replace(':attribute', str_replace('_', ' ', $attribute), 'The :attribute must be a whole number (0-9 only). Decimals are not allowed.');
        });
    }
}
