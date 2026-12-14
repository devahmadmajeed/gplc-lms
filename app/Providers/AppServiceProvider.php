<?php

namespace App\Providers;

use App\Models\FeeCharge;
use App\Models\FeePayment;
use App\Models\Institute;
use App\Models\Student;
use App\Observers\FeeChargeObserver;
use App\Observers\FeePaymentObserver;
use App\Services\StudentNotificationService;
use App\Support\InstituteBranding;
use App\Support\LmsDate;
use App\Support\LmsDueDate;
use App\Support\PortalContext;
use App\Support\StudentRoll;
use App\Support\StudentRollPassword;
use Carbon\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if ($this->app->isProduction()) {
            return;
        }

        if (class_exists(\Laravel\Boost\BoostServiceProvider::class)) {
            $this->app->register(\Laravel\Boost\BoostServiceProvider::class);
        }

        if (class_exists(\Laravel\Pail\PailServiceProvider::class)) {
            $this->app->register(\Laravel\Pail\PailServiceProvider::class);
        }

        if (class_exists(\Pest\Laravel\PestServiceProvider::class)) {
            $this->app->register(\Pest\Laravel\PestServiceProvider::class);
        }

        if (class_exists(\NunoMaduro\Collision\Adapters\Laravel\CollisionServiceProvider::class)) {
            $this->app->register(\NunoMaduro\Collision\Adapters\Laravel\CollisionServiceProvider::class);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->ensurePortalAuthGuards();

        Blade::directive('money', function (string $expression): string {
            return "<?php echo \\App\\Support\\MoneyAmount::formatMoneyDisplay({$expression}); ?>";
        });

        Blade::directive('moneyInput', function (string $expression): string {
            return "<?php echo \\App\\Support\\MoneyAmount::formatMoneyInput({$expression}); ?>";
        });

        Blade::directive('concession', function (string $expression): string {
            return "<?php echo \\App\\Support\\MoneyAmount::formatConcessionDisplay({$expression}); ?>";
        });

        Blade::directive('date', function (string $expression): string {
            return "<?php echo \\App\\Support\\LmsDate::format({$expression}); ?>";
        });

        Blade::directive('datetime', function (string $expression): string {
            return "<?php echo \\App\\Support\\LmsDate::formatDateTime({$expression}); ?>";
        });

        $this->registerDisplayDateMacros();
        $this->mergeBrandedAppName();
        $this->mergeInstituteTimezone();
        $this->shareInstituteBranding();
        $this->registerFeeCacheObservers();

        View::composer(['layouts.app'], function (\Illuminate\View\View $view): void {
            $headerStudentAcademicYear = null;
            $headerStudentName = null;
            $lmsStudentNotifications = [];
            $lmsStudentNotificationCount = 0;
            $lmsStudentPendingFeeBalance = 0.0;
            $lmsStudentPendingAssignmentCount = 0;
            $lmsStudentPendingQuizCount = 0;
            $lmsStudentShowLoginAlerts = false;
            $lmsShowPortalFeedbackNav = false;
            $lmsStudentPendingFeedbackCount = 0;

            $activeGuard = PortalContext::activeGuard();
            $studentUser = $activeGuard === 'student'
                ? PortalContext::activeUser()
                : null;

            if ($studentUser !== null) {
                $student = Student::query()
                    ->where('user_id', (int) $studentUser->id)
                    ->with(['currentEnrollment.batch.academicYear'])
                    ->first();
                $title = $student?->currentEnrollment?->batch?->academicYear?->title;
                $headerStudentAcademicYear = is_string($title) ? trim($title) : null;
                if ($headerStudentAcademicYear === '') {
                    $headerStudentAcademicYear = null;
                }
                $fullName = $student?->full_name;
                $headerStudentName = is_string($fullName) && trim($fullName) !== ''
                    ? trim($fullName)
                    : $studentUser->name;

                // Feedback is always available in the student side menu.
                $lmsShowPortalFeedbackNav = true;

                if ($student !== null && ! StudentRollPassword::mustChange($studentUser)) {
                    $notificationService = app(StudentNotificationService::class);
                    $feed = $notificationService->previewFeed($student);
                    $lmsStudentNotifications = $feed['items'];
                    $lmsStudentNotificationCount = $feed['count'];
                    $lmsStudentPendingFeeBalance = $notificationService->pendingFeeBalance($student);
                    $workCounts = $notificationService->pendingWorkCounts($student);
                    $lmsStudentPendingAssignmentCount = $workCounts['assignments'];
                    $lmsStudentPendingQuizCount = $workCounts['quizzes'];
                    $lmsStudentShowLoginAlerts = (bool) session('student_show_login_alerts');
                    $lmsStudentPendingFeedbackCount = $notificationService->pendingFeedbackCount($student);
                }
            }

            $view->with([
                'lmsHeaderStudentAcademicYear' => $headerStudentAcademicYear,
                'lmsHeaderStudentName' => $headerStudentName,
                'lmsStudentNotifications' => $lmsStudentNotifications,
                'lmsStudentNotificationCount' => $lmsStudentNotificationCount,
                'lmsStudentPendingFeeBalance' => $lmsStudentPendingFeeBalance,
                'lmsStudentPendingAssignmentCount' => $lmsStudentPendingAssignmentCount,
                'lmsStudentPendingQuizCount' => $lmsStudentPendingQuizCount,
                'lmsStudentShowLoginAlerts' => $lmsStudentShowLoginAlerts,
                'lmsShowPortalFeedbackNav' => $lmsShowPortalFeedbackNav,
                'lmsStudentPendingFeedbackCount' => $lmsStudentPendingFeedbackCount,
            ]);
        });
    }

    private function mergeBrandedAppName(): void
    {
        try {
            if (! Schema::hasTable('institutes')) {
                return;
            }
            $institute = InstituteBranding::institute();
            if ($institute === null) {
                return;
            }
            if (filled($institute->brand_display_name)) {
                config(['app.name' => $institute->brand_display_name]);
            }
        } catch (\Throwable) {
            //
        }
    }

    private function mergeInstituteTimezone(): void
    {
        try {
            if (! Schema::hasTable('institutes')) {
                return;
            }
            $institute = InstituteBranding::institute();
            if ($institute === null) {
                return;
            }
            $tz = (Schema::hasColumn('institutes', 'app_timezone') && filled($institute->app_timezone))
                ? (string) $institute->app_timezone
                : (string) config('lms.app_timezone', LmsDueDate::TIMEZONE);
            if (! in_array($tz, array_keys(config('lms.timezones', [])), true)) {
                $tz = LmsDueDate::TIMEZONE;
            }
            config(['lms.app_timezone' => $tz, 'app.timezone' => $tz]);
            date_default_timezone_set($tz);
        } catch (\Throwable) {
            //
        }
    }

    private function registerDisplayDateMacros(): void
    {
        Carbon::macro('displayDate', function () {
            /** @var Carbon $this */
            return LmsDate::format($this);
        });

        Carbon::macro('displayDateTime', function () {
            /** @var Carbon $this */
            return LmsDate::formatDateTime($this);
        });

        Carbon::macro('displayDateTime24', function () {
            /** @var Carbon $this */
            return LmsDate::formatDateTime24($this);
        });

        Carbon::macro('displayDateTimeSeconds', function () {
            /** @var Carbon $this */
            return LmsDate::formatDateTimeSeconds($this);
        });

        Carbon::macro('displayShortDate', function () {
            /** @var Carbon $this */
            return LmsDate::format($this, LmsDate::shortDateFormat());
        });
    }

    private function registerFeeCacheObservers(): void
    {
        FeeCharge::observe(FeeChargeObserver::class);
        FeePayment::observe(FeePaymentObserver::class);
    }

    /** Branding is shared globally so sign-in partials (not only layouts) receive logo & roll prefix. */
    private function shareInstituteBranding(): void
    {
        try {
            if (! Schema::hasTable('institutes')) {
                return;
            }

            View::share([
                'lmsBrandLogoUrl' => InstituteBranding::headerLogoAssetUrl(),
                'lmsLanding' => InstituteBranding::landingPage(),
                'lmsDashboardVideoUrl' => InstituteBranding::dashboardVideoUrl(),
                'lmsDashboardYoutubeEmbedUrl' => InstituteBranding::dashboardYoutubeEmbedUrl(),
                'lmsTutorialVideos' => InstituteBranding::tutorialVideos(),
                'lmsRollPrefix' => StudentRoll::prefix(),
                'lmsRollPrefixBare' => InstituteBranding::rollNumberPrefixBare(),
            ]);
        } catch (\Throwable) {
            //
        }
    }

    /** Backfill portal guards when cached auth config only defines `web`. */
    private function ensurePortalAuthGuards(): void
    {
        $guards = config('auth.guards', []);
        $fallback = $guards['web'] ?? null;

        if ($fallback === null) {
            return;
        }

        foreach (PortalContext::PORTAL_GUARDS as $guard) {
            if (! array_key_exists($guard, $guards)) {
                config(["auth.guards.{$guard}" => $fallback]);
            }
        }
    }
}
