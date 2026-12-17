<?php

namespace App\Notifications;

use App\Models\AssignmentSubmission;
use App\Models\CourseSectionsContent;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AssignmentGraded extends Notification implements ShouldQueue
{
    use Queueable;

    public CourseSectionsContent $assignment;

    public function __construct(public AssignmentSubmission $submission)
    {
        $this->assignment = $submission->courseSectionContent;
        $this->afterCommit();
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'broadcast', 'database'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("{$this->assignment->content_name} has been graded")
            ->greeting("Hi {$notifiable->first_name},")
            ->line($this->body())
            ->action('See your grades', $this->url())
            ->markdown('notifications::email', [
                'eyebrow' => 'Assignment',
                'details' => [
                    'Assignment' => $this->assignment->content_name,
                    'Course' => $this->assignment->courseSection->course->name,
                    'Grade' => $this->grade(),
                ],
                // Only when the instructor left some
                ...($this->submission->feedback ? ['callout' => "Feedback: {$this->submission->feedback}"] : []),
            ]);
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(User $notifiable): array
    {
        return [
            'title' => 'Assignment graded',
            'body' => $this->body(),
            'url' => $this->url(),
            'icon' => 'fa-clipboard-check',
            'course_id' => $this->assignment->courseSection->course_id,
            'content_id' => $this->assignment->id,
        ];
    }

    private function grade(): string
    {
        return ((float) $this->submission->grade).'%';
    }

    private function body(): string
    {
        $course = $this->assignment->courseSection->course;

        return "{$this->assignment->content_name} in {$course->name} was graded {$this->grade()} on {$this->submission->updated_at->format('M j \a\t g:i A')}.";
    }

    private function url(): string
    {
        return route('course.grades', $this->assignment->courseSection->course_id);
    }
}
