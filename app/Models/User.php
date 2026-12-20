<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use App\Notifications\ResetPassword;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Cashier\Billable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use Billable, HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'password',
        'date_of_birth',
        'gender',
        'address',
        'province',
        'phone',
        'rating',
        'response_score',
        'on_time_rate',
        'rating_updated_at',
        'avatar',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'rating' => 'float',
            'response_score' => 'float',
            'on_time_rate' => 'integer',
            'rating_updated_at' => 'datetime',
        ];
    }

    // Use the queued, themed reset email instead of Laravel's default
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPassword($token));
    }

    public function fullName(): string
    {
        return $this->first_name.' '.$this->last_name;
    }

    // Name shown on the Stripe customer (there's no name column)
    public function stripeName(): ?string
    {
        return $this->fullName();
    }

    public function initials(): string
    {
        return strtoupper($this->first_name[0].$this->last_name[0]);
    }

    /**
     * Public URL of the profile photo, or null so views fall back to initials()
     */
    public function avatarUrl(): ?string
    {
        return $this->avatar ? Storage::disk('public')->url($this->avatar) : null;
    }

    /**
     * "Ada L.": how reviewers are shown publicly
     */
    public function shortName(): string
    {
        return $this->first_name.' '.strtoupper($this->last_name[0]).'.';
    }

    // Soft-deleting a user soft-deletes their profile and courses too
    protected static function booted(): void
    {
        static::deleting(function (User $user) {
            $user->instructorProfile?->delete();
            // One by one, so each course's own deleting hook runs
            $user->courses->each->delete();
        });
    }

    public function instructorProfile(): HasOne
    {
        return $this->hasOne(InstructorProfile::class);
    }

    /**
     * Share of the profile that's filled in, 0–100: photo, headline, bio, expertise and at least one link
     */
    public function profileCompletion(): int
    {
        $profile = $this->instructorProfile;

        $filled = collect([
            $this->avatar,
            $profile?->headline,
            $profile?->bio,
            $profile?->expertise,
            $profile?->website ?? $profile?->linkedin,
        ])->filter()->count();

        return (int) round($filled / 5 * 100);
    }

    public function courses()
    {
        return $this->hasMany(Course::class, 'instructor_id');
    }

    public function studentCourses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'student_course', 'student_id', 'course_id')
            ->using(StudentCourse::class)
            ->withPivot('course_progress', 'completed_at', 'accessed_at')
            ->withTimestamps();
    }

    /**
     * Content items this student has marked done or submitted
     */
    public function completedContents(): BelongsToMany
    {
        return $this->belongsToMany(CourseSectionsContent::class, 'content_completions', 'student_id', 'course_sections_content_id')
            ->withTimestamps();
    }

    /**
     * Star reviews students left for this instructor
     */
    public function reviewsReceived(): HasMany
    {
        return $this->hasMany(InstructorReview::class, 'instructor_id');
    }

    /**
     * How fast this instructor usually replies, from response_score; null until there's enough data
     */
    public function replyTimeLabel(): ?string
    {
        return match (true) {
            $this->response_score === null => null,
            $this->response_score >= 4 => 'Usually replies within a few hours',
            $this->response_score >= 3 => 'Usually replies within a day',
            default => 'Replies can be slow',
        };
    }

    public function assignmentSubmissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class, 'student_id');
    }

    public function isInstructor(): bool
    {
        return $this->role === 'instructor';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isStudent(): bool
    {
        return $this->role === 'student';
    }
}
